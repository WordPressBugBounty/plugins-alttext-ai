<?php
/**
 * The file that connects with the AltText.ai API
 *
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

if ( ! function_exists( 'atai_api_error_code' ) ) {
  /**
   * Read the structured error code from a decoded API response.
   *
   * @param mixed $response_body Decoded API response body.
   *
  * @return string|null
  */
  function atai_api_error_code( $response_body ) {
    if (
      ! is_array( $response_body ) ||
      ! isset( $response_body['error_code'] ) ||
      ! is_string( $response_body['error_code'] )
    ) {
      return null;
    }

    return $response_body['error_code'];
  }
}

if ( ! function_exists( 'atai_api_base_headers' ) ) {
  /**
   * Headers every authenticated API request carries; the installation ID goes only with a consenting site's requests.
   *
   * @param string $api_key The API key.
   *
   * @return array
   */
  function atai_api_base_headers( $api_key ) {
    $headers = array(
      'Content-Type' => 'application/json',
      'X-Api-Key'    => $api_key,
      'X-Client'     => 'wordpress/' . ATAI_VERSION,
      'X-Site-Url'   => home_url(),
    );
    if ( ATAI_Connect_Service::usage_data_enabled() ) {
      $installation_id = ATAI_Connect_Service::installation_id();
      if ( $installation_id ) {
        $headers['X-Installation-Id'] = $installation_id;
      }
    }

    return $headers;
  }
}

if ( ! function_exists( 'atai_api_request' ) ) {
  function atai_api_request( $method, $path, $body = null, $headers = array(), $timeout = 15 ) {
    $response = wp_remote_request(
      'https://alttext.ai/api/v1' . $path,
      array(
        'method'  => $method,
        'timeout' => $timeout,
        'headers' => array_merge( atai_api_base_headers( ATAI_Utility::get_api_key() ), $headers ),
        'body'    => null === $body ? null : wp_json_encode( $body ),
      )
    );

    return array( 'code' => (int) wp_remote_retrieve_response_code( $response ), 'body' => json_decode( wp_remote_retrieve_body( $response ), true ) );
  }
}

if ( ! function_exists( 'atai_account_from_response' ) ) {
  /**
   * Map a decoded GET /account body to the plugin's account summary.
   *
   * `has_summary` is false for an older server without the 1.11 fields, so callers can treat it as unavailable.
   *
   * @param array $response Decoded API response body.
   *
   * @return array
   */
  function atai_account_from_response( $response ) {
    $has_summary = isset( $response['credits_spendable'] );
    $account     = array(
      'plan'          => 'Free Trial',
      'expires_at'    => 'never',
      'usage'         => $response['usage'],
      'quota'         => $response['usage_limit'],
      'whitelabel'    => ! empty( $response['whitelabel'] ),
      'available'     => $has_summary ? max( 0, (int) $response['credits_spendable'] ) : max( 0, $response['usage_limit'] - $response['usage'] ),
      'has_summary'   => $has_summary,
    );

    if ( ! empty( $response['subscription'] ) ) {
      $account['plan']       = $response['subscription']['plan_name'];
      $account['expires_at'] = $response['subscription']['expires_at'];
    }

    $fields = array( 'account_usage', 'account_usage_limit', 'key_usage', 'key_usage_limit', 'key_usage_resets_at', 'plan_name', 'billing_interval', 'billing_rail', 'renews_at', 'owner_email', 'trial_offer_credits' );
    foreach ( $fields as $field ) {
      $account[ $field ] = $response[ $field ] ?? null;
    }
    $account['daily_usage'] = is_array( $response['daily_usage'] ?? null ) ? $response['daily_usage'] : array();

    return $account;
  }
}

if ( ! function_exists( 'atai_api_headers' ) ) {
  function atai_api_headers( $api_key ) {
    return atai_api_base_headers( $api_key );
  }
}

/**
 * The API management class.
 *
 * This is used to connect with the AltText.ai API.
 *
 *
 * @since      1.0.0
 * @package    ATAI
 * @subpackage ATAI/includes
 * @author     AltText.ai <info@alttext.ai>
 */
