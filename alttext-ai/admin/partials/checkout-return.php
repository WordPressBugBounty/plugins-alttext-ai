<?php
/**
 * Return from checkout above the Bulk Generate plan or run card.
 *
 * Expects $checkout from ATAI_Checkout::arrive() and the fresh account on $this; $summary when on the plan screen.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php if ( ! defined( 'WPINC' ) ) die; ?>

<?php
  $n       = 'number_format_i18n';
  $have    = (int) ( $this->account['available'] ?? 0 );
  $added   = (int) ( $checkout['credits_added'] ?? 0 );
  $outcome = $checkout['outcome'] ?? null;
  $woo     = 'woocommerce' === ( $checkout['rail'] ?? '' );
  $lines   = array();
  if ( 'none' === $outcome ) {
    $plan_name = $this->account['plan_name'] ?? null;
    $heading   = 'plan' === $checkout['kind'] && $plan_name
      ? sprintf( __( '%1$s is active. You have %2$s credits.', 'alttext-ai' ), $plan_name, $n( $have ) )
      : sprintf( __( '%1$s credits added. You have %2$s credits.', 'alttext-ai' ), $n( $added ), $n( $have ) );
    if ( isset( $summary ) && $summary['count'] > 0 && $have >= $summary['credits_needed'] ) {
      $covers  = $summary['replacing'] > 0
        ? _n( 'That covers the %1$s image in this run, with about %2$s left for new uploads.', 'That covers the %1$s images in this run, with about %2$s left for new uploads.', $summary['count'], 'alttext-ai' )
        : _n( 'That covers the %1$s image still missing alt text, with about %2$s left for new uploads.', 'That covers the %1$s images still missing alt text, with about %2$s left for new uploads.', $summary['count'], 'alttext-ai' );
      $lines[] = sprintf( $covers, $n( $summary['count'] ), $n( $have - $summary['credits_needed'] ) );
    }
  } elseif ( 'resumed' === $outcome ) {
    $heading = sprintf( __( '%s credits added. Your run is going again.', 'alttext-ai' ), $n( $added ) );
    $lines[] = sprintf( __( 'It picked up at image ID %s, where it paused.', 'alttext-ai' ), $checkout['from'] );
    if ( $checkout['covers'] < $checkout['waiting'] ) {
      $lines[] = sprintf( _n( 'Your credits cover %1$s of the %2$s image waiting, so it pauses again after that.', 'Your credits cover %1$s of the %2$s images waiting, so it pauses again after that.', $checkout['waiting'], 'alttext-ai' ), $n( $checkout['covers'] ), $n( $checkout['waiting'] ) );
    }
  } else {
    $causes  = array(
      'key_limit'    => __( "This site's key reached its monthly limit, so the new credits can't be used yet.", 'alttext-ai' ),
      'credits_used' => __( 'Your new credits were already used before the run could restart.', 'alttext-ai' ),
      'expired'      => __( 'More than 24 hours passed since you left for checkout.', 'alttext-ai' ),
    );
    $heading = sprintf( __( 'Payment complete. %s credits added.', 'alttext-ai' ), $n( $added ) );
    $lines[] = is_array( $this->account ) ? sprintf( __( 'You now have %s credits.', 'alttext-ai' ), $n( $have ) ) : __( 'Your run is still paused.', 'alttext-ai' );
    if ( null !== $outcome && isset( $causes[ $outcome ] ) && ( ATAI_Settings::credits_hidden() || ! empty( $this->account['whitelabel'] ) ) ) {
      $lines[] = $causes[ $outcome ];
    }
  }
  if ( ATAI_Settings::credits_hidden() ) {
    $heading = __( 'Payment complete.', 'alttext-ai' );
    $lines   = array( 'resumed' === $outcome ? __( 'Your run is going again.', 'alttext-ai' ) : ( 'none' === $outcome ? '' : __( 'Your run is still paused.', 'alttext-ai' ) ) );
    $lines   = array_filter( $lines );
  }
  $focus = array( 'none' => '#atai-plan-form [type="submit"]', 'credits_used' => '[data-atai-checkout-action="credits"]', 'key_limit' => '[data-atai-checkout-action="raise"]', 'expired' => '[data-atai-run-do="resume"]' );
?>

<?php if ( 'pending' === $checkout['status'] ) : ?>
  <section class="atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white atai-p-4 sm:atai-p-6" aria-labelledby="atai-checkout-heading" data-atai-checkout data-handoff="<?php echo esc_attr( $checkout['handoff'] ); ?>" data-run="<?php echo esc_attr( $checkout['run'] ); ?>" data-purchase="<?php echo esc_attr( $checkout['purchase'] ?? '' ); ?>" data-every="<?php echo $woo ? 10 : 3; ?>" data-until="<?php echo $woo ? 300 : 60; ?>">
    <div data-atai-checkout-waiting aria-busy="true"><div class="atai-flex atai-items-start atai-gap-4">
      <span class="atai-mt-1 atai-block atai-size-[18px] atai-shrink-0 atai-animate-spin atai-rounded-full atai-border-2 atai-border-solid atai-border-gray-300 atai-border-r-primary-600 atai-border-t-primary-600" aria-hidden="true"></span>
      <div>
        <h2 id="atai-checkout-heading" class="atai-m-0 atai-text-lg atai-font-semibold atai-text-gray-900" role="status"><?php esc_html_e( 'Waiting for your credits to land', 'alttext-ai' ); ?></h2>
        <p class="atai-mb-0 atai-mt-1 atai-text-sm atai-text-gray-700"><?php echo esc_html( $woo ? __( "WooCommerce payments can take a few minutes. You can leave this page, and we'll update it when the credits land.", 'alttext-ai' ) : __( 'This usually takes a few seconds. You can leave this page, and your credits will show up here once they arrive.', 'alttext-ai' ) ); ?></p>
      </div>
    </div></div>
    <div data-atai-checkout-late hidden><div class="atai-flex atai-items-start atai-gap-4">
      <?php ATAI_Settings::the_icon( 'clock', 'atai-size-5 atai-shrink-0 atai-text-amber-600' ); ?>
      <div>
        <h2 class="atai-m-0 atai-text-lg atai-font-semibold atai-text-gray-900" role="status"><?php esc_html_e( "Your payment went through but the credits haven't shown up yet.", 'alttext-ai' ); ?></h2>
        <p class="atai-mb-0 atai-mt-1 atai-text-sm atai-text-gray-700"><?php esc_html_e( 'Refresh in a minute, or contact support.', 'alttext-ai' ); ?></p>
        <div class="atai-mt-3.5 atai-flex atai-flex-wrap atai-gap-2 max-sm:atai-flex-col">
          <button type="button" class="atai-button white atai-min-h-8 !atai-py-1.5 !atai-px-2.5 !atai-font-medium atai-justify-center max-[960px]:atai-min-h-11" data-atai-checkout-refresh><?php esc_html_e( 'Refresh', 'alttext-ai' ); ?></button>
          <a class="atai-button atai-min-h-8 !atai-py-1.5 !atai-px-2.5 !atai-font-medium atai-box-border atai-justify-center atai-border-transparent atai-bg-transparent atai-text-gray-700 atai-no-underline hover:atai-bg-gray-100 max-[960px]:atai-min-h-11" href="https://alttext.ai/support" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Contact support', 'alttext-ai' ); ?></a>
        </div>
      </div>
    </div></div>
  </section>
<?php else : ?>
  <div class="atai-alert success atai-items-center" role="status" data-atai-checkout-done data-focus="<?php echo esc_attr( $focus[ $outcome ] ?? '' ); ?>">
    <?php ATAI_Settings::the_icon( 'check-circle', 'atai-size-5 atai-shrink-0 atai-text-emerald-600' ); ?>
    <div class="atai-min-w-0">
      <h2 class="atai-m-0 atai-text-base atai-font-medium atai-leading-6 atai-text-emerald-800"><?php echo esc_html( $heading ); ?></h2>
      <?php foreach ( $lines as $line ) : ?>
        <p class="atai-mb-0 atai-mt-0.5"><?php echo esc_html( $line ); ?></p>
      <?php endforeach; ?>
      <?php if ( 'key_limit' === $outcome && ( ATAI_Settings::credits_hidden() || ! empty( $this->account['whitelabel'] ) ) ) : ?>
        <a class="atai-button white atai-mt-2 atai-box-border atai-inline-flex atai-min-h-9 atai-no-underline max-[960px]:atai-min-h-11" href="https://alttext.ai/account/api_keys" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="raise"><?php esc_html_e( 'Raise the limit in API Keys', 'alttext-ai' ); ?></a>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
