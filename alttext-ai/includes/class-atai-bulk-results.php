<?php
/**
 * The bulk run's stored results, read from result meta: reason labels and fixes, outcome counts, result pages,
 * retry selections and the CSV export, shared by the run card, the results page and the CSV.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */
class ATAI_Bulk_Results {
  const PAGE = 50;

  public static function reason_label( $reason ) {
    return self::reasons()[ $reason ][0] ?? __( "We couldn't generate alt text for this image", 'alttext-ai' );
  }

  public static function reason_fix( $reason ) {
    return array_slice( self::reasons()[ $reason ] ?? array( null, __( 'Try again.', 'alttext-ai' ), 'retry' ), 1 );
  }

  private static function reasons() {
    $none = __( 'No fix needed.', 'alttext-ai' );

    return array(
      'user_alt'         => array( __( 'Already has alt text you wrote', 'alttext-ai' ), $none, null ),
      'legacy_unknown'   => array( __( "Written before this update, so we can't tell if it was edited", 'alttext-ai' ), __( 'Run these again without the edit guard.', 'alttext-ai' ), 'unguarded' ),
      'unsupported_type' => array( __( 'File type not supported', 'alttext-ai' ), __( 'Save it as JPG, PNG or WebP and upload again.', 'alttext-ai' ), null ),
      'firewall'         => array( __( 'Your firewall blocked our request (Cloudflare or Wordfence)', 'alttext-ai' ), __( 'Upload images instead.', 'alttext-ai' ), 'upload' ),
      'not_found'        => array( __( 'Image not found (404)', 'alttext-ai' ), __( 'The file is gone from your server. Upload it again, or delete the attachment.', 'alttext-ai' ), 'media' ),
      'timeout'          => array( __( 'Loading the image timed out', 'alttext-ai' ), __( 'Try again. If it repeats, upload images instead.', 'alttext-ai' ), 'retry' ),
      'out_of_credits'   => array( __( 'Out of credits', 'alttext-ai' ), __( 'Add credits.', 'alttext-ai' ), 'credits' ),
      'no_permission'    => array( __( "You don't have permission to edit this image", 'alttext-ai' ), __( 'No fix here. The person who started the run, or an admin, can retry.', 'alttext-ai' ), null ),
      'unconfirmed'      => array( __( "We couldn't confirm this image was processed", 'alttext-ai' ), __( 'Trying again may use another credit.', 'alttext-ai' ), 'retry' ),
      'write_failed'     => array( __( "Alt text was generated but couldn't be saved", 'alttext-ai' ), __( 'The run will retry saving it without using another credit.', 'alttext-ai' ), null ),
      'key_limit'        => array( __( "This site's key reached its monthly limit", 'alttext-ai' ), __( 'Raise the limit in API Keys.', 'alttext-ai' ), 'raise' ),
      'alt_changed'      => array( __( "Alt text changed during the run, so we didn't overwrite it", 'alttext-ai' ), $none, null ),
      'deleted'          => array( __( 'Image deleted during the run', 'alttext-ai' ), $none, null ),
      'too_small'        => array( __( 'Image is smaller than 50 by 50 pixels', 'alttext-ai' ), __( 'Upload a larger version if it needs alt text.', 'alttext-ai' ), null ),
      'too_large'        => array( __( 'File is larger than 16 MB', 'alttext-ai' ), __( 'Upload a smaller version.', 'alttext-ai' ), null ),
      'excluded'         => array( __( 'Excluded by your settings or another plugin', 'alttext-ai' ), __( 'Change the exclusions in AltText.ai settings.', 'alttext-ai' ), null ),
      'type_excluded'    => array( __( 'File type is turned off in your settings', 'alttext-ai' ), __( 'Turn this file type on in AltText.ai settings.', 'alttext-ai' ), null ),
    );
  }

