<?php
/**
 * Provide an admin area view for the plugin settings.
 *
 * This file is used to markup the admin-facing settings of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php  if ( ! defined( 'WPINC' ) ) die; ?>

<?php
  $has_file_based_api_key = defined( 'ATAI_API_KEY' );
  $wp_kses_args = array(
    'a' => array(
        'href' => array(),
        'target' => array()
    ),
    'br' => array()
  );

  // Multisite network control checks
  $is_multisite = is_multisite();
  $is_main_site = is_main_site();
  $network_controls_api_key = $is_multisite && get_site_option( 'atai_network_api_key' ) === 'yes';
  $network_controls_all_settings = $is_multisite && get_site_option( 'atai_network_all_settings' ) === 'yes';
  $network_hides_credits = $is_multisite && ! $is_main_site && get_site_option( 'atai_network_hide_credits' ) === 'yes';

  // Settings are network-controlled only when all settings are shared (not just API key)
  $settings_network_controlled = $is_multisite && ! $is_main_site && $network_controls_all_settings;

  // API key is locked when either network API key OR all settings are shared
  $api_key_locked = $is_multisite && ! $is_main_site && ( $network_controls_api_key || $network_controls_all_settings );

  $show_force_lang_toggle = ATAI_Utility::has_multiple_languages();
  $show_wpml_language_selector = $show_force_lang_toggle && ATAI_Utility::has_wpml();
  $wpml_active_languages = $show_wpml_language_selector ? apply_filters( 'wpml_active_languages', null ) : array();
  $show_wpml_language_selector = $show_wpml_language_selector && is_array( $wpml_active_languages ) && count( $wpml_active_languages ) > 1;
  $enabled_languages = $show_wpml_language_selector ? ATAI_Utility::get_setting( 'atai_wpml_enabled_languages', null ) : null;
  $show_local_wpml_save = $settings_network_controlled && $show_wpml_language_selector;
?>

<?php
  $supported_languages = ATAI_Utility::supported_languages();
  $lang = ATAI_Utility::get_setting( 'atai_lang', ATAI_Utility::get_default_language() );
  if ( is_string( $lang ) ) {
    $lang = strtolower( str_replace( '_', '-', trim( $lang ) ) );
  }
  if ( ! is_string( $lang ) || ! array_key_exists( $lang, $supported_languages ) ) {
    $lang = ATAI_Utility::get_default_language();
  }
  $ai_model_name = ATAI_Utility::get_setting( 'atai_model_name' );
  $supported_models = ATAI_Utility::supported_model_names();
  $timeout_secs = intval(ATAI_Utility::get_setting( 'atai_timeout', 20 ));
  $timeout_values = [10, 15, 20, 25, 30];
?>

<?php
  $row_grid       = 'atai-grid atai-gap-x-6 atai-gap-y-2 min-[961px]:atai-grid-cols-[280px_minmax(0,1fr)]';
  $row_line       = 'atai-border-0 atai-border-b atai-border-solid atai-border-gray-200';
  $row_class      = $row_grid . ' atai-py-5 ' . $row_line;
  $label_class    = 'atai-block atai-text-sm atai-font-semibold atai-leading-6 atai-text-gray-900';
  $field_class    = 'atai-block atai-text-sm atai-leading-6 atai-text-gray-700';
  $help_class     = 'atai-mb-0 atai-mt-1.5 atai-text-[13px] atai-leading-5 atai-text-gray-600';
  $checkbox_class = '!atai-mx-0 !atai-mb-0 !atai-mt-1 !atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600 focus:atai-ring-primary-600';
  $check_label    = 'atai-text-sm atai-font-medium atai-leading-6 atai-text-gray-900';
  $check_help     = 'atai-m-0 atai-text-sm atai-leading-6 atai-text-gray-500';
  $link_class     = 'atai-text-primary-700 hover:atai-text-primary-800';
  $can_save       = ! $settings_network_controlled || $show_local_wpml_save;
?>

<div class="atai-page atai-mr-5 atai-ml-0.5 atai-mt-6 atai-mb-16 atai-flex atai-max-w-[1100px] atai-flex-col atai-gap-5 atai-settings-page">
  <h1 class="atai-m-0 atai-p-0 atai-text-2xl atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'AltText.ai WordPress settings', 'alttext-ai' ); ?></h1>
  <hr class="wp-header-end">
  <?php settings_errors(); ?>

  <?php require __DIR__ . '/setup-card.php'; ?>
  <?php if ( ATAI_Utility::get_api_key() ) : ?>
    <?php require __DIR__ . '/account-card.php'; ?>
    <div data-atai-site-checks data-atai-expanded><?php echo $this->checking_site_checks( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the partial ?></div>
  <?php endif; ?>

  <?php if ( $settings_network_controlled || $api_key_locked ) : ?>
    <div class="atai-network-controlled-notice notice notice-info inline atai-m-0">
      <p>
        <strong><?php esc_html_e( 'Network settings active:', 'alttext-ai' ); ?></strong>
        <?php
          if ( $settings_network_controlled ) {
            esc_html_e( 'All settings are controlled by the network administrator and cannot be changed on this site.', 'alttext-ai' );
          } else if ( $api_key_locked ) {
            esc_html_e( 'The API key is shared across the network and cannot be changed on this site. Other settings can be configured locally.', 'alttext-ai' );
          }
        ?>
      </p>
    </div>
  <?php endif; ?>

  <?php if ( ATAI_Utility::get_api_key() ) : ?>
    <?php require __DIR__ . '/repairs-card.php'; ?>
  <?php endif; ?>

  <form method="post" class="atai-m-0 atai-flex atai-flex-col atai-gap-5 <?php echo $settings_network_controlled ? 'atai-network-controlled' : ''; ?>" action="<?php echo esc_url( admin_url() . 'options.php' ); ?>" aria-label="<?php esc_attr_e( 'Settings', 'alttext-ai' ); ?>">
    <?php settings_fields( 'atai-settings' ); ?>
    <?php do_settings_sections( 'atai-settings' ); ?>

    <div class="atai-settings-panels">
      <div class="atai-settings-card">
        <div class="<?php echo esc_attr( $row_class ); ?>">
          <label for="atai-api-key" class="<?php echo esc_attr( $label_class ); ?> min-[961px]:atai-pt-1.5"><?php esc_html_e( 'API key', 'alttext-ai' ); ?></label>
          <div class="atai-min-w-0 atai-max-w-[560px]">
            <div class="atai-flex atai-flex-wrap atai-gap-2">
              <input
                type="text"
                id="atai-api-key"
                name="atai_api_key"
                autocomplete="off"
                value="<?php echo ( ATAI_Utility::get_api_key() ) ? '*********' : null; ?>"
                class="atai-input atai-control atai-max-w-[320px] read-only:atai-bg-white"
                <?php echo ( $has_file_based_api_key || ATAI_Utility::get_api_key() || $api_key_locked ) ? 'readonly' : null; ?>
              >
              <?php if ( ! $api_key_locked ) : ?>
                <button
                  type="submit"
                  name="handle_api_key"
                  class="<?php echo ( ATAI_Utility::get_api_key() ) ? 'atai-button white' : 'atai-button blue'; ?>"
                  <?php echo ( ATAI_Utility::get_api_key() ) ? 'data-atai-clear-key' : null; ?>
                  <?php echo ( $has_file_based_api_key ) ? 'disabled' : null; ?>
                ><?php echo ( ATAI_Utility::get_api_key() ) ? esc_html__( 'Clear API key', 'alttext-ai' ) : esc_html__( 'Add API key', 'alttext-ai' ); ?></button>
              <?php endif; ?>
            </div>
            <?php if ( ! ATAI_Utility::get_api_key() ) : ?>
              <p class="<?php echo esc_attr( $help_class ); ?>">
              <?php
                printf (
                  wp_kses(
                    __( 'Get your API key at <a href="%s" target="_blank" class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800">AltText.ai > Account > API Keys</a>.', 'alttext-ai' ),
                    array( 'a' => array( 'href' => array(), 'target' => array(), 'class' => array() ) )
                  ),
                  esc_url( 'https://alttext.ai/account/api_keys' )
                );
              ?>
              </p>
            <?php elseif ( 'invalid' === $this->account_state() ) : ?>
              <p class="atai-mb-0 atai-mt-2 atai-flex atai-gap-1.5 atai-text-sm atai-font-medium atai-text-rose-700">
              <?php
                ATAI_Settings::the_icon( 'exclamation-circle', 'atai-mt-0.5 atai-size-4 atai-shrink-0' );
                echo '<span>';
                printf (
                  wp_kses(
                    __( 'Your API key is invalid. Please check your API key or <a href="%s" target="_blank" class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800">create a new API key</a>.', 'alttext-ai' ),
                    array( 'a' => array( 'href' => array(), 'target' => array(), 'class' => array() ) )
                  ),
                  esc_url( 'https://alttext.ai/account/api_keys' )
                );
                echo '</span>';
              ?>
              </p>
            <?php endif; ?>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <label for="atai_lang" class="<?php echo esc_attr( $label_class ); ?> min-[961px]:atai-pt-1.5"><?php esc_html_e( 'Alt text language', 'alttext-ai' ); ?></label>
          <div class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-3">
            <select id="atai_lang" name="atai_lang" class="atai-input atai-control atai-max-w-[320px]">
              <?php
                foreach ( $supported_languages as $lang_code => $lang_name ) {
                  $option_str = "<option value=\"$lang_code\"";

                  if ( $lang === $lang_code ) {
                    $option_str = $option_str . " selected";
                  }

                  $option_str = $option_str . ">$lang_name</option>\n";
                  echo wp_kses( $option_str, array( 'option' => array( 'selected' => array(), 'value' => array() ) ) );
                }
              ?>
            </select>
            <?php if ( $show_force_lang_toggle ) : ?>
              <div class="atai-flex atai-gap-3">
                <input id="atai_force_lang" name="atai_force_lang" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_force_lang' ) ); ?>>
                <label for="atai_force_lang" class="atai-text-sm atai-leading-6 atai-text-gray-700"><?php esc_html_e( 'Always use this language, even if translations exist.', 'alttext-ai' ); ?></label>
              </div>
            <?php elseif ( ATAI_Utility::has_polylang() || ATAI_Utility::has_wpml() ) : ?>
              <input type="hidden" name="atai_force_lang" value="<?php echo esc_attr( ATAI_Utility::get_setting( 'atai_force_lang', 'no' ) ); ?>">
            <?php endif; ?>

            <?php if ( $show_wpml_language_selector ) : ?>
              <div>
                <input type="hidden" name="atai_wpml_enabled_languages_present" value="1">
                <p class="atai-m-0 atai-mb-2 atai-text-sm atai-font-medium atai-text-gray-700"><?php esc_html_e( 'Generate alt text for these WPML languages:', 'alttext-ai' ); ?></p>
                <?php if ( $show_local_wpml_save ) : ?>
                  <p class="atai-m-0 atai-mb-2 atai-text-[13px] atai-text-gray-600"><?php esc_html_e( 'This language filter is saved per site even when other settings are managed network-wide.', 'alttext-ai' ); ?></p>
                <?php endif; ?>
                <?php foreach ( $wpml_active_languages as $code => $lang_info ) :
                  $is_checked = ( null === $enabled_languages ) || in_array( $code, (array) $enabled_languages, true );
                ?>
                <div class="atai-mb-1 atai-flex atai-items-start atai-gap-x-2">
                  <input
                    type="checkbox"
                    id="atai_wpml_lang_<?php echo esc_attr( $code ); ?>"
                    name="atai_wpml_enabled_languages[]"
                    value="<?php echo esc_attr( $code ); ?>"
                    class="<?php echo esc_attr( $checkbox_class ); ?>"
                    <?php checked( $is_checked ); ?>
                  >
                  <label for="atai_wpml_lang_<?php echo esc_attr( $code ); ?>" class="atai-text-sm atai-text-gray-700">
                    <?php
                      echo esc_html( $lang_info['native_name'] );
                      if ( ! empty( $lang_info['translated_name'] ) && $lang_info['translated_name'] !== $lang_info['native_name'] ) {
                        echo ' (' . esc_html( $lang_info['translated_name'] ) . ')';
                      }
                    ?>
                  </label>
                </div>
                <?php endforeach; ?>
                <p class="<?php echo esc_attr( $help_class ); ?>"><?php esc_html_e( 'Unchecked languages will be skipped when auto-generating translations.', 'alttext-ai' ); ?></p>
                <?php if ( ATAI_Utility::get_setting( 'atai_force_lang' ) === 'yes' ) : ?>
                  <p class="atai-mb-0 atai-mt-1 atai-text-[13px] atai-text-amber-900"><?php esc_html_e( 'Note: "Always use this language" is enabled, so all translations will use the selected language above.', 'alttext-ai' ); ?></p>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <label for="atai_model_name" class="<?php echo esc_attr( $label_class ); ?> min-[961px]:atai-pt-1.5"><?php esc_html_e( 'AI writing style', 'alttext-ai' ); ?></label>
          <div class="atai-min-w-0 atai-max-w-[560px]">
            <select id="atai_model_name" name="atai_model_name" class="atai-input atai-control atai-max-w-[320px]">
              <?php
                foreach ( $supported_models as $model_name => $display_name ) {
                  $option_str = "<option value=\"$model_name\"";

                  if ( $ai_model_name === $model_name ) {
                    $option_str = $option_str . " selected";
                  }

                  $option_str = $option_str . ">$display_name</option>\n";
                  echo wp_kses( $option_str, array( 'option' => array( 'selected' => array(), 'value' => array() ) ) );
                }
              ?>
            </select>
            <p class="atai-mb-0 atai-mt-1.5 atai-text-sm atai-leading-[22px]">
              <a class="<?php echo esc_attr( $link_class ); ?>" href="https://alttext.ai/docs/webui/account/#style-and-level-of-detail" target="_blank"><?php esc_html_e( 'Learn more about available AI writing styles.', 'alttext-ai' ); ?></a>
            </p>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>" id="atai-settings-generated"><?php esc_html_e( 'When alt text is generated for an image:', 'alttext-ai' ); ?></div>
          <div role="group" aria-labelledby="atai-settings-generated" class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-2.5">
            <div class="atai-flex atai-gap-3">
              <input id="atai_update_title" name="atai_update_title" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_update_title' ) ); ?>>
              <label for="atai_update_title" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Also set the image title with the generated alt text.', 'alttext-ai' ); ?></label>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_update_caption" name="atai_update_caption" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_update_caption' ) ); ?>>
              <label for="atai_update_caption" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Also set the image caption with the generated alt text.', 'alttext-ai' ); ?></label>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_update_description" name="atai_update_description" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_update_description' ) ); ?>>
              <label for="atai_update_description" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Also set the image description with the generated alt text.', 'alttext-ai' ); ?></label>
            </div>
            <div>
              <label for="atai_alt_prefix" class="<?php echo esc_attr( $field_class ); ?>"><?php esc_html_e( 'Add a hardcoded string to the beginning:', 'alttext-ai' ); ?></label>
              <input type="text" name="atai_alt_prefix" id="atai_alt_prefix" class="atai-input atai-control atai-mt-1" value="<?php echo esc_attr( ATAI_Utility::get_setting( 'atai_alt_prefix' ) ); ?>">
            </div>
            <div>
              <label for="atai_alt_suffix" class="<?php echo esc_attr( $field_class ); ?>"><?php esc_html_e( 'Add a hardcoded string to the end:', 'alttext-ai' ); ?></label>
              <input type="text" name="atai_alt_suffix" id="atai_alt_suffix" class="atai-input atai-control atai-mt-1" value="<?php echo esc_attr( ATAI_Utility::get_setting( 'atai_alt_suffix' ) ); ?>">
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_alt_affix_no_space" name="atai_alt_affix_no_space" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_alt_affix_no_space' ) ); ?>>
              <label for="atai_alt_affix_no_space" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Attach the prefix and suffix directly to the alt text, with no space.', 'alttext-ai' ); ?></label>
            </div>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'When new images are added:', 'alttext-ai' ); ?></div>
          <div class="atai-min-w-0 atai-max-w-[560px]">
            <div class="atai-flex atai-gap-3">
              <input id="atai_enabled" name="atai_enabled" type="checkbox" value="yes" aria-describedby="atai_enabled_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_enabled', 'yes' ) ); ?>>
              <div>
                <label for="atai_enabled" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Automatically generate alt text with AltText.ai', 'alttext-ai' ); ?></label>
                <p id="atai_enabled_description" class="<?php echo esc_attr( $check_help ); ?>"><?php esc_html_e( 'Note: You can always generate alt text using the Bulk Generate page or Update Alt Text button on an individual image.', 'alttext-ai' ); ?></p>
              </div>
            </div>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Image filtering:', 'alttext-ai' ); ?></div>
          <div class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-4">
            <div>
              <label for="atai_type_extensions" class="<?php echo esc_attr( $field_class ); ?>"><?php esc_html_e( 'Only process images with these file extensions:', 'alttext-ai' ); ?></label>
              <input type="text" name="atai_type_extensions" id="atai_type_extensions" aria-describedby="atai_type_extensions_description" class="atai-input atai-control atai-mt-1" value="<?php echo esc_attr( ATAI_Utility::get_setting( 'atai_type_extensions' ) ); ?>">
              <p id="atai_type_extensions_description" class="<?php echo esc_attr( $help_class ); ?>">
                <?php esc_html_e( 'Separate multiple extensions with commas. Example: jpg,webp', 'alttext-ai' ); ?><br>
                <?php esc_html_e( 'Leave blank to process all image types.', 'alttext-ai' ); ?>
              </p>
              <p class="atai-mb-0 atai-mt-1.5 atai-text-[13px] atai-leading-5 atai-text-amber-900">
                <?php
                  printf(
                    wp_kses(
                      __( 'Note: Advanced Image Formats (AVIF, SVG) cost 2 credits per image. You can disable this feature in your <a href="%s" target="_blank" class="atai-text-inherit atai-underline">account settings</a>.', 'alttext-ai' ),
                      array( 'a' => array( 'href' => array(), 'target' => array(), 'class' => array() ) )
                    ),
                    esc_url( 'https://alttext.ai/account/edit' )
                  );
                ?>
              </p>
            </div>
            <div>
              <label for="atai_excluded_post_types" class="<?php echo esc_attr( $field_class ); ?>"><?php esc_html_e( 'Exclude images attached to these post types:', 'alttext-ai' ); ?></label>
              <input type="text" name="atai_excluded_post_types" id="atai_excluded_post_types" aria-describedby="atai_excluded_post_types_description" class="atai-input atai-control atai-mt-1" value="<?php echo esc_attr( ATAI_Utility::get_setting( 'atai_excluded_post_types' ) ); ?>">
              <p id="atai_excluded_post_types_description" class="<?php echo esc_attr( $help_class ); ?>">
                <?php esc_html_e( 'Separate multiple post types with commas. Example: proof,submission', 'alttext-ai' ); ?><br>
                <?php esc_html_e( 'Leave blank to process images from all post types.', 'alttext-ai' ); ?>
              </p>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_skip_filenotfound" name="atai_skip_filenotfound" type="checkbox" value="yes" aria-describedby="atai_skip_filenotfound_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_skip_filenotfound' ) ); ?>>
              <div>
                <label for="atai_skip_filenotfound" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Log image files unable to be found on the server.', 'alttext-ai' ); ?></label>
                <p id="atai_skip_filenotfound_description" class="<?php echo esc_attr( $check_help ); ?>"><?php esc_html_e( 'These images are always skipped. Turn this on to record each one in the error log, which is useful if WordPress references old images that have been deleted.', 'alttext-ai' ); ?></p>
              </div>
            </div>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'SEO keywords', 'alttext-ai' ); ?></div>
          <div class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-2.5">
            <div class="atai-flex atai-gap-3">
              <input id="atai_keywords" name="atai_keywords" type="checkbox" value="yes" aria-describedby="atai_keywords_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_keywords', 'yes' ) ); ?>>
              <div>
                <label for="atai_keywords" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Generate alt text using focus keyphrases, if present.', 'alttext-ai' ); ?></label>
                <p id="atai_keywords_description" class="<?php echo esc_attr( $check_help ); ?>">
                  <?php esc_html_e( 'AltText.ai will intelligently integrate the focus keyphrases from the associated post. Compatible with Yoast SEO, AllInOne SEO, RankMath, SEOPress, Squirrly, and SmartCrawl Pro SEO plugins for WordPress.', 'alttext-ai' ); ?>
                  <a href="https://alttext.ai/support#faq-wordpress" target="_blank" rel="noopener" class="<?php echo esc_attr( $link_class ); ?>"><?php esc_html_e( 'Learn more', 'alttext-ai' ); ?></a>.
                </p>
              </div>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_keywords_title" name="atai_keywords_title" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_keywords_title' ) ); ?>>
              <label for="atai_keywords_title" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Use post title as keywords if SEO keywords not found from plugins.', 'alttext-ai' ); ?></label>
            </div>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Custom prompt:', 'alttext-ai' ); ?></div>
          <div class="atai-min-w-0 atai-max-w-[560px]">
            <label for="atai_gpt_prompt" class="<?php echo esc_attr( $field_class ); ?>">
              <?php esc_html_e( 'Use a prompt to modify any generated alt text.', 'alttext-ai' ); ?>
              <a href="https://alttext.ai/docs/webui/adding-images/#using-final-pass" target="_blank" rel="noopener" class="<?php echo esc_attr( $link_class ); ?>"><?php esc_html_e( 'Learn more', 'alttext-ai' ); ?></a>.
            </label>
            <textarea
              name="atai_gpt_prompt"
              id="atai_gpt_prompt"
              rows="3"
              maxlength="512"
              aria-describedby="atai_gpt_prompt_description"
              class="atai-input atai-mt-1 atai-min-h-[80px]"
              placeholder="example: Rewrite the following text in the style of Shakespeare: {{AltText}}"
            ><?php echo esc_textarea( ATAI_Utility::get_setting( 'atai_gpt_prompt' ) ); ?></textarea>
            <p id="atai_gpt_prompt_description" class="<?php echo esc_attr( $help_class ); ?>"><?php esc_html_e( 'Your prompt must include the macro {{AltText}}, which will be replaced with the generated alt text.', 'alttext-ai' ); ?></p>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Bulk refreshing', 'alttext-ai' ); ?></div>
          <div class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-2.5">
            <div class="atai-flex atai-gap-3">
              <input id="atai_bulk_refresh_overwrite" name="atai_bulk_refresh_overwrite" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_bulk_refresh_overwrite' ) ); ?>>
              <label for="atai_bulk_refresh_overwrite" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Overwrite existing alt text when refreshing posts and pages using the Bulk Action menu.', 'alttext-ai' ); ?></label>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_bulk_refresh_external" name="atai_bulk_refresh_external" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_bulk_refresh_external' ) ); ?>>
              <label for="atai_bulk_refresh_external" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Process external images when refreshing posts and pages using the Bulk Action menu.', 'alttext-ai' ); ?></label>
            </div>
          </div>
        </div>

        <?php if ( ! $this->account || ! $this->account['whitelabel'] ) : ?>
          <div class="<?php echo esc_attr( $row_class ); ?>">
            <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'AltText.ai account', 'alttext-ai' ); ?></div>
            <div class="atai-text-sm atai-leading-6 atai-text-gray-900">
              <?php
                printf(
                  wp_kses(
                    __( '<a href="%s" target="_blank" class="atai-text-primary-700 hover:atai-text-primary-800">Manage your account</a> and additional settings.', 'alttext-ai' ),
                    array( 'a' => array( 'href' => array(), 'target' => array(), 'class' => array() ) )
                  ),
                  esc_url( 'https://alttext.ai/account/edit?utm_source=wp&utm_medium=dl' )
                );
              ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ( ATAI_Utility::has_woocommerce() ) : ?>
          <div class="atai-pb-2 atai-pt-6">
            <h2 class="atai-m-0 atai-p-0 atai-text-base atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'WooCommerce integration', 'alttext-ai' ); ?></h2>
            <p class="atai-mb-0 atai-mt-0.5 atai-text-sm atai-leading-[22px] atai-text-gray-600"><?php esc_html_e( 'Control how AltText.ai works with WooCommerce.', 'alttext-ai' ); ?></p>
          </div>
          <div class="<?php echo esc_attr( $row_grid . ' atai-pb-5 atai-pt-4 ' . $row_line ); ?>">
            <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Ecommerce Vision™', 'alttext-ai' ); ?></div>
            <div class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-2.5">
              <div class="atai-flex atai-gap-3">
                <input id="atai_ecomm" name="atai_ecomm" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_ecomm', 'yes' ) ); ?>>
                <label for="atai_ecomm" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Use product name in generated alt text for WooCommerce product images.', 'alttext-ai' ); ?></label>
              </div>
              <div class="atai-flex atai-gap-3">
                <input id="atai_ecomm_title" name="atai_ecomm_title" type="checkbox" value="yes" aria-describedby="atai_ecomm_title_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_ecomm_title' ) ); ?>>
                <div>
                  <label for="atai_ecomm_title" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Get product name from image title, not WooCommerce product.', 'alttext-ai' ); ?></label>
                  <p id="atai_ecomm_title_description" class="<?php echo esc_attr( $check_help ); ?>"><?php esc_html_e( 'Use this if your image titles are more descriptive than your WooCommerce product names.', 'alttext-ai' ); ?></p>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <details class="atai-settings-technical atai-group" data-atai-remember="atai-technical-settings">
        <summary class="atai-flex atai-cursor-pointer atai-list-none atai-items-center atai-justify-between atai-gap-4 atai-py-5 group-open:atai-border-0 group-open:atai-border-b group-open:atai-border-solid group-open:atai-border-gray-200 focus-visible:atai-outline-none focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500">
          <span class="atai-min-w-0">
            <span class="atai-block atai-text-base atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Technical settings', 'alttext-ai' ); ?></span>
            <span class="atai-block atai-text-sm atai-leading-[22px] atai-text-gray-600"><?php esc_html_e( 'These settings are for more advanced technical features. Only modify these if needed.', 'alttext-ai' ); ?></span>
            <span class="atai-mt-1 atai-block atai-text-[13px] atai-leading-5 atai-text-gray-700 group-open:atai-hidden"><?php esc_html_e( 'Public URL access · Who can access the menu · Out-of-credit warning · Metadata · Timeout · Post/page refresh · Error logs · Usage data', 'alttext-ai' ); ?></span>
          </span>
          <span class="atai-flex atai-h-8 atai-shrink-0 atai-items-center atai-gap-1.5 atai-rounded-lg atai-border atai-border-solid atai-border-gray-300 atai-bg-white atai-px-2.5 atai-text-sm atai-font-medium atai-text-gray-700">
            <span class="group-open:atai-hidden"><?php esc_html_e( 'Show', 'alttext-ai' ); ?></span>
            <span class="atai-hidden group-open:atai-inline"><?php esc_html_e( 'Hide', 'alttext-ai' ); ?></span>
            <?php ATAI_Settings::the_icon( 'chevron-down', 'atai-size-4 atai-shrink-0 group-open:atai-rotate-180' ); ?>
          </span>
        </summary>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Miscellaneous', 'alttext-ai' ); ?></div>
          <div class="atai-grid atai-min-w-0 atai-max-w-[560px] atai-gap-4">
            <div class="atai-flex atai-gap-3">
              <input id="atai_public" name="atai_public" type="checkbox" value="yes" aria-describedby="atai_public_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_public' ) ); ?>>
              <div>
                <label for="atai_public" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'This site is reachable over the public internet.', 'alttext-ai' ); ?></label>
                <p id="atai_public_description" class="<?php echo esc_attr( $check_help ); ?>"><?php esc_html_e( 'Check to allow AltText.ai to fetch your images via URLs. If this site is private then uncheck this box, and images will be uploaded to AltText.ai.', 'alttext-ai' ); ?></p>
              </div>
            </div>
            <div>
              <label for="atai_admin_capability" class="atai-block atai-text-sm atai-font-medium atai-leading-6 atai-text-gray-900"><?php esc_html_e( 'Who can access AltText.ai menu?', 'alttext-ai' ); ?></label>
              <select name="atai_admin_capability" id="atai_admin_capability" aria-describedby="atai_admin_capability_description" class="atai-input atai-control atai-mt-1 atai-max-w-[360px]">
                <option value="manage_options" <?php selected( 'manage_options', ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' ) ); ?>><?php esc_html_e( 'Administrators only (recommended)', 'alttext-ai' ); ?></option>
                <option value="edit_others_posts" <?php selected( 'edit_others_posts', ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' ) ); ?>><?php esc_html_e( 'Editors and Administrators', 'alttext-ai' ); ?></option>
                <option value="publish_posts" <?php selected( 'publish_posts', ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' ) ); ?>><?php esc_html_e( 'Authors, Editors and Administrators', 'alttext-ai' ); ?></option>
                <option value="read" <?php selected( 'read', ATAI_Utility::get_setting( 'atai_admin_capability', 'manage_options' ) ); ?>><?php esc_html_e( 'All logged-in users', 'alttext-ai' ); ?></option>
              </select>
              <p id="atai_admin_capability_description" class="<?php echo esc_attr( $help_class ); ?>"><?php esc_html_e( 'Control which user roles can access the AltText.ai menu and save settings.', 'alttext-ai' ); ?></p>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_no_credit_warning" name="atai_no_credit_warning" type="checkbox" value="yes" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_no_credit_warning' ) ); ?>>
              <label for="atai_no_credit_warning" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Do not show warning when out of credits.', 'alttext-ai' ); ?></label>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_usage_data" name="atai_usage_data" type="checkbox" value="yes" aria-describedby="atai_usage_data_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( ATAI_Connect_Service::usage_data_enabled() ); ?>>
              <div>
                <label for="atai_usage_data" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Share setup and plugin activity with AltText.ai', 'alttext-ai' ); ?></label>
                <p id="atai_usage_data_description" class="atai-m-0 atai-text-sm atai-leading-6 atai-text-gray-600">
                  <?php esc_html_e( 'Sends your setup steps and when the plugin is activated, deactivated or uninstalled, with your plan and any reason you give. Linked to your AltText.ai account, so we may email the account owner after you deactivate. Never your images. Turning this off sends a final opt-out event, retried if needed, to stop pending follow-up.', 'alttext-ai' ); ?>
                  <a class="<?php echo esc_attr( $link_class ); ?>" href="<?php echo esc_url( plugin_dir_url( ATAI_PLUGIN_FILE ) . 'PRIVACY.txt' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'What we collect', 'alttext-ai' ); ?></a>
                </p>
                <?php echo ATAI_Settings::render_partial( 'usage-sharing-status.php', array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the partial escapes its own output ?>
              </div>
            </div>
            <div class="atai-flex atai-gap-3">
              <input id="atai_wp_generate_metadata" name="atai_wp_generate_metadata" type="checkbox" value="yes" aria-describedby="atai_wp_generate_metadata_description" class="<?php echo esc_attr( $checkbox_class ); ?>" <?php checked( 'yes', ATAI_Utility::get_setting( 'atai_wp_generate_metadata' ) ); ?>>
              <div>
                <label for="atai_wp_generate_metadata" class="<?php echo esc_attr( $check_label ); ?>"><?php esc_html_e( 'Allow WordPress to generate missing metadata for processed images.', 'alttext-ai' ); ?></label>
                <p id="atai_wp_generate_metadata_description" class="atai-m-0 atai-text-sm atai-leading-6 atai-text-amber-900">
                  <b class="atai-font-semibold"><?php esc_html_e( 'Performance warning:', 'alttext-ai' ); ?></b> <?php esc_html_e( 'This setting can cause bulk processing failures and server timeouts. Only enable if images were uploaded via FTP or are missing thumbnails.', 'alttext-ai' ); ?>
                  <b class="atai-font-semibold"><?php esc_html_e( 'Most users should leave this unchecked.', 'alttext-ai' ); ?></b>
                </p>
              </div>
            </div>
            <div class="atai-flex atai-flex-wrap atai-items-center atai-gap-2.5 atai-text-sm atai-font-medium atai-leading-6 atai-text-gray-900">
              <label for="atai_timeout"><?php esc_html_e( 'Timeout alt text generation requests after:', 'alttext-ai' ); ?></label>
              <select id="atai_timeout" name="atai_timeout" class="atai-input atai-control atai-w-[88px]">
                <?php
                  foreach ( $timeout_values as $timeout_val ) {
                    $option_str = "<option value=\"$timeout_val\"";

                    if ( $timeout_secs === $timeout_val ) {
                      $option_str = $option_str . " selected";
                    }

                    $option_str = $option_str . ">$timeout_val</option>\n";
                    echo wp_kses( $option_str, array( 'option' => array( 'selected' => array(), 'value' => array() ) ) );
                  }
                ?>
              </select>
              <span><?php esc_html_e( 'seconds', 'alttext-ai' ); ?></span>
            </div>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_class ); ?>">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Post/page refresh', 'alttext-ai' ); ?></div>
          <div class="atai-min-w-0 atai-max-w-[560px]">
            <label for="atai_refresh_src_attr" class="<?php echo esc_attr( $field_class ); ?>"><?php esc_html_e( 'Image tag attribute for source URL', 'alttext-ai' ); ?></label>
            <input type="text" name="atai_refresh_src_attr" id="atai_refresh_src_attr" maxlength="128" aria-describedby="atai_refresh_src_attr_description" class="atai-input atai-control atai-mt-1" value="<?php echo esc_attr( ATAI_Utility::get_setting( 'atai_refresh_src_attr' ) ); ?>">
            <p id="atai_refresh_src_attr_description" class="<?php echo esc_attr( $help_class ); ?>"><?php esc_html_e( 'Specify the attribute on <img> tags which contains the image source URL. Typically needed if your posts use Javascript to lazy load images.', 'alttext-ai' ); ?></p>
          </div>
        </div>

        <div class="<?php echo esc_attr( $row_grid . ' atai-py-5' ); ?>" id="atai_error_logs_container">
          <div class="<?php echo esc_attr( $label_class ); ?>"><?php esc_html_e( 'Error logs', 'alttext-ai' ); ?></div>
          <div class="atai-min-w-0 atai-max-w-[560px]">
            <div id="atai_error_logs" role="log" aria-label="<?php esc_attr_e( 'Error logs', 'alttext-ai' ); ?>" tabindex="0" class="atai-h-24 atai-overflow-auto atai-rounded-md atai-border atai-border-solid atai-border-gray-300 atai-bg-white atai-px-3 atai-py-2 atai-font-mono atai-text-xs atai-leading-[18px] atai-text-gray-700">
              <?php echo wp_kses( ATAI_Utility::get_error_logs(), $wp_kses_args ); ?>
            </div>
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'atai_action', 'clear-error-logs' ), 'atai_clear_error_logs' ) ); ?>" class="atai-button white atai-mt-3 atai-px-2.5 atai-py-1.5 atai-no-underline"><?php esc_html_e( 'Clear logs', 'alttext-ai' ); ?></a>
          </div>
        </div>
      </details>
    </div>

    <div class="atai-flex atai-items-center atai-gap-4">
      <?php if ( $can_save ) : ?>
        <input type="submit" name="submit" value="<?php echo esc_attr( $show_local_wpml_save ? __( 'Save language selection', 'alttext-ai' ) : __( 'Save changes', 'alttext-ai' ) ); ?>" class="atai-button blue atai-m-0 atai-cursor-pointer atai-appearance-none <?php echo $show_local_wpml_save ? 'atai-local-setting-submit' : ''; ?>">
      <?php endif; ?>
      <span class="atai-text-[13px] atai-text-gray-600">v<?php echo esc_html( ATAI_VERSION ); ?></span>
    </div>
  </form>
</div>

<?php if ( $settings_network_controlled ) : ?>
<script type="text/javascript">
  // Disable all form fields when network-controlled
  document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.atai-network-controlled');
    if (form) {
      const inputs = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
      inputs.forEach(function(input) {
        if (input.matches('input[name="atai_wpml_enabled_languages[]"], input[name="atai_usage_data"], .atai-local-setting-submit')) {
          return;
        }
        input.disabled = true;
      });
    }
  });
</script>
<?php endif; ?>
