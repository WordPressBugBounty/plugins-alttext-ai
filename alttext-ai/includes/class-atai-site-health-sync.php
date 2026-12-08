<?php
/**
 * The file that syncs accessibility fixing settings with AltText.ai.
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
 * Hourly sync of the fixing config, the local pause and delivery facts.
 */
if ( ! class_exists( 'ATAI_Site_Health_Sync' ) ) {
class ATAI_Site_Health_Sync {
  const HOOK              = 'atai_site_health_sync';
  const CONFIG_OPTION     = 'atai_repairs_config';
  const PAUSED_OPTION     = 'atai_repairs_paused';
  const CREDENTIAL_OPTION = 'atai_repairs_credential';
  const STATUS_OPTION     = 'atai_repairs_status';
  const NOTICE_OPTION     = 'atai_repairs_cache_notice';
  const LOCK_OPTION       = 'atai_repairs_sync_lock';
  const OPTIONS           = array( self::CONFIG_OPTION, self::PAUSED_OPTION, self::CREDENTIAL_OPTION, self::STATUS_OPTION, self::NOTICE_OPTION, self::LOCK_OPTION );
  const HEADER            = 'X-Site-Health-Credential';
  const PUBLIC_KEY_PATTERN = '/\A[0-9a-f]{16}\z/';
  const CDN_HOSTS         = array( 'ujs.alttext.ai', 'staging-ujs.alttext.ai' );
  const LOCK_TTL          = 120;
  const TIMEOUT           = 10;
  const DELIVERY_PATH     = '/site_health/delivery';
  const WRITES_PATH       = '/site_health/source_writes';
  const WRITES_BUDGET     = 10;

  public function schedule() {
    if ( ! wp_next_scheduled( self::HOOK ) ) {
      wp_schedule_event( time(), 'hourly', self::HOOK );
    }
  }

  public function reset() {
    delete_option( self::CREDENTIAL_OPTION );
    delete_option( self::CONFIG_OPTION );
    delete_option( self::STATUS_OPTION );
  }

  // home_url() changes with the request's scheme and language, so the stored address is the identity
  public static function site_address() {
    return untrailingslashit( (string) get_option( 'home' ) );
  }

  public static function key_digest() {
    $key = ATAI_Utility::get_api_key();
    return is_string( $key ) && '' !== $key ? hash( 'sha256', $key ) : '';
  }

  /**
   * Whether stored fixing data belongs to this address and the API key in effect, which on a subsite can be the network's.
   */
  public static function bound( $stored ) {
    $binding = self::binding();
    return is_array( $stored ) && '' !== $binding['key_digest'] && $binding['site_url'] === ( $stored['site_url'] ?? null ) && $binding['key_digest'] === ( $stored['key_digest'] ?? null );
  }

  private static function binding() {
    return array( 'site_url' => self::site_address(), 'key_digest' => self::key_digest() );
  }

  public static function unverified() {
    return 'site_not_verified' === ( self::status()['refused']['reason'] ?? null );
  }

  public static function verify_step_seen() {
    if ( time() - (int) ( self::status()['verify_seen_at'] ?? 0 ) > DAY_IN_SECONDS ) {
      self::update_status( array( 'verify_seen_at' => time() ) );
    }
  }

  /**
   * After a refusal, ask again daily; an unverified site whose owner saw the verify step in the last week is asked hourly. A new key, address or plugin version ends the wait.
   */
  private static function backing_off() {
    $status  = self::status();
    $refused = $status['refused'] ?? null;
    if ( ! self::bound( $refused ) || ATAI_VERSION !== ( $refused['plugin_version'] ?? null ) ) {
      return false;
    }
    $watched = self::unverified() && time() - (int) ( $status['verify_seen_at'] ?? 0 ) < WEEK_IN_SECONDS;
    return ! $watched && time() - (int) ( $refused['at'] ?? 0 ) < DAY_IN_SECONDS;
  }

  public static function paused() {
    return 'yes' === get_option( self::PAUSED_OPTION );
  }

  public static function status() {
    $status = get_option( self::STATUS_OPTION );
    return is_array( $status ) ? $status : array();
  }

  public static function has_credential() {
    return null !== self::credential();
  }

  public static function run( $force = false ) {
    if ( '' === self::key_digest() ) {
      delete_option( self::CONFIG_OPTION );
      return true;
    }
    if ( true !== $force && ! self::credential() && self::backing_off() ) {
      return true;
    }
    $lock = self::lock();
    if ( ! $lock ) {
      return false;
    }

    try {
      self::sync( true === $force );
    } finally {
      self::unlock( $lock );
    }
    return true;
  }

  public static function set_paused( $paused ) {
    update_option( self::PAUSED_OPTION, $paused ? 'yes' : 'no', true );
    self::update_status( array( 'pause_confirmed' => false ) );
    update_option( self::NOTICE_OPTION, 1, false );
    if ( self::has_credential() ) {
      self::confirm( self::report( 'active' ) );
    }
  }

  public static function stop( $state, $deadline ) {
    $left = $deadline - microtime( true );
    if ( $left <= 0 || ! self::has_credential() ) {
      return;
    }
    self::report( $state, $left );
  }

  /**
   * Report the stop for each site before anything is deleted, since a subsite's credential is bound to a key the main site may hold.
   */
  public static function stop_sites( $state, $sites, $deadline ) {
    foreach ( $sites as $site ) {
      if ( $site ) {
        switch_to_blog( $site );
      }
      wp_clear_scheduled_hook( self::HOOK );
      self::stop( $state, $deadline );
      if ( $site ) {
        restore_current_blog();
      }
    }
  }

  private static function sync( $manual ) {
    if ( ! self::credential() && ! self::issue() ) {
      return;
    }

    $report = self::authorized( function () {
      return self::report( 'active' );
    } );
    if ( null === $report ) {
      return;
    }
    self::confirm( $report );
    self::note_update();

    $show = self::authorized( function () {
      return self::request( 'GET', null );
    } );
    if ( null === $show || 200 !== $show['code'] || ! is_array( $show['body'] ) ) {
      return;
    }
    self::store_config( $show['body'] );

    $pending = $show['body']['pending_source_writes'] ?? 0;
    if ( is_int( $pending ) && $pending > 0 && ! self::paused() ) {
      self::pull_source_writes( $manual );
    }
  }

  /**
   * Saves what fits in the time budget; a write left unreported is listed again and found already saved.
   */
  private static function pull_source_writes( $manual ) {
    $deadline = microtime( true ) + self::WRITES_BUDGET;
    $list     = self::authorized( function () {
      return self::request( 'GET', null, self::TIMEOUT, self::WRITES_PATH );
    } );
    $writes = null !== $list && 200 === $list['code'] ? ( $list['body']['source_writes'] ?? null ) : null;

    foreach ( is_array( $writes ) ? $writes : array() as $write ) {
      if ( microtime( true ) >= $deadline ) {
        return;
      }
      if ( ! is_array( $write ) || ! is_int( $write['id'] ?? null ) ) {
        continue;
      }
      $outcome = ATAI_Source_Writer::write( $write['image_url'] ?? null, $write['alt_text'] ?? null, $manual );
      if ( null === $outcome ) {
        continue;
      }
      $left = $deadline - microtime( true );
      if ( $left <= 0 ) {
        return;
      }
      $answer = self::request( 'PATCH', array( 'source_write' => $outcome ), min( self::TIMEOUT, max( 1, $left ) ), self::WRITES_PATH . '/' . $write['id'] );
      if ( ! in_array( $answer['code'], array( 200, 400, 404, 409 ), true ) ) {
        return;
      }
    }
  }

  private static function note_update() {
    $status = self::status();
    $config = get_option( self::CONFIG_OPTION );
    if ( isset( $status['plugin_version'] ) && ATAI_VERSION !== $status['plugin_version'] && ! empty( $config['enabled'] ) ) {
      update_option( self::NOTICE_OPTION, 1, false );
    }
    self::update_status( array( 'plugin_version' => ATAI_VERSION ) );
  }

  private static function authorized( $call ) {
    $response = $call();
    if ( 401 !== $response['code'] ) {
      return $response;
    }
    return self::issue() ? $call() : null;
  }

  private static function issue() {
    $api_key = ATAI_Utility::get_api_key();
    if ( empty( $api_key ) ) {
      return false;
    }

    $stored   = self::stored_credential();
    $response = atai_api_request(
      'POST',
      '/site_health/installation_credential',
      array( 'site_url' => self::site_address(), 'installation_id' => $stored['installation_id'] ),
      array(),
      self::TIMEOUT
    );
    $body = is_array( $response['body'] ) ? $response['body'] : array();

    if ( in_array( $response['code'], array( 200, 201 ), true ) && is_string( $body['credential'] ?? null ) && '' !== $body['credential'] && is_int( $body['generation'] ?? null ) ) {
      $stored['credential'] = $body['credential'];
      $stored['generation'] = $body['generation'];
      update_option( self::CREDENTIAL_OPTION, $stored, false );
      self::update_status( array( 'refused' => null ) );
      return true;
    }

    if ( $response['code'] >= 400 && $response['code'] < 500 && 429 !== $response['code'] ) {
      unset( $stored['credential'], $stored['generation'] );
      update_option( self::CREDENTIAL_OPTION, $stored, false );
      delete_option( self::CONFIG_OPTION );
      $refused = array( 'at' => time(), 'reason' => $body['reason'] ?? null, 'plugin_version' => ATAI_VERSION );
      self::update_status( array( 'refused' => array_merge( self::binding(), $refused ) ) );
    }
    return false;
  }

  private static function report( $state, $timeout = self::TIMEOUT ) {
    $delivery = array(
      'plugin_version' => ATAI_VERSION,
      'script_version' => ATAI_Repairs::SCRIPT_VERSION,
      'host_paused'    => self::paused(),
      'plugin_state'   => $state,
      'reported_at'    => gmdate( 'Y-m-d\TH:i:s\Z' ),
    );
    $response                = self::request( 'PATCH', array( 'delivery' => $delivery ), $timeout );
    $response['host_paused'] = $delivery['host_paused'];
    return $response;
  }

  private static function confirm( $report ) {
    if ( $report['code'] >= 200 && $report['code'] < 300 && $report['host_paused'] === self::paused() ) {
      self::update_status( array( 'pause_confirmed' => true, 'synced_at' => time() ) );
    }
  }

  private static function request( $method, $body, $timeout = self::TIMEOUT, $path = self::DELIVERY_PATH ) {
    $credential = self::credential();
    if ( null === $credential ) {
      return array( 'code' => 401, 'body' => null );
    }
    return atai_api_request( $method, $path, $body, array( self::HEADER => $credential ), $timeout );
  }

  private static function store_config( $body ) {
    $config = get_option( self::CONFIG_OPTION );
    $config = is_array( $config ) ? $config : array();
    $was_on = ! empty( $config['enabled'] );

    $key = $body['public_key'] ?? null;
    if ( self::valid_public_key( $key ) ) {
      $config['public_key'] = $key;
    } elseif ( null !== $key ) {
      ATAI_Utility::log_error( __( 'AltText.ai sent an accessibility fixing key in an unexpected format, so the last good key was kept.', 'alttext-ai' ) );
    }

    $cdn = $body['cdn_base'] ?? null;
    if ( is_string( $cdn ) && self::allowed_cdn( $cdn ) ) {
      $config['cdn_base'] = untrailingslashit( $cdn );
    } elseif ( null !== $cdn ) {
      ATAI_Utility::log_error( __( 'AltText.ai sent an accessibility fixing script address on an unexpected host, so the last good address was kept.', 'alttext-ai' ) );
    }

    $config['enabled']    = true === ( $body['enabled'] ?? null ) && null !== $key && null !== $cdn;
    $config = array_merge( $config, self::binding() );
    update_option( self::CONFIG_OPTION, $config, true );
    if ( $config['enabled'] && ! $was_on ) {
      update_option( self::NOTICE_OPTION, 1, false );
    }
  }

  public static function valid_public_key( $key ) {
    return is_string( $key ) && 1 === preg_match( self::PUBLIC_KEY_PATTERN, $key );
  }

  private static function allowed_cdn( $url ) {
    $parts = wp_parse_url( $url );
    return is_array( $parts ) && 'https' === ( $parts['scheme'] ?? '' ) && in_array( $parts['host'] ?? '', self::CDN_HOSTS, true )
      && ! array_intersect_key( $parts, array_flip( array( 'port', 'user', 'pass', 'query', 'fragment' ) ) ) && in_array( $parts['path'] ?? '', array( '', '/' ), true );
  }

  private static function credential() {
    $stored = get_option( self::CREDENTIAL_OPTION );
    if ( ! self::bound( $stored ) || ! is_string( $stored['credential'] ?? null ) ) {
      return null;
    }
    return $stored['credential'];
  }

  private static function stored_credential() {
    $stored = get_option( self::CREDENTIAL_OPTION );
    if ( self::bound( $stored ) && wp_is_uuid( $stored['installation_id'] ?? '' ) ) {
      return $stored;
    }
    $stored = array_merge( self::binding(), array( 'installation_id' => wp_generate_uuid4() ) );
    update_option( self::CREDENTIAL_OPTION, $stored, false );
    delete_option( self::CONFIG_OPTION );
    return $stored;
  }

  private static function update_status( $changes ) {
    update_option( self::STATUS_OPTION, array_merge( self::status(), $changes ), false );
  }

  // add_option() upserts, so only INSERT IGNORE lets exactly one run win
  private static function lock() {
    global $wpdb;
    $value = ( time() + self::LOCK_TTL ) . ':' . wp_generate_password( 12, false );
    if ( 1 === (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::LOCK_OPTION, $value ) ) ) {
      return $value;
    }
    $held = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK_OPTION ) );
    if ( null !== $held && (int) $held < time() && $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $value, self::LOCK_OPTION, $held ) ) ) {
      return $value;
    }
    return false;
  }

  private static function unlock( $value ) {
    global $wpdb;
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK_OPTION, $value ) );
  }
}
} // End if class_exists check
