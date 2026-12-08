<?php
/**
 * Fired during plugin deactivation
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    ATAI
 * @subpackage ATAI/includes
 * @author     AltText.ai <info@alttext.ai>
 */
class ATAI_Deactivator {
	/**
	 * Let the run store pause first, then report the deactivation.
	 *
	 * Preferences, the run and its queue stay for reactivation, which never resumes work on its own.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate( $network_wide = false ) {
		wp_clear_scheduled_hook( ATAI_Site_Health::REFRESH_HOOK );
		wp_clear_scheduled_hook( ATAI_Attachment::RECOVER_UPLOADS_HOOK );
		do_action( 'atai_plugin_deactivating' );
		ATAI_Lifecycle::deactivated( $network_wide );
	}
}
