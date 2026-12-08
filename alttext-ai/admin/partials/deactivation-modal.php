<?php
/**
 * Deactivation feedback modal.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 *
 * @var int|null $left      Images left in a running bulk run, or null.
 * @var bool     $connected Whether the site has an API key.
 */

if ( ! defined( 'WPINC' ) ) {
  die;
}

$atai_reasons = array(
  'too_expensive'   => __( 'Too expensive', 'alttext-ai' ),
  'quality'         => __( "Alt text quality wasn't good enough", 'alttext-ai' ),
  'missing_feature' => __( 'Missing a feature I need', 'alttext-ai' ),
  'broken'          => __( "Something didn't work", 'alttext-ai' ),
  'no_help'         => __( "Didn't get the help I needed", 'alttext-ai' ),
  'one_time'        => __( 'Only needed it once', 'alttext-ai' ),
  'switching'       => __( 'Switching to another plugin', 'alttext-ai' ),
  'temporary'       => __( 'Temporary / debugging', 'alttext-ai' ),
  'other'           => __( 'Other', 'alttext-ai' ),
);
$atai_support = '<a class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800" href="https://alttext.ai/support" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Contact support', 'alttext-ai' ) . '</a>';
$atai_help    = array(
  'broken'  => $connected
    ? __( 'We usually reply within a day.', 'alttext-ai' )
    : __( "It looks like this site never finished connecting. That's usually a firewall on the host, and we can help.", 'alttext-ai' ),
  'no_help' => __( 'Sorry about that. Reply to us directly and it comes straight to the team.', 'alttext-ai' ),
);
?>
<div id="atai-deactivate" class="atai-fixed atai-inset-0 atai-z-[100000] atai-box-border atai-flex-col atai-overflow-y-auto atai-bg-gray-900/55 atai-p-3 [&:not([hidden])]:atai-flex" hidden
  data-plugin="<?php echo esc_attr( plugin_basename( ATAI_PLUGIN_FILE ) ); ?>"
  data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
  data-consent="<?php echo ATAI_Connect_Service::usage_data_enabled() ? '1' : ''; ?>">
  <form role="dialog" aria-modal="true" aria-labelledby="atai-deactivate-title" <?php echo null === $left ? '' : 'aria-describedby="atai-deactivate-run"'; ?> class="atai-mx-auto atai-w-full atai-max-w-[560px] sm:atai-my-auto atai-rounded-2xl atai-bg-white atai-font-sans atai-text-gray-900 atai-shadow-lg" novalidate>
    <input type="hidden" name="action" value="atai_deactivation_survey">
    <input type="hidden" name="_ajax_nonce" value="<?php echo esc_attr( wp_create_nonce( 'atai_deactivation_survey' ) ); ?>">
    <input type="hidden" name="uuid" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
    <div class="atai-flex atai-items-start atai-justify-between atai-gap-4 atai-px-6 atai-pt-5">
      <h2 id="atai-deactivate-title" tabindex="-1" class="atai-m-0 atai-text-lg atai-font-semibold atai-leading-[26px] atai-text-gray-900 atai-[text-wrap:pretty] focus:atai-outline-none"><?php esc_html_e( 'Quick question before you go: why are you deactivating?', 'alttext-ai' ); ?></h2>
      <button type="button" data-atai-close class="atai-button atai-box-border atai-size-11 atai-shrink-0 atai-border-transparent atai-bg-transparent atai-p-0 atai-text-gray-700 hover:atai-bg-gray-100 sm:atai-size-8" aria-label="<?php esc_attr_e( 'Close and keep AltText.ai active', 'alttext-ai' ); ?>">
        <svg class="atai-size-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M5.28 4.22a.75.75 0 0 0-1.06 1.06L6.94 8l-2.72 2.72a.75.75 0 1 0 1.06 1.06L8 9.06l2.72 2.72a.75.75 0 1 0 1.06-1.06L9.06 8l2.72-2.72a.75.75 0 0 0-1.06-1.06L8 6.94 5.28 4.22Z"/></svg>
      </button>
    </div>
    <?php if ( null !== $left ) : ?>
      <p id="atai-deactivate-run" class="atai-mx-6 atai-mb-0 atai-mt-3 atai-flex atai-items-start atai-gap-2 atai-rounded-lg atai-border atai-border-solid atai-border-amber-900/15 atai-bg-amber-50 atai-px-3 atai-py-2.5 atai-text-sm atai-leading-5 atai-text-amber-900">
        <svg class="atai-mt-0.5 atai-size-4 atai-shrink-0 atai-text-amber-600" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M6.701 2.25c.577-1 2.02-1 2.598 0l5.196 9a1.5 1.5 0 0 1-1.299 2.25H2.804a1.5 1.5 0 0 1-1.3-2.25l5.197-9ZM8 4a.75.75 0 0 1 .75.75v3a.75.75 0 1 1-1.5 0v-3A.75.75 0 0 1 8 4Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
        <span><?php echo esc_html( sprintf( _n( 'A bulk run is in progress (%s image left). Deactivating pauses it. After reactivating, resume it from Bulk Generate.', 'A bulk run is in progress (%s images left). Deactivating pauses it. After reactivating, resume it from Bulk Generate.', $left, 'alttext-ai' ), number_format_i18n( $left ) ) ); ?></span>
      </p>
    <?php endif; ?>
    <fieldset class="atai-m-0 atai-border-0 atai-px-6 atai-pb-0 atai-pt-4">
      <legend class="screen-reader-text"><?php esc_html_e( 'Reason for deactivating', 'alttext-ai' ); ?></legend>
      <div class="atai-grid atai-gap-0.5">
        <?php foreach ( $atai_reasons as $atai_code => $atai_label ) : ?>
          <div class="atai-rounded-lg has-[:checked]:atai-rounded-[10px] has-[:checked]:atai-bg-primary-50 has-[:checked]:atai-ring-1 has-[:checked]:atai-ring-inset has-[:checked]:atai-ring-primary-900/15">
            <label class="atai-box-border atai-flex atai-min-h-11 atai-cursor-pointer atai-items-start atai-gap-2.5 atai-px-2.5 atai-py-2 atai-text-sm atai-leading-5 has-[:checked]:atai-font-semibold sm:atai-min-h-0">
              <input type="radio" name="reason" value="<?php echo esc_attr( $atai_code ); ?>" class="!atai-m-0 !atai-mt-0.5 !atai-size-4 !atai-min-w-4 atai-shrink-0" <?php echo isset( $atai_help[ $atai_code ] ) ? 'aria-describedby="atai-deactivate-help-' . esc_attr( $atai_code ) . '"' : ''; ?>>
              <?php echo esc_html( $atai_label ); ?>
            </label>
            <?php if ( isset( $atai_help[ $atai_code ] ) ) : ?>
              <div id="atai-deactivate-help-<?php echo esc_attr( $atai_code ); ?>" data-atai-help="<?php echo esc_attr( $atai_code ); ?>" hidden>
                <div class="atai-mb-2.5 atai-ml-9 atai-mr-2.5 atai-flex atai-items-start atai-gap-2.5 atai-rounded-lg atai-border atai-border-solid atai-border-primary-900/15 atai-bg-white atai-p-3 atai-text-sm atai-leading-[22px]">
                  <svg class="atai-size-5 atai-shrink-0 atai-text-primary-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="m7.171 4.146 1.947 2.466a3.514 3.514 0 0 1 1.764 0l1.947-2.466a6.52 6.52 0 0 0-5.658 0Zm8.683 3.025-2.466 1.947c.15.578.15 1.186 0 1.764l2.466 1.947a6.52 6.52 0 0 0 0-5.658Zm-3.025 8.683-1.947-2.466c-.578.15-1.186.15-1.764 0l-1.947 2.466a6.52 6.52 0 0 0 5.658 0ZM4.146 12.83l2.466-1.947a3.514 3.514 0 0 1 0-1.764L4.146 7.171a6.52 6.52 0 0 0 0 5.658ZM5.63 3.297a8.01 8.01 0 0 1 8.738 0 8.031 8.031 0 0 1 2.334 2.334 8.01 8.01 0 0 1 0 8.738 8.033 8.033 0 0 1-2.334 2.334 8.01 8.01 0 0 1-8.738 0 8.032 8.032 0 0 1-2.334-2.334 8.01 8.01 0 0 1 0-8.738A8.03 8.03 0 0 1 5.63 3.297Zm5.198 4.882a2.008 2.008 0 0 0-2.243.407 1.994 1.994 0 0 0-.407 2.243 1.993 1.993 0 0 0 .992.992 2.008 2.008 0 0 0 2.243-.407c.176-.175.31-.374.407-.585a2.008 2.008 0 0 0-.407-2.243 1.993 1.993 0 0 0-.585-.407Z" clip-rule="evenodd"/></svg>
                  <div>
                    <?php if ( 'broken' === $atai_code ) : ?>
                      <strong class="atai-font-semibold"><?php esc_html_e( 'Want help before you go?', 'alttext-ai' ); ?></strong>
                    <?php endif; ?>
                    <?php echo esc_html( $atai_help[ $atai_code ] ); ?>
                    <?php if ( 'broken' === $atai_code && ! $connected ) : ?>
                      <div class="atai-mt-1.5 atai-flex atai-flex-wrap atai-gap-4">
                        <?php echo $atai_support; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <a class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800" href="<?php echo esc_url( admin_url( 'admin.php?page=atai-setup&atai_key=1' ) ); ?>"><?php esc_html_e( 'Paste an API key instead', 'alttext-ai' ); ?></a>
                      </div>
                    <?php else : ?>
                      <?php echo $atai_support; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="atai-px-6 atai-pt-3">
      <label for="atai-deactivate-comment" class="atai-block atai-text-sm atai-font-medium atai-leading-6" data-atai-comment-label data-broken="<?php esc_attr_e( 'What went wrong?', 'alttext-ai' ); ?>">
        <span><?php esc_html_e( 'Anything else?', 'alttext-ai' ); ?></span> <span class="atai-font-normal atai-text-gray-600"><?php esc_html_e( '(optional)', 'alttext-ai' ); ?></span>
      </label>
      <textarea id="atai-deactivate-comment" name="comment" rows="2" class="atai-input atai-box-border atai-mt-1 atai-min-h-16" aria-describedby="atai-deactivate-comment-note"></textarea>
      <p id="atai-deactivate-comment-note" class="atai-mb-0 atai-mt-1.5 atai-text-[13px] atai-text-gray-600"><?php esc_html_e( 'Your answer is sent to AltText.ai.', 'alttext-ai' ); ?></p>
    </div>
    <p role="status" class="atai-mx-6 atai-mb-0 atai-mt-3 atai-text-sm atai-font-medium atai-text-rose-700 empty:atai-hidden" data-atai-prompt data-message="<?php esc_attr_e( 'Pick a reason, or choose Skip & deactivate.', 'alttext-ai' ); ?>"></p>
    <div class="atai-mt-4 atai-flex atai-flex-col-reverse atai-gap-2 atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-px-6 atai-py-5 sm:atai-flex-row sm:atai-justify-end">
      <button type="button" data-atai-skip class="atai-button atai-border-transparent atai-bg-transparent atai-text-gray-700 hover:atai-bg-gray-100"><?php esc_html_e( 'Skip & deactivate', 'alttext-ai' ); ?></button>
      <button type="submit" class="atai-button blue"><?php esc_html_e( 'Submit & deactivate', 'alttext-ai' ); ?></button>
    </div>
  </form>
</div>
