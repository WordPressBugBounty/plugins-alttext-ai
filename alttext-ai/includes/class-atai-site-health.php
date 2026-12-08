<?php
/**
 * The file that prints the AltText.ai site verification tag.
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
 * Page loads only read the stored tokens and never call the API; a failed fetch keeps the stored ones.
 */
if ( ! class_exists( 'ATAI_Site_Health' ) ) {
class ATAI_Site_Health {
  const TOKENS_OPTION = 'atai_site_verification_tokens';
  const REFRESH_HOOK  = 'atai_refresh_site_verification_tokens';

  public function schedule_refresh() {
    if ( ! wp_next_scheduled( self::REFRESH_HOOK ) ) {
      add_option( self::TOKENS_OPTION, array() );
      wp_schedule_event( time(), 'daily', self::REFRESH_HOOK );
    }
  }

  public function refresh_soon() {
    wp_schedule_single_event( time(), self::REFRESH_HOOK );
  }

  public function refresh_tokens() {
    $api_key = ATAI_Utility::get_api_key();
    if ( empty( $api_key ) ) {
      update_option( self::TOKENS_OPTION, array() );
      return;
    }

    $api    = new ATAI_API( $api_key );
    $tokens = $api->get_site_verification_tokens();
    if ( is_array( $tokens ) ) {
      update_option( self::TOKENS_OPTION, $tokens );
    }
  }

  public function print_verification_tags() {
    $tokens = get_option( self::TOKENS_OPTION, array() );
    if ( ! is_array( $tokens ) ) {
      return;
    }

    foreach ( $tokens as $token ) {
      if ( is_string( $token ) && $token !== '' ) {
        echo '<meta name="alttext-ai-site-verification" content="' . esc_attr( $token ) . '" />' . "\n";
      }
    }
  }
}
} // End if class_exists check
