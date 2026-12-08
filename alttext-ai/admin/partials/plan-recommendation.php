<?php
/**
 * Recommended plan for a short run, from GET /api/v1/plan_recommendation; checkout links go in the actions slot.
 *
 * Expects $recommend (the server's recommendation) and $woo (WooCommerce Marketplace install); $flush drops the top margin inside the paused card.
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
  $backlog = number_format_i18n( $recommend['backlog'] );
  $yearly  = (int) $recommend['plan']['credits_yearly'];
  $cents   = (int) $recommend['plan']['price_yearly_cents'];
  $largest = ! empty( $recommend['above_largest'] );
  $facts   = array(
    __( 'Plan', 'alttext-ai' )    => $recommend['plan']['name'],
    __( 'Credits', 'alttext-ai' ) => $largest
      ? sprintf( __( '%1$s a year, about %2$s%% of your backlog', 'alttext-ai' ), number_format_i18n( $yearly ), number_format_i18n( floor( $yearly * 100 / max( 1, $recommend['backlog'] ) ) ) )
      : sprintf( __( '%1$s a year. Your backlog uses %2$s of them.', 'alttext-ai' ), number_format_i18n( $yearly ), $backlog ),
  );
  if ( $woo ) {
    $facts[ __( 'Billing', 'alttext-ai' ) ] = __( 'Through your WooCommerce.com account', 'alttext-ai' );
  } elseif ( ! $largest ) {
    /* translators: %s: yearly price in US dollars, e.g. 189 */
    $facts[ __( 'Price', 'alttext-ai' ) ] = sprintf( __( '$%s/year', 'alttext-ai' ), number_format_i18n( $cents / 100, $cents % 100 ? 2 : 0 ) );
  }
?>

<section class="<?php echo empty( $flush ) ? 'atai-mt-6' : 'atai-w-full'; ?> atai-box-border atai-flex atai-flex-wrap atai-items-start atai-justify-between atai-gap-6 atai-rounded-2xl atai-border atai-border-solid atai-border-primary-900/15 atai-bg-primary-50 atai-px-6 atai-py-5" aria-labelledby="atai-recommendation" data-atai-plan-recommendation="<?php echo esc_attr( wp_json_encode( $recommend ) ); ?>">
  <div class="atai-min-w-0 atai-flex-[1_1_360px]">
    <span class="atai-inline-flex atai-items-center atai-rounded-full atai-border atai-border-solid atai-border-primary-900/10 atai-bg-white atai-px-2.5 atai-py-1 atai-text-xs atai-font-medium atai-leading-4 atai-text-primary-600"><?php echo esc_html( $largest ? __( 'Our largest plan', 'alttext-ai' ) : __( 'Recommended for your library', 'alttext-ai' ) ); ?></span>
    <h3 id="atai-recommendation" class="atai-mb-0 atai-mt-2.5 atai-text-lg atai-font-semibold atai-leading-[26px] atai-text-gray-900 atai-[text-wrap:pretty]">
      <?php echo esc_html( $largest ? sprintf( __( 'Your library needs about %s credits.', 'alttext-ai' ), $backlog ) : sprintf( _n( 'Your library needs about %1$s credit. %2$s covers it, plus about a year of new uploads.', 'Your library needs about %1$s credits. %2$s covers it, plus about a year of new uploads.', $recommend['backlog'], 'alttext-ai' ), $backlog, $recommend['plan']['name'] ) ); ?>
    </h3>
    <?php if ( $largest ) : ?>
      <p class="atai-mt-1.5 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700"><?php echo esc_html( sprintf( __( 'Your library is bigger than this plan covers in a year. Talk to us about a custom plan, or start with %s and add credits as you go.', 'alttext-ai' ), $recommend['plan']['name'] ) ); ?></p>
    <?php endif; ?>
    <dl class="atai-m-0 atai-mt-4 atai-grid atai-grid-cols-[auto_minmax(0,1fr)] atai-gap-x-4 atai-gap-y-1.5 atai-text-sm atai-leading-5">
      <?php foreach ( $facts as $label => $value ) : ?>
        <dt class="atai-text-gray-600"><?php echo esc_html( $label ); ?></dt>
        <dd class="atai-m-0 atai-text-gray-900 <?php echo __( 'Plan', 'alttext-ai' ) === $label ? 'atai-font-semibold' : ''; ?>"><?php echo esc_html( $value ); ?></dd>
      <?php endforeach; ?>
    </dl>
  </div>
  <div class="atai-flex atai-flex-col atai-items-start atai-gap-2 atai-pt-7 max-[620px]:atai-w-full max-[620px]:atai-pt-0" data-atai-upgrade-actions>
    <?php
      $links = ATAI_Checkout::links( $recommend['backlog'], $recommend['plan']['name'] );
      $cta   = 'atai-button atai-box-border atai-inline-flex atai-min-h-9 atai-items-center atai-justify-center atai-gap-1.5 atai-no-underline max-[620px]:atai-min-h-11 max-[620px]:atai-w-full';
    ?>
    <?php if ( $largest ) : ?>
      <a class="<?php echo esc_attr( $cta ); ?> blue" href="https://alttext.ai/contact" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Talk to us', 'alttext-ai' ); ?></a>
      <a class="<?php echo esc_attr( $cta ); ?> white" href="<?php echo esc_url( $links['plans'] ); ?>" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="plans"><?php echo esc_html( sprintf( __( 'See %s', 'alttext-ai' ), $recommend['plan']['name'] ) ); ?><?php ATAI_Settings::the_icon( 'arrow-right', 'atai-size-4 atai-shrink-0' ); ?></a>
    <?php else : ?>
      <a class="<?php echo esc_attr( $cta ); ?> blue" href="<?php echo esc_url( $links['plans'] ); ?>" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="plans"><?php esc_html_e( 'See plans', 'alttext-ai' ); ?><?php ATAI_Settings::the_icon( 'arrow-right', 'atai-size-4 atai-shrink-0' ); ?></a>
    <?php endif; ?>
    <span class="atai-text-xs atai-leading-4 atai-text-gray-600"><?php echo esc_html( $woo ? __( 'Opens WooCommerce billing', 'alttext-ai' ) : __( 'Opens alttext.ai in a new tab', 'alttext-ai' ) ); ?></span>
  </div>
</section>
