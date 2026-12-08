<?php

class ATAI_Site_Checks {
  public static function initial( $state ) {
    $ready = 'ok' === $state;
    $later = $ready ? 'checking' : 'not_run';
    return array(
      array( 'id' => 'key', 'status' => $ready ? 'pass' : 'problem', 'reason' => $ready ? null : ( 'unavailable' === $state ? 'unreachable' : 'auth' ) ),
      array( 'id' => 'credits', 'status' => $later, 'reason' => null ),
      array( 'id' => 'images', 'status' => $later, 'reason' => null ),
    );
  }

  public static function run( $state, $summary, $rerun = false ) {
    $checks = self::initial( $state );
    if ( 'ok' !== $state ) {
      return $checks;
    }

    $empty = 'managed' !== $summary['state'] && $summary['available'] <= 0 && 'yes' !== ATAI_Utility::get_setting( 'atai_no_credit_warning' );
    $checks[1] = array( 'id' => 'credits', 'status' => $empty ? 'problem' : 'pass', 'reason' => $empty ? 'out_of_credits' : null );
    $checks[2] = array( 'id' => 'images' ) + self::image_check( $rerun );
    return $checks;
  }

  public static function image_count() {
    return count( self::probe_ids() );
  }

  private static function image_check( $rerun ) {
    $cached = get_transient( 'atai_image_check' );
    if ( ! $rerun && is_array( $cached ) ) {
      return $cached;
    }

    $check = ATAI_Utility::get_setting( 'atai_public' ) === 'yes' ? self::probe_images() : array( 'status' => 'pass', 'reason' => 'upload' );
    if ( 'not_run' !== $check['status'] ) {
      set_transient( 'atai_image_check', $check + array( 'checked_at' => time() ), DAY_IN_SECONDS );
    }

    return $check;
  }

  private static function probe_ids() {
    return get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => array_keys( ATAI_Selection_Plan::COSTS ), 'numberposts' => 5, 'orderby' => 'ID', 'order' => 'DESC', 'fields' => 'ids' ) );
  }

  private static function probe_images() {
    $urls     = array_values( array_filter( array_map( array( 'ATAI_Attachment', 'image_url' ), self::probe_ids() ) ) );
    $response = $urls ? atai_api_request( 'POST', '/image_probes', array( 'urls' => $urls ) ) : array( 'code' => 0 );
    $results  = 200 === $response['code'] && is_array( $response['body']['results'] ?? null ) ? $response['body']['results'] : array();
    $statuses = array_column( $results, 'status' );
    $tried    = array( 'tried' => count( $urls ), 'host' => $urls ? wp_parse_url( $urls[0], PHP_URL_HOST ) : '' );
    if ( ! $urls || array_column( $results, 'url' ) !== $urls || count( $statuses ) !== count( $urls ) ) {
      return array( 'status' => 'not_run', 'reason' => $urls ? null : 'no_images' );
    }
    if ( in_array( 'blocked', $statuses, true ) ) {
      return array( 'status' => 'problem', 'reason' => 'firewall', 'blocked' => count( array_keys( $statuses, 'blocked', true ) ) ) + $tried;
    }
    if ( in_array( 'timeout', $statuses, true ) || ! in_array( 'loaded', $statuses, true ) ) {
      return array( 'status' => 'not_run', 'reason' => null );
    }

    return array( 'status' => 'pass', 'reason' => null, 'loaded' => count( array_keys( $statuses, 'loaded', true ) ) ) + $tried;
  }
}
