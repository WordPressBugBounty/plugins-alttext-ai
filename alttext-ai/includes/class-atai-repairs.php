<?php
/**
 * The file that loads the bundled accessibility fixing script on the front end.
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
 * Page loads only read the synced options and never call the API.
 */
if ( ! class_exists( 'ATAI_Repairs' ) ) {
class ATAI_Repairs {
  const HANDLE         = 'atai-repairs';
  const FILE           = 'public/js/alttext-repairs.js';
  const SCRIPT_VERSION = '1.0.1';

  public function enqueue() {
    $config = self::config();
    if ( ! $config ) {
      return;
    }
    wp_enqueue_script( self::HANDLE, plugin_dir_url( ATAI_PLUGIN_FILE ) . self::FILE, array(), self::SCRIPT_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
  }

  public function script_tag( $tag, $handle ) {
    $config = self::HANDLE === $handle ? self::config() : null;
    if ( ! $config ) {
      return $tag;
    }

    $attributes = ' data-key="' . esc_attr( $config['public_key'] ) . '"';
    if ( ! empty( $config['cdn_base'] ) ) {
      $attributes .= ' data-cdn="' . esc_attr( $config['cdn_base'] ) . '"';
    }
    $attributes .= ' data-cfasync="false" nowprocket data-no-defer="1" data-no-optimize="1"';
    return preg_replace( '/<script\b/', '<script' . $attributes, $tag, 1 );
  }

  public function exclude_from_autoptimize( $excluded ) {
    return ( is_string( $excluded ) && '' !== $excluded ? $excluded . ', ' : '' ) . basename( self::FILE );
  }

  public function exclude_handle( $handles ) {
    $handles   = is_array( $handles ) ? $handles : array();
    $handles[] = self::HANDLE;
    return $handles;
  }

  public static function active() {
    return null !== self::config();
  }

  private static function config() {
    $config = get_option( ATAI_Site_Health_Sync::CONFIG_OPTION );
    if ( ! is_array( $config ) || true !== ( $config['enabled'] ?? null ) || ATAI_Site_Health_Sync::paused() ) {
      return null;
    }
    if ( ! ATAI_Site_Health_Sync::valid_public_key( $config['public_key'] ?? null ) || ! ATAI_Site_Health_Sync::bound( $config ) ) {
      return null;
    }
    return $config;
  }
}
} // End if class_exists check
