<?php
/**
 * The site's one bulk run: a run option and cursor over the frozen membership, a post-meta claim
 * before every paid call, the WP-Cron batch chain with its guard, and the Bulk page's controls.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */
class ATAI_Bulk_Run {
  const OPTION        = 'atai_bulk_run';
  const LOCK          = 'atai_bulk_run_lock';
  const PROTECTED     = 'atai_bulk_run_protected';
  const SALT          = 'atai_asset_salt';
  const RESULT        = '_atai_bulk_result';
  const BATCH_HOOK    = 'atai_bulk_run_batch';
  const GUARD_HOOK    = 'atai_bulk_run_guard';
  const LOCK_TTL      = 300;
  const BATCH_SIZE    = 10;
  const PROTECT_CHUNK = 1000;
  const BATCH_SECONDS = 30;
  const CALL_MARGIN   = 3;
  const CALL_FLOOR    = 10;
  const READ_FLOOR    = 5;
  const STALL_AFTER   = 600;
  const BLOCKED_LIMIT = 5;
  const SKIP_REASONS  = array( 'alt_changed', 'no_permission', 'deleted' );

  private static $host_limit = 0;
  private static $began      = 0.0;
  const WAIT_FIRST    = 60;
  const WAIT_MOST     = 900;

  const STATUS_RUNNING   = 'running';
  const STATUS_PAUSED    = 'paused';
  const STATUS_CANCELLED = 'cancelled';
  const STATUS_DONE      = 'done';

  const PAUSE_INSUFFICIENT_CREDITS = 'insufficient_credits';
  const PAUSE_KEY_LIMIT            = 'key_limit';
  const PAUSE_FIREWALL             = 'firewall';
  const PAUSE_USER                 = 'user';
  const PAUSE_DEACTIVATED          = 'deactivated';
  const PAUSE_DISCONNECTED         = 'disconnected';
  const PAUSE_STORAGE              = 'storage';

