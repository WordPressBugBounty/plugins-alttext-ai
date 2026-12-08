<?php

/**
 * Network Settings page for the AltText.ai plugin
 *
 * @link       https://www.alttext.ai
 * @since      1.10.16
 *
 * @package    AltText_AI
 * @subpackage AltText_AI/admin/partials
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
  die;
}
?>

<div class="wrap">
  <div class="atai-max-w-[1000px]">
  <h1 class="atai-text-2xl atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'AltText.ai network settings', 'alttext-ai' ); ?></h1>

  <?php if ( isset( $_GET['updated'] ) && sanitize_text_field( wp_unslash( $_GET['updated'] ) ) === 'true' ) : ?>
    <div class="notice notice-success is-dismissible">
      <p><?php esc_html_e( 'Network settings saved successfully.', 'alttext-ai' ); ?></p>
    </div>
  <?php endif; ?>

  <?php if ( get_site_option( 'atai_network_api_key' ) === 'yes' ) : ?>
    <?php $network_card = true; require __DIR__ . '/account-card.php'; ?>
  <?php else : ?>
    <p class="atai-card atai-my-5 atai-px-6 atai-py-5 atai-text-sm atai-text-gray-700"><?php esc_html_e( 'Each subsite uses its own API key.', 'alttext-ai' ); ?></p>
  <?php endif; ?>

  <form method="post" action="edit.php?action=atai_update_network_settings">
    <?php wp_nonce_field( 'atai_network_settings_nonce', 'atai_network_settings_nonce' ); ?>
    <section class="atai-card atai-p-0" aria-labelledby="atai-network-settings-heading">
      <div class="atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-6 atai-py-5">
        <h2 id="atai-network-settings-heading" class="atai-m-0 atai-text-lg atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Network settings', 'alttext-ai' ); ?></h2>
        <p class="atai-mt-0.5 atai-mb-0 atai-text-sm atai-text-gray-600"><?php esc_html_e( 'Configure network-wide settings for AltText.ai', 'alttext-ai' ); ?></p>
      </div>
        <div class="atai-grid atai-gap-2 atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-6 atai-py-5 md:atai-grid-cols-[240px_minmax(0,1fr)] md:atai-gap-6">
          <div class="atai-text-sm atai-font-semibold atai-leading-6 atai-text-gray-900"><?php esc_html_e( 'API key management', 'alttext-ai' ); ?></div>
          <div class="atai-flex atai-gap-3">
            <input id="atai_network_api_key" name="atai_network_api_key" type="checkbox" value="yes" aria-describedby="atai_network_api_key_description" class="atai-mt-1 atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600 focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500" <?php checked( 'yes', get_site_option( 'atai_network_api_key', 'no' ) ); ?>>
            <div class="atai-text-sm atai-leading-6">
              <label for="atai_network_api_key" class="atai-font-medium atai-text-gray-900"><?php esc_html_e( 'Apply main site API key to all subsites', 'alttext-ai' ); ?></label>
              <p id="atai_network_api_key_description" class="atai-m-0 atai-text-gray-600"><?php esc_html_e( 'When enabled, all subsites will use the API key from the main site.', 'alttext-ai' ); ?></p>
            </div>
          </div>
        </div>
        <div class="atai-grid atai-gap-2 atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-6 atai-py-5 md:atai-grid-cols-[240px_minmax(0,1fr)] md:atai-gap-6">
          <div class="atai-text-sm atai-font-semibold atai-leading-6 atai-text-gray-900"><?php esc_html_e( 'Settings synchronization', 'alttext-ai' ); ?></div>
          <div class="atai-flex atai-gap-3">
            <input id="atai_network_all_settings" name="atai_network_all_settings" type="checkbox" value="yes" aria-describedby="atai_network_all_settings_description" class="atai-mt-1 atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600 focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500" <?php checked( 'yes', get_site_option( 'atai_network_all_settings', 'no' ) ); ?>>
            <div class="atai-text-sm atai-leading-6">
              <label for="atai_network_all_settings" class="atai-font-medium atai-text-gray-900"><?php esc_html_e( 'Apply all settings from main site to all subsites', 'alttext-ai' ); ?></label>
              <p id="atai_network_all_settings_description" class="atai-m-0 atai-text-gray-600"><?php esc_html_e( 'When enabled, all plugin settings from the main site will be applied to all subsites. Settings on subsites will be disabled and they will use the main site settings.', 'alttext-ai' ); ?></p>
            </div>
          </div>
        </div>
        <div class="atai-grid atai-gap-2 atai-px-6 atai-py-5 md:atai-grid-cols-[240px_minmax(0,1fr)] md:atai-gap-6">
          <div class="atai-text-sm atai-font-semibold atai-leading-6 atai-text-gray-900"><?php esc_html_e( 'Credits display', 'alttext-ai' ); ?></div>
          <div class="atai-flex atai-gap-3">
            <input id="atai_network_hide_credits" name="atai_network_hide_credits" type="checkbox" value="yes" aria-describedby="atai_network_hide_credits_description" class="atai-mt-1 atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600 focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500" <?php checked( 'yes', get_site_option( 'atai_network_hide_credits', 'no' ) ); ?>>
            <div class="atai-text-sm atai-leading-6">
              <label for="atai_network_hide_credits" class="atai-font-medium atai-text-gray-900"><?php esc_html_e( 'Hide credits display on subsites', 'alttext-ai' ); ?></label>
              <p id="atai_network_hide_credits_description" class="atai-m-0 atai-text-gray-600"><?php esc_html_e( 'When enabled, subsites won\'t see credit numbers, credit warnings or upgrade buttons. Their admins see "Alt text is managed by your network admin" instead.', 'alttext-ai' ); ?></p>
            </div>
          </div>
        </div>
    </section>
    <button type="submit" class="atai-button blue atai-min-h-9"><?php esc_html_e( 'Save network settings', 'alttext-ai' ); ?></button>
  </form>
  </div>
</div>