if ( ! class_exists( 'ATAI_API' ) ) {
class ATAI_API {
  /**
	 * The API key used to connect wit hte client.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $api_key    The API key for connecting with the client.
	 */
	private $api_key;

  /**
	 * The API client URL.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $base_url    The base URL of the API client.
	 */
	private $base_url;

  /**
	 * The last account lookup error type.
	 *
	 * @since    1.10.30
	 * @access   private
	 * @var      string|null    $last_account_error_type    auth|transport|http|decode
	 */
	private $last_account_error_type;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 */
	public function __construct( $api_key ) {
    $this->api_key = $api_key;
    $this->base_url = 'https://alttext.ai/api/v1';
	}

  /**
   * Fetch account information.
   *
   * @since 1.0.0
   * @access public
   */
  public function get_account() {
    $this->last_account_error_type = null;

    $response = wp_remote_get(
      $this->base_url . '/account',
      array(
        'headers'       => atai_api_headers( $this->api_key ),
        'timeout'       => 15
      )
    );

    if ( ! is_array( $response ) || is_wp_error( $response ) ) {
      $this->last_account_error_type = 'transport';
      return false;
    }

    /**
     * Response code is not 2xx
     */
    $response_code = (int) wp_remote_retrieve_response_code( $response );
    if ( substr( (string) $response_code, 0, 1 ) != '2' ) {
      $this->last_account_error_type = in_array( $response_code, array( 401, 403 ), true ) ? 'auth' : 'http';
      return false;
    }

    $response = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( ! is_array( $response ) || ! isset( $response['usage'], $response['usage_limit'] ) ) {
      $this->last_account_error_type = 'decode';
      return false;
    }

    return atai_account_from_response( $response );
  }

  /**
   * Get the last account lookup error type.
   *
   * @since 1.10.30
   * @access public
   *
   * @return string|null
   */
  public function get_last_account_error_type() {
    return $this->last_account_error_type;
  }

  /**
   * Fetch the site health verification tokens the account holds for this site.
   *
   * @since 1.11.1
   * @access public
   *
   * @return array|false Tokens, an empty array when the key is refused, or false when the request failed.
   */
  public function get_site_verification_tokens() {
    $response = wp_remote_get(
      add_query_arg( 'site_url', rawurlencode( home_url() ), $this->base_url . '/site_health/verification_tokens' ),
      array(
        'headers'       => atai_api_headers( $this->api_key ),
        'timeout'       => 15
      )
    );

    if ( ! is_array( $response ) || is_wp_error( $response ) ) {
      return false;
    }

    $response_code = (int) wp_remote_retrieve_response_code( $response );
    $response_body = json_decode( wp_remote_retrieve_body( $response ), true );
    $key_refused   = in_array( atai_api_error_code( $response_body ), array( 'invalid_api_key', 'api_key_revoked', 'out_of_scope' ), true );
    if ( $response_code === 403 && $key_refused ) {
      return array();
    }

    if ( substr( (string) $response_code, 0, 1 ) != '2' ) {
      return false;
    }

    if ( ! is_array( $response_body ) || ! isset( $response_body['verification_tokens'] ) || ! is_array( $response_body['verification_tokens'] ) ) {
      return false;
    }

    return array_values( array_filter( $response_body['verification_tokens'], 'is_string' ) );
  }

  /**
   * Get alt text for image.
   *
   * @since 1.0.0
   * @access public
   *
   * @param string      $attachment_id  ID of the image to request alt text for (or NULL to use just URL).
   * @param string      $attachment_url URL of the image to request alt text for.
   * @param array       $api_options    API request options.
   * @param int|null    $response_code  HTTP response code (passed by reference).
   * @param string|null $error_code     Structured API error code (passed by reference).
   * @param mixed       $response_body  Decoded response body (passed by reference).
   *
   * @return array|string|false
   */
  public function create_image( $attachment_id, $attachment_url, $api_options, &$response_code, &$error_code = null, &$response_body = null ) {
    $error_code    = null;
    $response_body = null;

    if ( empty($attachment_id) || ATAI_Utility::get_setting( 'atai_public' ) === 'yes' ) {
      // If the site is public, get ALT by sending the image URL to the server
      $body = array(
        'webhook_url' => '',
        'image' => array(
          'url' => $attachment_url
        )
      );
    } else {
      // If the site is private, get ALT by sending the image file (base64) to the server
      $file_path = get_attached_file( $attachment_id );
      
      // Validate file exists and is readable before attempting to read
      if ( ! $file_path || ! file_exists( $file_path ) || ! is_readable( $file_path ) ) {
        // Fallback to URL for offloaded media (S3, Cloudinary, etc.)
        if ( ! empty( $attachment_url ) ) {
          error_log( "ATAI: File not accessible for attachment {$attachment_id}" ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging
          $body = array(
            'webhook_url' => '',
            'image' => array(
              'url' => $attachment_url
            )
          );
        } else {
          error_log( "ATAI: Attachment #{$attachment_id}: Local file not accessible and no URL available." ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging
          return false;
        }
      } else {
        // Use WordPress functions when possible, with error handling
        $file_contents = @file_get_contents( $file_path );
        if ( $file_contents === false ) {
          // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging
          error_log( "ATAI: Failed to read file for attachment {$attachment_id}" );
          return false;
        }

        $encoded_content = @base64_encode( $file_contents );
        if ( $encoded_content === false ) {
          // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging
          error_log( "ATAI: Failed to encode file for attachment {$attachment_id}" );
          return false;
        }

        $body = array(
          'image' => array(
            'raw' => $encoded_content
          )
        );

        // Clean up memory immediately after encoding
        unset( $file_contents, $encoded_content );
      }
    }

    if ( isset( $api_options['asset_id'] ) ) {
      $body['image']['asset_id'] = $api_options['asset_id'];
      unset( $api_options['asset_id'] );
    }
    $body = array_merge( $body, $api_options );
    $timeout_secs = intval(ATAI_Utility::get_setting( 'atai_timeout', 20 ));
    $response = wp_remote_post(
      $this->base_url . '/images',
      array(
        'headers'       => atai_api_headers( $this->api_key ),
        'timeout' => $timeout_secs,
        'body'          => wp_json_encode( $body )
      )
    );
    $response_code = wp_remote_retrieve_response_code( $response );

    $attachment_edit_url = empty($attachment_id) ? $attachment_url : get_edit_post_link( $attachment_id );

    if ( ! is_array( $response ) || is_wp_error( $response ) ) {
      if ( defined( 'ATAI_DEBUG' ) && ATAI_DEBUG ) {
        error_log( print_r( $response, true ) ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Conditional debug logging
      }

      ATAI_Utility::log_error(
        sprintf(
          '<a href="%s" target="_blank">Image #%d</a>: %s',
          esc_url( $attachment_edit_url ),
          (int) $attachment_id,
          esc_html__( 'Unknown error.', 'alttext-ai' )
        )
      );

      return false;
    }

    $response_body = json_decode( wp_remote_retrieve_body( $response ), true );

    $error_code = atai_api_error_code( $response_body );

    if ( $response_code == '422' ) {
      $error_message = '';

      foreach( $response_body['errors'] as $key => $error ) {
        $error_message = $error[0];
        break;
      }

      if ( $error_message === 'account has insufficient credits' ) {
        if ( defined( 'ATAI_DEBUG' ) && ATAI_DEBUG ) {
          error_log( print_r( $response, true ) ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Conditional debug logging
        }

        ATAI_Utility::log_error(
          sprintf(
            '[%d] <a href="%s" target="_blank">Image #%d</a>: %s',
            (int) $response_code,
            esc_url( $attachment_edit_url ),
            (int) $attachment_id,
            esc_html( $error_message )
          )
        );

        return 'insufficient_credits';
      }

      // Check if error indicates URL access issues (when site is marked as public but URLs aren't accessible)
      if ( ATAI_Utility::get_setting( 'atai_public' ) === 'yes' && 
           ( strpos( strtolower( $error_message ), 'unable to access' ) !== false || 
             strpos( strtolower( $error_message ), 'url not accessible' ) !== false ||
             strpos( strtolower( $error_message ), 'cannot fetch' ) !== false ||
             strpos( strtolower( $error_message ), 'failed to fetch' ) !== false ||
             strpos( strtolower( $error_message ), 'failed to open' ) !== false ||
             strpos( strtolower( $error_message ), 'tcp connection' ) !== false ||
             strpos( strtolower( $error_message ), 'getaddrinfo' ) !== false ||
             strpos( strtolower( $error_message ), 'name or service not known' ) !== false ||
             strpos( strtolower( $error_message ), 'image url' ) !== false ) ) {
        
        // Set a transient to show the suggestion
        set_transient( 'atai_url_access_suggestion_' . get_current_user_id(), array(
          'error' => $error_message,
          'attachment_id' => $attachment_id
        ), 3600 );
        
        return 'url_access_error';
      }

      error_log( print_r( $response, true ) ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging

      ATAI_Utility::log_error(
        sprintf(
          '[%d] <a href="%s" target="_blank">Image #%d</a>: %s',
          (int) $response_code,
          esc_url( $attachment_edit_url ),
          (int) $attachment_id,
          esc_html( $error_message )
        )
      );

      return false;
    } elseif ( substr( $response_code, 0, 1 ) == '4' && ATAI_Utility::get_setting( 'atai_public' ) === 'yes' ) {
      // 4xx errors when site is marked as public likely indicate URL access issues
      error_log( print_r( $response, true ) ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging
      
      // Extract error message if available
      $error_message = '';
      if ( isset( $response_body['message'] ) ) {
        $error_message = $response_body['message'];
      } elseif ( isset( $response_body['error'] ) ) {
        $error_message = $response_body['error'];
      } else {
        $error_message = sprintf( 'HTTP %d error', (int) $response_code );
      }

      ATAI_Utility::log_error(
        sprintf(
          '[%d] <a href="%s" target="_blank">Image #%d</a>: %s',
          (int) $response_code,
          esc_url( $attachment_edit_url ),
          (int) $attachment_id,
          esc_html( $error_message )
        )
      );

      // Set a transient to show the suggestion
      set_transient( 'atai_url_access_suggestion_' . get_current_user_id(), array(
        'error' => $error_message,
        'attachment_id' => $attachment_id
      ), 3600 );
      
      return 'url_access_error';
    } elseif ( substr( $response_code, 0, 1 ) != '2' ) {
      error_log( print_r( $response, true ) ); // phpcs:ignore QITStandard.PHP.DebugCode.DebugFunctionFound -- Production error logging

      ATAI_Utility::log_error(
        sprintf(
          '[%d] <a href="%s" target="_blank">Image #%d</a>: %s',
          (int) $response_code,
          esc_url( $attachment_edit_url ),
          (int) $attachment_id,
          esc_html__( 'API error.', 'alttext-ai' )
        )
      );

      return false;
    }

    return $response_body;
  }
}
} // End if class_exists check
