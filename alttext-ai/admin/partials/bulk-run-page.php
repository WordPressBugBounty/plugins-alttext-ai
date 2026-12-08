<?php
/**
 * Bulk Generate while a run is active (or unreadable): the run card, and for anyone but its owner
 * the disabled "Start another run" block.
 *
 * Expects $run from ATAI_Bulk_Run::read() in bulk-generate.php.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php if ( ! defined( 'WPINC' ) ) die; ?>

<div class="wrap atai-mr-5">
  <div class="atai-page atai-flex atai-max-w-[1152px] atai-flex-col atai-gap-6 max-[782px]:atai-gap-4">
    <div>
      <h1 class="!atai-m-0 !atai-px-0 !atai-pb-0 !atai-pt-3.5 !atai-text-2xl !atai-font-semibold atai-text-gray-900 max-[782px]:!atai-pt-1 max-[782px]:!atai-text-[22px] max-[782px]:!atai-leading-[30px]"><?php esc_html_e( 'Bulk generate alt text', 'alttext-ai' ); ?></h1>
    </div>
    <hr class="wp-header-end">

    <?php if ( ! empty( $checkout ) ) : ?>
      <?php require __DIR__ . '/checkout-return.php'; ?>
    <?php endif; ?>

    <?php if ( is_wp_error( $run ) ) : ?>
      <p class="atai-alert danger atai-m-0" role="alert"><?php ATAI_Settings::the_icon( 'exclamation-circle', 'atai-size-5 atai-shrink-0 atai-text-rose-600' ); echo esc_html( $run->get_error_message() ); ?></p>
    <?php else : ?>
      <p class="atai-sr-only" role="status" data-atai-run-announce></p>
      <div data-atai-run-slot data-nonce="<?php echo esc_attr( wp_create_nonce( 'atai_run' ) ); ?>" data-results="<?php echo esc_url( admin_url( 'admin.php?page=atai-bulk-generate&atai_results=1' ) ); ?>"><?php echo ATAI_Bulk_Run::render( $run, $this->account, ! empty( $checkout ) && 'granted' === $checkout['status'] ? ( $checkout['outcome'] ?? null ) : null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the partial ?></div>

      <?php if ( (int) $run['owner'] !== get_current_user_id() ) : ?>
        <section class="atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white atai-p-6 max-[782px]:atai-p-5" aria-labelledby="atai-run-another">
          <h2 id="atai-run-another" class="atai-m-0 atai-text-lg atai-font-semibold atai-leading-[26px] atai-text-gray-900"><?php esc_html_e( 'Start another run', 'alttext-ai' ); ?></h2>
          <div class="atai-mt-4 atai-flex atai-flex-wrap atai-items-center atai-gap-3">
            <button type="button" class="atai-button blue atai-box-border atai-min-h-11 atai-px-5" disabled aria-describedby="atai-run-one-at-a-time"><?php esc_html_e( 'Generate alt text', 'alttext-ai' ); ?></button>
            <p id="atai-run-one-at-a-time" class="atai-m-0 atai-text-sm atai-leading-5 atai-text-gray-700"><?php esc_html_e( 'One bulk run at a time. You can start another when this one finishes or is cancelled.', 'alttext-ai' ); ?></p>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
