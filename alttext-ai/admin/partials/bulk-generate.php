<?php
/**
 * Bulk Generate plan screen: library stats, the run's quote and its options.
 *
 * "Generate" posts the plan's request fields to admin-post.php?action=atai_start_run, which approves
 * ATAI_Selection_Plan::from_request() and starts the run.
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
  $run       = ATAI_Bulk_Run::read();
  $run_error = get_transient( 'atai_run_error_' . get_current_user_id() );
  if ( $run_error ) {
    delete_transient( 'atai_run_error_' . get_current_user_id() );
  }
  if ( is_wp_error( $run ) || ATAI_Bulk_Run::active( $run ) ) {
    require __DIR__ . '/bulk-run-page.php';
    return;
  }
  if ( is_array( $run ) && isset( $_GET['atai_results'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view
    require __DIR__ . '/bulk-results.php';
    return;
  }
?>

<?php
  $state     = $this->account_state();
  $view      = $this->visible_account();
  $hidden    = 'managed' === $view['state'];
  $credits   = 'ok' === $state ? (int) $this->account['available'] : null;
  $plan      = ATAI_Selection_Plan::from_request( $_GET, $credits ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view
  $summary   = $plan->summary();
  $run_error = $plan->error ? $plan->error->get_error_message() : $run_error;
  $selection = 'selection' === $plan->intent;
  $library   = $selection ? ( new ATAI_Selection_Plan( array(), $credits ) )->summary() : $summary;
  $with_alt  = $library['total'] - $library['missing'];
  $percent   = function ( $part ) use ( $library ) {
    return number_format_i18n( $library['total'] > 0 ? ATAI_Coverage::percent( $part, $library['total'] ) : 0 );
  };
  $short     = null !== $credits && $summary['affordable'] < $summary['count'];
  $run_count = $short ? $summary['affordable'] : $summary['count'];
  $is_trial  = ! $view['whitelabel'] && 'none' === ( $view['billing_rail'] ?? 'none' );
  $image_bad = 'problem' === ( get_transient( 'atai_image_check' )['status'] ?? '' );
  $recommend = $short && ! $view['whitelabel'] && ! $hidden ? $this->plan_recommendation( $summary['credits_needed'] ) : null;
  $woo       = get_option( 'atai_woo_marketplace' ) === 'yes';
  $request   = array_intersect_key( wp_unslash( $_GET ), array_flip( array( 'atai_batch_id', 'atai_edit_guard', 'atai_attached', 'atai_only_new', 'atai_wc_products', 'atai_wc_only_featured' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
  $filter    = function ( $param, $extra = array() ) {
    $on = isset( $_GET[ $param ] ) && '1' === $_GET[ $param ]; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    return array( $on, $on ? remove_query_arg( array_merge( array( $param ), $extra ) ) : add_query_arg( $param, '1' ) );
  };

  $cards = array();
  if ( $selection ) {
    $cards[] = array( __( 'Selected images', 'alttext-ai' ), $summary['count'] + $summary['protected'], __( 'From Media Library · Ready', 'alttext-ai' ), 'selected' );
  }
  $cards[] = array( __( 'Total images', 'alttext-ai' ), $library['total'], __( 'In your Media Library', 'alttext-ai' ), 'neutral' );
  $cards[] = array( __( 'Missing alt text', 'alttext-ai' ), $library['missing'], sprintf( __( '%1$s%% of %2$s', 'alttext-ai' ), $percent( $library['missing'] ), number_format_i18n( $library['total'] ) ), $library['missing'] > 0 && ! $selection ? 'danger' : 'neutral' );
  if ( ! $hidden ) {
    $plan_line = $is_trial ? __( 'free trial', 'alttext-ai' ) : ( $view['whitelabel'] ? '' : sprintf( __( '%s plan', 'alttext-ai' ), $view['plan_name'] ) );
    $context   = $short ? ( '' === $plan_line ? __( 'Low', 'alttext-ai' ) : sprintf( __( 'Low · %s', 'alttext-ai' ), $plan_line ) ) : ( $is_trial ? __( 'Free trial', 'alttext-ai' ) : $plan_line );
    $cards[]   = array( __( 'Available credits', 'alttext-ai' ), $credits, null === $credits ? __( 'Unavailable', 'alttext-ai' ) : $context, 'unavailable' === $state ? 'unavailable' : ( $short ? 'warning' : 'neutral' ) );
  } else {
    $cards[] = array( __( 'Credits', 'alttext-ai' ), null, '', 'managed' );
  }
  $tones = array(
    'neutral'  => array( 'atai-text-gray-600', '' ),
    'selected' => array( 'atai-text-primary-800', '' ),
    'danger'   => array( 'atai-text-rose-700', '' ),
    'warning'  => array( 'atai-text-amber-800', '' ),
  );
  $unavailable = 'unavailable' === $state;
  $returned    = ! empty( $checkout ) && 'granted' === $checkout['status'] && 'none' === ( $checkout['outcome'] ?? null );
  $section = 'atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white';
?>

<div class="wrap atai-mr-5">
  <div class="atai-page atai-flex atai-max-w-[1152px] atai-flex-col atai-gap-6 max-[782px]:atai-gap-4">
    <div>
      <h1 class="!atai-m-0 !atai-px-0 !atai-pb-0 !atai-pt-3.5 !atai-text-2xl !atai-font-semibold atai-text-gray-900 max-[782px]:!atai-pt-1 max-[782px]:!atai-text-[22px] max-[782px]:!atai-leading-[30px]"><?php esc_html_e( 'Bulk generate alt text', 'alttext-ai' ); ?></h1>
    </div>
    <hr class="wp-header-end">

    <?php if ( ! empty( $checkout ) ) : ?>
      <?php require __DIR__ . '/checkout-return.php'; ?>
    <?php endif; ?>

    <?php if ( $run_error ) : ?>
      <p class="atai-alert danger atai-m-0" role="alert"><?php ATAI_Settings::the_icon( 'exclamation-circle', 'atai-size-5 atai-shrink-0 atai-text-rose-600' ); echo esc_html( $run_error ); ?></p>
    <?php endif; ?>

    <?php if ( 'invalid' === $state ) : ?>
      <div class="atai-alert warning">
        <?php ATAI_Settings::the_icon( 'exclamation-triangle', 'atai-size-5 atai-shrink-0 atai-text-amber-600' ); ?>
        <p class="atai-m-0">
          <?php
            echo 'invalid' === $state
              ? esc_html__( 'Your API key appears to be invalid. Please update it in Settings before running Bulk Generate.', 'alttext-ai' )
              : esc_html__( 'Unable to verify your account. Please check your API key in Settings, or try reloading this page. If the problem persists, your server may be blocking connections to alttext.ai.', 'alttext-ai' );
          ?>
        </p>
      </div>
    <?php endif; ?>

    <?php if ( 'ok' === $state && ! $hidden && $is_trial && $credits <= 0 && $library['missing'] > 0 && ! $selection && ATAI_Settings::trial_out_card_shown() ) : ?>
      <?php require __DIR__ . '/trial-out-card.php'; ?>
  </div>
</div>
      <?php return; ?>
    <?php endif; ?>

    <?php if ( 'ok' === $state ) : ?>
      <div data-atai-site-checks><?php echo $this->checking_site_checks(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the partial ?></div>
    <?php endif; ?>

    <dl class="atai-m-0 atai-grid atai-grid-cols-2 atai-gap-4 atai-transition-opacity max-[782px]:atai-gap-3 <?php echo count( $cards ) > 3 ? 'xl:atai-grid-cols-[1.2fr_repeat(3,minmax(0,1fr))]' : 'lg:atai-grid-cols-3'; ?>" data-atai-dim>
      <?php foreach ( $cards as $i => $card ) : ?>
        <?php if ( 'managed' === $card[3] ) : ?>
          <div class="<?php echo esc_attr( $section ); ?> atai-min-w-0 !atai-bg-gray-50 atai-p-4 min-[783px]:atai-p-5">
            <dt class="atai-text-sm atai-font-medium atai-leading-5 atai-text-gray-600"><?php echo esc_html( $card[0] ); ?></dt>
            <dd class="atai-m-0 atai-mt-2 atai-text-[15px] atai-font-medium atai-leading-[22px] atai-text-gray-900"><?php esc_html_e( 'Managed by your network admin', 'alttext-ai' ); ?></dd>
          </div>
          <?php continue; ?>
        <?php endif; ?>
        <?php if ( 'unavailable' === $card[3] ) : ?>
          <div class="<?php echo esc_attr( $section ); ?> atai-min-w-0 !atai-bg-gray-50 atai-p-4 min-[783px]:atai-p-5">
            <dt class="atai-text-sm atai-font-medium atai-leading-5 atai-text-gray-600"><?php echo esc_html( $card[0] ); ?></dt>
            <dd class="atai-m-0 atai-mt-2 atai-text-[15px] atai-font-medium atai-leading-[22px] atai-text-gray-900"><?php esc_html_e( "Couldn't load.", 'alttext-ai' ); ?></dd>
            <dd class="atai-m-0 atai-mt-1.5"><a class="atai-button white atai-min-h-7 !atai-px-2 !atai-py-1 !atai-text-xs !atai-font-medium atai-no-underline" href="<?php echo esc_url( add_query_arg( 'atai_refresh_account', '1' ) ); ?>"><?php esc_html_e( 'Check again', 'alttext-ai' ); ?></a></dd>
          </div>
          <?php continue; ?>
        <?php endif; ?>
        <div class="<?php echo esc_attr( $section ); ?> atai-min-w-0 atai-p-4 min-[783px]:atai-p-5 <?php echo ! $selection && 0 === $i ? 'max-sm:atai-hidden' : ''; ?> <?php echo 'selected' === $card[3] ? '!atai-border-primary-900/15 !atai-bg-primary-50' : ''; ?>">
          <dt class="atai-text-sm atai-leading-5 <?php echo 'selected' === $card[3] ? 'atai-font-semibold atai-text-primary-800' : 'atai-font-medium atai-text-gray-600'; ?>"><?php echo esc_html( $card[0] ); ?></dt>
          <dd class="atai-m-0 atai-mt-2 atai-whitespace-nowrap atai-text-3xl atai-font-semibold atai-tabular-nums atai-text-gray-900 max-[782px]:atai-mt-1 max-[782px]:atai-text-[26px] max-[782px]:atai-leading-8"><?php echo esc_html( null === $card[1] ? __( 'N/A', 'alttext-ai' ) : number_format_i18n( $card[1] ) ); ?></dd>
          <dd class="atai-m-0 atai-mt-1 atai-flex atai-items-center atai-gap-1.5 atai-text-[13px] atai-leading-5 max-[782px]:atai-mt-0.5 <?php echo esc_attr( $tones[ $card[3] ][0] ); ?>">
            <?php if ( $tones[ $card[3] ][1] ) { ATAI_Settings::the_icon( $tones[ $card[3] ][1], 'atai-size-3.5 atai-shrink-0' ); } ?><?php echo esc_html( $card[2] ); ?>
          </dd>
        </div>
      <?php endforeach; ?>
    </dl>

    <section class="<?php echo esc_attr( $section ); ?> !atai-border-primary-900/15 atai-p-6 atai-transition-opacity max-[782px]:atai-p-5" aria-labelledby="atai-estimate" data-atai-dim>
      <div class="atai-grid atai-items-start atai-gap-6 <?php echo $unavailable ? '' : 'lg:atai-grid-cols-[minmax(0,1fr)_300px]'; ?> lg:atai-gap-8">
        <div>
          <h2 id="atai-estimate" class="atai-m-0 atai-text-xl atai-font-semibold atai-text-gray-900 max-[782px]:atai-text-lg max-[782px]:atai-leading-[26px]">
            <?php
              if ( 0 === $summary['count'] ) {
                esc_html_e( 'No images in this run need alt text.', 'alttext-ai' );
              } elseif ( $unavailable ) {
                echo esc_html( sprintf( _n( 'This run covers %s image.', 'This run covers %s images.', $summary['count'], 'alttext-ai' ), number_format_i18n( $summary['count'] ) ) );
              } else {
                echo esc_html( sprintf( _n( 'This run needs %s credit.', 'This run needs %s credits.', $summary['credits_needed'], 'alttext-ai' ), number_format_i18n( $summary['credits_needed'] ) ) );
              }
            ?>
          </h2>

          <?php $quote = null !== $credits && ! $hidden && $summary['count'] > 0 && ( $short || 0 === $summary['protected'] ); ?>
          <?php if ( $quote ) : ?>
            <div class="atai-mt-4 atai-h-2.5 atai-overflow-hidden atai-rounded-full atai-bg-gray-200 max-[782px]:atai-mt-3" role="img" aria-label="<?php echo esc_attr( $short ? sprintf( __( '%1$s of %2$s images covered', 'alttext-ai' ), number_format_i18n( $run_count ), number_format_i18n( $summary['count'] ) ) : sprintf( __( '%1$s of %2$s credits', 'alttext-ai' ), number_format_i18n( $summary['credits_needed'] ), number_format_i18n( $credits ) ) ); ?>">
              <div class="atai-h-full atai-rounded-full atai-bg-primary-600" style="width:<?php echo esc_attr( max( 1, $short ? floor( $run_count * 100 / $summary['count'] ) : ( $credits > 0 ? floor( $summary['credits_needed'] * 100 / $credits ) : 100 ) ) ); ?>%"></div>
            </div>
            <p class="atai-mt-2 atai-mb-0 atai-text-[13px] atai-leading-5 atai-text-gray-700 max-[782px]:atai-hidden">
              <?php
                echo esc_html(
                  $short && $view['whitelabel']
                    ? sprintf( _n( 'Your credits cover %s image. To get more, contact your provider.', 'Your credits cover %s images. To get more, contact your provider.', $run_count, 'alttext-ai' ), number_format_i18n( $run_count ) )
                    : ( $short
                    ? sprintf( _n( 'Your credits cover %1$s image. %2$s would stay without alt text for now.', 'Your credits cover %1$s images. %2$s would stay without alt text for now.', $run_count, 'alttext-ai' ), number_format_i18n( $run_count ), number_format_i18n( $summary['count'] - $run_count ) )
                    : sprintf( __( '%s credits left after this run.', 'alttext-ai' ), number_format_i18n( $credits - $summary['credits_needed'] ) ) )
                  . ( $returned && ! $short ? ' ' . ( $summary['double'] > 0 ? __( 'AVIF and SVG count as 2 credits each.', 'alttext-ai' ) : __( 'AVIF and SVG count as 2 credits each. This run has none.', 'alttext-ai' ) ) : '' )
                );
              ?>
            </p>
          <?php endif; ?>
          <?php if ( $unavailable && $summary['count'] > 0 ) : ?>
            <p class="atai-mt-1.5 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700"><?php esc_html_e( "We couldn't check your credits, so there's no estimate right now. AVIF and SVG count as 2 credits each.", 'alttext-ai' ); ?></p>
          <?php elseif ( $summary['count'] > 0 ) : ?>
            <p class="atai-mt-2 atai-mb-0 atai-hidden atai-text-[13px] atai-leading-5 atai-text-gray-700 max-[782px]:atai-block"><?php echo esc_html( $summary['double'] > 0 ? __( 'AVIF and SVG count as 2 credits each.', 'alttext-ai' ) : __( 'AVIF and SVG count as 2 credits each. This run has none.', 'alttext-ai' ) ); ?></p>
          <?php endif; ?>
          <?php if ( $summary['protected'] > 0 ) : ?>
            <p class="atai-mt-2 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700">
              <?php
                echo esc_html(
                  $selection
                    ? sprintf( _n( 'Of your %1$s selected images, %2$s has alt text you edited by hand. It stays as it is.', 'Of your %1$s selected images, %2$s have alt text you edited by hand. Those stay as they are.', $summary['protected'], 'alttext-ai' ), number_format_i18n( $summary['count'] + $summary['protected'] ), number_format_i18n( $summary['protected'] ) )
                    : sprintf( _n( '%s image has alt text you edited by hand. It stays as it is.', '%s images have alt text you edited by hand. Those stay as they are.', $summary['protected'], 'alttext-ai' ), number_format_i18n( $summary['protected'] ) )
                );
              ?>
            </p>
          <?php endif; ?>
          <?php if ( $image_bad ) : ?>
            <p data-atai-image-warning class="atai-mt-2 atai-mb-0 atai-flex atai-items-center atai-gap-1.5 atai-text-[13px] atai-font-medium atai-text-amber-800"><?php ATAI_Settings::the_icon( 'exclamation-triangle', 'atai-size-3.5 atai-shrink-0' ); ?><?php esc_html_e( 'Fix the image check first, or the run will fail.', 'alttext-ai' ); ?></p>
          <?php endif; ?>

          <form id="atai-plan-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="<?php echo $unavailable ? 'atai-mt-4' : 'atai-mt-5'; ?> atai-flex atai-flex-wrap atai-items-center atai-gap-2 max-[782px]:atai-mt-4">
            <input type="hidden" name="action" value="atai_start_run">
            <?php wp_nonce_field( 'atai_start_run' ); ?>
            <?php foreach ( $request as $name => $value ) : ?>
              <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
            <?php endforeach; ?>
            <?php if ( $run_count > 0 && 'invalid' !== $state ) : ?>
              <button type="submit" class="atai-button blue atai-min-h-11 atai-px-5 atai-text-[15px] max-[782px]:atai-w-full">
                <?php
                  if ( $short ) {
                    echo esc_html( sprintf( __( 'Generate the first %s now', 'alttext-ai' ), number_format_i18n( $run_count ) ) );
                  } elseif ( $returned ) {
                    echo esc_html( sprintf( _n( 'Start your run: %s alt text', 'Start your run: %s alt texts', $run_count, 'alttext-ai' ), number_format_i18n( $run_count ) ) );
                  } else {
                    echo esc_html( sprintf( _n( 'Generate %s alt text', 'Generate %s alt texts', $run_count, 'alttext-ai' ), number_format_i18n( $run_count ) ) );
                  }
                ?>
              </button>
              <?php if ( $returned && ! $short ) : ?>
                <span class="atai-ml-1 atai-text-[13px] atai-leading-5 atai-text-gray-600 max-[782px]:atai-hidden"><?php esc_html_e( 'Keywords and processing options are kept from before.', 'alttext-ai' ); ?></span>
              <?php endif; ?>
              <?php if ( $short && ! $view['whitelabel'] ) : ?>
                <span class="atai-text-[13px] atai-leading-5 atai-text-gray-600 max-[782px]:atai-hidden"><?php esc_html_e( 'Newest uploads first. You can run the rest after you add credits.', 'alttext-ai' ); ?></span>
              <?php endif; ?>
            <?php endif; ?>
          </form>
        </div>

        <div class="<?php echo $unavailable ? 'atai-hidden' : ''; ?> atai-border-0 atai-border-l atai-border-solid atai-border-gray-200 atai-py-1 atai-pl-6 max-[782px]:atai-hidden">
        <dl class="atai-m-0 atai-grid atai-gap-2 atai-text-sm">
          <?php
            $lines = array( array( sprintf( _n( '%s image × 1 credit', '%s images × 1 credit', $summary['count'] - $summary['double'], 'alttext-ai' ), number_format_i18n( $summary['count'] - $summary['double'] ) ), $summary['count'] - $summary['double'] ) );
            $lines[] = array( sprintf( __( '%s AVIF or SVG × 2 credits', 'alttext-ai' ), number_format_i18n( $summary['double'] ) ), $summary['double'] * 2 );
            $notes   = array();
            if ( $summary['protected'] > 0 ) {
              $notes[] = sprintf( _n( '%s edited by hand is kept.', '%s edited by hand are kept.', $summary['protected'], 'alttext-ai' ), number_format_i18n( $summary['protected'] ) );
            }
            if ( $summary['unsupported'] > 0 ) {
              $notes[] = sprintf( _n( '%s in a file type we can’t read is left out.', '%s in a file type we can’t read are left out.', $summary['unsupported'], 'alttext-ai' ), number_format_i18n( $summary['unsupported'] ) );
            }
          ?>
          <?php foreach ( array_filter( $lines, function ( $line ) { return $line[1] > 0; } ) as $line ) : ?>
            <div class="atai-flex atai-justify-between atai-gap-3"><dt class="atai-text-gray-600"><?php echo esc_html( $line[0] ); ?></dt><dd class="atai-m-0 atai-tabular-nums"><?php echo esc_html( number_format_i18n( $line[1] ) ); ?></dd></div>
          <?php endforeach; ?>
          <div class="atai-flex atai-justify-between atai-gap-3 atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-pt-2 atai-font-semibold"><dt><?php esc_html_e( 'Credits needed', 'alttext-ai' ); ?></dt><dd class="atai-m-0 atai-tabular-nums"><?php echo esc_html( number_format_i18n( $summary['credits_needed'] ) ); ?></dd></div>
          <?php if ( $short && ! $hidden ) : ?>
            <div class="atai-flex atai-justify-between atai-gap-3 atai-text-amber-800"><dt><?php esc_html_e( 'Short by', 'alttext-ai' ); ?></dt><dd class="atai-m-0 atai-font-semibold atai-tabular-nums"><?php echo esc_html( number_format_i18n( $summary['credits_needed'] - $credits ) ); ?></dd></div>
          <?php endif; ?>
        </dl>
        <?php if ( $notes ) : ?>
          <p class="atai-mb-0 atai-mt-2 atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php echo esc_html( implode( ' ', $notes ) ); ?></p>
        <?php endif; ?>
        </div>
      </div>

      <?php if ( $recommend ) : ?>
        <?php require __DIR__ . '/plan-recommendation.php'; ?>
      <?php endif; ?>
    </section>

    <?php
      $summary_row = 'atai-flex atai-cursor-pointer atai-list-none atai-items-center atai-justify-between atai-gap-3 atai-px-5 atai-py-4 max-[782px]:atai-px-4 max-[782px]:atai-py-3.5 atai-text-base atai-font-semibold atai-leading-6 atai-text-gray-900 [&::-webkit-details-marker]:atai-hidden';
      $aside       = 'atai-text-[13px] atai-font-medium atai-text-gray-600 group-open:atai-hidden';
      $body        = 'atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-px-5 atai-py-4 max-[782px]:atai-px-4';
      $check       = '!atai-mx-0 !atai-mb-0 !atai-mt-1 !atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600 focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500';
    ?>
    <div class="atai-grid atai-items-start atai-gap-4 lg:atai-grid-cols-2">
      <details class="<?php echo esc_attr( $section ); ?> atai-group" <?php echo $short ? '' : 'open'; ?>>
        <summary class="<?php echo esc_attr( $summary_row ); ?>"><?php esc_html_e( 'Keywords', 'alttext-ai' ); ?><span class="<?php echo esc_attr( $aside ); ?>"><?php esc_html_e( 'Optional', 'alttext-ai' ); ?></span></summary>
        <div class="<?php echo esc_attr( $body ); ?> atai-flex atai-flex-col atai-gap-4">
          <?php
            $keyword_fields = array(
              'keywords'          => array( __( 'SEO keywords', 'alttext-ai' ), __( 'Try to include these in the generated alt text. Maximum of 6 keywords or phrases, separated by commas.', 'alttext-ai' ) ),
              'negative_keywords' => array( __( 'Negative keywords', 'alttext-ai' ), __( 'Do not include these in the generated alt text. Maximum of 6 keywords or phrases, separated by commas.', 'alttext-ai' ) ),
            );
          ?>
          <?php foreach ( $keyword_fields as $name => $field ) : ?>
            <div>
              <label for="atai-bulk-<?php echo esc_attr( $name ); ?>" class="atai-block atai-text-sm atai-font-medium atai-leading-6 atai-text-gray-900"><?php echo esc_html( $field[0] ); ?> <span class="atai-font-normal atai-text-gray-600"><?php esc_html_e( '(optional)', 'alttext-ai' ); ?></span></label>
              <input id="atai-bulk-<?php echo esc_attr( $name ); ?>" form="atai-plan-form" name="<?php echo esc_attr( $name ); ?>" type="text" maxlength="512" class="atai-input atai-control atai-mt-1.5 atai-w-full" aria-describedby="atai-bulk-<?php echo esc_attr( $name ); ?>-description">
              <p id="atai-bulk-<?php echo esc_attr( $name ); ?>-description" class="atai-mt-1.5 atai-mb-0 atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php echo esc_html( $field[1] ); ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </details>

      <details class="<?php echo esc_attr( $section ); ?> atai-group" data-atai-prefs data-atai-reload <?php echo $short ? '' : 'open'; ?>>
        <summary class="<?php echo esc_attr( $summary_row ); ?>"><?php esc_html_e( 'Processing options', 'alttext-ai' ); ?><span class="<?php echo esc_attr( $aside ); ?> max-[782px]:atai-hidden"><?php echo esc_html( $plan->overwrite ? __( 'Overwrite on', 'alttext-ai' ) : __( 'Missing alt text only', 'alttext-ai' ) ); ?></span><span class="<?php echo esc_attr( $aside ); ?> min-[783px]:atai-hidden"><?php echo esc_html( $plan->overwrite ? __( 'Overwrite on', 'alttext-ai' ) : __( 'Missing only', 'alttext-ai' ) ); ?></span></summary>
        <div class="<?php echo esc_attr( $body ); ?> atai-flex atai-flex-col atai-gap-3.5 atai-text-sm atai-leading-6">
          <?php
            $options = array( 'atai_bulk_overwrite' => array( __( 'Overwrite existing alt text', 'alttext-ai' ), $with_alt > 0 ? sprintf( $plan->overwrite ? _n( 'Includes %s image that already has alt text.', 'Includes %s images that already have alt text.', $with_alt, 'alttext-ai' ) : _n( 'Adds %s image that already has alt text.', 'Adds %s images that already have alt text.', $with_alt, 'alttext-ai' ), number_format_i18n( $with_alt ) ) : __( 'No images have alt text yet.', 'alttext-ai' ), $plan->overwrite ) );
            if ( $plan->overwrite ) {
              $options['atai_bulk_edit_guard'] = array( __( "Don't overwrite alt text I edited by hand", 'alttext-ai' ), __( 'Keeps alt text you typed yourself, or changed after we wrote it.', 'alttext-ai' ), $plan->edit_guard );
            }
          ?>
          <?php foreach ( $options as $name => $option ) : ?>
            <?php $guard = 'atai_bulk_edit_guard' === $name; ?>
            <div class="atai-flex atai-gap-3 <?php echo $guard ? 'atai-ml-7 atai-rounded-[10px] atai-border atai-border-solid atai-border-primary-900/15 atai-bg-primary-50 atai-p-3' : ''; ?>">
              <input type="checkbox" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="yes" class="<?php echo esc_attr( $check ); ?>" data-atai-pref aria-describedby="<?php echo esc_attr( $name ); ?>-description" <?php checked( $option[2] ); ?>>
              <div class="atai-min-w-0">
                <label for="<?php echo esc_attr( $name ); ?>" class="atai-flex atai-flex-wrap atai-items-center atai-gap-2 atai-font-medium atai-text-gray-900"><?php echo esc_html( $option[0] ); ?>
                  <?php if ( $guard ) : ?><span class="atai-rounded-full atai-border atai-border-solid atai-border-primary-900/10 atai-bg-white atai-px-2 atai-text-xs atai-font-medium atai-leading-4 atai-text-primary-600"><?php esc_html_e( 'New', 'alttext-ai' ); ?></span><?php endif; ?>
                </label>
                <p id="<?php echo esc_attr( $name ); ?>-description" class="atai-m-0 atai-text-sm atai-leading-6 <?php echo $guard ? 'atai-text-gray-600' : 'atai-text-gray-500'; ?>"><?php echo esc_html( $option[1] ); ?></p>
              </div>
            </div>
          <?php endforeach; ?>
          <p class="atai-m-0 atai-font-medium atai-text-rose-700" data-atai-pref-status hidden role="alert">
            <?php esc_html_e( "Couldn't save this choice.", 'alttext-ai' ); ?>
            <button type="button" class="atai-button white atai-ml-2 atai-px-2 atai-py-0.5 atai-text-xs" data-atai-pref-retry><?php esc_html_e( 'Try again', 'alttext-ai' ); ?></button>
          </p>

          <?php if ( ! $selection ) : ?>
            <?php
              $checkboxes = array(
                'atai_attached' => array( __( 'Only attached images', 'alttext-ai' ), __( 'Only process images that are attached to posts or pages.', 'alttext-ai' ), $filter( 'atai_attached' ) ),
                'atai_only_new' => array( __( 'Skip previously processed', 'alttext-ai' ), '', $filter( 'atai_only_new' ) ),
              );
              $woo_boxes  = ATAI_Utility::has_woocommerce() ? array(
                'atai_wc_products'      => array( __( 'Only process WooCommerce product images.', 'alttext-ai' ), '', $filter( 'atai_wc_products', array( 'atai_wc_only_featured' ) ) ),
                'atai_wc_only_featured' => array( __( 'For each product, only process the main image, and skip gallery images.', 'alttext-ai' ), '', $filter( 'atai_wc_only_featured' ) ),
              ) : array();
            ?>
            <?php foreach ( array( $checkboxes, $woo_boxes ) as $group => $boxes ) : ?>
              <?php if ( ! $boxes ) : continue; endif; ?>
              <?php if ( 1 === $group ) : ?>
                <div class="atai-flex atai-flex-col atai-gap-3.5 atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-pt-3">
                  <div class="atai-text-[13px] atai-font-semibold atai-leading-5 atai-text-gray-700"><?php esc_html_e( 'WooCommerce', 'alttext-ai' ); ?></div>
              <?php endif; ?>
              <?php foreach ( $boxes as $name => $box ) : ?>
                <div class="atai-flex atai-gap-3">
                  <input type="checkbox" id="<?php echo esc_attr( $name ); ?>" class="<?php echo esc_attr( $check ); ?>" data-atai-filter-url="<?php echo esc_url( $box[2][1] ); ?>" <?php echo $box[1] ? 'aria-describedby="' . esc_attr( $name ) . '-description"' : ''; ?> <?php checked( $box[2][0] ); ?>>
                  <div class="atai-min-w-0">
                    <label for="<?php echo esc_attr( $name ); ?>" class="atai-font-medium atai-text-gray-900"><?php echo esc_html( $box[0] ); ?></label>
                    <?php if ( $box[1] ) : ?><p id="<?php echo esc_attr( $name ); ?>-description" class="atai-m-0 atai-text-sm atai-leading-6 atai-text-gray-500"><?php echo esc_html( $box[1] ); ?></p><?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
              <?php if ( 1 === $group ) : ?>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </details>
    </div>
  </div>
</div>
