<?php
/**
 * The bulk run card: running, browser fallback, paused for credits,
 * stalled, another admin's run, blocked and key limit.
 *
 * Rendered by ATAI_Bulk_Run::render() with $run and $account (cached or fresh account summary, or false).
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
  $account   = is_array( $account ) ? $account : array();
  $is_owner  = (int) $run['owner'] === get_current_user_id();
  $paused    = ATAI_Bulk_Run::STATUS_PAUSED === $run['status'];
  $reason    = $paused ? $run['pause_reason'] : null;
  $idle      = time() - max( (int) $run['last_progress_at'], (int) ( $run['retry_at'] ?? 0 ) );
  $prompt    = ! $paused && 'browser' === $run['mode'] && $idle > MINUTE_IN_SECONDS;
  $stalled   = ! $paused && ! $prompt && $idle > ATAI_Bulk_Run::STALL_AFTER;
  $waiting   = max( 0, $run['approved'] - $run['position'] );
  $written   = $run['counts']['done'];
  $managed   = ATAI_Settings::credits_hidden();
  $plain     = $managed || ! empty( $account['whitelabel'] );
  $key_limit = $plain ? null : ( $account['key_usage_limit'] ?? null );
  $restart   = $paused && ! $plain && in_array( $restart ?? null, array( 'key_limit', 'credits_used', 'expired' ), true ) && in_array( $reason, array( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS, ATAI_Bulk_Run::PAUSE_KEY_LIMIT ), true ) ? $restart : null;
  $last_id   = $run['recent'][0] ?? null;
  $n         = 'number_format_i18n';
  $date      = function ( $iso ) {
    return $iso ? wp_date( __( 'M j', 'alttext-ai' ), strtotime( $iso ) ) : null;
  };
  $of        = sprintf( __( '%1$s of %2$s written.', 'alttext-ai' ), $n( $written ), $n( $run['approved'] ) );
  $button    = 'atai-button atai-box-border atai-min-h-9 atai-py-[7px] atai-justify-center atai-no-underline max-[782px]:atai-min-h-11 max-[782px]:atai-flex-1';
  $tones     = array( 'blue' => 'blue', 'white' => 'white', 'quiet' => 'atai-border-transparent atai-bg-transparent atai-text-gray-700 hover:atai-bg-gray-200' );
  $action    = function ( $do, $label, $tone = 'white', $attrs = '' ) use ( $button, $tones ) {
    return sprintf( '<button type="button" class="%1$s %2$s" data-atai-run-do="%3$s" %4$s>%5$s</button>', esc_attr( $button ), esc_attr( $tones[ $tone ] ), esc_attr( $do ), $attrs, esc_html( $label ) );
  };
  $owner_attr = 'data-atai-run-owner="' . esc_attr( ATAI_Bulk_Run::owner_name( $run ) ) . '"';
  $cancel     = $action( 'cancel', $paused ? __( 'Cancel run', 'alttext-ai' ) : __( 'Cancel', 'alttext-ai' ), 'quiet', $owner_attr );
  $resume     = $is_owner ? ( ATAI_Bulk_Run::PAUSE_FIREWALL === $reason ? $action( 'resume', __( 'Resume anyway', 'alttext-ai' ) ) : $action( 'resume', __( 'Resume run', 'alttext-ai' ), in_array( $reason, array( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS, ATAI_Bulk_Run::PAUSE_KEY_LIMIT ), true ) && ! $plain ? 'quiet' : 'blue' ) ) : '';

  $must_act = $restart || ATAI_Bulk_Run::PAUSE_FIREWALL === $reason || ATAI_Bulk_Run::PAUSE_DISCONNECTED === $reason || ( ! $plain && in_array( $reason, array( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS, ATAI_Bulk_Run::PAUSE_KEY_LIMIT ), true ) );
  $badge    = null;
  if ( $stalled ) {
    $badge = array( 'exclamation-triangle', __( 'Stalled', 'alttext-ai' ), 'amber' );
  } elseif ( $paused ) {
    $badge = $must_act ? array( 'exclamation-triangle', __( 'Paused', 'alttext-ai' ), 'amber' ) : array( 'pause', __( 'Paused', 'alttext-ai' ), 'gray' );
  }
  $badge_tones = array(
    'amber' => 'atai-border-amber-700/10 atai-bg-amber-50/80 atai-text-amber-700',
    'gray'  => 'atai-border-gray-900/10 atai-bg-gray-50/80 atai-text-gray-600',
  );

  $heading = sprintf( __( 'Generating alt text: %1$s of %2$s', 'alttext-ai' ), $n( $run['position'] ), $n( $run['approved'] ) );
  $lines   = array();
  if ( $prompt ) {
    $heading = __( 'Previous bulk processing session found', 'alttext-ai' );
    $lines[] = sprintf( __( 'Last active %s ago.', 'alttext-ai' ), human_time_diff( (int) $run['last_progress_at'] ) ) . ' ' . ( $last_id ? sprintf( __( 'Processing will resume after image ID %s.', 'alttext-ai' ), $last_id ) : __( 'Processing will start with the newest image.', 'alttext-ai' ) );
  } elseif ( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS === $reason ) {
    $heading = __( 'Out of credits.', 'alttext-ai' ) . ' ' . $of;
    if ( $managed ) {
      $lines[] = __( 'Your network admin can add more.', 'alttext-ai' );
    }
  } elseif ( ATAI_Bulk_Run::PAUSE_KEY_LIMIT === $reason ) {
    $heading = __( "This site's key hit its monthly limit.", 'alttext-ai' ) . ' ' . $of;
  } elseif ( ATAI_Bulk_Run::PAUSE_FIREWALL === $reason ) {
    $heading = __( 'Blocked partway through.', 'alttext-ai' ) . ' ' . $of;
  } elseif ( $paused ) {
    $copy    = array(
      ATAI_Bulk_Run::PAUSE_DEACTIVATED  => __( 'Paused when the plugin was deactivated.', 'alttext-ai' ),
      ATAI_Bulk_Run::PAUSE_DISCONNECTED => __( "Paused because this site isn't connected to AltText.ai. Connect it in AltText.ai Settings, then press Resume run.", 'alttext-ai' ),
      ATAI_Bulk_Run::PAUSE_STORAGE => __( "This site's database could not safely save the alt text. Ask your host to check that WordPress can read its table details and use transactions, then resume. The generated text is saved; retrying won't use another credit.", 'alttext-ai' ),
    );
    $lines[] = $copy[ $reason ] ?? __( 'Paused.', 'alttext-ai' );
  } elseif ( $stalled ) {
    $lines[] = sprintf( __( 'No progress since %1$s (%2$s ago)', 'alttext-ai' ), wp_date( get_option( 'time_format' ), (int) $run['last_progress_at'] ), human_time_diff( (int) $run['last_progress_at'] ) );
  } elseif ( ! $is_owner ) {
    $lines[] = sprintf( __( 'Started by %1$s, %2$s ago', 'alttext-ai' ), ATAI_Bulk_Run::owner_name( $run ), human_time_diff( (int) $run['started_at'] ) );
  } elseif ( $run['position'] > 0 ) {
    $lines[] = sprintf( __( 'About %s left', 'alttext-ai' ), human_time_diff( time(), time() + max( MINUTE_IN_SECONDS, (int) ceil( ( time() - $run['started_at'] ) / $run['position'] * $waiting ) ) ) );
  }
  if ( $restart ) {
    $causes  = array(
      'key_limit'    => __( "This site's key reached its monthly limit, so the new credits can't be used yet.", 'alttext-ai' ),
      'credits_used' => __( 'Your new credits were already used before the run could restart.', 'alttext-ai' ),
      'expired'      => __( 'More than 24 hours passed since you left for checkout.', 'alttext-ai' ),
    );
    $heading = __( "Your run didn't restart.", 'alttext-ai' ) . ' ' . $of;
    $lines   = array( $causes[ $restart ] );
  }
  if ( $paused && ! $is_owner ) {
    $lines[] = sprintf( __( 'Only %s, who started this run, can resume it.', 'alttext-ai' ), ATAI_Bulk_Run::owner_name( $run ) );
  }
  $line_class = $paused ? 'atai-leading-[22px] atai-text-gray-700' : 'atai-leading-5 atai-text-gray-600';

  $failed = $run['counts']['failed'] + $run['counts']['unconfirmed'];
  $stats  = array( array( __( 'Processed', 'alttext-ai' ), $n( $run['position'] ) ), array( __( 'Written', 'alttext-ai' ), $n( $written ) ), array( __( 'Skipped', 'alttext-ai' ), $n( $run['counts']['skipped'] ) ), array( __( 'Failed', 'alttext-ai' ), $n( $failed ) ) );
  if ( $paused ) {
    $stats = array();
  }
  if ( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS === $reason && ! $plain ) {
    $needed = ATAI_Bulk_Run::credits_to_finish( $run );
  } elseif ( ATAI_Bulk_Run::PAUSE_KEY_LIMIT === $reason && null !== $key_limit && ! $restart ) {
    $stats = array( array( __( 'Key limit', 'alttext-ai' ), sprintf( __( '%s credits a month', 'alttext-ai' ), $n( $key_limit ) ) ), array( __( 'Resets', 'alttext-ai' ), $date( $account['key_usage_resets_at'] ) ?? '–' ) );
  }

  $show_recent = ! in_array( $reason, array( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS, ATAI_Bulk_Run::PAUSE_KEY_LIMIT, ATAI_Bulk_Run::PAUSE_FIREWALL ), true ) && ! $prompt && ! $stalled && $is_owner && $run['recent'];
  $statuses    = array(
    'done'        => array( 'check-circle', __( 'Written', 'alttext-ai' ), 'atai-text-emerald-700', 'atai-text-emerald-600' ),
    'skipped'     => array( 'information-circle', __( 'Skipped', 'alttext-ai' ), 'atai-text-gray-700', 'atai-text-gray-500' ),
    'failed'      => array( 'exclamation-circle', __( 'Failed', 'alttext-ai' ), 'atai-text-rose-700', 'atai-text-rose-600' ),
    'unconfirmed' => array( 'exclamation-circle', __( 'Failed', 'alttext-ai' ), 'atai-text-rose-700', 'atai-text-rose-600' ),
  );
  if ( $show_recent ) {
    _prime_post_caches( $run['recent'] );
  }
  $focus     = array( ATAI_Bulk_Run::PAUSE_FIREWALL => 'upload', ATAI_Bulk_Run::PAUSE_KEY_LIMIT => 'raise', ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS => 'credits' );
  $plain_out = $plain && ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS === $reason;
  $box       = 'atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-pt-5 atai-text-sm atai-leading-[22px] atai-text-gray-700';
  $box_row   = 'atai-mt-3.5 atai-flex atai-flex-wrap atai-items-start atai-gap-2 max-[782px]:atai-flex-col max-[782px]:atai-items-stretch';
  $strong    = function ( $lead, $rest ) {
    return '<b class="atai-font-semibold atai-text-gray-900">' . esc_html( $lead ) . '</b> ' . esc_html( $rest );
  };
  $card      = 'atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white';
?>

<div class="atai-flex atai-flex-col atai-gap-6 max-[782px]:atai-gap-4">
<section class="<?php echo esc_attr( $card ); ?> atai-flex atai-flex-col atai-gap-5 atai-p-6 max-[782px]:atai-p-5" aria-labelledby="atai-run-heading" data-atai-run data-run="<?php echo esc_attr( $run['id'] ); ?>" data-status="<?php echo esc_attr( $run['status'] ); ?>" data-reason="<?php echo esc_attr( (string) $reason ); ?>" data-position="<?php echo esc_attr( $run['position'] ); ?>" data-approved="<?php echo esc_attr( $run['approved'] ); ?>" data-drive="<?php echo esc_attr( $is_owner && 'browser' === $run['mode'] && ATAI_Bulk_Run::STATUS_RUNNING === $run['status'] && ! $prompt ? '1' : '' ); ?>" data-focus="<?php echo esc_attr( $focus[ (string) $reason ] ?? ( $stalled ? 'continue' : '' ) ); ?>">
  <?php if ( $prompt ) : ?>
    <div>
      <div class="atai-min-w-0">
        <h2 id="atai-run-heading" class="atai-m-0 atai-text-lg atai-font-semibold atai-leading-7 atai-text-gray-900" tabindex="-1"><?php echo esc_html( $heading ); ?></h2>
        <?php foreach ( $lines as $line ) : ?>
          <p class="atai-mb-0 atai-mt-1 atai-text-sm atai-leading-[22px] atai-text-gray-700"><?php echo esc_html( $line ); ?></p>
        <?php endforeach; ?>
        <?php $pct = $n( $run['approved'] ? floor( $run['position'] * 100 / $run['approved'] ) : 0 ); ?>
        <div class="atai-mt-4">
          <div class="atai-mb-2 atai-flex atai-items-center atai-justify-between atai-text-sm atai-font-medium atai-leading-5 atai-text-gray-900"><span><?php echo esc_html( sprintf( __( '%1$s of %2$s done', 'alttext-ai' ), $n( $run['position'] ), $n( $run['approved'] ) ) ); ?></span><span class="atai-text-gray-500"><?php echo esc_html( $pct . '%' ); ?></span></div>
          <div class="atai-h-2 atai-overflow-hidden atai-rounded-full atai-bg-gray-200" role="progressbar" aria-labelledby="atai-run-heading" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( $run['approved'] ); ?>" aria-valuenow="<?php echo esc_attr( $run['position'] ); ?>"><div class="atai-h-full atai-rounded-full atai-bg-primary-600" style="width:<?php echo esc_attr( $run['approved'] ? floor( $run['position'] * 100 / $run['approved'] ) : 0 ); ?>%"></div></div>
        </div>
        <?php if ( $is_owner ) : ?>
          <div class="atai-mt-5 atai-flex atai-flex-wrap atai-gap-2">
            <?php echo $action( 'batch', __( 'Continue processing', 'alttext-ai' ), 'blue', 'data-atai-run-drive' ) . $action( 'cancel', __( 'Start over', 'alttext-ai' ), 'white', $owner_attr ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $action ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php else : ?>
    <?php if ( $badge ) : ?>
      <span class="atai--mb-2.5 atai-inline-flex atai-self-start atai-items-center atai-gap-1.5 atai-whitespace-nowrap atai-rounded-full atai-border atai-border-solid atai-px-2.5 atai-py-1 atai-text-xs atai-font-medium atai-leading-4 <?php echo esc_attr( $badge_tones[ $badge[2] ] ); ?>"><?php ATAI_Settings::the_icon( $badge[0], 'atai-size-3.5 atai-shrink-0' ); ?><?php echo esc_html( $badge[1] ); ?></span>
    <?php endif; ?>
    <div class="atai-flex atai-flex-wrap atai-items-baseline atai-justify-between atai-gap-4 max-[782px]:atai-contents">
      <div class="atai-min-w-0 atai-flex-[1_1_480px] max-[782px]:atai-basis-auto">
        <h2 id="atai-run-heading" class="atai-m-0 atai-text-xl atai-font-semibold atai-leading-7 atai-text-gray-900 max-[782px]:atai-text-lg" tabindex="-1"><?php echo esc_html( $heading ); ?></h2>
        <?php foreach ( $lines as $line ) : ?>
          <p class="atai-mb-0 atai-mt-1 atai-max-w-[65ch] atai-text-sm <?php echo esc_attr( $line_class ); ?>"><?php echo esc_html( $line ); ?></p>
        <?php endforeach; ?>
      </div>
      <?php if ( ! $plain_out ) : ?>
        <div class="atai-flex atai-gap-2 max-[782px]:atai-order-last max-[782px]:atai-w-full">
          <?php
            if ( ! $paused ) {
              echo $action( 'pause', __( 'Pause', 'alttext-ai' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $action
            } elseif ( ! isset( $focus[ (string) $reason ] ) ) {
              echo $resume; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            echo $cancel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
          ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="atai-h-3 atai-overflow-hidden atai-rounded-full atai-bg-gray-200" role="progressbar" aria-labelledby="atai-run-heading" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( $run['approved'] ); ?>" aria-valuenow="<?php echo esc_attr( $run['position'] ); ?>">
      <div class="atai-h-full atai-rounded-full <?php echo $paused || $stalled ? 'atai-bg-gray-500' : 'atai-bg-primary-600'; ?>" style="width:<?php echo esc_attr( $run['approved'] ? floor( $run['position'] * 100 / $run['approved'] ) : 0 ); ?>%"></div>
    </div>

    <?php if ( $stats ) : ?>
      <dl class="atai-m-0 atai--mt-1 atai-flex atai-flex-wrap atai-gap-x-7 atai-gap-y-2 atai-text-sm atai-leading-5 max-[782px]:atai-grid max-[782px]:atai-grid-cols-2 max-[782px]:atai-gap-x-4">
        <?php foreach ( $stats as $stat ) : ?>
          <div class="atai-flex atai-items-center atai-gap-1.5">
            <dt class="atai-text-gray-600"><?php echo esc_html( $stat[0] ); ?></dt>
            <dd class="atai-m-0 atai-whitespace-nowrap atai-font-semibold atai-tabular-nums atai-text-gray-900"><?php echo esc_html( $stat[1] ); ?></dd>
          </div>
        <?php endforeach; ?>
      </dl>
    <?php endif; ?>

    <?php if ( $stalled ) : ?>
      <div class="<?php echo esc_attr( $box ); ?>" role="alert">
        <p class="atai-m-0 atai-max-w-[65ch] atai-text-sm atai-leading-[22px]"><?php echo $strong( __( 'Your run stopped making progress.', 'alttext-ai' ), __( "This site's scheduled tasks may be turned off.", 'alttext-ai' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $strong ?></p>
        <div class="atai-mt-3.5 atai-flex atai-flex-wrap atai-items-center atai-gap-4 max-[782px]:atai-flex-col max-[782px]:atai-items-stretch max-[782px]:atai-gap-2">
          <?php if ( $is_owner ) : ?>
            <?php echo $action( 'batch', __( 'Continue in this tab', 'alttext-ai' ), 'blue', 'data-atai-run-drive data-atai-run-key="continue"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          <?php endif; ?>
          <a class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800 max-[782px]:atai-py-2.5 max-[782px]:atai-text-center" href="https://developer.wordpress.org/plugins/cron/hooking-wp-cron-into-the-system-task-scheduler/" target="_blank" rel="noopener"><?php esc_html_e( 'Why this happens', 'alttext-ai' ); ?></a>
        </div>
      </div>
    <?php elseif ( $restart ) : ?>
      <div class="atai-flex atai-flex-wrap atai-gap-2 max-[782px]:atai-flex-col">
        <?php if ( 'key_limit' === $restart ) : ?>
          <a class="<?php echo esc_attr( $button ); ?> blue" href="https://alttext.ai/account/api_keys" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="raise"><?php esc_html_e( 'Raise the limit in API Keys', 'alttext-ai' ); ?></a>
        <?php elseif ( 'credits_used' === $restart ) : ?>
          <?php $links = ATAI_Checkout::links( ATAI_Bulk_Run::credits_to_finish( $run ) ); ?>
          <a class="<?php echo esc_attr( $button ); ?> blue" href="<?php echo esc_url( $links['credits'] ); ?>" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="credits"><?php esc_html_e( 'Add credits', 'alttext-ai' ); ?></a>
        <?php elseif ( $is_owner ) : ?>
          <?php echo $action( 'resume', __( 'Resume run', 'alttext-ai' ), 'blue' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $action ?>
        <?php endif; ?>
      </div>
    <?php elseif ( ATAI_Bulk_Run::PAUSE_INSUFFICIENT_CREDITS === $reason ) : ?>
      <?php if ( ! $plain ) : ?>
        <div class="<?php echo esc_attr( $box ); ?>">
          <p class="atai-m-0 atai-max-w-[65ch] atai-text-sm atai-leading-[22px]">
            <?php
              $add_more = $date( $account['renews_at'] ?? null ) ? sprintf( __( 'Add them here and the run picks up when you come back, or press Resume run after your credits renew on %s.', 'alttext-ai' ), $date( $account['renews_at'] ) ) : __( 'Add them here and the run picks up when you come back, or press Resume run when you have credits.', 'alttext-ai' );
              echo $strong( sprintf( _n( 'This run needs %s more credit.', 'This run needs %s more credits.', $needed, 'alttext-ai' ), $n( $needed ) ), $add_more ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $strong
            ?>
          </p>
          <?php
            $recommend = 'none' === ( $account['billing_rail'] ?? 'none' ) ? ( new ATAI_Settings( ATAI_VERSION ) )->plan_recommendation( $needed ) : null;
            $woo       = 'yes' === get_option( 'atai_woo_marketplace' );
            $links     = $recommend ? null : ATAI_Checkout::links( $needed );
          ?>
          <div class="<?php echo esc_attr( $box_row ); ?> empty:atai-hidden" data-atai-upgrade-actions>
            <?php if ( $recommend ) : ?>
              <?php $flush = true; ?>
              <?php require __DIR__ . '/plan-recommendation.php'; ?>
            <?php else : ?>
              <a class="<?php echo esc_attr( $button ); ?> blue" href="<?php echo esc_url( $links['credits'] ); ?>" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="credits" data-atai-run-key="credits"><?php esc_html_e( 'Add credits', 'alttext-ai' ); ?></a>
              <a class="<?php echo esc_attr( $button ); ?> white" href="<?php echo esc_url( $links['plans'] ); ?>" target="_blank" rel="noopener noreferrer" data-atai-checkout-action="plans"><?php esc_html_e( 'Upgrade plan', 'alttext-ai' ); ?></a>
            <?php endif; ?>
            <?php echo $resume; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        </div>
      <?php else : ?>
        <div class="atai-flex atai-flex-wrap atai-gap-2 max-[782px]:atai-flex-col"><?php echo $resume . $cancel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
      <?php endif; ?>
    <?php elseif ( ATAI_Bulk_Run::PAUSE_KEY_LIMIT === $reason ) : ?>
      <div class="<?php echo esc_attr( $box ); ?>">
        <p class="atai-m-0 atai-max-w-[65ch] atai-text-sm atai-leading-[22px]">
          <?php
            if ( $plain ) {
              esc_html_e( 'Press Resume run after the limit is raised or resets.', 'alttext-ai' );
            } else {
              echo $strong( __( "Your account still has credits, but this site's key can't use them until its limit goes up.", 'alttext-ai' ), __( 'Raise it to finish now, or press Resume run after it resets.', 'alttext-ai' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $strong
            }
          ?>
        </p>
        <div class="<?php echo esc_attr( $box_row ); ?>">
          <?php if ( $plain ) : ?>
            <p class="atai-m-0 atai-text-sm atai-font-medium"><?php esc_html_e( 'Your network admin can raise it.', 'alttext-ai' ); ?></p>
          <?php else : ?>
            <span class="atai-flex atai-flex-col atai-items-start atai-gap-1.5 max-[782px]:atai-items-stretch">
              <a class="<?php echo esc_attr( $button ); ?> blue" href="https://alttext.ai/account/api_keys" target="_blank" rel="noopener" aria-describedby="atai-run-new-tab" data-atai-run-key="raise"><?php esc_html_e( 'Raise the limit in API Keys', 'alttext-ai' ); ?></a>
              <span id="atai-run-new-tab" class="atai-text-xs atai-leading-4 max-[782px]:atai-text-center"><?php esc_html_e( 'Opens alttext.ai in a new tab', 'alttext-ai' ); ?></span>
            </span>
          <?php endif; ?>
          <?php echo $resume; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
      </div>
    <?php elseif ( ATAI_Bulk_Run::PAUSE_FIREWALL === $reason ) : ?>
      <div class="<?php echo esc_attr( $box ); ?>">
        <p class="atai-m-0 atai-max-w-[65ch] atai-text-sm atai-leading-[22px]"><?php echo $strong( sprintf( __( 'The last %s images were blocked, usually by Cloudflare or a security plugin.', 'alttext-ai' ), $n( $run['blocked_in_a_row'] ) ), __( 'Uploading sends each file to AltText.ai directly, so it works behind a firewall and the blocked images go back in the queue.', 'alttext-ai' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $strong ?></p>
        <?php if ( $is_owner ) : ?>
          <div class="<?php echo esc_attr( $box_row ); ?>">
            <?php echo $action( 'upload', __( 'Upload images instead', 'alttext-ai' ), 'blue', 'data-atai-run-key="upload"' ) . $resume; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          </div>
        <?php endif; ?>
      </div>
    <?php elseif ( ! $paused && $is_owner ) : ?>
      <?php
        $note = 'browser' === $run['mode']
          ? array( __( 'Keep this tab open while it runs.', 'alttext-ai' ), __( 'This site has no background task runner, so the run only moves while this page is open.', 'alttext-ai' ) )
          : array( __( "You can leave this page. We'll keep going in the background.", 'alttext-ai' ), __( 'Come back any time to see progress, or check the Alt text coverage widget on your Dashboard.', 'alttext-ai' ) );
      ?>
      <div class="atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-pt-4"><p class="atai-m-0 atai-max-w-[65ch] atai-text-sm atai-leading-5 atai-text-gray-700"><b class="atai-font-semibold atai-text-gray-900"><?php echo esc_html( $note[0] ); ?></b> <span class="max-[782px]:atai-hidden"><?php echo esc_html( $note[1] ); ?></span></p></div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php if ( $show_recent ) : ?>
  <section class="<?php echo esc_attr( $card ); ?>" aria-labelledby="atai-run-recent">
    <div class="atai-flex atai-items-center atai-justify-between atai-gap-3 atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-5 atai-py-4 max-[782px]:atai-px-4 max-[782px]:atai-py-3.5">
      <h3 id="atai-run-recent" class="atai-m-0 atai-text-base atai-font-semibold atai-leading-6 atai-text-gray-900"><?php esc_html_e( 'Recent results', 'alttext-ai' ); ?></h3>
      <span class="atai-text-[13px] atai-text-gray-600 max-[782px]:atai-hidden"><?php esc_html_e( 'Newest first · last 5', 'alttext-ai' ); ?></span>
    </div>
    <ul role="list" class="atai-m-0 atai-list-none atai-divide-x-0 atai-divide-y atai-divide-solid atai-divide-gray-200 atai-p-0">
      <?php foreach ( $run['recent'] as $id ) : ?>
        <?php
          $result = get_post_meta( $id, ATAI_Bulk_Run::RESULT, true );
          $status = $statuses[ $result['status'] ?? '' ] ?? null;
          if ( ! $status ) {
            continue;
          }
          $state = '<span class="atai-flex atai-items-center atai-gap-1.5 atai-text-[13px] atai-font-semibold ' . esc_attr( $status[2] ) . '"><span class="atai-flex ' . esc_attr( $status[3] ) . '">' . ATAI_Settings::icon( $status[0], 'atai-size-4 atai-shrink-0 max-[782px]:atai-size-3.5' ) . '</span>' . esc_html( $status[1] ) . '</span>';
        ?>
        <li class="atai-m-0 atai-grid atai-grid-cols-[56px_minmax(0,1fr)_140px] atai-items-center atai-gap-4 atai-px-5 atai-py-3 max-[782px]:atai-grid-cols-[48px_minmax(0,1fr)] max-[782px]:atai-items-start max-[782px]:atai-gap-3 max-[782px]:atai-px-4">
          <span class="atai-block atai-size-14 atai-overflow-hidden atai-rounded-lg atai-bg-gray-100 max-[782px]:atai-size-12"><?php echo ATAI_Bulk_Results::has_thumbnail( $id ) ? wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => '', 'class' => 'atai-block atai-size-full atai-object-cover' ) ) : ''; ?></span>
          <div class="atai-min-w-0">
            <p class="atai-m-0 atai-flex atai-justify-between atai-gap-2 atai-text-[13px] atai-leading-5 atai-text-gray-600">
              <span class="atai-break-all"><?php echo esc_html( wp_basename( (string) get_attached_file( $id ) ) ); ?><span class="max-[782px]:atai-hidden"><?php echo esc_html( ' · ' . sprintf( __( 'ID %s', 'alttext-ai' ), $id ) ); ?></span></span>
              <span class="min-[783px]:atai-hidden"><?php echo $state; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?></span>
            </p>
            <p class="atai-m-0 atai-text-sm atai-leading-5 <?php echo 'done' === $result['status'] ? 'atai-text-gray-900' : 'atai-text-gray-700'; ?>"><?php echo esc_html( 'done' === $result['status'] ? get_post_meta( $id, '_wp_attachment_image_alt', true ) : ATAI_Bulk_Results::reason_label( $result['reason'] ) ); ?></p>
          </div>
          <span class="max-[782px]:atai-hidden"><?php echo $state; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
</div>
