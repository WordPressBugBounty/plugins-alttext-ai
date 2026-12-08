<?php
/**
 * The file that saves alt text AltText.ai asked for onto the image it names.
 *
 * @link       https://alttext.ai
 * @since      1.11.1
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

/**
 * Writes only over a missing alt or one the plugin wrote; a person's text is reported back and left alone.
 */
if ( ! class_exists( 'ATAI_Source_Writer' ) ) {
class ATAI_Source_Writer {
  const RESULTS           = array( 'changed', 'readback_ok', 'readback_mismatch', 'unresolvable', 'failed' );
  const ALT               = '_wp_attachment_image_alt';
  const CURRENT_ALT_LIMIT = 2000;
  const CURRENT_ALT_BYTES = 16000;

  /**
   * @return array|null The result to report, or null to leave the write for a later run: the person syncing may not edit the image, or the save could not be made safely this time.
   */
  public static function write( $image_url, $alt_text, $manual ) {
    if ( ! is_string( $alt_text ) || '' === trim( $alt_text ) ) {
      return array( 'result' => 'failed' );
    }
    $attachment_id = self::attachment_id( $image_url );
    if ( ! $attachment_id ) {
      return array( 'result' => 'unresolvable' );
    }
    if ( $manual && ! current_user_can( 'edit_post', $attachment_id ) ) {
      return null;
    }

    $outcome = ATAI_Selection_Plan::with_alt_lock( $attachment_id, function () use ( $attachment_id, $alt_text ) {
      return self::save( $attachment_id, $alt_text );
    } );
    if ( is_wp_error( $outcome ) && 'atai_alt_storage' !== $outcome->get_error_code() ) {
      return null;
    }
    return is_array( $outcome ) ? $outcome : array( 'result' => 'failed' );
  }

  private static function save( $attachment_id, $alt_text ) {
    $current = (string) get_post_meta( $attachment_id, self::ALT, true );
    if ( $current === $alt_text ) {
      return array( 'result' => 'readback_ok' );
    }
    if ( ! in_array( ATAI_Selection_Plan::state( $attachment_id ), ATAI_Selection_Plan::allowed_states( true, true ), true ) ) {
      return array( 'result' => 'changed', 'current_alt' => self::reportable( $current ) );
    }

    update_post_meta( $attachment_id, self::ALT, wp_slash( $alt_text ) );
    wp_cache_delete( $attachment_id, 'post_meta' );
    if ( get_post_meta( $attachment_id, self::ALT, true ) !== $alt_text ) {
      return array( 'result' => 'readback_mismatch' );
    }
    ATAI_Selection_Plan::remember_generated( $attachment_id );
    return array( 'result' => 'readback_ok' );
  }

  /**
   * Clipped to the app's character limit, then until its JSON form fits the app's request size limit.
   */
  private static function reportable( $alt_text ) {
    $clipped = mb_substr( $alt_text, 0, self::CURRENT_ALT_LIMIT );
    while ( strlen( (string) wp_json_encode( $clipped ) ) > self::CURRENT_ALT_BYTES ) {
      $clipped = mb_substr( $clipped, 0, mb_strlen( $clipped ) - 100 );
    }
    return $clipped;
  }

  /**
   * The upload itself, or the upload a resized or pre-scaling copy belongs to, checked against the files WordPress recorded for it.
   */
  private static function attachment_id( $image_url ) {
    if ( ! is_string( $image_url ) || '' === $image_url ) {
      return 0;
    }
    $url  = preg_replace( '/[?#].*\z/s', '', $image_url );
    $name = wp_basename( $url );
    $id   = self::image_at( $url );
    if ( $id ) {
      return $id;
    }

    $id = self::image_at( self::scaled( $url ) );
    if ( $id && $name === ( wp_get_attachment_metadata( $id )['original_image'] ?? null ) ) {
      return $id;
    }

    $unsized = preg_replace( '/-\d+x\d+(?=\.[a-zA-Z0-9]+\z)/', '', $url );
    if ( $unsized !== $url ) {
      foreach ( array( $unsized, self::scaled( $unsized ) ) as $candidate ) {
        $id = self::image_at( $candidate );
        if ( $id && in_array( $name, array_column( (array) ( wp_get_attachment_metadata( $id )['sizes'] ?? array() ), 'file' ), true ) ) {
          return $id;
        }
      }
    }

    return self::rotated_image_at( $url, $name );
  }

  private static function rotated_image_at( $url, $name ) {
    global $wpdb;

    $base = trailingslashit( wp_get_upload_dir()['baseurl'] );
    $url  = set_url_scheme( $url, wp_parse_url( $base, PHP_URL_SCHEME ) );
    if ( 0 !== strpos( $url, $base ) ) {
      return 0;
    }
    $path = substr( $url, strlen( $base ) );
    $extension = pathinfo( $path, PATHINFO_EXTENSION );
    if ( '' === $extension ) {
      return 0;
    }
    $suffix  = '.' . $extension;
    $stem    = substr( $path, 0, -strlen( $suffix ) );
    $unsized = preg_replace( '/-\d+x\d+\z/', '', $stem );
    $rows    = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
      "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND (meta_value LIKE %s OR meta_value LIKE %s)",
      $wpdb->esc_like( $stem . '-rotated' ) . '%' . $wpdb->esc_like( $suffix ),
      $wpdb->esc_like( $unsized . '-rotated' ) . '%' . $wpdb->esc_like( $suffix )
    ) );
    $pattern = '~\A(' . preg_quote( $stem, '~' ) . '|' . preg_quote( $unsized, '~' ) . ')-rotated(?:-\d+)?' . preg_quote( $suffix, '~' ) . '\z~';
    $originals = array();
    $subsizes  = array();
    foreach ( (array) $rows as $row ) {
      $id = (int) $row->post_id;
      if ( ! preg_match( $pattern, $row->meta_value, $candidate ) || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
        continue;
      }
      $metadata = wp_get_attachment_metadata( $id );
      if ( $candidate[1] === $stem ) {
        if ( $name === ( $metadata['original_image'] ?? null ) ) {
          $originals[ $id ] = true;
        }
      } elseif ( in_array( $name, array_column( (array) ( $metadata['sizes'] ?? array() ), 'file' ), true ) ) {
        $subsizes[ $id ] = true;
      }
    }
    $owners = $originals ?: $subsizes;
    return 1 === count( $owners ) ? array_key_first( $owners ) : 0;
  }

  private static function image_at( $url ) {
    $id = attachment_url_to_postid( $url );
    return $id && wp_attachment_is_image( $id ) ? $id : 0;
  }

  private static function scaled( $url ) {
    return preg_replace( '/(?=\.[a-zA-Z0-9]+\z)/', '-scaled', $url, 1 );
  }
}
} // End if class_exists check
