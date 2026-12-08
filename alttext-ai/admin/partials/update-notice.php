<?php
/**
 * Existing users after updating: library-first setup, offered once per user, never a redirect.
 *
 * Rendered by ATAI_Settings::display_update_notice() with $missing (images missing alt text now).
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php if ( ! defined( 'WPINC' ) ) die; ?>

<div class="notice notice-info atai-update-offer" role="region" aria-labelledby="atai-update-notice" data-atai-update-notice>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="atai-update-offer__body">
    <input type="hidden" name="action" value="atai_dismiss">
    <input type="hidden" name="notice" value="update">
    <?php wp_nonce_field( 'atai_dismiss' ); ?>
    <img src="<?php echo esc_url( plugin_dir_url( dirname( __FILE__ ) ) . 'img/logo-symbol.svg' ); ?>" alt="" width="28" height="28" class="atai-update-offer__logo">
    <div class="atai-update-offer__text">
      <p id="atai-update-notice" class="atai-update-offer__title"><?php esc_html_e( 'AltText.ai now checks your site and your library', 'alttext-ai' ); ?></p>
      <p><?php echo esc_html( sprintf( _n( '%s image on this site is missing alt text. Take a minute to run the new site checks and see what a full run needs before anything starts.', '%s images on this site are missing alt text. Take a minute to run the new site checks and see what a full run needs before anything starts.', (int) $missing, 'alttext-ai' ), number_format_i18n( (int) $missing ) ) ); ?></p>
      <div class="atai-update-offer__actions">
        <button type="submit" name="go" value="1" class="button button-primary"><?php esc_html_e( 'Review my library', 'alttext-ai' ); ?></button>
        <button type="submit" class="button atai-update-offer__quiet"><?php esc_html_e( 'Not now', 'alttext-ai' ); ?></button>
      </div>
    </div>
    <button type="submit" class="notice-dismiss"><span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'alttext-ai' ); ?></span></button>
  </form>
</div>
