<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * Reports the uninstall within a two-second budget while the key still exists, then removes only what the plugin owns.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'ATAI_VERSION' ) ) {
	define( 'ATAI_VERSION', get_file_data( __DIR__ . '/atai.php', array( 'Version' => 'Version' ) )['Version'] );
}

require_once __DIR__ . '/includes/class-atai-utility.php';
require_once __DIR__ . '/includes/class-atai-connect-service.php';
require_once __DIR__ . '/includes/class-atai-coverage.php';
require_once __DIR__ . '/includes/class-atai-api.php';
require_once __DIR__ . '/includes/class-atai-repairs.php';
require_once __DIR__ . '/includes/class-atai-site-health-sync.php';
require_once __DIR__ . '/includes/class-atai-attachment.php';
require_once __DIR__ . '/includes/class-atai-lifecycle.php';

ATAI_Lifecycle::uninstall();
