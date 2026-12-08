<?php
/**
 * The file that completes the AltText.ai connect handshake.
 *
 * @link       https://alttext.ai
 * @since      1.10.37
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

/**
 * Connect Callback Handler class.
 *
 * Validates the returned state against the stored transient, exchanges
 * the one-time code for an API key server-to-server, and stores the
 * result. Errors land on setup step 1; an unreachable server keeps the
 * code for "Check again".
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 * @author     AltText.ai <info@alttext.ai>
 */
if ( ! class_exists( 'ATAI_Connect_Callback_Handler' ) ) {
class ATAI_Connect_Callback_Handler {
  const FLASH_PREFIX = 'atai_connect_flash_';

  const PENDING_PREFIX = 'atai_connect_pending_';

  const ERROR_CODES = array( 'expired', 'address_mismatch', 'cancelled', 'unknown' );

  /**
   * The exchange endpoint URL.
   *
   * @since    1.10.37
   * @access   private
   * @var      string    $exchange_url
   */
  private $exchange_url;

  /**
   * Initialize the class and set its properties.
   *
   * @since    1.10.37
   */
  public function __construct() {
    $this->exchange_url = 'https://alttext.ai/api/v1/integrations/wordpress/exchange';
  }

  /**
   * Handle the browser redirect back from the AltText.ai authorize page.
   *
   * Only a state matching the one this user started consumes it; a missing or forged state changes nothing.
   *
   * @since 1.10.37
   * @access public
   */
  public function handle_callback() {
    if ( ! isset( $_GET['atai_callback'] ) || $_GET['atai_callback'] !== '1' ) {
      return;
    }

    $this->require_capability();

    $state_key    = ATAI_Connect_Service::STATE_TRANSIENT_PREFIX . get_current_user_id();
    $stored_state = get_transient( $state_key );
    $state        = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );

    if ( empty( $stored_state ) || '' === $state || ! hash_equals( $stored_state, $state ) ) {
      $this->redirect_to_setup();
    }

    delete_transient( $state_key );

    if ( isset( $_GET['atai_connect_error'] ) ) {
      $error = sanitize_key( wp_unslash( $_GET['atai_connect_error'] ) );
      $this->fail( in_array( $error, self::ERROR_CODES, true ) ? $error : 'unknown' );
    }

    $code = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );
    if ( '' === $code ) {
      $this->fail( 'unknown' );
    }

    $this->exchange( $code, $state );
  }

  /**
   * Rerun the exchange for "Check again" on the connect step, with the code and state kept from the callback.
   *
   * @since 1.11.0
   * @access public
   */
  public function handle_check_again() {
    if ( sanitize_key( wp_unslash( $_GET['atai_action'] ?? '' ) ) !== 'connect-check-again' ) {
      return;
    }

    $this->require_capability();
    check_admin_referer( 'atai_connect_check_again' );

    $pending = get_transient( self::PENDING_PREFIX . get_current_user_id() );
    if ( ! is_array( $pending ) ) {
      $this->fail( 'unknown' );
    }

    $this->exchange( $pending['code'], $pending['state'] );
  }

  /**
   * The code and state of an exchange the server couldn't reach, if still retryable.
   *
   * @since 1.11.0
   * @return array|false
   */
  public static function pending_exchange() {
    return get_transient( self::PENDING_PREFIX . get_current_user_id() );
  }

  private function exchange( $code, $state, $renewed = false ) {
    $installation_id = ATAI_Connect_Service::usage_data_enabled() ? ATAI_Connect_Service::installation_id() : null;
    $response = wp_remote_post(
      $this->exchange_url,
      array(
        'headers' => array(
          'Content-Type' => 'application/json',
          'X-Client'     => 'wordpress/' . ATAI_VERSION,
        ),
        'timeout' => 15,
        'body'    => wp_json_encode(
          array(
            'code'     => $code,
            'state'    => $state,
            'site_url' => home_url(),
          ) + ( $installation_id ? array( 'installation_id' => $installation_id ) : array() )
        ),
      )
    );

    $response_code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! $renewed && $installation_id && 409 === $response_code && 'installation_erased' === ( $body['error_code'] ?? null ) ) {
      $replacement = ATAI_Connect_Service::replace_erased_installation( $installation_id );
      if ( $replacement && $replacement !== $installation_id ) {
        return $this->exchange( $code, $state, true );
      }
    }
    if ( 0 === $response_code || $response_code >= 500 ) {
      $pending  = self::pending_exchange();
      $first_at = is_array( $pending ) ? (int) $pending['at'] : time();
      $ttl      = ATAI_Connect_Service::STATE_TTL - ( time() - $first_at );
      if ( $ttl > 0 ) {
        set_transient( self::PENDING_PREFIX . get_current_user_id(), array( 'code' => $code, 'state' => $state, 'at' => $first_at ), $ttl );
        $this->redirect_to_setup();
      }
    }

    delete_transient( self::PENDING_PREFIX . get_current_user_id() );

    if ( $response_code >= 300 || ! is_array( $body ) || empty( $body['api_key'] ) ) {
      $this->fail( 'unknown' );
    }

    $api_key = sanitize_text_field( $body['api_key'] );
    update_option( 'atai_api_key', $api_key, false );
    if ( ATAI_Utility::get_api_key() !== $api_key ) {
      $this->fail( 'unknown' );
    }

    if ( ATAI_Settings::setup_step() >= ATAI_Settings::SETUP_STEPS ) {
      wp_safe_redirect( admin_url( 'admin.php?page=atai&atai_connected=1' ) );
      exit;
    }

    $this->redirect_to_setup();
  }

  private function require_capability() {
    if ( ! ATAI_Utility::can_manage() ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }
  }

  private function fail( $error ) {
    set_transient( self::FLASH_PREFIX . get_current_user_id(), $error, ATAI_Connect_Service::STATE_TTL );
    $this->redirect_to_setup();
  }

  private function redirect_to_setup() {
    wp_safe_redirect( admin_url( 'admin.php?page=atai-setup' ) );
    exit;
  }
}
} // End if class_exists check