  public function handle_start() {
    check_admin_referer( 'atai_start_run' );
    if ( ! ATAI_Utility::can_manage() ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    $account = self::fresh_account();
    if ( ! is_array( $account ) ) {
      set_transient( 'atai_run_error_' . get_current_user_id(), __( "We couldn't check your credits, so nothing was started. Try again in a moment.", 'alttext-ai' ), MINUTE_IN_SECONDS );
      wp_safe_redirect( admin_url( 'admin.php?page=atai-bulk-generate' ) );
      exit;
    }
    $credits = empty( $account['has_summary'] ) ? null : (int) $account['available'];
    $request = wp_unslash( $_POST );
    if ( in_array( $request['intent'] ?? '', array( 'rest', 'unguarded' ), true ) ) {
      $request = self::follow_up( $request, $credits );
    } elseif ( 'retry' === ( $request['intent'] ?? '' ) && ( isset( $request['run'] ) || 'refused' === ( $request['source'] ?? '' ) ) ) {
      $request['ids'] = ( isset( $request['run'] ) ? ATAI_Bulk_Results::retry_ids( $request ) : ATAI_Settings::refused_ids() ) ?: array( 0 );
    }
    $started = empty( $request['upload'] ) ? true : self::send_files();
    $started = is_wp_error( $started ) ? $started : self::start( ATAI_Selection_Plan::from_request( $request, $credits ), $request );
    if ( is_wp_error( $started ) ) {
      set_transient( 'atai_run_error_' . get_current_user_id(), $started->get_error_message(), MINUTE_IN_SECONDS );
    }
    wp_safe_redirect( admin_url( 'admin.php?page=atai-bulk-generate' ) );
    exit;
  }

  public static function start( $plan, $request = array() ) {
    self::lift_time_limit();
    $lock = self::lock();
    if ( ! $lock ) {
      return new WP_Error( 'atai_run_active', __( 'A bulk run is already in progress.', 'alttext-ai' ) );
    }

    wp_cache_delete( self::OPTION, 'options' );
    $id = $plan->approve();
    if ( ! is_wp_error( $id ) ) {
      $approved             = get_option( ATAI_Selection_Plan::PLAN_OPTION );
      $approved['keywords'] = array( self::keywords( $request['keywords'] ?? '' ), self::keywords( $request['negative_keywords'] ?? '' ) );
      $counts               = array_fill_keys( array( 'done', 'skipped', 'failed', 'unconfirmed' ), 0 );
      $protected            = $plan->protected_states() + $plan->refused();
      $run                  = array( 'id' => $id, 'owner' => get_current_user_id(), 'status' => self::STATUS_RUNNING, 'pause_reason' => null, 'mode' => self::background() ? 'cron' : 'browser', 'approved' => (int) $approved['approved'], 'position' => 0, 'counts' => $counts, 'started_at' => time(), 'paused_at' => null, 'last_progress_at' => time(), 'handoff' => null, 'blocked_in_a_row' => 0, 'recent' => array(), 'coverage_start' => ATAI_Coverage::live(), 'protected' => array( count( $protected ), 0 ) );
      $lists                = array();
      foreach ( $protected as $member => $state ) {
        $lists[ $state ][] = $member;
      }
      update_option( self::PROTECTED, array_map( array( 'ATAI_Selection_Plan', 'encode_members' ), $lists ), false );
      if ( ! update_option( ATAI_Selection_Plan::PLAN_OPTION, $approved, false ) || ! update_option( self::OPTION, $run, false ) ) {
        $id = new WP_Error( 'atai_run_unsaved', __( "We couldn't save the run, so nothing was generated. Try again.", 'alttext-ai' ) );
      } else {
        self::kick( $run );
      }
    }
    self::unlock( $lock );

    return $id;
  }

  public static function batch() {
    self::lift_time_limit();
    $lock = self::lock();
    if ( ! $lock ) {
      return 'locked';
    }

    wp_clear_scheduled_hook( self::GUARD_HOOK );
    $run = self::read();
    if ( is_array( $run ) && self::STATUS_RUNNING === $run['status'] && ! self::wait( $run ) && wp_schedule_single_event( time() + self::LOCK_TTL + MINUTE_IN_SECONDS, self::GUARD_HOOK ) ) {
      $run = self::work( self::record_protected( $run ) );
    }
    wp_clear_scheduled_hook( self::GUARD_HOOK );
    self::unlock( $lock );
    $run = is_array( $run ) || is_wp_error( $run ) ? $run : self::read();
    if ( is_array( $run ) ) {
      self::kick( $run, self::wait( $run ) );
    }

    return $run;
  }

  private static function wait( $run ) {
    return max( 0, (int) ( $run['retry_at'] ?? 0 ) - time() );
  }

  public static function guard() {
    if ( 'locked' === self::batch() ) {
      wp_schedule_single_event( time() + self::LOCK_TTL + MINUTE_IN_SECONDS, self::GUARD_HOOK );
    }
  }

  /**
   * deactivation requires a fresh owner action to resume
   */
  public static function pause_for_deactivation() {
    self::transition( null, array( self::STATUS_RUNNING, self::STATUS_PAUSED ), self::paused( self::PAUSE_DEACTIVATED ) );
  }

  public function ajax_run() {
    ATAI_Settings::check_ajax_permission( 'atai_run' );

    $do  = sanitize_key( wp_unslash( $_POST['do'] ?? 'status' ) );
    $run = self::read();
    if ( ! is_array( $run ) ) {
      wp_send_json_error( is_wp_error( $run ) ? $run->get_error_message() : __( 'There is no bulk run in progress.', 'alttext-ai' ) );
    }
    $posted = sanitize_key( wp_unslash( $_POST['run'] ?? '' ) );
    if ( 'status' !== $do && '' !== $posted && $posted !== $run['id'] ) {
      wp_send_json_error( self::changed()->get_error_message() );
    }
    if ( in_array( $do, array( 'resume', 'upload', 'batch' ), true ) && (int) $run['owner'] !== get_current_user_id() ) {
      wp_send_json_error( sprintf( __( 'Only %s, who started this run, can resume it.', 'alttext-ai' ), self::owner_name( $run ) ) );
    }

    $account = null;
    if ( 'cancel' === $do ) {
      $run = self::transition( $run['id'], array( self::STATUS_RUNNING, self::STATUS_PAUSED ), array( 'status' => self::STATUS_CANCELLED, 'pause_reason' => null, 'ended_at' => time() ) );
    } elseif ( 'pause' === $do ) {
      $run = self::transition( $run['id'], array( self::STATUS_RUNNING, self::STATUS_PAUSED ), self::paused( self::PAUSE_USER ) );
    } elseif ( 'resume' === $do || 'upload' === $do ) {
      $account = self::fresh_account();
      $id      = $run['id'];
      $run     = 'upload' === $do ? self::requeue_blocked( $run ) : $run;
      $run     = is_array( $run ) ? self::resume( $account, $id ) : $run;
    } elseif ( 'batch' === $do ) {
      $run = self::batch();
      $run = is_array( $run ) ? $run : self::read();
    } elseif ( ! empty( $_POST['fresh'] ) ) {
      $account = self::fresh_account();
    }

    if ( ! is_array( $run ) ) {
      wp_send_json_error( is_wp_error( $run ) ? $run->get_error_message() : __( "We couldn't save that change. Try again.", 'alttext-ai' ) );
    }
    wp_send_json_success( array_merge( array_intersect_key( $run, array_flip( array( 'status', 'pause_reason', 'approved', 'position', 'counts' ) ) ), array( 'wait' => self::wait( $run ), 'html' => self::render( $run, $account ) ) ) );
  }

  /**
   * The run as stored, read past every cache; an unreadable run is an error, never "no run".
   *
   * @return array|null|WP_Error
   */
  public static function read() {
    $raw = self::raw();

    return null === $raw || is_wp_error( $raw ) ? $raw : maybe_unserialize( $raw );
  }

  public static function active( $run ) {
    return is_array( $run ) && in_array( $run['status'] ?? '', array( self::STATUS_RUNNING, self::STATUS_PAUSED ), true );
  }

  public static function asset_id( $attachment_id ) {
    $salt = self::stored( self::SALT );
    if ( ! $salt ) {
      self::insert( self::SALT, bin2hex( random_bytes( 32 ) ) );
      $salt = self::stored( self::SALT );
    }

    return 'wp-' . substr( hash_hmac( 'sha256', (string) $attachment_id, $salt ), 0, 32 );
  }

  public static function render( $run, $account = null, $restart = null ) {
    if ( ! $account && in_array( $run['pause_reason'], array( self::PAUSE_INSUFFICIENT_CREDITS, self::PAUSE_KEY_LIMIT ), true ) ) {
      $account = get_transient( ATAI_Settings::account_cache_key( ATAI_Utility::get_api_key() ) );
    }

    return ATAI_Settings::render_partial( 'bulk-run.php', compact( 'run', 'account', 'restart' ) );
  }

  public static function owner_name( $run ) {
    $owner = get_userdata( (int) $run['owner'] );

    return $owner ? $owner->display_name : __( 'another user', 'alttext-ai' );
  }

  /**
   * "Run the rest" and "Run these again without the edit guard" as a Media Library style selection; anything not
   * starting at once goes to the plan screen first.
   */
  private static function follow_up( $request, $credits ) {
    $run  = self::read();
    $rest = 'rest' === $request['intent'];
    $ids  = array();
    if ( ! is_array( $run ) || ( $request['run'] ?? '' ) !== $run['id'] ) {
      set_transient( 'atai_run_error_' . get_current_user_id(), self::changed()->get_error_message(), MINUTE_IN_SECONDS );
      wp_safe_redirect( admin_url( 'admin.php?page=atai-bulk-generate' ) );
      exit;
    }
    if ( $rest && is_array( $run ) && self::STATUS_CANCELLED === $run['status'] ) {
      $ids = array_slice( ATAI_Selection_Plan::members(), $run['position'], $run['approved'] - $run['position'] );
    } elseif ( ! $rest && is_array( $run ) ) {
      $ids = array_keys( ATAI_Bulk_Results::results( $run, 'legacy_unknown', PHP_INT_MAX ) );
    }
    $batch = wp_generate_password( 12, false );
    set_transient( 'alttext_bulk_select_generate_' . $batch, $ids, DAY_IN_SECONDS );
    $next  = array( 'atai_batch_id' => $batch ) + ( $rest ? array() : array( 'atai_edit_guard' => '0' ) );
    $quote = ATAI_Selection_Plan::from_request( $next, $credits )->summary();
    if ( ! $rest || $quote['affordable'] < $quote['count'] ) {
      wp_safe_redirect( add_query_arg( $next, admin_url( 'admin.php?page=atai-bulk-generate' ) ) );
      exit;
    }
    list( $keywords, $negative ) = get_option( ATAI_Selection_Plan::PLAN_OPTION )['keywords'] ?? array( array(), array() );

    return $next + array( 'keywords' => implode( ',', $keywords ), 'negative_keywords' => implode( ',', $negative ) );
  }

  private static function record_protected( $run ) {
    global $wpdb;
    list( $total, $done ) = $run['protected'] ?? array( 0, 0 );
    if ( $done >= $total ) {
      return $run;
    }
    $states = array();
    foreach ( (array) get_option( self::PROTECTED ) as $state => $blob ) {
      $states += array_fill_keys( ATAI_Selection_Plan::decode_members( $blob ), $state );
    }
    $rows = array();
    foreach ( array_slice( $states, $done, self::PROTECT_CHUNK, true ) as $id => $state ) {
      $rows[ $id ] = $wpdb->prepare( '(%d, %s, %s)', $id, self::RESULT, serialize( array( 'run' => $run['id'], 'status' => 'skipped', 'reason' => $state, 'at' => time() ) ) );
    }
    $ids  = implode( ',', array_keys( $rows ) ?: array( 0 ) );
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ({$ids})", self::RESULT ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
    if ( $rows && ! $wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ',', $rows ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
      return $run;
    }
    array_map( 'wp_cache_delete', array_keys( $rows ), array_fill( 0, count( $rows ), 'post_meta' ) );

    return self::transition( $run['id'], null, array( 'protected' => array( $total, $done + count( $rows ) ), 'last_progress_at' => time() ) );
  }

  public static function credits_to_finish( $run ) {
    global $wpdb;
    $waiting = array_slice( ATAI_Selection_Plan::members(), $run['position'] );
    $credits = 0;
    foreach ( array_chunk( $waiting, 5000 ) as $chunk ) {
      foreach ( $wpdb->get_results( "SELECT post_mime_type AS mime, COUNT(*) AS n FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_map( 'intval', $chunk ) ) . ') GROUP BY post_mime_type' ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
        $credits += (int) $row->n * ( ATAI_Selection_Plan::cost( $row->mime ) ?? 1 );
      }
    }

    return $credits;
  }

  public static function next_id( $run ) {
    return ATAI_Selection_Plan::members()[ $run['position'] ] ?? null;
  }

  private static function fresh_account() {
    return ( new ATAI_API( ATAI_Utility::get_api_key() ) )->get_account();
  }

  private static function keywords( $text ) {
    return array_slice( array_values( array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', (string) $text ) ) ) ) ), 0, 6 );
  }

  private static function background() {
    if ( ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON ) {
      return true;
    }
    $due = wp_get_ready_cron_jobs();

    return ! $due || min( array_keys( $due ) ) > time() - self::STALL_AFTER;
  }

  private static function work( $run ) {
    $plan  = get_option( ATAI_Selection_Plan::PLAN_OPTION );
    $base  = $run['position'];
    $slice = array_slice( ATAI_Selection_Plan::members(), $base, self::BATCH_SIZE );
    if ( ! $slice && $base < $run['approved'] ) {
      return new WP_Error( 'atai_run_unreadable', __( "We couldn't read this run's image list.", 'alttext-ai' ) );
    }
    self::$began = microtime( true );
    add_filter( 'http_request_args', array( __CLASS__, 'cap_timeout' ) );
    while ( is_array( $run ) && self::STATUS_RUNNING === $run['status'] && isset( $slice[ $run['position'] - $base ] ) ) {
      // a pause or cancel saved since the last checkpoint stops the run before the next paid call
      $live = self::read();
      if ( ! is_array( $live ) || $live['id'] !== $run['id'] || self::STATUS_RUNNING !== $live['status'] || $live['position'] !== $run['position'] ) {
        $run = $live;
        break;
      }
      $id      = (int) $slice[ $run['position'] - $base ];
      $outcome = self::process( $id, $run, $plan );
      if ( ! $outcome ) {
        break;
      }
      $run = self::checkpoint( $run, $id, $outcome );
      if ( isset( $outcome['wait'] ) || ( is_array( $run ) && self::wait( $run ) ) ) {
        break;
      }
    }
    remove_filter( 'http_request_args', array( __CLASS__, 'cap_timeout' ) );
    if ( is_array( $run ) && self::STATUS_RUNNING === $run['status'] && $run['position'] >= $run['approved'] && ( $run['protected'][1] ?? 0 ) >= ( $run['protected'][0] ?? 0 ) ) {
      $run = self::transition( null, array( self::STATUS_RUNNING ), array( 'status' => self::STATUS_DONE, 'ended_at' => time() ) );
      delete_transient( 'atai_coverage_live' );
    }

    return $run;
  }

  /**
   * One image: a known result replays, a dead claim is recovered or held, anything else is checked, claimed, then paid for.
   *
   * @return array|false Status and reason to count, pause alone, or false to stop the batch here.
   */
  private static function process( $id, $run, $plan ) {
    wp_cache_delete( $id, 'post_meta' );
    $prior = get_post_meta( $id, self::RESULT, true );
    if ( is_array( $prior ) && ( $prior['run'] ?? '' ) === $run['id'] ) {
      return 'unconfirmed' === $prior['status'] && '' === (string) ( $prior['alt'] ?? '' ) ? self::recover( $id, $prior, $run, $plan ) : self::replay( $id, $prior, $run, $plan );
    }

    $attachment = new ATAI_Attachment();
    $skip       = self::blocked( $id, $run, $plan ) ?: $attachment->ineligible_reason( $id, 'check', true );
    if ( $skip ) {
      return self::finish( $id, $run, 'skipped', $skip );
    }

    if ( self::seconds_left() < self::CALL_FLOOR ) {
      return false;
    }
    $claim = array( 'run' => $run['id'], 'status' => 'unconfirmed', 'reason' => 'unconfirmed', 'at' => time() );
    if ( ! self::put( $id, $claim ) ) {
      return false;
    }

    list( $keywords, $negative ) = $plan['keywords'] ?? array( array(), array() );
    $options                     = array_filter( array( 'keywords' => $keywords, 'negative_keywords' => $negative ) ) + array( 'overwrite' => ! empty( $plan['overwrite'] ), 'asset_id' => self::asset_id( $id ) );
    $attachment->single_attempt  = true;
    $text                        = $attachment->generate_alt( $id, null, $options, self::gate( $run, $plan ) );

    return self::outcome( $id, $run, $plan, $prior, $claim, $attachment->last_response, $text );
  }

  private static function outcome( $id, $run, $plan, $prior, $claim, $response, $text ) {
    if ( null === $response && ! ATAI_Utility::get_api_key() ) {
      self::release( $id, $prior );
      return array( 'pause' => self::PAUSE_DISCONNECTED );
    }
    if ( null === $response ) {
      return self::finish( $id, $run, 'failed', null );
    }
    if ( null === $response['code'] ) {
      return self::finish( $id, $run, 'skipped', 'not_found' );
    }

    $code  = (int) $response['code'];
    $error = $response['error_code'];
    $body  = is_array( $response['body'] ) ? $response['body'] : array();
    if ( 0 === $code || $code >= 500 ) {
      return self::recover( $id, $claim, $run, $plan );
    }
    if ( 401 === $code || ( 403 === $code && in_array( $error, array( 'invalid_api_key', 'api_key_revoked' ), true ) ) ) {
      self::release( $id, $prior );
      return array( 'pause' => self::PAUSE_DISCONNECTED );
    }
    if ( 'insufficient_credits' === $error || 429 === $code ) {
      self::release( $id, $prior );
      return 429 === $code ? array( 'wait' => true ) : array( 'pause' => 'key' === ( $body['credit_scope'] ?? null ) ? self::PAUSE_KEY_LIMIT : self::PAUSE_INSUFFICIENT_CREDITS );
    }
    if ( $code >= 200 && $code < 300 ) {
      return is_string( $text ) ? self::verdict( $id, $run, $text ) : self::recover( $id, $claim, $run, $plan );
    }

    $message = (string) wp_json_encode( $body['errors'] ?? '' );
    $reason  = null;
    if ( 'access_denied' === $error ) {
      $reason = 'firewall';
    } elseif ( 'download_failed' === $error ) {
      $reason = preg_match( '/HTTP 4(04|10)\b/', $message ) ? 'not_found' : ( preg_match( '/HTTP 4\d\d\b/', $message ) ? 'firewall' : 'timeout' );
    } elseif ( 'invalid_image' === $error || preg_match( '/_conversion_failed$/', (string) $error ) ) {
      $reason = 'unsupported_type';
    }

    return self::finish( $id, $run, in_array( $reason, array( 'not_found', 'unsupported_type' ), true ) ? 'skipped' : 'failed', $reason );
  }

  /**
   * Time this request has before a host's wall-clock limit, which set_time_limit() can neither lift nor see.
   */
  private static function lift_time_limit() {
    $limit = (int) ini_get( 'max_execution_time' );
    if ( $limit > 0 ) {
      self::$host_limit = $limit;
    }
    if ( function_exists( 'set_time_limit' ) ) {
      set_time_limit( 0 );
    }
  }

  private static function seconds_left() {
    $ceiling = self::BATCH_SECONDS;
    $limit   = self::$host_limit ?: (int) ini_get( 'max_execution_time' );
    if ( $limit > 0 ) {
      $ceiling = min( $ceiling, $limit );
    }

    $start = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );
    // a cli process has no request deadline and may have run other cron events first; unit tests stand in for web requests
    if ( 'cli' === PHP_SAPI && ! ( defined( 'ATAI_TESTING' ) && ATAI_TESTING ) ) {
      $start = max( $start, self::$began );
    }

    return $start + $ceiling - self::CALL_MARGIN - microtime( true );
  }

  public static function cap_timeout( $args ) {
    $args['timeout'] = max( 1, min( (float) ( $args['timeout'] ?? self::BATCH_SECONDS ), floor( self::seconds_left() ) ) );

    return $args;
  }

  private static function release( $id, $prior ) {
    '' === $prior ? delete_post_meta( $id, self::RESULT ) : update_post_meta( $id, self::RESULT, $prior );
  }

  /**
   * A lost response is looked up by asset ID; only an image created since the claim counts as this request's result.
   */
  private static function recover( $id, $claim, $run, $plan ) {
    if ( self::seconds_left() < self::READ_FLOOR ) {
      return false;
    }
    $read = atai_api_request( 'GET', '/images/' . self::asset_id( $id ) );
    $body = is_array( $read['body'] ) ? $read['body'] : array();
    if ( 200 === $read['code'] && '' !== (string) ( $body['alt_text'] ?? '' ) && (int) ( $body['created_at'] ?? 0 ) >= (int) $claim['at'] ) {
      return self::verdict( $id, $run, ( new ATAI_Attachment() )->apply_generated( $id, $body, self::gate( $run, $plan ) ) );
    }

    return array( 'status' => 'unconfirmed', 'reason' => 'unconfirmed' );
  }

  private static function replay( $id, $prior, $run, $plan ) {
    if ( ! in_array( $prior['status'], array( 'done', 'unconfirmed' ), true ) || '' === (string) ( $prior['alt'] ?? '' ) ) {
      return array( 'status' => $prior['status'], 'reason' => $prior['reason'] );
    }

    return self::verdict( $id, $run, ( new ATAI_Attachment() )->apply_generated( $id, array( 'alt_text' => $prior['alt'], 'asset_id' => self::asset_id( $id ), 'formatting' => $prior['formatting'] ?? array() ), self::gate( $run, $plan ) ) );
  }

  private static function verdict( $id, $run, $text ) {
    if ( 'write_unavailable' === $text ) {
      return array( 'pause' => self::PAUSE_STORAGE );
    }
    if ( 'write_failed' === $text ) {
      return array( 'wait' => true );
    }
    $kept = get_post_meta( $id, self::RESULT, true );
    if ( in_array( $text, self::SKIP_REASONS, true ) ) {
      return self::finish( $id, $run, 'skipped', $text, $kept['alt'] ?? null, $kept['formatting'] ?? array() );
    }

    return 'unconfirmed' === $text ? array( 'status' => 'unconfirmed', 'reason' => 'unconfirmed' ) : self::finish( $id, $run, 'done', null, $kept['alt'] ?? null, $kept['formatting'] ?? array() );
  }

  /**
   * Keeps a paid result before anything is written, then lets the write through only if live state still permits it.
   */
  private static function gate( $run, $plan ) {
    return function ( $id, $alt_text, $response ) use ( $run, $plan ) {
      $prior = get_post_meta( $id, self::RESULT, true );
      if ( ! self::put( $id, array( 'run' => $run['id'], 'status' => 'unconfirmed', 'reason' => 'write_failed', 'at' => time(), 'alt' => (string) $response['alt_text'], 'formatting' => $response['formatting'] ?? array() ) ) ) {
        return 'unconfirmed';
      }
      $blocked = self::blocked( $id, $run, $plan );
      $same    = get_post_meta( $id, '_wp_attachment_image_alt', true ) === $alt_text;
      $written = $same && is_array( $prior ) && ( $prior['run'] ?? null ) === $run['id'] && ( $prior['alt'] ?? null ) === (string) $response['alt_text'] && 'plugin' === ATAI_Selection_Plan::state( $id );
      if ( $blocked && ! ( 'alt_changed' === $blocked && $written ) ) {
        return $blocked;
      }

      return $written ? 'written' : true;
    };
  }

  /**
   * Live checks that only remove work: deletion, the owner's permission and provenance against the approved plan.
   */
  private static function blocked( $id, $run, $plan ) {
    clean_post_cache( $id );
    wp_cache_delete( $id, 'post_meta' );
    wp_cache_delete( (int) $run['owner'], 'user_meta' );
    $post = get_post( $id );
    if ( ! $post || 'attachment' !== $post->post_type ) {
      return 'deleted';
    }
    if ( ! user_can( (int) $run['owner'], 'edit_post', $id ) ) {
      return 'no_permission';
    }
    $allowed = ATAI_Selection_Plan::allowed_states( ! empty( $plan['overwrite'] ), ! empty( $plan['edit_guard'] ) );

    return in_array( ATAI_Selection_Plan::state( $id ), $allowed, true ) ? null : 'alt_changed';
  }

  private static function finish( $id, $run, $status, $reason, $alt = null, $formatting = array() ) {
    $result = array( 'run' => $run['id'], 'status' => $status, 'reason' => $reason, 'at' => time() ) + ( null === $alt ? array() : array( 'alt' => $alt ) ) + ( $formatting ? array( 'formatting' => $formatting ) : array() );

    return self::put( $id, $result ) ? array( 'status' => $status, 'reason' => $reason ) : false;
  }

  /**
   * Write result meta and confirm it reads back; a failed write must stop work before money is spent.
   */
  private static function put( $id, $value ) {
    update_post_meta( $id, self::RESULT, wp_slash( $value ) );
    wp_cache_delete( $id, 'post_meta' );

    return get_post_meta( $id, self::RESULT, true ) === $value;
  }

  private static function checkpoint( $run, $id, $outcome ) {
    return self::mutate(
      function ( $live ) use ( $run, $id, $outcome ) {
        if ( $live['id'] !== $run['id'] ) {
          return null;
        }
        if ( isset( $outcome['status'] ) && $live['position'] === $run['position'] ) {
          ++$live['position'];
          ++$live['counts'][ $outcome['status'] ];
          $live['blocked_in_a_row']     = 'firewall' === $outcome['reason'] ? $live['blocked_in_a_row'] + 1 : 0;
          $live['unconfirmed_in_a_row'] = 'unconfirmed' === $outcome['reason'] ? ( $live['unconfirmed_in_a_row'] ?? 0 ) + 1 : 0;
          $live['recent']               = array_slice( array_merge( array( $id ), (array) ( $live['recent'] ?? array() ) ), 0, 5 );
          $live['last_progress_at']     = time();
          $outage                       = $live['unconfirmed_in_a_row'] >= self::BLOCKED_LIMIT;
          $live                         = array_merge( $live, $outage ? self::back_off( $live ) : array( 'backoff' => 0, 'retry_at' => null ) );
        } elseif ( isset( $outcome['wait'] ) && $live['position'] === $run['position'] ) {
          $live = array_merge( $live, self::back_off( $live ) );
        }
        $pause = $outcome['pause'] ?? ( $live['blocked_in_a_row'] >= self::BLOCKED_LIMIT ? self::PAUSE_FIREWALL : null );

        return $pause && self::STATUS_RUNNING === $live['status'] ? array_merge( $live, self::paused( $pause ) ) : $live;
      }
    );
  }

  private static function back_off( $live ) {
    $backoff = min( self::WAIT_MOST, max( self::WAIT_FIRST, 2 * ( $live['backoff'] ?? 0 ) ) );

    return array( 'backoff' => $backoff, 'retry_at' => time() + $backoff );
  }

  private static function resume( $account, $run_id ) {
    if ( ! is_array( $account ) ) {
      return new WP_Error( 'atai_account_unavailable', __( "We couldn't check your credits. Try again in a moment.", 'alttext-ai' ) );
    }

    $run = self::read();
    if ( ! is_array( $run ) || $run['id'] !== $run_id ) {
      return is_wp_error( $run ) ? $run : self::changed();
    }
    $next  = self::next_id( $run );
    $prior = array();
    if ( null !== $next ) {
      wp_cache_delete( $next, 'post_meta' );
      $prior = get_post_meta( $next, self::RESULT, true );
    }
    list( $cost, $key_left ) = self::headroom( $next, $account, $account['key_usage_limit'] ?? null );
    if ( is_array( $prior ) && ( $prior['run'] ?? '' ) === $run['id'] && in_array( $prior['status'] ?? '', array( 'done', 'unconfirmed' ), true ) && '' !== (string) ( $prior['alt'] ?? '' ) ) {
      $cost = 0;
    }
    $reason                  = null;
    if ( (int) $account['available'] < $cost ) {
      $reason = $key_left < $cost && (int) $account['account_usage_limit'] - (int) $account['account_usage'] >= $cost ? self::PAUSE_KEY_LIMIT : self::PAUSE_INSUFFICIENT_CREDITS;
    }
    $run = self::transition(
      $run_id,
      array( self::STATUS_RUNNING, self::STATUS_PAUSED ),
      function ( $live ) use ( $reason ) {
        if ( ! $reason ) {
          return self::running();
        }
        // a failed resume must not restart the 24 hours its checkout handoff is honored for
        $same = self::STATUS_PAUSED === $live['status'] && $reason === $live['pause_reason'];
        return array( 'paused_at' => $same ? $live['paused_at'] : time() ) + self::paused( $reason, self::STATUS_PAUSED === $live['status'] ? $live['handoff'] : null );
      }
    );
    if ( is_array( $run ) && $run['id'] !== $run_id ) {
      return self::changed();
    }

    return is_array( $run ) ? self::kick( $run ) : $run;
  }

  /**
   * The next image's cost and the credits left on the site's key, unlimited when the key has no limit.
   */
  private static function headroom( $next, $account, $key_limit ) {
    $cost = null === $next ? 0 : ATAI_Selection_Plan::cost( get_post_mime_type( (int) $next ) ) ?? 1;

    return array( $cost, null === $key_limit ? PHP_INT_MAX : $key_limit - $account['key_usage'] );
  }

  /**
   * The checkout handoff for a run paused for credits, minted once per pause; null for any other run.
   */
  public static function handoff() {
    $run = self::mutate(
      function ( $live ) {
        return self::awaiting_credits( $live ) && ! $live['handoff'] ? array_merge( $live, array( 'handoff' => bin2hex( random_bytes( 16 ) ) ) ) : null;
      }
    );

    return self::awaiting_credits( $run ) ? $run : null;
  }

  /**
   * The resume decision for a granted checkout: resumed with where it picked up and how many it can write, or why not.
   */
  public static function resume_from_checkout( $handoff, $run_id, $account ) {
    $run = self::read();
    if ( ! self::active( $run ) ) {
      return array( 'outcome' => 'none' );
    }
    if ( ! is_array( $account ) ) {
      return array( 'outcome' => 'held' );
    }

    $next                    = self::next_id( $run );
    list( $cost, $key_left ) = self::headroom( $next, $account, $account['key_usage_limit'] );
    $matches                 = $run['id'] === $run_id && self::awaiting_credits( $run ) && $handoff === $run['handoff'];
    $cause                   = 'held';
    if ( $key_left < $cost ) {
      $cause = 'key_limit';
    } elseif ( $matches && (int) $account['available'] < $cost ) {
      $cause = 'credits_used';
    } elseif ( $matches && time() - (int) $run['paused_at'] >= DAY_IN_SECONDS ) {
      $cause = 'expired';
    } elseif ( $matches && (int) $run['owner'] === get_current_user_id() ) {
      $resumed = self::mutate(
        function ( $live ) use ( $run ) {
          return $live['id'] === $run['id'] && self::awaiting_credits( $live ) && $live['handoff'] === $run['handoff'] ? array_merge( $live, self::running() ) : null;
        }
      );
      if ( is_array( $resumed ) && self::STATUS_RUNNING === self::kick( $resumed )['status'] ) {
        return array( 'outcome' => 'resumed', 'from' => $next, 'covers' => self::affordable( $run, (int) $account['available'] ), 'waiting' => $run['approved'] - $run['position'] );
      }
    }

    return array( 'outcome' => $cause );
  }

  private static function affordable( $run, $credits ) {
    global $wpdb;
    $count = 0;
    foreach ( array_chunk( array_slice( ATAI_Selection_Plan::members(), $run['position'] ), 1000 ) as $chunk ) {
      $mimes = $wpdb->get_results( "SELECT ID, post_mime_type FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_map( 'intval', $chunk ) ) . ')', OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
      foreach ( $chunk as $id ) {
        $credits -= ATAI_Selection_Plan::cost( $mimes[ $id ]->post_mime_type ?? '' ) ?? 1;
        if ( $credits < 0 ) {
          return $count;
        }
        ++$count;
      }
    }

    return $count;
  }

  private static function kick( $run, $delay = 0 ) {
    if ( self::STATUS_RUNNING === $run['status'] && 'cron' === $run['mode'] ) {
      wp_schedule_single_event( time() + $delay, self::BATCH_HOOK );
    }

    return $run;
  }

  private static function send_files() {
    update_option( 'atai_public', 'no' );

    return 'no' === ATAI_Utility::get_setting( 'atai_public' ) ? true : new WP_Error( 'atai_public_locked', __( "We couldn't switch this site to uploading images. Check the setting in AltText.ai Settings.", 'alttext-ai' ) );
  }

  private static function running() {
    return array( 'status' => self::STATUS_RUNNING, 'pause_reason' => null, 'paused_at' => null, 'blocked_in_a_row' => 0, 'last_progress_at' => time() );
  }

  private static function paused( $reason, $handoff = null ) {
    return array( 'status' => self::STATUS_PAUSED, 'pause_reason' => $reason, 'paused_at' => time(), 'handoff' => $handoff );
  }

  private static function awaiting_credits( $run ) {
    return is_array( $run ) && self::STATUS_PAUSED === $run['status'] && self::PAUSE_INSUFFICIENT_CREDITS === $run['pause_reason'];
  }

  private static function requeue_blocked( $run ) {
    if ( self::PAUSE_FIREWALL !== $run['pause_reason'] ) {
      return $run;
    }
    $live = self::read();
    if ( ! is_array( $live ) || $live['id'] !== $run['id'] || $live['position'] !== $run['position'] || self::PAUSE_FIREWALL !== $live['pause_reason'] ) {
      return self::changed();
    }
    $sent = self::send_files();
    if ( is_wp_error( $sent ) ) {
      return $sent;
    }

    $count  = (int) $run['blocked_in_a_row'];
    $rewind = self::mutate(
      function ( $live ) use ( $run, $count ) {
        if ( $live['id'] !== $run['id'] || $live['position'] !== $run['position'] || self::PAUSE_FIREWALL !== $live['pause_reason'] ) {
          return null;
        }
        $live['position']         -= $count;
        $live['counts']['failed'] -= $count;
        $live['blocked_in_a_row']  = 0;
        return $live;
      }
    );
    if ( ! is_array( $rewind ) || $rewind['id'] !== $run['id'] || $rewind['position'] !== $run['position'] - $count ) {
      return is_wp_error( $rewind ) ? $rewind : self::changed();
    }
    // the run stays paused until resume, so no batch can claim these before their results are cleared
    foreach ( array_slice( ATAI_Selection_Plan::members(), $rewind['position'], $count ) as $id ) {
      if ( ( get_post_meta( $id, self::RESULT, true )['run'] ?? null ) === $run['id'] ) {
        delete_post_meta( $id, self::RESULT );
      }
    }

    return $rewind;
  }

  private static function changed() {
    return new WP_Error( 'atai_run_changed', __( 'This run changed in another tab or by another admin. Refresh the page to see where it is now.', 'alttext-ai' ) );
  }

  /**
   * Compare-and-swap on the stored run so a checkpoint never overwrites a control, or a control a checkpoint.
   *
   * @param callable $change Gets the live run; returns the new run, or null to leave it.
   * @return array|false|WP_Error|null
   */
  private static function mutate( $change ) {
    for ( $try = 0; $try < 5; $try++ ) {
      $raw = self::raw();
      if ( ! is_string( $raw ) ) {
        return $raw;
      }
      $next = $change( maybe_unserialize( $raw ) );
      if ( null === $next || maybe_serialize( $next ) === $raw ) {
        return maybe_unserialize( $raw );
      }
      if ( self::swap( self::OPTION, $raw, maybe_serialize( $next ) ) ) {
        wp_cache_delete( self::OPTION, 'options' );
        return $next;
      }
    }

    return false;
  }

  /**
   * mutate() limited to run $id while its status is one of $from; null matches any.
   *
   * @param array|Closure $change Fields to merge, or a function of the live run returning them.
   */
  private static function transition( $id, $from, $change ) {
    return self::mutate(
      function ( $live ) use ( $id, $from, $change ) {
        if ( ( null !== $id && $live['id'] !== $id ) || ( null !== $from && ! in_array( $live['status'], $from, true ) ) ) {
          return null;
        }
        return array_merge( $live, $change instanceof Closure ? $change( $live ) : $change );
      }
    );
  }

  private static function raw() {
    global $wpdb;
    $raw = self::stored( self::OPTION );
    if ( $wpdb->last_error || ( null !== $raw && ! is_array( maybe_unserialize( $raw ) ) ) ) {
      return new WP_Error( 'atai_run_unreadable', __( "We couldn't read this site's bulk run. Reload the page to try again; if this keeps happening, contact support.", 'alttext-ai' ) );
    }

    return $raw;
  }

  /**
   * The run lock: an atomic insert carrying its expiry; a stale lock is taken over only after it expires.
   *
   * @return string|false The lock value to release with.
   */
  private static function lock() {
    $value = ( time() + self::LOCK_TTL ) . ':' . wp_generate_password( 12, false );
    if ( self::insert( self::LOCK, $value ) ) {
      return $value;
    }
    $held = self::stored( self::LOCK );
    if ( null !== $held && (int) $held < time() && self::swap( self::LOCK, $held, $value ) ) {
      return $value;
    }

    return false;
  }

  private static function stored( $name ) {
    global $wpdb;

    return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) );
  }

  private static function swap( $name, $from, $to ) {
    global $wpdb;

    return (bool) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $to, $name, $from ) );
  }

  private static function unlock( $value ) {
    global $wpdb;
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK, $value ) );
  }

  // add_option() upserts, so only INSERT IGNORE lets exactly one request win
  private static function insert( $name, $value ) {
    global $wpdb;

    return 1 === (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $name, $value ) );
  }
}
