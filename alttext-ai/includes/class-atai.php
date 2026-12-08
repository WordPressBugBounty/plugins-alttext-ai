<?php

if ( ! function_exists( 'is_plugin_active' ) ) {
  require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    ATAI
 * @subpackage ATAI/includes
 * @author     AltText.ai <info@alttext.ai>
 */
class ATAI {
	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      ATAI_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'ATAI_VERSION' ) ) {
			$this->version = ATAI_VERSION;
		} else {
			$this->version = '1.0.1';
		}
		$this->plugin_name = 'atai';

		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - ATAI_Loader. Orchestrates the hooks of the plugin.
	 * - ATAI_i18n. Defines internationalization functionality.
	 * - ATAI_Admin. Defines all hooks for the admin area.
	 * - ATAI_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {
    /**
		 * Database creation and migration methods.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-database.php';

    /**
		 * The class housing utility methods used across the plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-utility.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-coverage.php';

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-i18n.php';

    /**
		 * The class responsible for the API connection.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-api.php';

    /**
		 * The class responsible for initiating the AltText.ai connect handshake.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-connect-service.php';

    /**
		 * The class responsible for completing the AltText.ai connect handshake.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-connect-callback-handler.php';

    /**
		 * The class responsible for attachment handling.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-attachment.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-selection-plan.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-site-checks.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-bulk-run.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-bulk-results.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-checkout.php';

    /**
		 * The class responsible for post handling.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-post.php';

    /**
		 * The class responsible for syncing alt text into Elementor's cached data.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-elementor-sync.php';

		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-site-health.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-site-health-sync.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-source-writer.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-repairs.php';

		// Page builder handlers
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/builders/class-atai-builder-yootheme.php';
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/builders/class-atai-builder-divi.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-atai-admin.php';

    /**
		 * The class responsible for managing the settings page.
		 */
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-atai-settings.php';

		/**
		 * Load WP-CLI commands if WP-CLI is available.
		 */
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-cli.php';
		}

		$this->loader = new ATAI_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the ATAI_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {
		$plugin_i18n = new ATAI_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		$database         = new ATAI_Database();
		$settings         = new ATAI_Settings( $this->get_version() );
		$admin            = new ATAI_Admin( $this->get_plugin_name(), $this->get_version(), $settings );
		$attachment       = new ATAI_Attachment();
		$post             = new ATAI_Post();
		$elementor_sync   = new ATAI_Elementor_Sync();
		$connect_service  = new ATAI_Connect_Service();
		$connect_callback = new ATAI_Connect_Callback_Handler();
		$site_health      = new ATAI_Site_Health();

    // Database
    $this->loader->add_action( 'plugins_loaded', $database, 'check_database_schema' );

    // Admin
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_assets' );
		$this->loader->add_action( 'wp_enqueue_media', $admin, 'enqueue_media_assets' );
		$this->loader->add_action( 'enqueue_block_editor_assets', $admin, 'enqueue_image_block_guard' );
		$this->loader->add_filter( 'plugin_row_meta', $admin, 'modify_plugin_row_meta', 10, 4 );
    $this->loader->add_action( 'admin_notices', $admin, 'display_setup_notice' );

    // Settings
    $this->loader->add_action( 'admin_menu', $settings, 'register_settings_pages' );
    $this->loader->add_action( 'network_admin_menu', $settings, 'register_network_settings_page' );
    $this->loader->add_action( 'admin_enqueue_scripts', $settings, 'enqueue_styles' );
    $this->loader->add_action( 'admin_init', $settings, 'register_settings' );
    $this->loader->add_action( 'admin_init', $settings, 'clear_error_logs' );
    $this->loader->add_action( 'admin_init', $settings, 'remove_api_key_missing_param' );
    $this->loader->add_action( 'network_admin_edit_atai_update_network_settings', $settings, 'handle_network_settings_update' );
    $this->loader->add_action( 'admin_notices', $settings, 'display_insufficient_credits_notice' );
    $this->loader->add_action( 'admin_notices', $settings, 'display_api_key_missing_notice' );
    $this->loader->add_action( 'wp_ajax_atai_dismiss_credit_notice', $settings, 'dismiss_credit_notice' );
    $this->loader->add_filter( 'wp_prepare_attachment_for_js', $attachment, 'flag_refused_upload', 10, 2 );
    $this->loader->add_action( 'wp_ajax_atai_update_public_setting', $settings, 'ajax_update_public_setting' );
    $this->loader->add_action( 'wp_ajax_atai_account', $settings, 'ajax_account' );
    $this->loader->add_action( 'wp_ajax_atai_save_preferences', $settings, 'ajax_save_preferences' );
    $this->loader->add_action( 'wp_ajax_atai_site_checks', $settings, 'ajax_site_checks' );
    $this->loader->add_action( 'admin_post_atai_setup_step', $settings, 'handle_setup_step' );
    $this->loader->add_action( 'admin_init', $settings, 'redirect_after_activation' );
    $this->loader->add_action( 'admin_head', $settings, 'hide_setup_menu_item' );

    $this->loader->add_filter( 'pre_update_option_atai_api_key', $settings, 'save_api_key', 10, 2 );
    $this->loader->add_filter( 'pre_update_option_atai_wpml_enabled_languages', $settings, 'preserve_wpml_enabled_languages', 10, 3 );
    $this->loader->add_filter( 'pre_update_option', $settings, 'preserve_network_controlled_setting', 10, 3 );
    $this->loader->add_filter( 'option_page_capability_atai-settings', $settings, 'filter_settings_capability' );

    // Connect to AltText.ai
    $this->loader->add_action( 'admin_init', $connect_service, 'initiate_connect' );
    $this->loader->add_action( 'admin_notices', $connect_service, 'display_connect_success_notice' );
    $this->loader->add_action( 'admin_post_atai_setup', $connect_service, 'handle_setup_submit' );
    $this->loader->add_action( 'admin_init', $connect_callback, 'handle_callback' );
    $this->loader->add_action( 'admin_init', $connect_callback, 'handle_check_again' );

    // Network Bulk Generate
    $this->loader->add_action( 'network_admin_menu', $settings, 'register_network_bulk_generate_page' );
    if ( is_multisite() ) {
      $this->loader->add_action( 'wp_ajax_atai_network_get_stats', $attachment, 'ajax_network_get_stats' );
      $this->loader->add_action( 'wp_ajax_atai_network_bulk_generate', $attachment, 'ajax_network_bulk_generate' );
    }

    // Refresh network settings cache when any setting is updated (multisite only)
    if ( is_multisite() ) {
      $this->loader->add_action( 'update_option', $settings, 'maybe_refresh_network_settings', 10, 1 );
    }

    // Attachment
    $this->loader->add_action( 'admin_init', $attachment, 'action_single_generate', 99 );
    $this->loader->add_action( 'add_attachment', $attachment, 'add_attachment', 10, 1 );
    $this->loader->add_action( 'init', $attachment, 'schedule_client_upload_recovery' );
    $this->loader->add_action( ATAI_Attachment::RECOVER_UPLOADS_HOOK, $attachment, 'recover_client_uploads' );
    $this->loader->add_filter( 'rest_pre_insert_attachment', $attachment, 'defer_client_upload_generation', 10, 2 );
    $this->loader->add_filter( 'rest_request_after_callbacks', $attachment, 'generate_after_client_upload', 10, 3 );
    $this->loader->add_action( 'wp_ajax_atai_single_generate', $attachment, 'ajax_single_generate' );
    $this->loader->add_action( 'wp_ajax_atai_edit_history', $attachment, 'ajax_edit_history' );
    $this->loader->add_action( 'edit_attachment', $attachment, 'forget_generated_on_modal_edit' );
    $this->loader->add_action( 'update_post_meta', $attachment, 'forget_generated_on_editor_save', 10, 4 );
    $this->loader->add_action( 'added_post_meta', $attachment, 'forget_generated_on_editor_save', 10, 4 );
    $this->loader->add_action( 'updated_post_meta', $attachment, 'forget_generated_on_editor_save', 10, 4 );
    $this->loader->add_action( 'wp_ajax_atai_check_image_eligibility', $attachment, 'ajax_check_attachment_eligibility' );
    $this->loader->add_action( 'wp_ajax_atai_preview_csv', $attachment, 'ajax_preview_csv' );
    $this->loader->add_action( 'admin_notices', $attachment, 'render_bulk_select_notice' );
    $this->loader->add_action( 'restrict_manage_posts', $attachment, 'add_media_alt_filter', 1 );
    $this->loader->add_action( 'pre_get_posts', $attachment, 'media_alt_filter_handler' );

    $this->loader->add_filter( 'bulk_actions-upload', $attachment, 'add_bulk_select_action', 10, 1 );
    $this->loader->add_filter( 'handle_bulk_actions-upload', $attachment, 'bulk_select_action_handler', 10, 3 );

    // Post
    $this->loader->add_action( 'deleted_post', $post, 'on_post_deleted' );
    $this->loader->add_action( 'add_meta_boxes', $post, 'add_bulk_generate_meta_box' );
    $this->loader->add_action( 'wp_ajax_atai_enrich_post_content', $post, 'enrich_post_content' );
    $this->loader->add_action( 'wp_ajax_atai_check_enrich_post_content_transient', $post, 'display_enrich_post_content_success_notice' );
    $this->loader->add_action( 'admin_notices', $post, 'display_enrich_post_content_success_notice' );
    $this->loader->add_action( 'admin_init', $post, 'register_bulk_action' );

    // Sync media library alt text into page builder content on the frontend
    $this->loader->add_filter( 'the_content', $post, 'sync_alt_text_to_content', 999 );

    // Sync media library alt text into Elementor's cached image data.
    // Hook both added_post_meta (first-time alt text) and updated_post_meta (subsequent edits).
    $this->loader->add_action( 'added_post_meta', $elementor_sync, 'sync_alt_to_elementor', 10, 4 );
    $this->loader->add_action( 'updated_post_meta', $elementor_sync, 'sync_alt_to_elementor', 10, 4 );

    // After bulk post enrichment, do one comprehensive Elementor sync for the page
    // (avoids per-image read-modify-write races during the bulk loop).
    $this->loader->add_action( 'atai_post_enrichment_complete', $elementor_sync, 'sync_post' );

    // Other plugin integrations
    $this->loader->add_action( 'pll_translate_media', $attachment, 'on_translation_created', 99, 3 );

    $run = new ATAI_Bulk_Run();
    $this->loader->add_action( 'admin_post_atai_start_run', $run, 'handle_start' );
    $this->loader->add_action( 'wp_ajax_atai_run', $run, 'ajax_run' );
    $this->loader->add_action( ATAI_Bulk_Run::BATCH_HOOK, $run, 'batch' );
    $this->loader->add_action( ATAI_Bulk_Run::GUARD_HOOK, $run, 'guard' );
    $this->loader->add_action( 'atai_plugin_deactivating', $run, 'pause_for_deactivation' );
    $this->loader->add_action( 'admin_post_atai_results_csv', new ATAI_Bulk_Results(), 'handle_csv' );
    $this->loader->add_action( 'admin_init', $settings, 'detect_update' );
    $this->loader->add_action( 'admin_notices', $settings, 'display_update_notice' );
    $this->loader->add_action( 'admin_post_atai_dismiss', $settings, 'handle_dismiss' );

    $checkout = new ATAI_Checkout();
    $this->loader->add_action( 'wp_ajax_atai_checkout', $checkout, 'ajax_poll' );
    $this->loader->add_action( 'admin_init', $checkout, 'next_visit' );

    $coverage = new ATAI_Coverage();
    $this->loader->add_action( ATAI_Coverage::SNAPSHOT_HOOK, $coverage, 'record_snapshot', 10, 1 );
    $this->loader->add_action( 'admin_init', $coverage, 'ensure_scheduled' );
    $this->loader->add_action( 'wp_dashboard_setup', $coverage, 'register_widget' );

    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-atai-lifecycle.php';
    $lifecycle = new ATAI_Lifecycle();
    $this->loader->add_action( 'admin_enqueue_scripts', $lifecycle, 'enqueue_modal' );
    $this->loader->add_action( 'wp_ajax_atai_deactivation_survey', $lifecycle, 'ajax_survey' );
    $this->loader->add_action( ATAI_Lifecycle::RETRY_HOOK, $lifecycle, 'flush' );
    $this->loader->add_action( 'add_option_atai_usage_data', $lifecycle, 'consent_changed', 10, 2 );
    $this->loader->add_action( 'update_option_atai_usage_data', $lifecycle, 'consent_changed', 10, 2 );

    $this->loader->add_action( 'init', $site_health, 'schedule_refresh' );
    $this->loader->add_action( ATAI_Site_Health::REFRESH_HOOK, $site_health, 'refresh_tokens' );
    $this->loader->add_action( 'add_option_atai_api_key', $site_health, 'refresh_soon' );
    $this->loader->add_action( 'update_option_atai_api_key', $site_health, 'refresh_soon' );
    $this->loader->add_action( 'delete_option_atai_api_key', $site_health, 'refresh_soon' );
    $this->loader->add_action( 'wp_head', $site_health, 'print_verification_tags' );

    $sync    = new ATAI_Site_Health_Sync();
    $repairs = new ATAI_Repairs();
    $this->loader->add_action( 'init', $sync, 'schedule' );
    $this->loader->add_action( ATAI_Site_Health_Sync::HOOK, $sync, 'run' );
    foreach ( array( 'add_option_atai_api_key', 'update_option_atai_api_key', 'delete_option_atai_api_key' ) as $key_change ) {
      $this->loader->add_action( $key_change, $sync, 'reset' );
    }
    $this->loader->add_action( 'admin_post_atai_repairs', $settings, 'handle_repairs' );
    $this->loader->add_action( 'wp_enqueue_scripts', $repairs, 'enqueue' );
    $this->loader->add_filter( 'script_loader_tag', $repairs, 'script_tag', 10, 2 );
    $this->loader->add_filter( 'autoptimize_filter_js_exclude', $repairs, 'exclude_from_autoptimize' );
    foreach ( array( 'sgo_js_minify_exclude', 'sgo_javascript_combine_exclude', 'sgo_js_async_exclude' ) as $filter ) {
      $this->loader->add_filter( $filter, $repairs, 'exclude_handle' );
    }
  }

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    ATAI_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}
}
