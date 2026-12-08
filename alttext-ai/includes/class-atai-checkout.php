<?php
class ATAI_Checkout {
  const HANDOFF = 'atai_checkout_handoff';
  const RECEIPT = 'atai_checkout_receipt';
  const REUSE   = 12 * HOUR_IN_SECONDS;

  /**
   * Plans and credits URLs carrying this site's handoff; a run paused for credits lends its own.
   *
   * @param int    $backlog Credits the backlog needs.
   * @param string $plan    Recommended plan name.
   * @return array{plans:string,credits:string}
   */
  public static function links( $backlog = 0, $plan = '' ) {
    $run    = ATAI_Bulk_Run::handoff();
    $params = array(
      'wp_site'    => home_url(),
      'wp_return'  => admin_url( 'admin.php?page=atai-bulk-generate' ),
      'wp_backlog' => (int) $backlog,
      'wp_plan'    => $plan,
      'wp_handoff' => $run ? $run['handoff'] : self::site_handoff(),
      'wp_run'     => $run ? $run['id'] : '',
    );
    $woo    = 'yes' === get_option( 'atai_woo_marketplace' ) ? array( 'woocommerce' => 1 ) : array();
    $pack   = array( 'wp_waiting' => $run ? $run['approved'] - $run['position'] : 0, 'wp_source' => $run ? 'paused_run' : 'card' );

    return array(
      'plans'   => add_query_arg( rawurlencode_deep( $params + $woo ), 'https://alttext.ai/subscriptions' ),
      'credits' => add_query_arg( rawurlencode_deep( $params + $pack + $woo ), 'https://alttext.ai/subscriptions/credits/new' ),
    );
  }

  /**
   * The Bulk page's arrival from checkout: the receipt to show, a pending wait, or null for anything unverified.
   *
   * @param array      $query   The request's query.
   * @param array|bool $account The fresh account fetched for this return.
   * @return array|null
   */
  public static function arrive( $query, $account ) {
    $verified = 'success' === ( $query['atai_checkout'] ?? '' ) ? self::verify( $query['atai_handoff'] ?? '', $query['atai_run'] ?? '', $query['atai_purchase'] ?? '' ) : null;
    if ( ! $verified ) {
      return null;
    }
    $receipt = self::settle( $verified[0], $verified[1], $account, $verified[2] );
    if ( 'granted' === $receipt['status'] ) {
      if ( ! empty( $receipt['shown'] ) ) {
        return null;
      }
      update_option( self::RECEIPT, array( 'shown' => true ) + $receipt, false );
    }

    return $receipt;
  }

