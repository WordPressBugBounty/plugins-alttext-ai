<?php
/**
 * The options handling functionality of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin
 */

/**
 * Options page functionality of the plugin.
 *
 * Renders the Options page, sanitizes, stores and fetches the options.
 *
 * @package    ATAI
 * @subpackage ATAI/admin
 * @author     AltText.ai <info@alttext.ai>
 */
class ATAI_Settings {
  /**
	 * The account information returned by the API.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      array/boolean    $account    The account information.
	 */
	private $account;

  /**
	 * Last account lookup failure classification.
	 *
	 * @since    1.10.30
	 * @access   private
	 * @var      string|null    $account_error_type
	 */
	private $account_error_type;

  private $version;

  private $page_hooks = array();

  private $setup_hook;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.8.3
	 * @param      string    $version       The current version of the plugin.
	 */
	public function __construct( $version ) {
		$this->version = $version;
	}


  /**
   * Number of setup steps (Connect, Your library, Try it, Turn it on).
   */
  const SETUP_STEPS = 4;

  /**
   * Switches the setup and settings screens may autosave as one snapshot.
   */
  const PREFERENCES = array( 'atai_usage_data', 'atai_enabled', 'atai_keywords', 'atai_bulk_overwrite', 'atai_bulk_edit_guard' );

  const REFUSED_META = '_atai_refused';

  /**
   * Load account information from API, reusing a settled summary for a minute.
   *
   * Failures are never cached, so an unreachable server can't read as zero credits.
   *
   * @since 1.0.0
   * @access private
   *
   * @param bool $fresh Skip the cached summary.
   */
  private function load_account( $fresh = false ) {
    $api_key = ATAI_Utility::get_api_key();
    $this->account_error_type = null;

    if ( empty( $api_key ) ) {
      $this->account = false;
      return;
    }

    $cache_key = self::account_cache_key( $api_key );
    $cached    = ( $fresh || isset( $_GET['atai_refresh_account'] ) ) ? false : get_transient( $cache_key );
    if ( is_array( $cached ) ) {
      $this->account = $cached;
      return;
    }

    $api = new ATAI_API( $api_key );
    $this->account = $api->get_account();
    if ( false === $this->account ) {
      $this->account_error_type = $api->get_last_account_error_type();
    } elseif ( ! empty( $this->account['has_summary'] ) ) {
      set_transient( $cache_key, $this->account, MINUTE_IN_SECONDS );
      update_option( 'atai_trial_offer_credits', (int) $this->account['trial_offer_credits'], false );
    }
  }

  public static function account_cache_key( $api_key ) {
    return 'atai_account_' . md5( (string) $api_key );
  }

