<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    ATAI
 * @subpackage ATAI/admin
 * @author     AltText.ai <info@alttext.ai>
 */
class ATAI_Admin {
	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	private $settings;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string           $plugin_name    The name of this plugin.
	 * @param      string           $version        The version of this plugin.
	 * @param      ATAI_Settings    $settings       Knows which admin pages are the plugin's own.
	 */
	public function __construct( $plugin_name, $version, $settings ) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
		$this->settings = $settings;
	}

	/**
	 * Load the media stylesheet and admin script on the plugin's pages and the core screens its features extend.
	 *
	 * @since    1.0.0
	 * @param    string    $hook    The hook suffix of the current admin screen.
	 */
	public function enqueue_assets( $hook ) {
		if ( $this->settings->is_plugin_page( $hook ) || in_array( $hook, array( 'upload.php', 'post.php', 'post-new.php' ), true ) ) {
			$this->enqueue_media_assets();
		} elseif ( 'edit.php' === $hook ) {
			$this->register_assets();
			wp_enqueue_script( $this->plugin_name );
		}
	}

	/**
	 * Follow core's media modal onto any screen that opens it.
	 *
	 * @since    1.11.0
	 */
	public function enqueue_media_assets() {
		$this->register_assets();
		wp_enqueue_style( 'atai-global' );
		wp_enqueue_script( $this->plugin_name );
	}

	public function enqueue_image_block_guard() {
		if ( function_exists( 'wp_is_client_side_media_processing_enabled' ) && wp_is_client_side_media_processing_enabled() ) {
			wp_enqueue_script( 'atai-image-block', plugin_dir_url( __FILE__ ) . 'js/image-block.js', array( 'wp-data', 'wp-element', 'wp-hooks', 'wp-upload-media' ), $this->version, true );
		}
	}

	private function register_assets() {
		if ( wp_script_is( $this->plugin_name, 'registered' ) ) {
			return;
		}

		wp_register_style( 'atai-global', plugin_dir_url( __FILE__ ) . 'css/atai-global.css', array(), $this->version, 'all' );
		wp_register_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/admin.js', array( 'wp-i18n', 'jquery' ), $this->version, true );
    wp_localize_script( $this->plugin_name, 'wp_atai', array(
      'ajax_url'                                => admin_url( 'admin-ajax.php' ),
      'security_insufficient_credits_notice'    => wp_create_nonce( 'atai_insufficient_credits_notice' ),
      'security_single_generate'                => wp_create_nonce( 'atai_single_generate' ),
      'security_edit_history'                   => wp_create_nonce( 'atai_edit_history' ),
      'security_enrich_post_content'            => wp_create_nonce( 'atai_enrich_post_content' ),
      'security_enrich_post_content_transient'  => wp_create_nonce( 'atai_enrich_post_content_transient' ),
      'security_update_toggle'                  => wp_create_nonce( 'atai_update_toggle' ),
      'security_check_attachment_eligibility'   => wp_create_nonce( 'atai_check_attachment_eligibility' ),
      'security_update_public_setting'          => wp_create_nonce( 'atai_update_public_setting' ),
      'security_preview_csv'                    => wp_create_nonce( 'atai_preview_csv' ),
      'security_url_generate'                   => wp_create_nonce( 'atai_url_generate' ),
      'security_save_preferences'               => wp_create_nonce( 'atai_save_preferences' ),
      'security_site_checks'                    => wp_create_nonce( 'atai_site_checks' ),
      'security_checkout'                       => wp_create_nonce( 'atai_checkout' ),
      'can_user_upload_files'                   => current_user_can( 'upload_files' ),
      'should_update_title'                     => ATAI_Utility::get_setting( 'atai_update_title' ),
      'should_update_caption'                   => ATAI_Utility::get_setting( 'atai_update_caption' ),
      'should_update_description'               => ATAI_Utility::get_setting( 'atai_update_description' ),
      'icon_button_generate'                    => plugin_dir_url( ATAI_PLUGIN_FILE ) . 'admin/img/icon-button-generate.svg',
      'has_api_key'                             => ATAI_Utility::get_api_key() ? true : false,
      'settings_page_url'                       => admin_url( 'admin.php?page=atai' ),
    ) );
    wp_set_script_translations( $this->plugin_name, 'alttext-ai' );
	}

  /**
   * Filters the array of row meta for each/specific plugin in the Plugins list table.
   * Appends additional links below each/specific plugin on the plugins page.
   *
   * @access  public
   * @param   array       $links_array            An array of the plugin's metadata
   * @param   string      $plugin_file_name       Path to the plugin file
   * @param   array       $plugin_data            An array of plugin data
   * @param   string      $status                 Status of the plugin
   * @return  array       $links_array
   */
  public function modify_plugin_row_meta( $links_array, $plugin_file_name, $plugin_data, $status ) {
    if ( strpos( $plugin_file_name, basename(ATAI_PLUGIN_FILE) ) ) {
      $links_array[] = '<a href="https://alttext.ai/docs/integrations/wordpress/" target="_blank" rel="noopener noreferrer">' .
       __('Documentation', 'alttext-ai') .
       '</a>';
    }

    return $links_array;
  }

  /**
   * Display a notice to the user after plugin activation.
   *
   * @access public
   * @since 1.7.2
   */
  public function display_setup_notice() {
    if ( ! get_transient( 'atai_show_setup_notice' ) ) {
      return;
    }

    delete_transient( 'atai_show_setup_notice' );

    echo '<div class="notice notice--atai notice-info is-dismissible"><p>';

    printf(
      wp_kses(
        __( '[AltText.ai] Thanks for installing AltText.ai! To complete setup, please <a href="%s">go to the settings page.</a>', 'alttext-ai' ),
        array( 'a' => array( 'href' => array() ) )
      ),
      esc_url(admin_url( 'admin.php?page=atai' ))
    );

    echo '</p></div>';
  }
}
