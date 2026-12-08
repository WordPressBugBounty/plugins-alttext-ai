<?php
/**
 * Accessibility fixes card on Settings, shown once AltText.ai offers fixing for this site.
 *
 * @link       https://alttext.ai
 * @since      1.11.1
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php if ( ! defined( 'WPINC' ) ) die; ?>

<?php
  $repairs_status     = ATAI_Site_Health_Sync::status();
  $repairs_on         = ATAI_Repairs::active();
  $repairs_paused     = ATAI_Site_Health_Sync::paused();
  $repairs_unverified = ATAI_Site_Health_Sync::unverified();
  $repairs_shown      = $repairs_unverified || $repairs_on || $repairs_paused || ATAI_Site_Health_Sync::has_credential();
?>

<?php if ( $repairs_shown && current_user_can( 'manage_options' ) ) : ?>
  <section class="atai-card atai-my-5 atai-px-6 atai-py-5" aria-labelledby="atai-repairs-title">
    <h2 id="atai-repairs-title" class="atai-m-0 atai-p-0 atai-text-base atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Accessibility fixes', 'alttext-ai' ); ?></h2>
    <p class="atai-mt-0.5 atai-mb-0 atai-text-sm atai-text-gray-700" role="status">
      <?php
        if ( $repairs_unverified ) {
          ATAI_Site_Health_Sync::verify_step_seen();
          esc_html_e( 'Verify this site in AltText.ai first. Fixes can load here once the site is verified.', 'alttext-ai' );
        } elseif ( $repairs_paused ) {
          esc_html_e( 'Paused on this site. The fixing script does not load on your pages.', 'alttext-ai' );
        } elseif ( $repairs_on ) {
          esc_html_e( 'The fixing script loads on your pages. Manage fixes in AltText.ai.', 'alttext-ai' );
        } else {
          esc_html_e( 'Fixing is off for this site in AltText.ai.', 'alttext-ai' );
        }
      ?>
    </p>
    <?php if ( empty( $repairs_status['pause_confirmed'] ) && get_option( ATAI_Site_Health_Sync::PAUSED_OPTION ) && ATAI_Site_Health_Sync::has_credential() ) : ?>
      <p class="atai-m-0 atai-mt-2 atai-text-sm atai-text-rose-700" role="status">
        <?php $repairs_paused ? esc_html_e( 'Pause saved on this site, not yet confirmed with AltText.ai. Retrying.', 'alttext-ai' ) : esc_html_e( 'Resume saved on this site, not yet confirmed with AltText.ai. Retrying.', 'alttext-ai' ); ?>
      </p>
    <?php endif; ?>
    <?php if ( get_option( ATAI_Site_Health_Sync::NOTICE_OPTION ) ) : ?>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="notice notice-info inline atai-m-0 atai-mt-3">
        <p>
          <?php esc_html_e( 'If this site uses a page cache, clear it so your pages pick up this change.', 'alttext-ai' ); ?>
          <input type="hidden" name="action" value="atai_repairs">
          <input type="hidden" name="do" value="dismiss">
          <?php wp_nonce_field( 'atai_repairs' ); ?>
          <button type="submit" class="atai-button white atai-ml-2 atai-px-2 atai-py-0.5 atai-text-xs"><?php esc_html_e( 'Dismiss', 'alttext-ai' ); ?></button>
        </p>
      </form>
    <?php endif; ?>
    <div class="atai-mt-3 atai-flex atai-flex-wrap atai-items-center atai-gap-3">
      <?php
        $repairs_labels = array(
          'pause'  => __( 'Pause on this site', 'alttext-ai' ),
          'resume' => __( 'Resume on this site', 'alttext-ai' ),
          'sync'   => __( 'Sync now', 'alttext-ai' ),
        );
      ?>
      <?php foreach ( array( $repairs_paused ? 'resume' : 'pause', 'sync' ) as $repairs_do ) : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="atai-m-0">
          <input type="hidden" name="action" value="atai_repairs">
          <input type="hidden" name="do" value="<?php echo esc_attr( $repairs_do ); ?>">
          <?php wp_nonce_field( 'atai_repairs' ); ?>
          <button type="submit" class="atai-button white atai-no-underline atai-min-h-8 !atai-px-2.5 !atai-py-1.5 !atai-font-medium">
            <?php echo esc_html( $repairs_labels[ $repairs_do ] ); ?>
          </button>
        </form>
      <?php endforeach; ?>
      <?php if ( ! empty( $repairs_status['synced_at'] ) ) : ?>
        <span class="atai-text-[13px] atai-text-gray-600"><?php echo esc_html( sprintf( __( 'Last synced %s', 'alttext-ai' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $repairs_status['synced_at'] ) ) ); ?></span>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
