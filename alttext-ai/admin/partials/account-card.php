<?php
/**
 * Account card on Settings and network settings.
 *
 * Renders only what visible_account() exposes, so hidden credit details never reach the page.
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
  $view         = $this->visible_account();
  $network_card = ! empty( $network_card );
?>

<?php if ( 'managed' === $view['state'] ) : ?>
  <section class="atai-card atai-my-5 atai-flex atai-items-start atai-gap-3.5 atai-bg-gray-50 atai-px-6 atai-py-5" aria-labelledby="atai-account-managed">
    <span class="atai-pt-1 atai-text-gray-600"><?php ATAI_Settings::the_icon( 'globe' ); ?></span>
    <div>
      <h2 id="atai-account-managed" class="atai-m-0 atai-p-0 atai-text-base atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Alt text is managed by your network admin', 'alttext-ai' ); ?></h2>
      <p class="atai-mt-0.5 atai-mb-0 atai-text-sm atai-text-gray-700"><?php esc_html_e( 'Questions about credits or plans go to your network admin.', 'alttext-ai' ); ?></p>
    </div>
  </section>

<?php elseif ( 'unavailable' === $view['state'] ) : ?>
  <section class="atai-card atai-my-5 atai-flex atai-flex-wrap atai-items-start atai-gap-3 atai-px-6 atai-py-5" aria-labelledby="atai-account-unavailable">
    <span class="atai-text-gray-500"><?php ATAI_Settings::the_icon( 'information-circle' ); ?></span>
    <div class="atai-flex-[1_1_400px]">
      <p id="atai-account-unavailable" role="status" class="atai-m-0 atai-text-[15px] atai-font-medium atai-text-gray-900"><?php esc_html_e( "We couldn't load your account details right now.", 'alttext-ai' ); ?></p>
      <?php if ( ! empty( $view['plan_name'] ) ) : ?>
        <p class="atai-mt-1.5 atai-mb-0 atai-text-sm atai-text-gray-700"><?php echo wp_kses( sprintf( __( "You're on the <b>%s</b> plan.", 'alttext-ai' ), esc_html( $view['plan_name'] ) ), array( 'b' => array() ) ); ?></p>
      <?php endif; ?>
    </div>
    <a class="atai-button white atai-no-underline atai-min-h-8 !atai-px-2.5 !atai-py-1.5 !atai-font-medium" href="<?php echo esc_url( add_query_arg( 'atai_refresh_account', '1' ) ); ?>"><?php esc_html_e( 'Check again', 'alttext-ai' ); ?></a>
  </section>

<?php elseif ( 'ok' === $view['state'] ) : ?>
  <?php
    $is_trial    = ! $view['whitelabel'] && 'none' === ( $view['billing_rail'] ?? 'none' );
    $is_out      = $view['available'] <= 0;
    $percent     = $view['limit'] > 0 ? min( 100, (int) round( $view['used'] / $view['limit'] * 100 ) ) : 100;
    $bar_color   = $is_out || $percent >= 90 ? 'atai-bg-rose-500' : ( $percent > 70 ? 'atai-bg-amber-500' : 'atai-bg-emerald-500' );
    $renews_at   = $view['renews_at'] ? strtotime( $view['renews_at'] ) : false;
    $renews_text = $renews_at ? date_i18n( 'M j', $renews_at ) : '';
    $intervals   = array( 'month' => __( 'monthly', 'alttext-ai' ), 'year' => __( 'yearly', 'alttext-ai' ) );
    $plan_label  = $is_trial ? __( 'Free trial', 'alttext-ai' ) : implode( ' · ', array_filter( array( $view['plan_name'] ?? '', $intervals[ $view['billing_interval'] ?? '' ] ?? '' ) ) );
    $used_label  = $is_trial ? __( 'Free credits used', 'alttext-ai' ) : ( 'year' === ( $view['billing_interval'] ?? '' ) ? __( 'Credits used this year', 'alttext-ai' ) : __( 'Credits used this period', 'alttext-ai' ) );
    $used_of     = sprintf( __( '%1$s of %2$s', 'alttext-ai' ), number_format_i18n( $view['used'] ), number_format_i18n( $view['limit'] ) );
    $daily_rate  = ATAI_Settings::daily_rate( $view['daily_usage'] ?? array() );
    $runs_out_at = $daily_rate > 0 ? time() + (int) floor( $view['available'] / $daily_rate ) * DAY_IN_SECONDS : false;
    $links       = ATAI_Checkout::links();
  ?>
  <section class="atai-card atai-my-5 atai-px-6 atai-py-5" aria-label="<?php echo esc_attr( $network_card ? __( 'Main site account', 'alttext-ai' ) : __( 'Your account', 'alttext-ai' ) ); ?>">
    <div class="atai-grid atai-items-center atai-gap-6 <?php echo $view['whitelabel'] ? 'md:atai-grid-cols-[minmax(0,1fr)_200px]' : 'md:atai-grid-cols-[240px_minmax(0,1fr)_200px]'; ?> md:atai-gap-8">
      <?php if ( ! $view['whitelabel'] ) : ?>
        <div class="atai-min-w-0">
          <div class="atai-text-[13px] atai-text-gray-600"><?php echo esc_html( $network_card ? __( 'Main site account', 'alttext-ai' ) : __( 'Plan', 'alttext-ai' ) ); ?></div>
          <div class="atai-text-lg atai-font-semibold atai-text-gray-900"><?php echo esc_html( $plan_label ); ?></div>
          <div class="atai-break-words atai-text-[13px] atai-text-gray-600"><?php echo esc_html( $network_card ? __( 'Shared with all subsites', 'alttext-ai' ) : ( $view['owner_email'] ?? '' ) ); ?></div>
        </div>
      <?php endif; ?>
      <div class="atai-min-w-0">
        <div class="atai-mb-2 atai-flex atai-flex-wrap atai-items-center atai-justify-between atai-gap-x-4 atai-text-sm atai-font-medium atai-text-gray-900">
          <span><?php echo esc_html( $used_label ); ?></span>
          <?php if ( $is_out ) : ?>
            <span class="atai-flex atai-items-center atai-gap-1.5 atai-text-rose-700"><?php ATAI_Settings::the_icon( 'exclamation-circle', 'atai-size-3.5 atai-shrink-0' ); ?><?php echo esc_html( $used_of . ' · ' . ( $is_trial ? __( 'Used up', 'alttext-ai' ) : __( 'Out of credits', 'alttext-ai' ) ) ); ?></span>
          <?php else : ?>
            <span class="atai-tabular-nums atai-text-gray-700"><?php echo esc_html( $used_of . ' · ' . sprintf( __( '%s%%', 'alttext-ai' ), number_format_i18n( $percent ) ) ); ?></span>
          <?php endif; ?>
        </div>
        <div class="atai-h-2 atai-w-full atai-overflow-hidden atai-rounded-full atai-bg-gray-200" role="progressbar" aria-label="<?php echo esc_attr( $used_label ); ?>" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( $view['limit'] ); ?>" aria-valuenow="<?php echo esc_attr( min( $view['used'], $view['limit'] ) ); ?>" aria-valuetext="<?php echo esc_attr( $used_of ); ?>">
          <div class="atai-h-full atai-rounded-full <?php echo esc_attr( $bar_color ); ?>" style="width:<?php echo esc_attr( $percent ); ?>%"></div>
        </div>
        <?php if ( ! $network_card ) : ?>
          <p class="atai-mt-1.5 atai-mb-0 atai-text-[13px] atai-text-gray-700">
            <?php
              if ( ! $is_out ) {
                echo esc_html( sprintf( __( '%s left.', 'alttext-ai' ), number_format_i18n( $view['available'] ) ) );
                if ( $runs_out_at && ( ! $renews_at || $runs_out_at < $renews_at ) ) {
                  echo ' ' . esc_html( sprintf( __( "At your pace you'll run out around %s.", 'alttext-ai' ), date_i18n( 'M j', $runs_out_at ) ) );
                }
              } elseif ( $is_trial ) {
                $coverage = ATAI_Coverage::cached();
                $missing  = max( 0, $coverage['total'] - $coverage['with_alt'] );
                $plan     = $missing ? $this->plan_recommendation( $missing ) : null;
                if ( $missing ) {
                  echo esc_html(
                    $plan && empty( $plan['above_largest'] )
                      ? sprintf( _n( '%1$s image still needs alt text. %2$s covers it, plus about a year of new uploads.', '%1$s images still need alt text. %2$s covers them, plus about a year of new uploads.', $missing, 'alttext-ai' ), number_format_i18n( $missing ), $plan['plan']['name'] )
                      : sprintf( _n( '%s image still needs alt text.', '%s images still need alt text.', $missing, 'alttext-ai' ), number_format_i18n( $missing ) )
                  );
                }
              } else {
                echo esc_html( $renews_at ? sprintf( __( "New uploads won't get alt text until %s or you add more.", 'alttext-ai' ), $renews_text ) : __( "New uploads won't get alt text until you add more.", 'alttext-ai' ) );
              }
            ?>
          </p>
        <?php endif; ?>
      </div>
      <?php if ( $view['whitelabel'] ) : ?>
        <div class="atai-text-[13px] atai-text-gray-700"><?php esc_html_e( 'Your account is managed by your provider.', 'alttext-ai' ); ?></div>
      <?php else : ?>
        <div class="atai-flex atai-flex-col atai-items-start atai-gap-2">
          <div class="atai-text-[13px] atai-text-gray-600">
            <?php echo $renews_at ? wp_kses( sprintf( __( 'Renews <b>%s</b>', 'alttext-ai' ), esc_html( $renews_text ) ), array( 'b' => array( 'class' => array() ) ) ) : esc_html__( 'No renewal', 'alttext-ai' ); ?>
          </div>
          <?php $small = 'atai-button atai-no-underline atai-shrink-0 atai-whitespace-nowrap atai-min-h-8 !atai-px-2.5 !atai-py-1.5 !atai-font-medium'; ?>
          <div class="atai-flex atai-flex-wrap atai-gap-2 md:atai-flex-nowrap">
            <?php if ( $is_trial ) : ?>
              <a class="<?php echo esc_attr( $small ); ?> blue" href="<?php echo esc_url( $links['plans'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See plans', 'alttext-ai' ); ?></a>
            <?php else : ?>
              <?php if ( $is_out && ! $network_card ) : ?>
                <a class="<?php echo esc_attr( $small ); ?> blue" href="<?php echo esc_url( $links['credits'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Add credits', 'alttext-ai' ); ?></a>
              <?php endif; ?>
              <a class="<?php echo esc_attr( $small ); ?> white" href="<?php echo esc_url( $links['plans'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Manage plan', 'alttext-ai' ); ?><?php if ( ! $is_out || $network_card ) { ATAI_Settings::the_icon( 'external', 'atai-size-3.5 atai-shrink-0' ); } ?></a>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