  public static function render_partial( $file, $vars ) {
    extract( $vars ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
    ob_start();
    require plugin_dir_path( ATAI_PLUGIN_FILE ) . 'admin/partials/' . $file;

    return ob_get_clean();
  }

  /**
   * Account state for rendering: none, invalid, unavailable or ok.
   *
   * @since 1.11.0
   * @return string
   */
  public function account_state() {
    if ( ! ATAI_Utility::get_api_key() ) {
      return 'none';
    }

    if ( false === $this->account ) {
      return 'auth' === $this->account_error_type ? 'invalid' : 'unavailable';
    }

    return empty( $this->account['has_summary'] ) ? 'unavailable' : 'ok';
  }

  public static function credits_hidden() {
    return is_multisite() && ! is_main_site() && ! is_network_admin() && get_site_option( 'atai_network_hide_credits' ) === 'yes';
  }

  /**
   * The account summary with the current credit-visibility policy applied, for HTML and JSON alike.
   *
   * @since 1.11.0
   * @return array
   */
  public function visible_account() {
    $state = $this->account_state();
    if ( self::credits_hidden() ) {
      return array( 'state' => 'managed' );
    }

    $account    = is_array( $this->account ) ? $this->account : array();
    $whitelabel = ! empty( $account['whitelabel'] );
    $view       = array(
      'state'      => $state,
      'whitelabel' => $whitelabel,
      'plan_name'  => $whitelabel ? null : ( $account['plan_name'] ?? $account['plan'] ?? null ),
    );
    if ( 'ok' !== $state ) {
      return $view;
    }

    $view += array(
      'used'        => (int) ( $account['account_usage'] ?? $account['usage'] ),
      'limit'       => (int) ( $account['account_usage_limit'] ?? $account['quota'] ),
      'available'   => (int) $account['available'],
      'renews_at'   => $account['renews_at'],
      'daily_usage' => $account['daily_usage'] ?? array(),
    );
    if ( ! $whitelabel ) {
      $view += array_intersect_key( $account, array_flip( array( 'billing_interval', 'billing_rail', 'owner_email' ) ) );
    }

    return $view;
  }

  public static function daily_rate( $daily_usage ) {
    $counts = array();
    foreach ( is_array( $daily_usage ) ? $daily_usage : array() as $row ) {
      if ( is_array( $row ) && isset( $row['images'] ) && is_numeric( $row['images'] ) ) {
        $counts[] = (float) $row['images'];
      }
    }

    return $counts ? array_sum( $counts ) / count( $counts ) : 0;
  }

  /**
   * Inline Heroicon (20px solid set) for status and actions; decorative, so hidden from screen readers.
   *
   * @since 1.11.0
   * @param string $name  Icon name.
   * @param string $class CSS classes.
   * @return string
   */
  public static function icon( $name, $class = 'atai-size-4 atai-shrink-0' ) {
    $paths = array(
      'arrow-right'          => 'M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z',
      'check'                => 'M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z',
      'check-circle'         => 'M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z',
      'exclamation-circle'   => 'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
      'exclamation-triangle' => 'M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
      'information-circle'   => 'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z',
      'key'                  => 'M8 7a5 5 0 1 1 3.61 4.804l-1.903 1.903A1 1 0 0 1 9 14H8v1a1 1 0 0 1-1 1H6v1a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-2a1 1 0 0 1 .293-.707L8.196 8.39A5.002 5.002 0 0 1 8 7Zm5-3a.75.75 0 0 0 0 1.5A1.5 1.5 0 0 1 14.5 7 .75.75 0 0 0 16 7a3 3 0 0 0-3-3Z',
      'pause'                => 'M5.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75A.75.75 0 0 0 7.25 3h-1.5ZM12.75 3a.75.75 0 0 0-.75.75v12.5c0 .414.336.75.75.75h1.5a.75.75 0 0 0 .75-.75V3.75a.75.75 0 0 0-.75-.75h-1.5Z',
      'minus'                => 'M4 10a.75.75 0 0 1 .75-.75h10.5a.75.75 0 0 1 0 1.5H4.75A.75.75 0 0 1 4 10Z',
      'cloud-arrow-up'       => 'M5.5 17a4.5 4.5 0 0 1-1.44-8.765 4.5 4.5 0 0 1 8.302-3.046 3.5 3.5 0 0 1 4.504 4.272A4 4 0 0 1 15 17H5.5Zm3.75-2.75a.75.75 0 0 0 1.5 0V9.66l1.95 2.1a.75.75 0 1 0 1.1-1.02l-3.25-3.5a.75.75 0 0 0-1.1 0l-3.25 3.5a.75.75 0 1 0 1.1 1.02l1.95-2.1v4.59Z',
      'chevron-down'         => 'M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z',
      'external'             => 'M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Zm1.944 7.253a.75.75 0 0 0 1.06.053L16.5 4.44v2.81a.75.75 0 0 0 1.5 0v-4.5a.75.75 0 0 0-.75-.75h-4.5a.75.75 0 0 0 0 1.5h2.553l-9.056 8.194a.75.75 0 0 0-.053 1.06Z',
      'bolt'                 => 'M11.983 1.907a.75.75 0 0 0-1.292-.657l-8.5 9.5A.75.75 0 0 0 2.75 12h6.572l-1.305 6.093a.75.75 0 0 0 1.292.657l8.5-9.5A.75.75 0 0 0 17.25 8h-6.572l1.305-6.093Z',
      'clock'                => 'M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z',
      'x-mark'               => 'M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z',
      'photo'                => 'M1 5.25A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25v9.5A2.25 2.25 0 0 1 16.75 17H3.25A2.25 2.25 0 0 1 1 14.75v-9.5Zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-2.69l-2.22-2.219a.75.75 0 0 0-1.06 0l-1.91 1.909.47.47a.75.75 0 1 1-1.06 1.06L6.53 8.091a.75.75 0 0 0-1.06 0l-2.97 2.97ZM12 7a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z',
      'globe'                => 'M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM4.332 8.027a6.012 6.012 0 0 1 1.912-2.706C6.512 5.73 6.974 6 7.5 6A1.5 1.5 0 0 1 9 7.5V8a2 2 0 0 0 4 0 2 2 0 0 1 1.523-1.943A5.977 5.977 0 0 1 16 10c0 .34-.028.675-.083 1H15a2 2 0 0 0-2 2v2.197A5.973 5.973 0 0 1 10 16v-2a2 2 0 0 0-2-2 2 2 0 0 1-2-2 2 2 0 0 0-1.668-1.973Z',
    );

    return sprintf(
      '<svg class="%s" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" focusable="false"><path fill-rule="evenodd" clip-rule="evenodd" d="%s"/></svg>',
      esc_attr( $class ),
      esc_attr( $paths[ $name ] )
    );
  }

  /**
   * Print an icon from icon().
   *
   * @since 1.11.0
   * @param string $name  Icon name.
   * @param string $class CSS classes.
   */
  public static function the_icon( $name, $class = 'atai-size-4 atai-shrink-0' ) {
    echo self::icon( $name, $class ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() escapes every value it prints
  }

  /**
   * Last completed setup step: 0 until connected, SETUP_STEPS once finished or skipped.
   *
   * Sites connected before setup existed count as finished.
   *
   * @since 1.11.0
   * @return int
   */
  public static function setup_step() {
    if ( ! ATAI_Utility::get_api_key() ) {
      return 0;
    }

    $step = get_option( 'atai_setup_step' );
    return false === $step ? self::SETUP_STEPS : min( self::SETUP_STEPS, (int) $step );
  }

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.8.3
	 */
	public function enqueue_styles( $hook ) {
		if ( $this->is_plugin_page( $hook ) ) {
			wp_enqueue_style( 'atai-admin', plugin_dir_url( __FILE__ ) . 'css/admin.css', array(), $this->version, 'all' );
		}
	}

  /**
   * Whether an admin_enqueue_scripts hook suffix is one of this plugin's own pages.
   *
   * @param string $hook The hook suffix of the current admin screen.
   * @return bool
   */
  public function is_plugin_page( $hook ) {
    return in_array( $hook, $this->page_hooks, true );
  }

  /**
   * Register the settings pages for the plugin.
   *
   * @since    1.0.0
	 * @access   public
   */
	public function register_settings_pages() {
    $capability = ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' );
    // Main page
		add_menu_page(
			__( 'AltText.ai WordPress Settings', 'alttext-ai' ),
			__( 'AltText.ai', 'alttext-ai' ),
			$capability,
      'atai',
      array( $this, 'render_settings_page' ),
      'dashicons-format-image'
    );

    // Settings submenu item
    $hook_suffix = add_submenu_page(
      'atai',
      __( 'Settings', 'alttext-ai' ),
      __( 'Settings', 'alttext-ai' ),
      $capability,
      'atai',
      array( $this, 'render_settings_page' ),
      10
    );
    $this->page_hooks[] = $hook_suffix;

    $this->page_hooks[] = $this->setup_hook = add_submenu_page(
      'atai',
      __( 'Set up AltText.ai', 'alttext-ai' ),
      __( 'Setup', 'alttext-ai' ),
      $capability,
      'atai-setup',
      array( $this, 'render_setup_page' )
    );

    // Bulk Generate submenu item
    if ( ATAI_Utility::get_api_key() ) {
      $hook_suffix = add_submenu_page(
        'atai',
        __( 'Bulk Generate', 'alttext-ai' ),
        __( 'Bulk Generate', 'alttext-ai' ),
        $capability,
        'atai-bulk-generate',
        array( $this, 'render_bulk_generate_page' ),
        20
      );
      $this->page_hooks[] = $hook_suffix;
    }

    // History submenu item
    if ( ATAI_Utility::get_api_key() ) {
      $hook_suffix = add_submenu_page(
        'atai',
        __( 'History', 'alttext-ai' ),
        __( 'History', 'alttext-ai' ),
        $capability,
        'atai-history',
        array( $this, 'render_history_page' ),
        30
      );
      $this->page_hooks[] = $hook_suffix;
    }

    // Sync Library page
    $hook_suffix = add_submenu_page(
      'atai',
      __( 'Sync Library', 'alttext-ai' ),
      __( 'Sync Library', 'alttext-ai' ),
      $capability,
      'atai-csv-import',
      array( $this, 'render_csv_import_page' ),
      40
    );
    $this->page_hooks[] = $hook_suffix;
	}

  /**
   * Register the network settings page.
   *
   * @since    1.10.16
   * @access   public
   */
  public function register_network_settings_page() {
    if ( ! is_multisite() ) {
      return;
    }

    $this->page_hooks[] = add_submenu_page(
      'settings.php', // Parent slug (network admin settings)
      __( 'AltText.ai Network Settings', 'alttext-ai' ),
      __( 'AltText.ai', 'alttext-ai' ),
      'manage_network_options',
      'atai-network',
      array( $this, 'render_network_settings_page' )
    );
  }

  /**
   * Register the network bulk generate page.
   *
   * @since    1.10.20
   * @access   public
   */
  public function register_network_bulk_generate_page() {
    if ( ! is_multisite() ) {
      return;
    }

    $this->page_hooks[] = add_submenu_page(
      'settings.php',
      __( 'AltText.ai Network Bulk Generate', 'alttext-ai' ),
      __( 'AltText.ai Bulk Generate', 'alttext-ai' ),
      'manage_network_options',
      'atai-network-bulk-generate',
      array( $this, 'render_network_bulk_generate_page' )
    );

    add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_network_bulk_generate_scripts' ) );
  }

  /**
   * Render the network bulk generate page.
   *
   * @since    1.10.20
   * @access   public
   */
  public function render_network_bulk_generate_page() {
    $this->load_account();
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/network-bulk-generate.php';
  }

  /**
   * Enqueue scripts for the network bulk generate page.
   *
   * @since    1.10.20
   */
  public function enqueue_network_bulk_generate_scripts( $hook ) {
    if ( strpos( $hook, 'atai-network-bulk-generate' ) === false ) {
      return;
    }
    wp_enqueue_script( 'atai-network-admin', plugin_dir_url( __FILE__ ) . 'js/network-admin.js', array( 'jquery' ), $this->version, true );
    wp_localize_script( 'atai-network-admin', 'wp_atai_network', array(
      'ajax_url' => admin_url( 'admin-ajax.php' ),
      'security' => wp_create_nonce( 'atai_network_bulk_generate' ),
    ) );
  }

  /**
   * Render the settings page.
   *
   * @since    1.0.0
	 * @access   public
   */
  public function render_settings_page() {
    // Check if installed via Woo Marketplace:
    $woo_filepath = plugin_dir_path( __FILE__ ) . "../woo.txt";
    add_option( 'atai_woo_marketplace', file_exists($woo_filepath) ? 'yes' : 'no' );

    $this->load_account();
    if ( ATAI_Utility::get_api_key() ) {
      // a site added in AltText.ai after the plugin was connected would otherwise wait for the daily refresh
      ( new ATAI_Site_Health() )->refresh_soon();
    }
    require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/settings.php';
  }

  public function render_setup_page() {
    $this->load_account();
    require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/setup.php';
  }

  /**
   * Hide Setup from the menu once access checks have run, so AltText.ai stays highlighted with no sub-item.
   *
   * @since 1.11.0
   */
  public function hide_setup_menu_item() {
    remove_submenu_page( 'atai', 'atai-setup' );
  }

  public function redirect_after_activation() {
    $user_id = get_transient( 'atai_activation_redirect' );
    if ( ! $user_id || wp_doing_ajax() ) {
      return;
    }

    delete_transient( 'atai_activation_redirect' );
    if ( (int) $user_id !== get_current_user_id() || isset( $_GET['activate-multi'] ) || is_network_admin() || ! ATAI_Utility::can_manage() || self::setup_step() > 0 ) {
      return;
    }

    wp_safe_redirect( admin_url( 'admin.php?page=atai-setup' ) );
    exit;
  }

  /**
   * Refetch the account and return it as JSON with the credit-visibility policy applied.
   *
   * @since 1.11.0
   */
  public function ajax_account() {
    self::check_ajax_permission( 'atai_account' );
    $this->load_account( true );
    wp_send_json_success( $this->visible_account() );
  }

  public function ajax_save_preferences() {
    self::check_ajax_permission( 'atai_save_preferences' );
    if ( '1' === sanitize_text_field( wp_unslash( $_POST['retry_usage_sharing'] ?? '' ) ) ) {
      $retried = ATAI_Lifecycle::retry_sharing();
      $data = array( 'usage_retry_required' => ATAI_Lifecycle::usage_retry_needed() );
      if ( ! $retried ) {
        $data['message'] = $data['usage_retry_required']
          ? __( "Couldn't restart sharing. Please try again.", 'alttext-ai' )
          : __( 'Your sharing choice changed. Refresh the page to review it.', 'alttext-ai' );
        wp_send_json_error( $data );
      }
      wp_send_json_success( $data );
    }
    $prefs = isset( $_POST['prefs'] ) && is_array( $_POST['prefs'] ) ? map_deep( wp_unslash( $_POST['prefs'] ), 'sanitize_text_field' ) : array();
    $saved = array();
    foreach ( array_intersect_key( $prefs, array_flip( self::PREFERENCES ) ) as $name => $value ) {
      $saved[ $name ] = $this->sanitize_yes_no_checkbox( $value );
      update_option( $name, $saved[ $name ] );
    }

    $saved['usage_retry_required'] = ATAI_Lifecycle::usage_retry_needed();
    wp_send_json_success( $saved );
  }

  /**
   * Key, credit and image checks; a settled image check is reused for a day.
   *
   * @since 1.11.0
   * @param bool $rerun Refetch the account and probe the images again.
   * @return array[] One line per check: id, status (pass, problem or not_run), reason.
   */
  public function site_checks( $rerun = false ) {
    $this->load_account( $rerun );
    return ATAI_Site_Checks::run( $this->account_state(), $this->visible_account(), $rerun );
  }

  /**
   * The site checks as the page first draws them: the key line from the account already loaded, the rest checking until the AJAX run lands.
   *
   * @since 1.11.0
   * @param bool $rerun_all Whether the list carries "Run checks again" (Settings).
   * @return string
   */
  public function checking_site_checks( $rerun_all = false ) {
    if ( null === $this->account ) {
      $this->load_account();
    }
    $checks = ATAI_Site_Checks::initial( $this->account_state() );
    $view   = $this->visible_account();
    $tried  = ATAI_Site_Checks::image_count();

    return self::render_partial( 'site-checks.php', array( 'checks' => $checks, 'expanded' => true, 'rerun_all' => $rerun_all, 'view' => $view, 'tried' => $tried ) );
  }

  public function ajax_site_checks() {
    self::check_ajax_permission( 'atai_site_checks' );
    $checks    = $this->site_checks( ! empty( $_POST['rerun'] ) );
    $expanded  = ! empty( $_POST['expanded'] );
    $rerun_all = ! empty( $_POST['settings'] );
    $view      = $this->visible_account();
    $html      = self::render_partial( 'site-checks.php', compact( 'checks', 'expanded', 'rerun_all', 'view' ) );

    wp_send_json_success(
      array(
        'checks' => array_map(
          function ( $check ) {
            return array_intersect_key( $check, array_flip( array( 'id', 'status', 'reason' ) ) );
          },
          $checks
        ),
        'html'   => $html,
      )
    );
  }

  /**
   * Advance first-run setup: library reviewed, samples generated, reviewed or skipped, setup finished.
   *
   * @since 1.11.0
   */
  public function handle_setup_step() {
    check_admin_referer( 'atai_setup_step' );
    if ( ! ATAI_Utility::can_manage() ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    $this->load_account();
    $do      = sanitize_key( wp_unslash( $_POST['atai_do'] ?? '' ) );
    $samples = 'library' === $do || 'samples' === $do ? $this->setup_plan()->samples() : get_option( 'atai_setup_samples' );
    if ( 'library' === $do && ! $samples ) {
      $do = 'skip_samples';
    }
    $steps = array( 'library' => 2, 'samples' => 2, 'skip_samples' => 3, 'review' => 3, 'skip_review' => 3, 'finish' => 4, 'skip_finish' => 4 );

    if ( 'samples' === $do ) {
      $attachment = new ATAI_Attachment();
      $written    = array();
      foreach ( $samples as $id ) {
        $result = $attachment->generate_alt( $id );
        if ( is_string( $result ) && ! in_array( $result, array( 'insufficient_credits', 'url_access_error' ), true ) && '' !== get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
          $written[] = $id;
        }
      }
      if ( $written ) {
        update_option( 'atai_setup_samples', $written, false );
      } else {
        delete_option( 'atai_setup_samples' );
        $do = 'samples_failed';
      }
      $this->load_account( true );
    } elseif ( 'skip_samples' === $do ) {
      update_option( 'atai_setup_samples', 'skipped', false );
    } elseif ( 'review' === $do ) {
      foreach ( (array) map_deep( wp_unslash( $_POST['atai_alt'] ?? array() ), 'sanitize_text_field' ) as $id => $text ) {
        $text = sanitize_text_field( $text );
        if ( in_array( (int) $id, (array) $samples, true ) && current_user_can( 'edit_post', $id ) && get_post_meta( $id, '_wp_attachment_image_alt', true ) !== $text ) {
          update_post_meta( $id, '_wp_attachment_image_alt', $text );
          ATAI_Selection_Plan::mark_human( $id );
        }
      }
    } elseif ( 'skip_finish' === $do ) {
      add_option( 'atai_enabled', 'yes' );
      add_option( 'atai_keywords', 'yes' );
    }

    update_option( 'atai_setup_step', max( self::setup_step(), $steps[ $do ] ?? 0 ), false );
    $pages = array( 'finish' => 'atai-bulk-generate', 'skip_finish' => 'atai', 'samples_failed' => 'atai-setup&atai_step=3&atai_samples_failed=1' );
    wp_safe_redirect( admin_url( 'admin.php?page=' . ( $pages[ $do ] ?? 'atai-setup&atai_step=' . ( ( $steps[ $do ] ?? 1 ) + 1 ) ) ) );
    exit;
  }

  /**
   * The library plan setup counts and samples from, with this account's spendable credits.
   *
   * @since 1.11.0
   * @return ATAI_Selection_Plan
   */
  public function setup_plan() {
    return new ATAI_Selection_Plan( array(), 'ok' === $this->account_state() ? $this->account['available'] : null );
  }

  /**
   * The server's plan recommendation for a backlog, or null when it can't be had.
   *
   * @since 1.11.0
   * @param int $backlog Credits the backlog needs.
   * @return array|null
   */
  public function plan_recommendation( $backlog ) {
    $backlog = absint( $backlog );
    $cached  = get_transient( 'atai_plan_recommendation' );
    if ( is_array( $cached ) && $cached['backlog'] === $backlog ) {
      return $cached['body'];
    }

    $response = atai_api_request( 'GET', '/plan_recommendation?backlog=' . $backlog );
    if ( 200 !== $response['code'] || ! isset( $response['body']['plan']['name'] ) ) {
      return null;
    }

    set_transient( 'atai_plan_recommendation', array( 'backlog' => $backlog, 'body' => $response['body'] ), HOUR_IN_SECONDS );
    return $response['body'];
  }

  /**
   * Nonce `security` and the menu capability for an AJAX action; a 403 JSON error otherwise.
   *
   * @since 1.11.0
   * @param string $action Nonce action.
   */
  public static function check_ajax_permission( $action ) {
    check_ajax_referer( $action, 'security' );
    if ( ! ATAI_Utility::can_manage() ) {
      wp_send_json_error( __( 'Insufficient permissions.', 'alttext-ai' ), 403 );
    }
  }

  /**
   * Render the network settings page.
   *
   * @since    1.10.16
   * @access   public
   */
  public function render_network_settings_page() {
    if ( get_site_option( 'atai_network_api_key' ) === 'yes' ) {
      $this->load_account();
    }
    require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/network-settings.php';
  }

  /**
   * Render the bulk generate page.
   *
   * @since    1.0.0
	 * @access   public
   */
  public function render_bulk_generate_page() {
    $this->load_account( isset( $_GET['atai_checkout'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $checkout = ATAI_Checkout::arrive( wp_unslash( $_GET ), $this->account ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/bulk-generate.php';
  }

  /**
   * Render the history page.
   *
   * @since    1.4.1
	 * @access   public
   */
  public function render_history_page() {
    $this->load_account();
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/history.php';
  }

  /**
   * Render the CSV import page.
   *
   * @since    1.1.0
	 * @access   public
   */
  public function render_csv_import_page() {
    $this->load_account();
    require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/csv-import.php';
  }

  /**
   * Filter the capability required to save settings.
   *
   * @since    1.10.13
   * @access   public
   * @param    string    $capability    The default capability (manage_options).
   * @return   string    The configured capability.
   */
  public function filter_settings_capability( $capability ) {
    return ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' );
  }

  /**
   * Register setting group.
   *
   * @since    1.0.0
	 * @access   public
   */
  public function register_settings() {
    register_setting(
			'atai-settings',
			'atai_api_key',
      array(
        'default'           => '',
      )
		);

    // Network API key option (multisite only)
    if ( is_multisite() && is_super_admin() ) {
      register_setting(
        'atai-settings',
        'atai_network_api_key',
        array(
          'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
          'default'           => 'no',
        )
      );
      
      register_setting(
        'atai-settings',
        'atai_network_all_settings',
        array(
          'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
          'default'           => 'no',
        )
      );
    }

    register_setting(
			'atai-settings',
      'atai_lang',
      array(
        'default'           => 'en',
      )
    );

    register_setting(
			'atai-settings',
      'atai_model_name',
      array(
        'default'           => null,
      )
    );

    register_setting(
			'atai-settings',
      'atai_force_lang',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_wpml_enabled_languages',
      array(
        'sanitize_callback' => array( $this, 'sanitize_wpml_enabled_languages' ),
      )
    );

    register_setting(
			'atai-settings',
      'atai_update_title',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_update_caption',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_update_description',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_enabled',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'yes',
      )
    );

    register_setting(
			'atai-settings',
      'atai_skip_filenotfound',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_keywords',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'yes',
      )
    );

    register_setting(
			'atai-settings',
      'atai_keywords_title',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_admin_capability',
      array(
        'sanitize_callback' => 'sanitize_key',
        'default'           => 'manage_options',
      )
    );

    register_setting(
			'atai-settings',
      'atai_ecomm',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'yes',
      )
    );

    register_setting(
			'atai-settings',
      'atai_ecomm_title',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_public',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
      )
    );

    register_setting(
			'atai-settings',
      'atai_alt_prefix',
      array(
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
      )
    );

    register_setting(
			'atai-settings',
      'atai_alt_suffix',
      array(
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
      )
    );

    register_setting(
			'atai-settings',
      'atai_alt_affix_no_space',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_gpt_prompt',
      array(
        'sanitize_callback' => array( $this, 'sanitize_gpt_prompt' ),
        'default'           => '',
      )
    );

    register_setting(
			'atai-settings',
      'atai_type_extensions',
      array(
        'sanitize_callback' => array( $this, 'sanitize_file_extension_list' ),
        'default'           => '',
      )
    );

    register_setting(
			'atai-settings',
      'atai_excluded_post_types',
      array(
        'sanitize_callback' => array( $this, 'sanitize_post_type_list' ),
        'default'           => '',
      )
    );

    register_setting(
			'atai-settings',
      'atai_no_credit_warning',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
      'atai-settings',
      'atai_usage_data',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_bulk_refresh_overwrite',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_bulk_refresh_external',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_refresh_src_attr',
      array(
        'sanitize_callback' => array( $this, 'sanitize_refresh_src_field' ),
        'default'           => 'src',
      )
    );

    register_setting(
			'atai-settings',
      'atai_wp_generate_metadata',
      array(
        'sanitize_callback' => array( $this, 'sanitize_yes_no_checkbox' ),
        'default'           => 'no',
      )
    );

    register_setting(
			'atai-settings',
      'atai_timeout',
      array(
        'default'           => '20',
      )
    );

    register_setting(
      'atai-settings',
      'atai_admin_capability',
      array(
        'default'           => 'manage_options',
        'sanitize_callback' => array( $this, 'sanitize_admin_capability' )
      )
    );
  }

  /**
   * Sanitizes a checkbox input to ensure it is either 'yes' or 'no'.
   *
   * This function is designed to handle checkbox inputs where the value
   * represents a binary choice like 'yes' or 'no'. If the input is 'yes',
   * it returns 'yes', otherwise it defaults to 'no'.
   *
   * @since 1.0.41
   * @access public
   *
   * @param string $input The checkbox input value.
   *
   * @return string Returns 'yes' if input is 'yes', otherwise returns 'no'.
   */
  public function sanitize_yes_no_checkbox( $input ) {
    return $input === 'yes' ? 'yes' : 'no';
  }

  /**
   * Sanitize the WPML enabled languages array.
   *
   * @since 1.10.31
   * @access public
   *
   * @param mixed $input The submitted languages array.
   * @return array Sanitized array of language codes.
   */
  public function sanitize_wpml_enabled_languages( $input ) {
    if ( null === $input || '' === $input ) {
      return array();
    }
    if ( ! is_array( $input ) ) {
      return array();
    }
    $active_languages = apply_filters( 'wpml_active_languages', NULL );
    $valid_codes = is_array( $active_languages ) ? array_keys( $active_languages ) : array();
    $sanitized = array_map( 'sanitize_text_field', $input );
    $sanitized = array_map( 'trim', $sanitized );
    $sanitized = array_filter( $sanitized, 'strlen' );
    $sanitized = array_values( array_unique( $sanitized ) );
    if ( ! empty( $valid_codes ) ) {
      $sanitized = array_values( array_intersect( $sanitized, $valid_codes ) );
    }
    return $sanitized;
  }

  /**
   * Determine whether the current request is saving the plugin settings form.
   *
   * @since 1.10.31
   * @access private
   *
   * @return bool
   */
  private function is_atai_settings_submission() {
    return isset( $_POST['option_page'], $_POST['action'] ) &&
      $_POST['option_page'] === 'atai-settings' &&
      $_POST['action'] === 'update';
  }

  /**
   * Preserve WPML enabled languages when the checklist is not present in the form.
   *
   * When the WPML section is hidden (e.g. Polylang-only site), the checkbox array
   * won't be in $_POST and WordPress would overwrite the value. This hook preserves
   * the old value unless the sentinel field confirms the checklist was rendered.
   *
   * @since 1.10.31
   * @access public
   *
   * @param mixed $value     The new value.
   * @param mixed $old_value The old value.
   * @param string $option   The option name.
   * @return mixed
   */
  public function preserve_wpml_enabled_languages( $value, $old_value, $option ) {
    if ( ! $this->is_atai_settings_submission() ) {
      return $value;
    }

    if ( empty( $_POST['atai_wpml_enabled_languages_present'] ) ) {
      return $old_value;
    }
    if ( ! isset( $_POST['atai_wpml_enabled_languages'] ) ) {
      return array();
    }
    return $value;
  }

  /**
   * Determine whether this request is running on a subsite with network-wide settings locked.
   *
   * @since 1.10.31
   * @access private
   *
   * @return bool
   */
  private function is_network_settings_locked_subsite() {
    return is_multisite() && ! is_main_site() && get_site_option( 'atai_network_all_settings' ) === 'yes';
  }

  /**
   * Determine whether the API key is locked on this subsite.
   *
   * @since 1.10.31
   * @access private
   *
   * @return bool
   */
  private function is_network_api_key_locked_subsite() {
    return is_multisite() && ! is_main_site() && (
      get_site_option( 'atai_network_all_settings' ) === 'yes' ||
      get_site_option( 'atai_network_api_key' ) === 'yes'
    );
  }

  /**
   * Return the settings that should follow network-wide sharing.
   *
   * Site-local options are intentionally excluded so subsites can keep their own
   * runtime state where needed.
   *
   * @since 1.10.31
   * @access private
   *
   * @return array
   */
  private function get_network_controlled_option_defaults() {
    return array(
      'atai_api_key'                => '',
      'atai_lang'                   => 'en',
      'atai_model_name'             => '',
      'atai_force_lang'             => 'no',
      'atai_update_title'           => 'no',
      'atai_update_caption'         => 'no',
      'atai_update_description'     => 'no',
      'atai_enabled'                => 'yes',
      'atai_skip_filenotfound'      => 'no',
      'atai_keywords'               => 'yes',
      'atai_keywords_title'         => 'no',
      'atai_ecomm'                  => 'yes',
      'atai_ecomm_title'            => 'no',
      'atai_alt_prefix'             => '',
      'atai_alt_suffix'             => '',
      'atai_alt_affix_no_space'     => 'no',
      'atai_gpt_prompt'             => '',
      'atai_type_extensions'        => '',
      'atai_excluded_post_types'    => '',
      'atai_bulk_refresh_overwrite' => 'no',
      'atai_bulk_refresh_external'  => 'no',
      'atai_refresh_src_attr'       => 'src',
      'atai_wp_generate_metadata'   => 'no',
      'atai_timeout'                => '20',
      'atai_public'                 => 'no',
      'atai_no_credit_warning'      => 'no',
      'atai_admin_capability'       => 'manage_options',
    );
  }

  /**
   * Prevent subsites from overwriting network-controlled settings.
   *
   * @since 1.10.31
   * @access public
   *
   * @param mixed  $value     The new value.
   * @param string $option    The option name.
   * @param mixed  $old_value The current value.
   * @return mixed
   */
  public function preserve_network_controlled_setting( $value, $option, $old_value ) {
    if ( strpos( $option, 'atai_' ) !== 0 ) {
      return $value;
    }

    if ( ! $this->is_network_settings_locked_subsite() ) {
      return $value;
    }

    if ( ! array_key_exists( $option, $this->get_network_controlled_option_defaults() ) ) {
      return $value;
    }

    return $old_value;
  }

  /**
   * Sanitizes a string with an ensured default if blank.
   *
   * @since 1.9.2
   * @access public
   *
   * @param string $input The string to sanitize
   *
   * @return string Returns sanitized string with default applied.
   */
  public function sanitize_refresh_src_field( $input ) {
    if ( empty($input) ) {
      $input = 'src';
    }

    return sanitize_text_field($input);
  }

  /**
   * Sanitize the admin capability setting.
   *
   * @since 1.10.0
   * @access public
   *
   * @param string $capability The capability to sanitize.
   * @return string Sanitized capability.
   */
  public function sanitize_admin_capability( $capability ) {
    $valid_capabilities = array(
      'manage_options',    // Administrators only
      'edit_others_posts', // Editors and Administrators
      'publish_posts',     // Authors, Editors and Administrators (not Contributors)
      'read'               // All logged-in users
    );

    // If the submitted capability is not in our valid list, default to 'manage_options'
    if ( ! in_array( $capability, $valid_capabilities, true ) ) {
      return 'manage_options';
    }

    return $capability;
  }

  /**
   * Sanitizes a file extension list to ensure it does not contain leading dots.
   *
   * @since 1.0.43
   * @access public
   *
   * @param string $input The file extension list string. Example: "jpg, .webp"
   *
   * @return string Returns the string with dots removed.
   */
  public function sanitize_file_extension_list( $input ) {
    return sanitize_text_field( str_replace( '.', '', strtolower( $input ) ) );
  }

  /**
   * Sanitizes a post type list to ensure it contains valid post type names.
   *
   * @since 1.10.2
   * @access public
   *
   * @param string $input The post type list string. Example: "proof, submission"
   *
   * @return string Returns the sanitized post type list.
   */
  public function sanitize_post_type_list( $input ) {
    if ( empty( $input ) ) {
      return '';
    }
    
    $post_types = array_map( 'trim', explode( ',', $input ) );
    $sanitized_post_types = array_map( 'sanitize_key', $post_types );
    $filtered_post_types = array_filter( $sanitized_post_types );
    
    return implode( ',', $filtered_post_types );
  }

  /**
   * Sanitizes a Final Pass prompt to ensure it contains the {{AltText} macro and isn't too long.
   *
   * @since 1.2.4
   * @access public
   *
   * @param string $input The text of the GPT prompt.
   *
   * @return string Returns the prompt string if valid, otherwise an empty string.
   */
  public function sanitize_gpt_prompt( $input ) {
    if ( strlen($input) > 512 || strpos($input, "{{AltText}}") === false ) {
      return '';
    }
    else {
      return sanitize_textarea_field($input);
    }
  }

  /**
   * Add or delete API key.
   *
   * @since 1.0.0
   * @access public
   */
  public function save_api_key( $api_key, $old_api_key ) {
    if ( $this->is_network_api_key_locked_subsite() ) {
      return $old_api_key;
    }

    $delete = is_null( $api_key );

    if ( $delete ) {
      delete_option( 'atai_api_key' );
      
      // If this is a multisite and we're a network admin, also update the network setting
      if ( is_multisite() && is_super_admin() ) {
        update_site_option( 'atai_network_api_key', 'no' );
      }
    }

    if ( empty( $api_key ) ) {
      if ( ! empty( $old_api_key ) ) {
        update_option( 'atai_setup_step', 0, false );
        if ( function_exists( 'add_settings_error' ) ) {
          add_settings_error( 'atai_api_key_cleared', '', __( 'API key cleared.', 'alttext-ai' ), 'success' );
        }
      }
      return $api_key;
    }

    if ( $api_key === '*********' ) {
      return $old_api_key;
    }

    $api = new ATAI_API( $api_key );

    $account = $api->get_account();
    if ( ! $account ) {
      $message = ( 'auth' === $api->get_last_account_error_type() )
        ? esc_html__( 'Your API key is not valid.', 'alttext-ai' )
        : esc_html__( 'Unable to verify your API key right now. Please check your connection and try again.', 'alttext-ai' );
      if ( function_exists( 'add_settings_error' ) ) {
        add_settings_error( 'invalid-api-key', '', $message );
      }
      set_transient( 'atai_key_error_' . get_current_user_id(), $message, 10 * MINUTE_IN_SECONDS );
      return false;
    }

    delete_transient( 'atai_key_error_' . get_current_user_id() );
    if ( empty( $old_api_key ) || false !== get_option( 'atai_setup_step' ) ) {
      update_option( 'atai_setup_step', max( 1, (int) get_option( 'atai_setup_step', 0 ) ), false );
    }

    // Check if the network API key option is set and save it
    if ( is_multisite() && is_super_admin() ) {
      if ( isset( $_POST['atai_network_api_key'] ) ) {
        $network_api_key = $_POST['atai_network_api_key'] === 'yes' ? 'yes' : 'no';
        update_site_option( 'atai_network_api_key', $network_api_key );
      }
      
      if ( isset( $_POST['atai_network_all_settings'] ) ) {
        $network_all_settings = $_POST['atai_network_all_settings'] === 'yes' ? 'yes' : 'no';
        update_site_option( 'atai_network_all_settings', $network_all_settings );
        
        // If enabled, sync all settings to network option for later use by subsites
        if ( $network_all_settings === 'yes' ) {
          $this->sync_settings_to_network();
        }
      }
    }

    if ( function_exists( 'add_settings_error' ) ) {
      $message = __( 'API Key saved. Pro tip: Add alt text to all your existing images with our <a href="%s" class="atai-font-medium atai-text-primary-600 hover:atai-text-primary-500">Bulk Generate</a> feature!', 'alttext-ai' );
      $message = sprintf( $message, admin_url( 'admin.php?page=atai-bulk-generate' ) );
      add_settings_error( 'atai_api_key_updated', '', $message, 'updated' );
    }

    return $api_key;
  }

  /**
   * Sync settings from the main site to the network.
   *
   * Uses explicit defaults to avoid propagating unset options as false,
   * which could lock users out or change behavior unexpectedly on subsites.
   *
   * @since    1.10.16
   * @access   private
   */
  private function sync_settings_to_network() {
    if ( ! is_multisite() || ! is_main_site() ) {
      return;
    }

    // Settings with their defaults - prevents false from being stored for unset options.
    // Site-local options are intentionally excluded here even when all settings are shared.
    $settings_with_defaults = $this->get_network_controlled_option_defaults();

    // Create a network_settings array with values from the main site (with defaults)
    $network_settings = array();
    foreach ( $settings_with_defaults as $option_name => $default ) {
      $network_settings[ $option_name ] = get_option( $option_name, $default );
    }

    // Save all settings to the network options
    update_site_option( 'atai_network_settings', $network_settings );
  }

  /**
   * Refresh network settings cache when a setting is updated.
   *
   * This ensures subsites get fresh values when the main site changes settings.
   *
   * @since    1.10.16
   * @access   public
   * @param    string    $option    The option name that was updated.
   */
  public function maybe_refresh_network_settings( $option ) {
    // Only process our plugin's options (all start with 'atai_')
    if ( strpos( $option, 'atai_' ) !== 0 ) {
      return;
    }

    // Only refresh if we're on the main site, multisite is enabled, and network settings are active
    if ( ! is_multisite() || ! is_main_site() ) {
      return;
    }

    $network_all_settings = get_site_option( 'atai_network_all_settings' );
    if ( $network_all_settings === 'yes' ) {
      $this->sync_settings_to_network();
    }
  }

  /**
   * Handle network settings update.
   *
   * @since    1.10.16
   * @access   public
   */
  public function handle_network_settings_update() {
    if ( ! is_multisite() || ! is_network_admin() ) {
      return;
    }

    // Verify user has permission to manage network options
    if ( ! current_user_can( 'manage_network_options' ) ) {
      wp_die( esc_html__( 'You do not have permission to manage network settings.', 'alttext-ai' ) );
    }

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonces should not be sanitized before verification
    if ( ! isset( $_POST['atai_network_settings_nonce'] ) || ! wp_verify_nonce( $_POST['atai_network_settings_nonce'], 'atai_network_settings_nonce' ) ) {
      wp_die( esc_html__( 'Security check failed.', 'alttext-ai' ) );
    }

    // Update network API key setting
    $network_api_key = isset( $_POST['atai_network_api_key'] ) ? 'yes' : 'no';
    update_site_option( 'atai_network_api_key', $network_api_key );

    // Update network all settings option
    $network_all_settings = isset( $_POST['atai_network_all_settings'] ) ? 'yes' : 'no';
    update_site_option( 'atai_network_all_settings', $network_all_settings );
    
    // Update network hide credits option
    $network_hide_credits = isset( $_POST['atai_network_hide_credits'] ) ? 'yes' : 'no';
    update_site_option( 'atai_network_hide_credits', $network_hide_credits );

    // Sync settings from main site to network options if enabled
    if ( $network_all_settings === 'yes' || $network_api_key === 'yes' ) {
      $this->sync_settings_to_network();
    }

    // Redirect back to the network settings page with a success message
    wp_safe_redirect( add_query_arg( 'updated', 'true', network_admin_url( 'settings.php?page=atai-network' ) ) );
    exit;
  }

  /**
   * Clear error logs on load
   *
   * @since 1.0.0
   * @access public
   */
  public function clear_error_logs() {
    if ( ! isset( $_GET['atai_action'] ) ) {
      return;
    }

    if ( $_GET['atai_action'] !== 'clear-error-logs' ) {
      return;
    }

    // Check user has permission
    $required_capability = ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' );
    if ( ! current_user_can( $required_capability ) ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    // Verify CSRF nonce
    if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'atai_clear_error_logs' ) ) {
      wp_die(
        esc_html__( 'Security verification failed. Please refresh the page and try again.', 'alttext-ai' ),
        esc_html__( 'AltText.ai', 'alttext-ai' ),
        array( 'back_link' => true )
      );
    }

    delete_option( 'atai_error_logs' );
    wp_safe_redirect( add_query_arg( 'atai_action', false ) );
    exit;
  }

  /**
   * The one credit notice for this user and site right now, including key limit and refused uploads, or null.
   *
   * Reads the current account and visibility policy, never a stored flag, so a refill or new period shows at once.
   *
   * @since 1.11.0
   * @param bool $with_refused Also count refused uploads that still need alt text.
   * @return array|null
   */
  public function credit_notice( $with_refused = true ) {
    $this->load_account();
    $view = $this->visible_account();
    if ( 'ok' !== $view['state'] || 'yes' === ATAI_Utility::get_setting( 'atai_no_credit_warning' ) ) {
      return null;
    }

    $wl      = $view['whitelabel'];
    $out     = $view['available'] <= 0;
    $percent = $view['limit'] > 0 ? (int) floor( $view['used'] / $view['limit'] * 100 ) : 0;
    $period  = (string) ( $view['renews_at'] ?? 'none' );
    $refused = $with_refused ? self::refused_ids() : array();
    $kind    = null;
    if ( $out && null !== $this->account['key_usage_limit'] && $view['used'] < $view['limit'] ) {
      $kind = 'key_limit';
    } elseif ( $out && $wl ) {
      $kind = 'out_managed';
    } elseif ( $out && 'none' === ( $view['billing_rail'] ?? 'none' ) ) {
      $kind = 'free';
    } elseif ( $out ) {
      $kind = 'out';
    } elseif ( $percent >= 80 && get_user_option( 'atai_credit_notice_dismissed' ) !== $period ) {
      $kind = 'low';
    } elseif ( $refused ) {
      $kind = 'refused';
    } elseif ( $with_refused ) {
      return null;
    }

    $links  = $wl || null === $kind ? null : self::credits_link();
    $buy    = $links['credits'] ?? null;
    $notice = array(
      'kind'        => $kind,
      'out'         => $out,
      'credits_url' => $buy,
      'refused'     => $refused,
      'period'      => $period,
      'tone'        => 'warning',
      'message'     => '',
      'actions'     => array(),
      'dismissible' => false,
    );

    if ( 'key_limit' === $kind ) {
      $notice['message'] = sprintf( __( "This site's key has used all %1\$s of its %2\$s credits. Your account still has credits, so you don't need to buy more.", 'alttext-ai' ), number_format_i18n( $this->account['key_usage'] ), number_format_i18n( $this->account['key_usage_limit'] ) );
      $notice['actions'] = $wl ? array() : array( __( 'Raise the limit', 'alttext-ai' ) => 'https://alttext.ai/account/api_keys' );
    } elseif ( 'out_managed' === $kind ) {
      $notice['message'] = __( "You're out of credits for this period. New uploads won't get alt text until your credits renew or your provider adds more.", 'alttext-ai' );
    } elseif ( 'free' === $kind ) {
      $notice['message'] = sprintf( __( "You've used your %s free credits.", 'alttext-ai' ), number_format_i18n( $view['limit'] ) );
      $notice['actions'] = array( __( 'See plans', 'alttext-ai' ) => $links['plans'] );
    } elseif ( 'out' === $kind ) {
      $notice['message'] = $view['renews_at']
        ? sprintf( __( "You're out of credits for this period. New uploads won't get alt text until your credits renew on %s or you add more.", 'alttext-ai' ), date_i18n( 'M j', strtotime( $view['renews_at'] ) ) )
        : __( "You're out of credits for this period. New uploads won't get alt text until you add more.", 'alttext-ai' );
      $notice['actions'] = array( __( 'Add credits', 'alttext-ai' ) => $buy, __( 'Upgrade plan', 'alttext-ai' ) => $links['plans'] );
    } elseif ( 'low' === $kind ) {
      $rate     = self::daily_rate( $view['daily_usage'] );
      $runs_out = $rate > 0 ? time() + (int) floor( $view['available'] / $rate ) * DAY_IN_SECONDS : false;
      $notice['message'] = sprintf( __( "You've used %1\$s%% of this period's credits (%2\$s of %3\$s).", 'alttext-ai' ), number_format_i18n( $percent ), number_format_i18n( $view['used'] ), number_format_i18n( $view['limit'] ) );
      if ( $runs_out && ( ! $view['renews_at'] || $runs_out < strtotime( $view['renews_at'] ) ) ) {
        $notice['message'] .= ' ' . sprintf( __( "At your pace you'll run out around %s.", 'alttext-ai' ), date_i18n( 'M j', $runs_out ) );
      }
      $notice['tone']        = 'warning';
      $notice['dismissible'] = true;
      $notice['actions']     = $wl ? array() : array( __( 'Add credits', 'alttext-ai' ) => $buy );
    } elseif ( 'refused' === $kind ) {
      $notice['tone'] = 'info';
    }

    return $notice;
  }

  /**
   * Where "Add credits" and the plan buttons go, carrying the checkout handoff.
   *
   * @since 1.11.0
   * @return array{plans:string,credits:string}
   */
  private static function credits_link() {
    return ATAI_Checkout::links();
  }

  public static function refused_ids() {
    global $wpdb;
    $ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} r ON r.post_id = p.ID AND r.meta_key = %s LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_wp_attachment_image_alt' WHERE p.post_type = 'attachment' AND p.post_status = 'inherit' AND TRIM(COALESCE(a.meta_value, '')) = '' ORDER BY p.ID DESC", self::REFUSED_META ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

    return array_values(
      array_filter(
        array_map( 'intval', $ids ),
        function ( $id ) {
          return current_user_can( 'edit_post', $id );
        }
      )
    );
  }

  public static function forget_account() {
    delete_transient( self::account_cache_key( ATAI_Utility::get_api_key() ) );
  }

  /**
   * Show the credit notice on AltText.ai pages (except setup) and the Media Library.
   *
   * @since 1.0.20
   */
  public function display_insufficient_credits_notice() {
    global $hook_suffix;

    $screen = 'upload.php' === $hook_suffix || ( $this->is_plugin_page( $hook_suffix ) && $this->setup_hook !== $hook_suffix );
    if ( ! $screen || ! ATAI_Utility::can_manage() ) {
      return;
    }

    $notice = $this->credit_notice();
    $bulk   = get_plugin_page_hookname( 'atai-bulk-generate', 'atai' ) === $hook_suffix;
    if ( $notice && $bulk && ( ( 'free' === $notice['kind'] && self::trial_out_card_shown() ) || self::paused_run_shown() ) ) {
      return;
    }
    if ( $notice ) {
      require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/credit-notice.php';
    }
  }

  /**
   * Bulk Generate shows a paused run card, which carries its own fix, so the credit notice stays off that page.
   *
   * @since 1.11.0
   * @return bool
   */
  public static function paused_run_shown() {
    $run = ATAI_Bulk_Run::read();

    return is_array( $run ) && ATAI_Bulk_Run::STATUS_PAUSED === $run['status'];
  }

  /**
   * Bulk Generate swaps its plan for the out-of-free-credits card when no run or results view takes the page.
   *
   * @since 1.11.0
   * @return bool
   */
  public static function trial_out_card_shown() {
    $run      = ATAI_Bulk_Run::read();
    $coverage = ATAI_Coverage::cached();
    $filtered = array_filter( array( 'atai_attached', 'atai_only_new', 'atai_wc_products', 'atai_wc_only_featured' ), function ( $param ) {
      return '1' === sanitize_text_field( wp_unslash( $_GET[ $param ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    } );
    return ! $filtered && $coverage['total'] > $coverage['with_alt'] && ! is_wp_error( $run ) && ! ATAI_Bulk_Run::active( $run ) && ! isset( $_GET['atai_results'] ) && ! isset( $_GET['atai_batch_id'] ) && ! isset( $_GET['intent'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
  }

  /**
   * Dismiss the 80% notice for this user until the billing period changes; the out-of-credits notice ignores it.
   *
   * @since 1.11.0
   */
  public function dismiss_credit_notice() {
    check_ajax_referer( 'atai_insufficient_credits_notice', 'security' );
    $notice = $this->credit_notice( false );
    if ( $notice && $notice['dismissible'] ) {
      update_user_option( get_current_user_id(), 'atai_credit_notice_dismissed', $notice['period'] );
    }

    wp_send_json_success();
  }

  /**
   * Point a site without a key back to setup, on AltText.ai pages and the Media Library.
   *
   * Settings shows its own card and setup is the destination, so neither repeats it. Not dismissible.
   *
   * @since 1.2.1
   */
  public function display_api_key_missing_notice() {
    global $hook_suffix;

    if ( ATAI_Utility::get_api_key() || ! ATAI_Utility::can_manage() ) {
      return;
    }

    $own_screen = $this->is_plugin_page( $hook_suffix ) && ! in_array( $hook_suffix, array( 'toplevel_page_atai', $this->setup_hook ), true );
    if ( 'upload.php' !== $hook_suffix && ! $own_screen ) {
      return;
    }

    printf(
      '<div class="notice notice-info atai-credit-notice" role="region" aria-label="%1$s"><div class="atai-credit-notice__body">%6$s<div class="atai-credit-notice__text"><p><strong>%2$s</strong> %3$s</p></div><div class="atai-credit-notice__actions"><a class="button button-primary" href="%4$s">%5$s</a></div></div></div>',
      esc_attr__( 'AltText.ai setup notice', 'alttext-ai' ),
      esc_html__( 'Finish setting up AltText.ai.', 'alttext-ai' ),
      esc_html( sprintf( __( "You're on step %1\$s of %2\$s.", 'alttext-ai' ), number_format_i18n( 1 ), number_format_i18n( self::SETUP_STEPS ) ) ),
      esc_url( admin_url( 'admin.php?page=atai-setup' ) ),
      esc_html__( 'Continue setup', 'alttext-ai' ),
      self::icon( 'information-circle', 'atai-credit-notice__icon' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() escapes every value it prints
    );
  }

  /**
   * The first admin page load after updating from before 1.11 offers a connected, set-up site the new library-first setup.
   *
   * @since 1.11.0
   */
  public function detect_update() {
    $seen = get_option( 'atai_version' );
    if ( ATAI_VERSION === $seen ) {
      return;
    }

    update_option( 'atai_version', ATAI_VERSION );
    if ( version_compare( (string) $seen, '1.11.0', '<' ) && ATAI_Utility::get_api_key() && self::setup_step() >= self::SETUP_STEPS ) {
      update_option( 'atai_update_notice', 1, false );
    }
  }

  /**
   * The update notice, once per user, on AltText.ai pages and the Media Library while images are missing alt text; unfinished setup shows its own notice instead.
   *
   * @since 1.11.0
   */
  public function display_update_notice() {
    global $hook_suffix;

    $missing = get_option( 'atai_update_notice' );
    $screen  = 'upload.php' === $hook_suffix || ( $this->is_plugin_page( $hook_suffix ) && $this->setup_hook !== $hook_suffix );
    if ( false === $missing || ! $screen || get_user_option( 'atai_update_dismissed' ) || self::setup_step() < self::SETUP_STEPS || ! ATAI_Utility::can_manage() ) {
      return;
    }

    $live    = ATAI_Coverage::cached();
    $missing = $live['total'] - $live['with_alt'];
    if ( $missing < 1 ) {
      return;
    }

    require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/update-notice.php';
  }

  /**
   * admin-post `atai_dismiss`: either button on the update notice or the review ask dismisses it for this user for good.
   *
   * @since 1.11.0
   */
  public function handle_dismiss() {
    check_admin_referer( 'atai_dismiss' );
    $notice = sanitize_key( wp_unslash( $_POST['notice'] ?? '' ) );
    $go     = array( 'review' => 'https://wordpress.org/support/plugin/alttext-ai/reviews/#new-post', 'update' => admin_url( 'admin.php?page=atai-setup&atai_step=2' ) );
    if ( ! isset( $go[ $notice ] ) || ! ATAI_Utility::can_manage() ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    update_user_option( get_current_user_id(), 'atai_' . $notice . '_dismissed', ATAI_VERSION );
    wp_redirect( empty( $_POST['go'] ) ? ( wp_get_referer() ?: admin_url( 'admin.php?page=atai' ) ) : $go[ $notice ] ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- WordPress.org reviews
    exit;
  }

  public function handle_repairs() {
    check_admin_referer( 'atai_repairs' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'You do not have permission to perform this action.', 'alttext-ai' ) );
    }

    $do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
    if ( 'pause' === $do || 'resume' === $do ) {
      ATAI_Site_Health_Sync::set_paused( 'pause' === $do );
    } elseif ( 'sync' === $do ) {
      ATAI_Site_Health_Sync::run( true );
    } elseif ( 'dismiss' === $do ) {
      delete_option( ATAI_Site_Health_Sync::NOTICE_OPTION );
    }
    wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=atai' ) );
    exit;
  }

  /**
   * Remove the "api_key_missing" query arg from the URL.
   *
   * @since 1.2.1
   */
  public function remove_api_key_missing_param() {
    if ( ! isset( $_GET['api_key_missing'] ) ) {
      return;
    }

    $api_key = ATAI_Utility::get_api_key();

    if ( empty( $api_key ) ) {
      return;
    }

    $current_url = ( is_ssl() ? 'https://' : 'http://' ) . wp_parse_url(home_url(), PHP_URL_HOST) . sanitize_url($_SERVER['REQUEST_URI']);
    $updated_url = remove_query_arg( 'api_key_missing', $current_url );

    if ( $current_url !== $updated_url ) {
      wp_safe_redirect( $updated_url );
      exit;
    }
  }

  public function ajax_update_public_setting() {
    // Verify nonce
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), 'atai_update_public_setting' ) ) {
      wp_send_json_error( __( 'Security check failed.', 'alttext-ai' ) );
    }

    // Check user capabilities using configured capability
    $required_capability = ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' );
    if ( ! current_user_can( $required_capability ) ) {
      wp_send_json_error( __( 'Insufficient permissions.', 'alttext-ai' ) );
    }

    // Sanitize and update the setting
    $atai_public = sanitize_text_field( $_POST['atai_public'] ?? 'no' );
    $atai_public = in_array( $atai_public, array( 'yes', 'no' ) ) ? $atai_public : 'no';
    
    update_option( 'atai_public', $atai_public );
    
    wp_send_json_success( array(
      'message' => __( 'Setting updated successfully.', 'alttext-ai' ),
      'new_value' => $atai_public
    ) );
  }
}
