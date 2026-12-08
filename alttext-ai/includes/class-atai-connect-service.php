<?php
/**
 * The file that initiates the AltText.ai connect handshake.
 *
 * @link       https://alttext.ai
 * @since      1.10.37
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

/**
 * Connect Service class.
 *
 * Handles the "Connect to AltText.ai" button flow: generates a state
 * nonce, stores it in a short-TTL transient, and redirects the browser
 * to the AltText.ai authorize page to start the handshake.
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 * @author     AltText.ai <info@alttext.ai>
 */
if ( ! class_exists( 'ATAI_Connect_Service' ) ) {
class ATAI_Connect_Service {
  /**
   * WP action query-arg value that triggers the initiate flow.
   */
  const ACTION = 'connect-wordpress';

  /**
   * Nonce action name used for both the button link and its verification.
   */
  const NONCE_ACTION = 'atai_connect_wordpress';

  /**
   * Transient key prefix for the stored state nonce (suffixed by user ID).
   */
  const STATE_TRANSIENT_PREFIX = 'atai_connect_state_';

  /**
   * How long the state nonce is valid for, in seconds.
   */
  const STATE_TTL = 600;

  /**
   * The host of the AltText.ai authorize page, allow-listed for wp_safe_redirect().
   */
  const AUTHORIZE_HOST = 'alttext.ai';

  /**
   * The AltText.ai authorize page URL.
   *
   * @since    1.10.37
   * @access   private
   * @var      string    $authorize_url
   */
  private $authorize_url;

  /**
   * Initialize the class and set its properties.
   *
   * @since    1.10.37
   */
  public function __construct() {
    $this->authorize_url = 'https://alttext.ai/connect/wordpress/new';
  }

  /**
   * Allow-list the AltText.ai host for wp_safe_redirect().
   *
   * @since 1.10.37
   * @access public
   *
   * @param array $hosts Existing allowed redirect hosts.
   * @return array
   */
  public function allow_redirect_host( $hosts ) {
    $hosts[] = self::AUTHORIZE_HOST;
    return $hosts;
  }

  /**
   * Handle the "Connect to AltText.ai" button click.
   *
   * Nonce + capability gated. Generates a state nonce, stores it in a
   * short-TTL transient, and redirects to the AltText.ai authorize page.
   *
   * @since 1.10.37
   * @access public
   */
  public function initiate_connect() {
    if ( ! isset( $_GET['atai_action'] ) || $_GET['atai_action'] !== self::ACTION ) {
      return;
    }

    self::verify_request( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), self::NONCE_ACTION );
    $this->redirect_to_authorize();
  }

  /**
   * Handle the setup step 1 form: save the consent choice, then connect or add the pasted key.
   *
   * @since 1.11.0
   * @access public
   */
  public function handle_setup_submit() {
    self::verify_request( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), self::NONCE_ACTION );
    $consent = sanitize_text_field( wp_unslash( $_POST['atai_usage_data'] ?? '' ) ) === 'yes';
    if ( ! $consent ) {
      update_option( 'atai_usage_data', 'no', false );
    }

    $api_key = sanitize_text_field( wp_unslash( $_POST['atai_api_key'] ?? '' ) );
    if ( '' !== $api_key ) {
      update_option( 'atai_api_key', $api_key, false );
    }
    $saved = '' !== $api_key && ATAI_Utility::get_api_key() === $api_key;
    if ( $consent && ( '' === $api_key || $saved ) ) {
      update_option( 'atai_usage_data', 'yes', false );
    }
    if ( '' === $api_key && ! isset( $_POST['atai_add_key'] ) ) {
      $this->redirect_to_authorize();
    }

    wp_safe_redirect( admin_url( 'admin.php?page=atai-setup' . ( $saved ? '' : '&atai_key=1' ) ) );
    exit;
  }

  public static function usage_data_enabled( $refresh = false ) {
    if ( $refresh ) {
      foreach ( array( 'atai_usage_data', 'alloptions', 'notoptions' ) as $option ) {
        wp_cache_delete( $option, 'options' );
      }
    }
    return get_option( 'atai_usage_data' ) === 'yes';
  }

  public static function installation_id( $deadline = null ) {
    return self::identity( $deadline );
  }

  public static function api_key_fingerprint() {
    foreach ( array( 'atai_api_key', 'alloptions', 'notoptions' ) as $option ) {
      wp_cache_delete( $option, 'options' );
    }
    if ( is_multisite() ) {
      foreach ( array( 'atai_network_api_key', 'atai_network_all_settings', 'notoptions' ) as $option ) {
        wp_cache_delete( get_current_network_id() . ':' . $option, 'site-options' );
      }
      if ( ! is_main_site() ) {
        switch_to_blog( get_main_site_id() );
        foreach ( array( 'atai_api_key', 'alloptions', 'notoptions' ) as $option ) {
          wp_cache_delete( $option, 'options' );
        }
        restore_current_blog();
      }
    }
    $key = ATAI_Utility::get_api_key();
    return is_string( $key ) && '' !== $key ? hash( 'sha256', $key ) : null;
  }

  public static function replace_erased_installation( $expected_id, $deadline = null, $key_fingerprint = null ) {
    return wp_is_uuid( $expected_id ) ? self::identity( $deadline, $expected_id, $key_fingerprint ) : null;
  }

  private static function identity( $deadline, $erased_id = null, $key_fingerprint = null ) {
    $fingerprint = md5( home_url() . '|' . ABSPATH );
    $current     = get_option( 'atai_installation_fingerprint' );
    $id          = get_option( 'atai_installation_id' );
    if ( null === $erased_id && $current === $fingerprint && is_string( $id ) && '' !== $id ) {
      return $id;
    }

    global $wpdb;
    $lock = 'atai_installation_' . md5( DB_NAME . '|' . $wpdb->options );
    $wait = min( 0.25, ( $deadline ?? microtime( true ) + 0.25 ) - microtime( true ) );
    if ( $wait <= 0 || '1' !== $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %f)', $lock, $wait ) ) ) {
      return null;
    }

    try {
      if ( null !== $erased_id && ! self::usage_data_enabled( true ) ) {
        return null;
      }
      if ( null !== $key_fingerprint && $key_fingerprint !== self::api_key_fingerprint() ) {
        return null;
      }
      foreach ( array( 'atai_installation_fingerprint', 'atai_installation_id', 'atai_lifecycle_sequence', 'notoptions', 'alloptions' ) as $option ) {
        wp_cache_delete( $option, 'options' );
      }
      $current = $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'atai_installation_fingerprint'" );
      $id      = $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'atai_installation_id'" );
      if ( $current !== $fingerprint || ( null !== $erased_id && $erased_id === $id ) ) {
        delete_option( 'atai_installation_fingerprint' );
        if ( null !== $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'atai_installation_fingerprint'" ) ) {
          return null;
        }
        delete_option( 'atai_installation_id' );
        delete_option( 'atai_lifecycle_sequence' );
        if ( $wpdb->get_var( "SELECT option_name FROM {$wpdb->options} WHERE option_name IN ('atai_installation_id', 'atai_lifecycle_sequence') LIMIT 1" ) ) {
          return null;
        }
        update_option( 'atai_installation_fingerprint', $fingerprint, false );
        if ( $fingerprint !== $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'atai_installation_fingerprint'" ) ) {
          return null;
        }
      }

      // add_option() upserts, so two first requests could each keep their own id
      $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES ('atai_installation_id', %s, 'no')", wp_generate_uuid4() ) );
      wp_cache_delete( 'atai_installation_fingerprint', 'options' );
      wp_cache_delete( 'atai_installation_id', 'options' );
      wp_cache_delete( 'notoptions', 'options' );
      $id = $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'atai_installation_id'" ) ?: get_option( 'atai_installation_id' );
      return is_string( $id ) && '' !== $id ? $id : null;
    } finally {
      $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
    }
  }

  private static function verify_request( $nonce, $action ) {
    $required_capability = ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' );
    if ( ! current_user_can( $required_capability ) ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    if ( ! wp_verify_nonce( $nonce, $action ) ) {
      wp_die(
        esc_html__( 'Security verification failed. Please refresh the page and try again.', 'alttext-ai' ),
        esc_html__( 'AltText.ai', 'alttext-ai' ),
        array( 'back_link' => true )
      );
    }
  }

  private function redirect_to_authorize() {
    $state = bin2hex( random_bytes( 32 ) );
    set_transient( self::STATE_TRANSIENT_PREFIX . get_current_user_id(), $state, self::STATE_TTL );
    delete_transient( ATAI_Connect_Callback_Handler::FLASH_PREFIX . get_current_user_id() );

    $user = wp_get_current_user();
    $args = array(
      'state'        => $state,
      'site_url'     => rawurlencode( home_url() ),
      'redirect_uri' => rawurlencode( admin_url( 'admin.php?page=atai&atai_callback=1' ) ),
      'first_name'   => rawurlencode( $user->first_name ),
      'last_name'    => rawurlencode( $user->last_name ),
      'email'        => rawurlencode( $user->user_email ),
    );
    if ( self::usage_data_enabled() ) {
      $installation_id = self::installation_id();
      if ( $installation_id ) {
        $args['installation_id'] = $installation_id;
      }
    }

    // allow-list the authorize host only for this handshake redirect, not admin-wide
    add_filter( 'allowed_redirect_hosts', array( $this, 'allow_redirect_host' ) );

    wp_safe_redirect( esc_url_raw( add_query_arg( $args, $this->authorize_url ) ) );
    exit;
  }

  /**
   * Build the nonce-protected "Connect to AltText.ai" button URL.
   *
   * @since 1.10.37
   * @access public
   *
   * @return string
   */
  public static function get_connect_url() {
    return wp_nonce_url(
      add_query_arg( 'atai_action', self::ACTION, admin_url( 'admin.php?page=atai' ) ),
      self::NONCE_ACTION
    );
  }

  /**
   * Display a success notice after a completed connect handshake.
   *
   * @since 1.10.37
   * @access public
   */
  public function display_connect_success_notice() {
    if ( ! isset( $_GET['atai_connected'] ) || $_GET['atai_connected'] !== '1' ) {
      return;
    }

    echo '<div class="notice notice--atai notice-success is-dismissible"><p>';
    echo esc_html__( '[AltText.ai] Successfully connected to AltText.ai.', 'alttext-ai' );
    echo '</p></div>';
  }
}
} // End if class_exists check