  public static function outcomes( $run ) {
    global $wpdb;
    $outcomes = array( 'done' => 0, 'skipped' => 0, 'failed' => 0, 'unwritten' => 0, 'reasons' => array() );
    foreach ( $wpdb->get_results( 'SELECT ' . self::field( 'status' ) . ' AS status, ' . self::field( 'reason' ) . " AS reason, meta_value LIKE '%s:3:\"alt\";%' AS paid, COUNT(*) AS n FROM {$wpdb->postmeta} WHERE " . self::of_run( $run ) . ' GROUP BY status, reason, paid' ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
      $status = maybe_unserialize( $row->status . ';' );
      $reason = maybe_unserialize( $row->reason . ';' );
      $n      = (int) $row->n;
      $outcomes[ 'unconfirmed' === $status ? 'failed' : $status ] += $n;
      $outcomes['unwritten'] += 'done' !== $status && $row->paid ? $n : 0;
      if ( 'done' !== $status ) {
        $outcomes['reasons'][ (string) $reason ] = ( $outcomes['reasons'][ (string) $reason ] ?? 0 ) + $n;
      }
    }
    arsort( $outcomes['reasons'] );

    return $outcomes;
  }

  public static function results( $run, $reason = null, $limit = self::PAGE, $offset = 0, $below = PHP_INT_MAX, $failed_first = false ) {
    global $wpdb;
    $where = self::of_run( $run );
    if ( 'all' !== $reason ) {
      $where .= ' AND ' . self::field( 'status' ) . " <> 's:4:\"done\"'" . ( $reason ? $wpdb->prepare( ' AND ' . self::field( 'reason' ) . ' = %s', self::fragment( $reason ) ) : '' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE {$where} AND post_id < %d ORDER BY " . ( $failed_first ? self::field( 'status' ) . " = 's:7:\"skipped\"', " : '' ) . "post_id DESC LIMIT %d OFFSET %d", $below, $limit, $offset ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery

    return array_map( 'maybe_unserialize', wp_list_pluck( $rows, 'meta_value', 'post_id' ) );
  }

  /**
   * IDs a bulk retry names by its run, statuses and optional reason, so a long list never rides in the form.
   *
   * @param array $request run (32 hex), status[] of failed, unconfirmed or skipped, and reason.
   * @return int[]
   */
  public static function retry_ids( $request ) {
    global $wpdb;
    $statuses = array_intersect( (array) ( $request['status'] ?? array( 'failed', 'unconfirmed' ) ), array( 'failed', 'unconfirmed', 'skipped' ) );
    if ( ! preg_match( '/^[0-9a-f]{32}$/', (string) $request['run'] ) || ! $statuses ) {
      return array();
    }
    $where = self::of_run( array( 'id' => $request['run'] ) ) . ' AND ' . self::field( 'status' ) . " IN ('" . implode( "','", array_map( 'esc_sql', array_map( array( __CLASS__, 'fragment' ), $statuses ) ) ) . "')";
    if ( ! empty( $request['reason'] ) ) {
      $where .= $wpdb->prepare( ' AND ' . self::field( 'reason' ) . ' = %s', self::fragment( sanitize_key( $request['reason'] ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    }

    return array_map( 'intval', $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE {$where} ORDER BY post_id DESC" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
  }

  /**
   * admin-post `atai_results_csv`: the run's results, only for images this user can edit, never alt text a person wrote.
   */
  public function handle_csv() {
    check_admin_referer( 'atai_results_csv' );
    $run = ATAI_Bulk_Run::read();
    if ( ! ATAI_Utility::can_manage() || ! is_array( $run ) ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    if ( ! headers_sent() ) {
      nocache_headers();
      header( 'Content-Type: text/csv; charset=utf-8' );
      header( 'Content-Disposition: attachment; filename="alttext-ai-results-' . gmdate( 'Y-m-d', (int) $run['started_at'] ) . '.csv"' );
    }
    $out  = fopen( 'php://output', 'w' );
    $cell = function ( $value ) {
      return preg_match( '/^[=+\-@\t\r]/', (string) $value ) ? "'" . $value : $value;
    };
    fputcsv( $out, array( __( 'ID', 'alttext-ai' ), __( 'File', 'alttext-ai' ), __( 'Status', 'alttext-ai' ), __( 'Reason', 'alttext-ai' ), __( 'Fix', 'alttext-ai' ), __( 'Generated alt text', 'alttext-ai' ) ), ',', '"', '' );
    if ( function_exists( 'set_time_limit' ) ) {
      set_time_limit( 0 );
    }
    for ( $below = PHP_INT_MAX; $rows = self::results( $run, 'all', 2000, 0, $below ); $below = min( array_keys( $rows ) ) ) {
      _prime_post_caches( array_keys( $rows ), false, true );
      foreach ( $rows as $id => $result ) {
        if ( current_user_can( 'edit_post', $id ) ) {
          $done = 'done' === $result['status'];
          fputcsv( $out, array_map( $cell, array( $id, wp_basename( (string) get_attached_file( $id ) ), $result['status'], $done ? '' : self::reason_label( $result['reason'] ), $done ? '' : self::reason_fix( $result['reason'] )[0], $result['alt'] ?? '' ) ), ',', '"', '' );
        }
        wp_cache_delete( $id, 'posts' );
        wp_cache_delete( $id, 'post_meta' );
      }
    }
    fclose( $out );
  }

  /**
   * Whether a browser can draw this attachment, so a missing file or an unsupported type gets the plain placeholder.
   */
  public static function has_thumbnail( $id ) {
    return in_array( get_post_mime_type( $id ), array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif' ), true ) && file_exists( (string) get_attached_file( $id ) );
  }

  private static function fragment( $value ) {
    return substr( serialize( (string) $value ), 0, -1 );
  }

  private static function of_run( $run ) {
    global $wpdb;

    return $wpdb->prepare( 'meta_key = %s AND meta_value LIKE %s', ATAI_Bulk_Run::RESULT, '%' . $wpdb->esc_like( serialize( 'run' ) . serialize( (string) $run['id'] ) ) . '%' );
  }

  /**
   * The serialized value of one key in the result array, as SQL, e.g. s:7:"skipped" or N.
   */
  private static function field( $key ) {
    return "SUBSTRING_INDEX(SUBSTRING_INDEX(meta_value, '" . serialize( $key ) . "', -1), ';', 1)";
  }
}
