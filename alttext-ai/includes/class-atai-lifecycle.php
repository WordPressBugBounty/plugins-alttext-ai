<?php
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! class_exists( 'ATAI_Lifecycle' ) ) {
class ATAI_Lifecycle {
  const URL = 'https://alttext.ai/api/v1/integrations/wordpress/lifecycle_events';

  /**
   * Reason codes in the order the modal lists them.
   */
  const REASONS = array( 'too_expensive', 'quality', 'missing_feature', 'broken', 'no_help', 'one_time', 'switching', 'temporary', 'other' );

  const OUTBOX       = 'atai_lifecycle_outbox';
  const OUTBOX_LIMIT = 20;
  const SEQUENCE     = 'atai_lifecycle_sequence';
  const SURVEYED     = 'atai_lifecycle_surveyed';
  const RETRY_HOOK   = 'atai_lifecycle_retry';
  const WITHDRAWAL   = 'atai_lifecycle_withdrawal';
  const USAGE_RETRY  = 'atai_lifecycle_usage_retry';
  const LOCK         = 'atai_lifecycle_lock';
  const PENDING      = 'atai_lifecycle_pending_';
  const BUDGET       = 2.0;

  const CRON_HOOKS = array( 'atai_bulk_run_batch', 'atai_bulk_run_guard', ATAI_Coverage::SNAPSHOT_HOOK, self::RETRY_HOOK, 'atai_refresh_site_verification_tokens', ATAI_Site_Health_Sync::HOOK, ATAI_Attachment::RECOVER_UPLOADS_HOOK );

  /**
   * Every per-site option the plugin owns; uninstall deletes exactly these.
   */
  const OWNED_OPTIONS = array(
    'atai_admin_capability', 'atai_alt_affix_no_space', 'atai_alt_prefix', 'atai_alt_suffix', 'atai_api_key',
    'atai_bulk_edit_guard', 'atai_bulk_overwrite', 'atai_bulk_plan', 'atai_bulk_refresh_external', 'atai_bulk_refresh_overwrite',
    'atai_asset_salt', 'atai_bulk_run', 'atai_bulk_run_lock', 'atai_bulk_run_members', 'atai_bulk_run_protected', 'atai_checkout_handoff', 'atai_checkout_receipt',
    'atai_coverage_history', 'atai_csv_import_lang', 'atai_db_version', 'atai_ecomm', 'atai_ecomm_title', 'atai_enabled',
    'atai_error_logs', 'atai_excluded_post_types', 'atai_force_lang', 'atai_gpt_prompt', 'atai_installation_fingerprint',
    'atai_installation_id', 'atai_keywords', 'atai_keywords_title', 'atai_lang', 'atai_lifecycle_outbox',
    'atai_lifecycle_sequence', 'atai_lifecycle_surveyed', 'atai_lifecycle_usage_retry', 'atai_model_name', 'atai_network_all_settings',
    'atai_network_api_key', 'atai_no_credit_warning', 'atai_public', 'atai_refresh_src_attr', 'atai_setup_samples', 'atai_setup_step',
    'atai_site_verification_tokens', 'atai_skip_filenotfound', 'atai_timeout', 'atai_trial_offer_credits', 'atai_type_extensions', 'atai_update_caption',
    'atai_update_description', 'atai_update_title', 'atai_usage_data', 'atai_woo_marketplace', 'atai_wp_generate_metadata',
    'atai_wpml_enabled_languages', 'atai_lifecycle_withdrawal', 'atai_lifecycle_lock', 'atai_version', 'atai_update_notice',
    ...ATAI_Site_Health_Sync::OPTIONS,
  );

  const USER_OPTIONS = array( 'atai_credit_notice_dismissed', 'atai_review_dismissed', 'atai_update_dismissed' );

  const POST_META = array( '_atai_asset_id', '_atai_status', '_atai_date', '_atai_bulk_result', '_atai_alt_fingerprint', '_atai_refused', '_atai_pending_client_upload' );

  const NETWORK_OPTIONS = array( 'atai_network_all_settings', 'atai_network_api_key', 'atai_network_hide_credits', 'atai_network_settings' );

  /**
   * Send `installed` the first time this installation reports, otherwise `activated`.
   *
   * @since 1.11.0
   */
  public static function activated() {
    $deadline = microtime( true ) + self::BUDGET;
    self::arrived( 'activated', $deadline );
    self::flush_withdrawal( $deadline );
  }

  /**
   * A stored opt-out is sent from any lifecycle moment, since the retry event may be gone while consent is off.
   */
  private static function flush_withdrawal( $deadline ) {
    if ( ! ATAI_Connect_Service::usage_data_enabled() && is_array( get_option( self::WITHDRAWAL ) ) ) {
      self::flush( $deadline );
    }
  }

  /**
   * explicit consent needs a current installed fact
   *
   * @since 1.11.0
   * @param mixed $old_or_name Previous value or option name (unused).
   * @param mixed $value       New consent value.
   */
  public static function consent_changed( $old_or_name, $value ) {
    if ( 'yes' === $value ) {
      $deadline = microtime( true ) + self::BUDGET;
      $erased   = self::record( 'installed', null, null, '', $deadline );
      if ( $erased && microtime( true ) < $deadline && $erased === self::usage_context() ) {
        $replacement = ATAI_Connect_Service::replace_erased_installation( $erased['installation_id'], $deadline, $erased['key_digest'] );
        if ( $replacement && $replacement !== $erased['installation_id'] && microtime( true ) < $deadline && ATAI_Connect_Service::usage_data_enabled( true ) && $erased['key_digest'] === ATAI_Connect_Service::api_key_fingerprint() ) {
          update_option( self::USAGE_RETRY, array( 'installation_id' => $replacement, 'key_digest' => $erased['key_digest'] ), false );
          self::record( 'installed', null, null, '', $deadline );
        }
      }
    } elseif ( 'yes' === $old_or_name ) {
      self::withdrawn();
    }
  }

  /**
   * Tell AltText.ai this installation stopped consenting; a missing header alone is not an opt-out.
   *
   * @since 1.11.0
   */
  private static function withdrawn() {
    delete_option( self::USAGE_RETRY );
    $installation_id = get_option( 'atai_installation_id' );
    delete_option( self::OUTBOX );
    if ( is_string( $installation_id ) && '' !== $installation_id ) {
      update_option( self::WITHDRAWAL, self::fact( 'consent_withdrawn', null, false, null, '', $installation_id ), false );
      self::flush();
    }
  }

  public static function usage_retry_needed() {
    foreach ( array( self::USAGE_RETRY, 'alloptions', 'notoptions' ) as $option ) {
      wp_cache_delete( $option, 'options' );
    }
    $retry = get_option( self::USAGE_RETRY );
    if ( ! is_array( $retry ) ) {
      return false;
    }
    if ( $retry === self::usage_context() ) {
      return true;
    }
    self::clear_usage_retry( $retry );
    return false;
  }

  public static function retry_sharing() {
    if ( ! self::usage_retry_needed() ) {
      return false;
    }
    $key = ATAI_Connect_Service::api_key_fingerprint();
    self::consent_changed( null, 'yes' );
    return ATAI_Connect_Service::usage_data_enabled( true ) && $key === ATAI_Connect_Service::api_key_fingerprint() && ! self::usage_retry_needed();
  }

  private static function usage_context() {
    if ( ! ATAI_Connect_Service::usage_data_enabled( true ) ) {
      return null;
    }
    wp_cache_delete( 'atai_installation_id', 'options' );
    $id = get_option( 'atai_installation_id' );
    $key = ATAI_Connect_Service::api_key_fingerprint();
    return $id && $key ? array( 'installation_id' => $id, 'key_digest' => $key ) : null;
  }

  private static function clear_usage_retry( $retry ) {
    global $wpdb;
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::USAGE_RETRY, maybe_serialize( $retry ) ) );
    wp_cache_delete( self::USAGE_RETRY, 'options' );
  }

  /**
   * Report the deactivation, unless the modal's survey already did under the same UUID.
   *
   * @since 1.11.0
   */
  public static function deactivated( $network_wide = false ) {
    $deadline = microtime( true ) + self::BUDGET;
    $sites    = $network_wide && is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) : array( 0 );
    ATAI_Site_Health_Sync::stop_sites( 'deactivated', $sites, microtime( true ) + self::BUDGET / 2 );
    self::flush_withdrawal( $deadline );
    $uuid = sanitize_text_field( wp_unslash( $_GET['atai_lifecycle_uuid'] ?? '' ) );
    $surveyed = wp_is_uuid( $uuid ) && get_option( self::SURVEYED ) === $uuid;
    if ( ! wp_is_uuid( $uuid ) ) {
      $uuid = null;
    }
    if ( ! $surveyed ) {
      self::record( 'deactivated', $uuid, null, '', $deadline );
    }
  }

  /**
   * Record a consented fact in the outbox and try to deliver it.
   *
   * @since 1.11.0
   */
  public static function record( $type, $uuid = null, $reason = null, $comment = '', $deadline = null ) {
    $deadline = $deadline ?? microtime( true ) + self::BUDGET;
    if ( ! ATAI_Connect_Service::usage_data_enabled( true ) ) {
      return;
    }

    $fact = self::fact( $type, $uuid, true, $reason, $comment, null, $deadline );
    if ( ! $fact ) {
      return;
    }
    add_option( self::PENDING . str_replace( '-', '', $fact['uuid'] ), $fact, '', false );
    return self::flush( $deadline, $fact['uuid'] );
  }

  private static function serialized( $update, $deadline ) {
    global $wpdb;
    $held = false;
    while ( microtime( true ) < $deadline ) {
      $token = time() . '|' . wp_generate_uuid4();
      $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value < %s", self::LOCK, (string) ( time() - 10 ) ) );
      $held = 1 === (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::LOCK, $token ) );
      if ( $held ) {
        break;
      }
      usleep( (int) min( 50000, max( 0, ( $deadline - microtime( true ) ) * 1000000 ) ) );
    }
    if ( ! $held ) {
      return null;
    }

    wp_cache_delete( self::OUTBOX, 'options' );
    wp_cache_delete( self::SEQUENCE, 'options' );
    wp_cache_delete( 'notoptions', 'options' );
    try {
      return $update();
    } finally {
      $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK, $token ) );
    }
  }

  /**
   * Deliver outbox facts in order within the time budget; retry the rest later.
   *
   * @since 1.11.0
   */
  public static function flush( $deadline = null, $tracked_uuid = null ) {
    $deadline   = is_float( $deadline ) ? $deadline : microtime( true ) + self::BUDGET;
    $withdrawal = get_option( self::WITHDRAWAL );
    if ( is_array( $withdrawal ) ) {
      $status = ATAI_Connect_Service::usage_data_enabled() ? 200 : self::deliver( $withdrawal, max( 0.001, $deadline - microtime( true ) ) )['status'];
      if ( ( $status >= 200 && $status < 300 ) || 422 === $status ) {
        delete_option( self::WITHDRAWAL );
      } elseif ( ! wp_next_scheduled( self::RETRY_HOOK ) ) {
        wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, self::RETRY_HOOK );
      }
    }
    self::merge_pending( $deadline );
    $outbox = ATAI_Connect_Service::usage_data_enabled() ? (array) get_option( self::OUTBOX, array() ) : array();
    $sent     = array();
    $erased   = null;
    while ( $outbox && microtime( true ) < $deadline ) {
      if ( ! ATAI_Connect_Service::usage_data_enabled( true ) ) {
        break;
      }
      $result = self::deliver( $outbox[0], $deadline - microtime( true ) );
      $status = $result['status'];
      if ( ( $status < 200 || $status >= 300 ) && 422 !== $status && ! $result['erased'] ) {
        break;
      }
      $context = array( 'installation_id' => $outbox[0]['installation_id'] ?? null, 'key_digest' => $result['key_digest'] );
      if ( $context === self::usage_context() ) {
        if ( $result['erased'] ) {
          update_option( self::USAGE_RETRY, $context, false );
          if ( $tracked_uuid && $tracked_uuid === $outbox[0]['uuid'] ) {
            $erased = $context;
          }
        } elseif ( $status >= 200 && $status < 300 && 'installed' === $outbox[0]['type'] ) {
          self::clear_usage_retry( $context );
        }
      }
      $sent[] = array_shift( $outbox );
    }

    // a fact recorded by another request while this one was delivering stays queued
    $outbox = self::serialized(
      function () use ( $sent ) {
        $latest = ATAI_Connect_Service::usage_data_enabled() ? (array) get_option( self::OUTBOX, array() ) : array();
        $outbox = array_values(
          array_filter(
            $latest,
            function ( $fact ) use ( $sent ) {
              return ! in_array( $fact, $sent, true );
            }
          )
        );
        update_option( self::OUTBOX, $outbox, false );
        return $outbox;
      },
      $deadline
    );
    if ( ( null === $outbox || $outbox || self::pending() ) && ! wp_next_scheduled( self::RETRY_HOOK ) ) {
      wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, self::RETRY_HOOK );
    }
    return $erased;
  }

  private static function pending() {
    global $wpdb;
    return $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name REGEXP %s ORDER BY option_id LIMIT %d", $wpdb->esc_like( self::PENDING ) . '%', '^' . self::PENDING . '[0-9a-f]{32}$', self::OUTBOX_LIMIT ) );
  }

  private static function merge_pending( $deadline ) {
    if ( ! self::pending() ) {
      return;
    }
    self::serialized(
      function () {
        $pending = self::pending();
        $outbox = array_column( (array) get_option( self::OUTBOX, array() ), null, 'uuid' );
        if ( ATAI_Connect_Service::usage_data_enabled() ) {
          foreach ( $pending as $row ) {
            $fact = maybe_unserialize( $row->option_value );
            $outbox[ $fact['uuid'] ] = $fact;
          }
          usort( $outbox, function ( $a, $b ) { return ( $a['sequence'] ?? 0 ) <=> ( $b['sequence'] ?? 0 ); } );
          $outbox = array_slice( $outbox, -self::OUTBOX_LIMIT );
          update_option( self::OUTBOX, $outbox, false );
          if ( get_option( self::OUTBOX ) !== $outbox ) {
            return;
          }
        }
        foreach ( $pending as $row ) {
          delete_option( $row->option_name );
        }
      },
      $deadline
    );
  }

  /**
   * Handle the deactivation modal's Skip or Submit.
   *
   * @since 1.11.0
   */
  public function ajax_survey() {
    check_ajax_referer( 'atai_deactivation_survey' );
    $uuid = sanitize_text_field( wp_unslash( $_POST['uuid'] ?? '' ) );
    if ( ! self::can_deactivate() || ! wp_is_uuid( $uuid ) ) {
      wp_die( -1, 403 );
    }

    $reason  = sanitize_key( wp_unslash( $_POST['reason'] ?? '' ) );
    $reason  = in_array( $reason, self::REASONS, true ) ? $reason : null;
    $comment = sanitize_textarea_field( wp_unslash( $_POST['comment'] ?? '' ) );

    if ( ATAI_Connect_Service::usage_data_enabled() ) {
      update_option( self::SURVEYED, $uuid, false );
      self::record( 'deactivated', $uuid, $reason, $comment );
    } elseif ( $reason ) {
      self::deliver( self::fact( 'deactivated', $uuid, false, $reason, $comment ), self::BUDGET );
    }
    wp_die();
  }

  /**
   * Load the modal on the Plugins screen for users who can deactivate the plugin.
   *
   * @since 1.11.0
   * @param string $hook The hook suffix of the current admin screen.
   */
  public function enqueue_modal( $hook ) {
    if ( 'plugins.php' !== $hook || ! self::can_deactivate() ) {
      return;
    }

    $url = plugin_dir_url( ATAI_PLUGIN_FILE );
    wp_enqueue_style( 'atai-admin', $url . 'admin/css/admin.css', array(), ATAI_VERSION );
    wp_enqueue_script( 'atai-deactivate', $url . 'admin/js/atai-deactivate.js', array(), ATAI_VERSION, true );
    add_action( 'admin_footer', array( $this, 'render_modal' ) );
  }

  public function render_modal() {
    $run       = get_option( 'atai_bulk_run' );
    $left      = is_array( $run ) && ATAI_Bulk_Run::STATUS_RUNNING === ( $run['status'] ?? '' ) ? max( 0, (int) $run['approved'] - (int) $run['position'] ) : null;
    $connected = (bool) ATAI_Utility::get_api_key();
    require plugin_dir_path( ATAI_PLUGIN_FILE ) . 'admin/partials/deactivation-modal.php';
  }

  /**
   * Report the uninstall, then remove the plugin's cron events, options and post meta on every site.
   *
   * @since 1.11.0
   */
  public static function uninstall() {
    global $wpdb;

    $deadline = microtime( true ) + self::BUDGET;
    $sites    = is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) : array( 0 );
    ATAI_Site_Health_Sync::stop_sites( 'uninstalled', $sites, microtime( true ) + self::BUDGET / 2 );
    foreach ( $sites as $site ) {
      if ( $site ) {
        switch_to_blog( $site );
      }

      if ( ATAI_Connect_Service::usage_data_enabled() && microtime( true ) < $deadline ) {
        $fact = self::fact( 'uninstalled', null, true, null, '', null, $deadline );
        if ( $fact && microtime( true ) < $deadline ) {
          self::deliver( $fact, $deadline - microtime( true ) );
        }
      } elseif ( is_array( get_option( self::WITHDRAWAL ) ) && microtime( true ) < $deadline ) {
        self::deliver( get_option( self::WITHDRAWAL ), $deadline - microtime( true ) );
      }
      foreach ( self::CRON_HOOKS as $hook ) {
        wp_unschedule_hook( $hook );
      }
      foreach ( self::OWNED_OPTIONS as $option ) {
        delete_option( $option );
      }
      foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name REGEXP %s", $wpdb->esc_like( self::PENDING ) . '%', '^' . self::PENDING . '[0-9a-f]{32}$' ) ) as $option ) {
        delete_option( $option );
      }
      delete_transient( 'atai_image_check' );
      delete_transient( 'atai_plan_recommendation' );
      foreach ( self::USER_OPTIONS as $option ) {
        delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . $option, '', true );
      }
      foreach ( self::POST_META as $key ) {
        delete_post_meta_by_key( $key );
      }
      $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}atai_assets" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

      if ( $site ) {
        restore_current_blog();
      }
    }

    foreach ( self::NETWORK_OPTIONS as $option ) {
      delete_site_option( $option );
    }
  }

  private static function arrived( $otherwise, $deadline = null ) {
    if ( ! ATAI_Connect_Service::usage_data_enabled() ) {
      return;
    }

    if ( ! ATAI_Connect_Service::installation_id( $deadline ) ) {
      return;
    }
    $type = get_option( self::SEQUENCE ) ? $otherwise : 'installed';
    if ( $type ) {
      self::record( $type, null, null, '', $deadline );
    }
  }

  private static function can_deactivate() {
    $plugin = plugin_basename( ATAI_PLUGIN_FILE );
    return is_plugin_active_for_network( $plugin ) ? current_user_can( 'manage_network_plugins' ) : current_user_can( 'deactivate_plugin', $plugin );
  }

  private static function fact( $type, $uuid, $consent, $reason = null, $comment = '', $identified = null, $deadline = null ) {
    $identified = null === $identified ? $consent : $identified;
    $fact       = array( 'uuid' => $uuid ? $uuid : wp_generate_uuid4(), 'type' => $type );
    if ( $identified ) {
      $installation_id  = is_string( $identified ) ? $identified : ATAI_Connect_Service::installation_id( $deadline );
      if ( ! $installation_id ) {
        return null;
      }
      global $wpdb;
      // reserve before deferring, so an older departure cannot overtake a reactivation
      $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')", self::SEQUENCE ) );
      if ( 1 !== $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID(CAST(option_value AS UNSIGNED) + 1) WHERE option_name = %s", self::SEQUENCE ) ) ) {
        return null;
      }
      $fact['sequence'] = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
      wp_cache_delete( self::SEQUENCE, 'options' );
      wp_cache_delete( 'notoptions', 'options' );
    }
    $fact['occurred_at'] = gmdate( 'Y-m-d\TH:i:s\Z' );
    if ( $identified ) {
      $fact['installation_id'] = $installation_id;
    }
    $fact['site_url']    = home_url();
    $fact['environment'] = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
    $fact['consent']     = $consent;
    if ( $reason ) {
      $fact['reason'] = $reason;
      if ( '' !== $comment ) {
        $fact['comment'] = $comment;
      }
    }

    return $fact;
  }

  private static function deliver( $fact, $timeout, $with_key = true ) {
    $headers = array( 'Content-Type' => 'application/json', 'X-Client' => 'wordpress/' . ATAI_VERSION );
    $api_key = $with_key ? ATAI_Utility::get_api_key() : '';
    if ( $api_key ) {
      $headers['X-API-Key'] = $api_key;
    }

    $started  = microtime( true );
    $response = wp_remote_post(
      self::URL,
      array(
        'headers' => $headers,
        'timeout' => $timeout,
        'body'    => wp_json_encode( array( 'lifecycle_event' => $fact ) ),
      )
    );
    $status = (int) wp_remote_retrieve_response_code( $response );
    $code   = json_decode( (string) wp_remote_retrieve_body( $response ), true )['error_code'] ?? null;
    $left   = $timeout - ( microtime( true ) - $started );
    // a revoked or invalid key still lets the fact be recorded without an account
    if ( $api_key && 403 === $status && in_array( $code, array( 'invalid_api_key', 'api_key_revoked' ), true ) && $left > 0 ) {
      return self::deliver( $fact, $left, false );
    }

    return array(
      'status' => $status,
      'erased' => $api_key && 409 === $status && 'installation_erased' === $code,
      'key_digest' => $api_key ? hash( 'sha256', $api_key ) : null,
    );
  }
}
} // End if class_exists check