  /**
   * AJAX `atai_checkout`: one grant check for a verified return; reads only, except recording a settled grant.
   */
  public function ajax_poll() {
    check_ajax_referer( 'atai_checkout', 'security' );
    if ( ! ATAI_Utility::can_manage() ) {
      wp_send_json_error( null, 403 );
    }
    $verified = self::verify( sanitize_text_field( wp_unslash( $_POST['handoff'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['run'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['purchase'] ?? '' ) ) );
    if ( ! $verified ) {
      wp_send_json_error();
    }

    wp_send_json_success( array( 'status' => self::settle( $verified[0], $verified[1], null, $verified[2] )['status'] ) );
  }

  /**
   * After a WooCommerce wait ran out, the next visit to any AltText.ai page checks once and returns to Bulk Generate if granted.
   */
  public function next_visit() {
    if ( isset( $_GET['atai_checkout'] ) || 0 !== strpos( sanitize_key( $_GET['page'] ?? '' ), 'atai' ) || ! ATAI_Utility::can_manage() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      return;
    }
    $receipt = get_option( self::RECEIPT );
    if ( ! is_array( $receipt ) || 'pending' !== $receipt['status'] || 'woocommerce' !== $receipt['rail'] || ! empty( $receipt['checked'] ) || time() - $receipt['at'] >= DAY_IN_SECONDS ) {
      return;
    }
    update_option( self::RECEIPT, array( 'checked' => true ) + $receipt, false );
    if ( 'granted' === self::settle( $receipt['handoff'], $receipt['run'], null, $receipt['purchase'] ?? '' )['status'] ) {
      wp_safe_redirect( add_query_arg( array( 'atai_checkout' => 'success', 'atai_handoff' => $receipt['handoff'], 'atai_run' => $receipt['run'] ) + ( empty( $receipt['purchase'] ) ? array() : array( 'atai_purchase' => $receipt['purchase'] ) ), admin_url( 'admin.php?page=atai-bulk-generate' ) ) );
      exit;
    }
  }

  /**
   * A handoff this site minted and still honors: the run's while it is paused for credits, the site's for 24 hours, or a recorded receipt's.
   *
   * @return array|null The handoff and run ID.
   */
  private static function verify( $handoff, $run_id, $purchase = '' ) {
    $handoff = (string) $handoff;
    $run_id  = (string) $run_id;
    if ( ! preg_match( '/^[0-9a-f]{32}$/', $handoff ) || ( '' !== $purchase && ( ! is_string( $purchase ) || ! preg_match( '/^[0-9a-f]{32}$/', $purchase ) ) ) ) {
      return null;
    }
    $receipt = get_option( self::RECEIPT );
    $site    = get_option( self::HANDOFF );
    $run     = '' === $run_id ? null : ATAI_Bulk_Run::read();
    if ( is_array( $receipt ) && $receipt['handoff'] === $handoff && $receipt['run'] === $run_id && time() - $receipt['at'] < DAY_IN_SECONDS ) {
      return array( $handoff, $run_id, $purchase );
    }
    if ( '' === $run_id ? is_array( $site ) && $site['handoff'] === $handoff && time() - $site['at'] < DAY_IN_SECONDS : is_array( $run ) && $run['id'] === $run_id && $run['handoff'] === $handoff ) {
      return array( $handoff, $run_id, $purchase );
    }

    return null;
  }

  /**
   * The grant receipt for a handoff: once granted it is recorded with the resume decision and never asked again.
   */
  private static function settle( $handoff, $run_id, $account, $purchase = '' ) {
    $receipt = get_option( self::RECEIPT );
    $same    = is_array( $receipt ) && $receipt['handoff'] === $handoff && ( $receipt['purchase'] ?? '' ) === $purchase;
    if ( $same && 'granted' === $receipt['status'] ) {
      return 'held' === ( $receipt['outcome'] ?? null ) ? self::reconsider( $receipt, $account ) : $receipt;
    }

    $response = atai_api_request( 'GET', '/wordpress/credit_grants/' . $handoff . ( '' === $purchase ? '' : '?purchase=' . $purchase ) );
    $grant    = is_array( $response['body'] ) ? $response['body'] : array();
    if ( 200 !== $response['code'] || 'granted' !== ( $grant['status'] ?? '' ) || $handoff !== ( $grant['handoff'] ?? '' ) || ( '' !== $purchase && $purchase !== ( $grant['purchase'] ?? '' ) ) ) {
      $pending = $same ? $receipt : array( 'handoff' => $handoff, 'run' => $run_id, 'purchase' => $purchase, 'rail' => 'yes' === get_option( 'atai_woo_marketplace' ) ? 'woocommerce' : 'stripe', 'status' => 'pending', 'at' => time() );
      if ( ! $same ) {
        update_option( self::RECEIPT, $pending, false );
      }
      return $pending;
    }

    $account  = $account ? $account : ( new ATAI_API( ATAI_Utility::get_api_key() ) )->get_account();
    $decision = ATAI_Bulk_Run::resume_from_checkout( $handoff, $run_id, $account );
    $latest   = get_option( self::RECEIPT );
    if ( is_array( $latest ) && $latest['handoff'] === $handoff && ( $latest['purchase'] ?? '' ) === $purchase && 'granted' === $latest['status'] ) {
      return $latest;
    }
    $receipt = $decision + array( 'handoff' => $handoff, 'run' => $run_id, 'purchase' => $purchase, 'rail' => $grant['rail'] ?? '', 'kind' => $grant['kind'] ?? '', 'credits_added' => (int) ( $grant['credits_added'] ?? 0 ), 'status' => 'granted', 'at' => time() );
    update_option( self::RECEIPT, $receipt, false );
    if ( ( get_option( self::HANDOFF )['handoff'] ?? null ) === $handoff ) {
      delete_option( self::HANDOFF );
    }

    return $receipt;
  }

  /**
   * A grant held for someone who couldn't resume it gets a fresh decision on the next return, such as the run owner's.
   */
  private static function reconsider( $receipt, $account ) {
    $account  = $account ? $account : ( new ATAI_API( ATAI_Utility::get_api_key() ) )->get_account();
    $decision = ATAI_Bulk_Run::resume_from_checkout( $receipt['handoff'], $receipt['run'], $account );
    if ( 'held' === $decision['outcome'] ) {
      return $receipt;
    }
    $receipt = $decision + array_diff_key( $receipt, array( 'shown' => true ) );
    update_option( self::RECEIPT, $receipt, false );

    return $receipt;
  }

  private static function site_handoff() {
    $site = get_option( self::HANDOFF );
    if ( is_array( $site ) && time() - $site['at'] < self::REUSE ) {
      return $site['handoff'];
    }
    $site = array( 'handoff' => bin2hex( random_bytes( 16 ) ), 'at' => time() );
    update_option( self::HANDOFF, $site, false );

    return $site['handoff'];
  }
}
