<?php
/**
 * Results of the site's last bulk run, read only from its stored result meta.
 *
 * Expects $run from ATAI_Bulk_Run::read() in bulk-generate.php, finished or cancelled.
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
  // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view
  $n         = 'number_format_i18n';
  $outcomes  = ATAI_Bulk_Results::outcomes( $run );
  $cancelled = ATAI_Bulk_Run::STATUS_CANCELLED === $run['status'];
  $waiting   = $cancelled ? max( 0, $run['approved'] - $run['position'] ) : 0;
  $plan      = (array) get_option( ATAI_Selection_Plan::PLAN_OPTION );
  $reasons   = $outcomes['reasons'];
  $look      = $outcomes['skipped'] + $outcomes['failed'];
  $reason    = sanitize_key( wp_unslash( $_GET['atai_reason'] ?? '' ) );
  $reason    = isset( $reasons[ $reason ] ) && '' !== $reason ? $reason : null;
  $all       = isset( $_GET['atai_all'] );
  $paged     = max( 1, absint( $_GET['paged'] ?? 1 ) );
  $per_page  = $all ? ATAI_Bulk_Results::PAGE : 5;
  $listed    = $reason ? $reasons[ $reason ] : $look;
  $rows      = $look ? ATAI_Bulk_Results::results( $run, $reason, $per_page, ( $paged - 1 ) * $per_page, PHP_INT_MAX, true ) : array();
  $failed    = $outcomes['failed'];
  $firewall  = $reasons['firewall'] ?? 0;
  $cover     = $run['coverage_start'] ?? null;
  $now       = ATAI_Coverage::live();
  $percent   = function ( $coverage ) {
    return ATAI_Coverage::percent( $coverage['with_alt'], $coverage['total'] );
  };
  $review    = ! $cancelled && $outcomes['done'] >= 20 && ! get_user_option( 'atai_review_dismissed' );
  $base_url  = admin_url( 'admin.php?page=atai-bulk-generate&atai_results=1' );
  $history   = admin_url( 'admin.php?page=atai-history' );
  $csv_url   = wp_nonce_url( admin_url( 'admin-post.php?action=atai_results_csv' ), 'atai_results_csv' );
  $button    = 'atai-button atai-min-h-9 atai-justify-center atai-no-underline atai-box-border max-[782px]:atai-min-h-11';
  $small     = 'atai-button white atai-box-border atai-min-h-7 atai-gap-1.5 atai-px-2 atai-py-[5px] atai-text-xs atai-no-underline';
  $xs_quiet  = 'atai-button atai-box-border atai-min-h-7 atai-border-transparent atai-bg-transparent atai-px-2 atai-py-[5px] atai-text-xs atai-text-gray-700 atai-no-underline hover:atai-bg-gray-200';
  $duration  = human_time_diff( (int) $run['started_at'], (int) ( $run['ended_at'] ?? $run['last_progress_at'] ) );
  $statuses  = array(
    'skipped'     => array( 'information-circle', __( 'Skipped', 'alttext-ai' ), 'atai-text-gray-700', 'atai-text-gray-500' ),
    'failed'      => array( 'exclamation-circle', __( 'Failed', 'alttext-ai' ), 'atai-text-rose-700', 'atai-text-rose-600' ),
    'unconfirmed' => array( 'exclamation-circle', __( 'Failed', 'alttext-ai' ), 'atai-text-rose-700', 'atai-text-rose-600' ),
  );

  $parts = array( sprintf( _n( '%s alt text written.', '%s alt texts written.', $outcomes['done'], 'alttext-ai' ), $n( $outcomes['done'] ) ) );
  if ( $cancelled ) {
    $parts[] = sprintf( __( '%s not started.', 'alttext-ai' ), $n( $waiting ) );
  } elseif ( $look ) {
    $parts[] = $outcomes['failed'] ? sprintf( __( '%1$s skipped, %2$s failed.', 'alttext-ai' ), $n( $outcomes['skipped'] ), $n( $outcomes['failed'] ) ) : sprintf( __( '%s skipped.', 'alttext-ai' ), $n( $outcomes['skipped'] ) );
  }
  $lines = array();
  if ( $cancelled ) {
    $lines[] = __( "The images that didn't start weren't charged and still need alt text.", 'alttext-ai' );
  } elseif ( ! empty( $plan['overwrite'] ) && ! empty( $plan['edit_guard'] ) ) {
    $lines[] = __( "Overwrite was on, with \"Don't overwrite alt text I edited by hand\" checked.", 'alttext-ai' );
  }
  if ( $outcomes['unwritten'] ) {
    $lines[] = sprintf( _n( '%s was generated but not written, because the image changed during the run.', '%s were generated but not written, because the images changed during the run.', $outcomes['unwritten'], 'alttext-ai' ), $n( $outcomes['unwritten'] ) );
  }

  $banners = array();
  if ( $firewall > 1 ) {
    $banners['firewall'] = array( 'warning', 'exclamation-triangle', sprintf( __( '%s failed because your firewall blocked our request.', 'alttext-ai' ), $n( $firewall ) ), __( 'Uploading turns off "This site is reachable over the public internet" and sends each file directly, then retries them.', 'alttext-ai' ), 'atai-results-upload', __( 'Upload images instead', 'alttext-ai' ), __( 'We can send the files directly instead of loading them by URL.', 'alttext-ai' ) );
  }
  if ( ( $reasons['legacy_unknown'] ?? 0 ) > 1 ) {
    $banners['legacy_unknown'] = array( 'primary', 'information-circle', sprintf( __( "%s images were written before this update, so we can't tell if they were edited.", 'alttext-ai' ), $n( $reasons['legacy_unknown'] ) ), __( 'We left them alone to be safe.', 'alttext-ai' ), 'atai-results-unguarded', __( 'Run these again without the edit guard', 'alttext-ai' ) );
  }
  $chips = array(
    'user_alt'         => __( 'Alt text you wrote', 'alttext-ai' ),
    'legacy_unknown'   => __( 'Written before this update', 'alttext-ai' ),
    'unsupported_type' => __( 'File type not supported', 'alttext-ai' ),
    'firewall'         => __( 'Firewall blocked', 'alttext-ai' ),
    'not_found'        => __( 'Image not found', 'alttext-ai' ),
    'timeout'          => __( 'Timed out', 'alttext-ai' ),
    'out_of_credits'   => __( 'Out of credits', 'alttext-ai' ),
    'no_permission'    => __( 'No permission', 'alttext-ai' ),
    'unconfirmed'      => __( 'Not confirmed', 'alttext-ai' ),
    'key_limit'        => __( 'Key limit', 'alttext-ai' ),
    'alt_changed'      => __( 'Changed during the run', 'alttext-ai' ),
    'deleted'          => __( 'Deleted', 'alttext-ai' ),
    'too_small'        => __( 'Too small', 'alttext-ai' ),
    'too_large'        => __( 'Too large', 'alttext-ai' ),
    'excluded'         => __( 'Excluded', 'alttext-ai' ),
    'type_excluded'    => __( 'File type off', 'alttext-ai' ),
  );
  $chip = function ( $label, $count, $href, $on ) use ( $n ) {
    return sprintf( '<a href="%1$s" class="atai-chip" %2$s>%3$s <span class="atai-tabular-nums">%4$s</span></a>', esc_url( $href ), $on ? 'aria-current="true"' : '', esc_html( $label ), esc_html( $n( $count ) ) );
  };
  $form = function ( $id, $fields ) {
    $html = sprintf( '<form id="%1$s" method="post" action="%2$s" hidden><input type="hidden" name="action" value="atai_start_run">%3$s', esc_attr( $id ), esc_url( admin_url( 'admin-post.php' ) ), wp_nonce_field( 'atai_start_run', '_wpnonce', true, false ) );
    foreach ( $fields as $name => $value ) {
      foreach ( (array) $value as $one ) {
        $html .= sprintf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $name . ( is_array( $value ) ? '[]' : '' ) ), esc_attr( $one ) );
      }
    }
    return $html . '</form>';
  };
  // phpcs:enable
?>

<div class="wrap atai-mr-5">
  <?php
    echo $form( 'atai-results-retry', array( 'intent' => 'retry' ) ) . $form( 'atai-results-upload-one', array( 'intent' => 'retry', 'upload' => '1' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $form
    echo $failed ? $form( 'atai-results-retry-failed', array( 'intent' => 'retry', 'run' => $run['id'], 'status' => array( 'failed', 'unconfirmed' ) ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $firewall ? $form( 'atai-results-upload', array( 'intent' => 'retry', 'upload' => '1', 'run' => $run['id'], 'status' => array( 'failed' ), 'reason' => 'firewall' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo isset( $reasons['legacy_unknown'] ) ? $form( 'atai-results-unguarded', array( 'intent' => 'unguarded', 'run' => $run['id'] ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $waiting ? $form( 'atai-results-rest', array( 'intent' => 'rest', 'run' => $run['id'] ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
  ?>
  <div class="atai-page atai-flex atai-max-w-[1152px] atai-flex-col atai-gap-6 max-[782px]:atai-gap-4">
    <div>
      <h1 class="!atai-m-0 !atai-px-0 !atai-pb-0 !atai-pt-3.5 !atai-text-2xl !atai-font-semibold atai-text-gray-900 max-[782px]:!atai-pt-1 max-[782px]:!atai-text-[22px] max-[782px]:!atai-leading-[30px]"><?php esc_html_e( 'Bulk generate alt text', 'alttext-ai' ); ?></h1>
    </div>
    <hr class="wp-header-end">

    <section class="atai-grid atai-items-center atai-gap-8 atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white atai-p-6 min-[783px]:atai-grid-cols-[minmax(0,1fr)_360px] max-[782px]:atai-gap-4 max-[782px]:atai-p-4" aria-labelledby="atai-results-heading" data-atai-results>
      <div class="atai-min-w-0">
        <span class="atai-mb-2.5 atai-inline-flex atai-items-center atai-gap-1.5 atai-rounded-full atai-border atai-border-solid atai-px-2.5 atai-py-1 atai-text-xs atai-font-medium atai-leading-4 max-[782px]:atai-hidden <?php echo $cancelled ? 'atai-border-gray-900/10 atai-bg-gray-50/80 atai-text-gray-600' : 'atai-border-emerald-900/10 atai-bg-emerald-50/80 atai-text-emerald-600'; ?>">
          <?php ATAI_Settings::the_icon( $cancelled ? 'x-mark' : 'check-circle', 'atai-size-3.5 atai-shrink-0' ); ?>
          <?php echo esc_html( $cancelled ? sprintf( __( 'Run cancelled · after %s', 'alttext-ai' ), $duration ) : sprintf( __( 'Run finished · %s', 'alttext-ai' ), $duration ) ); ?>
        </span>
        <h2 id="atai-results-heading" class="atai-m-0 atai-text-2xl atai-font-semibold atai-leading-8 atai-text-gray-900 focus:atai-outline-none max-[782px]:atai-text-xl" tabindex="-1" <?php echo isset( $_GET['atai_reason'] ) || isset( $_GET['paged'] ) || isset( $_GET['atai_all'] ) ? '' : 'data-atai-results-focus'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>><?php echo esc_html( implode( ' ', $parts ) ); ?></h2>
        <?php if ( $cover ) : ?>
          <p class="atai-mb-0 atai-mt-3 atai-flex atai-items-baseline atai-gap-2.5 min-[783px]:atai-hidden" aria-hidden="true">
            <span class="atai-text-sm atai-text-gray-600"><?php esc_html_e( 'Coverage', 'alttext-ai' ); ?></span>
            <span class="atai-text-xl atai-font-semibold atai-text-gray-600"><?php echo esc_html( $n( $percent( $cover ) ) . '%' ); ?></span>
            <?php ATAI_Settings::the_icon( 'arrow-right', 'atai-size-4 atai-shrink-0 atai-self-center atai-text-gray-500' ); ?>
            <span class="atai-text-xl atai-font-bold atai-text-gray-900"><?php echo esc_html( $n( $percent( $now ) ) . '%' ); ?></span>
          </p>
        <?php endif; ?>
        <?php foreach ( $lines as $line ) : ?>
          <p class="atai-mb-0 atai-mt-1.5 atai-text-sm atai-leading-[22px] atai-text-gray-700 <?php echo $cancelled ? '' : 'max-[782px]:atai-hidden'; ?>"><?php echo esc_html( $line ); ?></p>
        <?php endforeach; ?>
        <div class="atai-mt-4 atai-flex atai-flex-wrap atai-gap-2 max-[782px]:atai-grid max-[782px]:atai-grid-cols-2">
          <?php if ( $waiting ) : ?>
            <button type="submit" form="atai-results-rest" class="<?php echo esc_attr( $button ); ?> blue"><?php echo esc_html( sprintf( __( 'Run the rest (%s)', 'alttext-ai' ), $n( $waiting ) ) ); ?></button>
          <?php elseif ( $failed > ( isset( $banners['firewall'] ) ? $firewall : 0 ) ) : ?>
            <button type="submit" form="atai-results-retry-failed" class="<?php echo esc_attr( $button ); ?> blue"><?php echo esc_html( sprintf( __( 'Retry failed (%s)', 'alttext-ai' ), $n( $failed ) ) ); ?></button>
          <?php endif; ?>
          <a href="<?php echo esc_url( $history ); ?>" class="<?php echo esc_attr( $button ); ?> white"><?php esc_html_e( 'See all in History', 'alttext-ai' ); ?></a>
          <?php if ( ! $look ) : ?>
            <a href="<?php echo esc_url( $csv_url ); ?>" class="<?php echo esc_attr( $button ); ?> white"><?php esc_html_e( 'Download CSV', 'alttext-ai' ); ?></a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ( $cover ) : ?>
        <div class="atai-border-0 atai-border-l atai-border-solid atai-border-gray-200 atai-py-1 atai-pl-8 max-[782px]:atai-hidden">
          <div class="atai-text-sm atai-font-medium atai-text-gray-600"><?php esc_html_e( 'Coverage', 'alttext-ai' ); ?></div>
          <p class="atai-m-0 atai-mt-1 atai-flex atai-items-baseline atai-gap-3">
            <span class="atai-text-3xl atai-font-semibold atai-leading-9 atai-text-gray-600 max-[782px]:atai-text-xl" aria-hidden="true"><?php echo esc_html( $n( $percent( $cover ) ) . '%' ); ?></span>
            <?php ATAI_Settings::the_icon( 'arrow-right', 'atai-size-5 atai-shrink-0 atai-self-center atai-text-gray-500' ); ?>
            <span class="atai-text-3xl atai-font-bold atai-leading-9 atai-text-gray-900 max-[782px]:atai-text-xl" aria-hidden="true"><?php echo esc_html( $n( $percent( $now ) ) . '%' ); ?></span>
            <span class="atai-sr-only"><?php echo esc_html( sprintf( __( 'Coverage went from %1$s%% to %2$s%%', 'alttext-ai' ), $n( $percent( $cover ) ), $n( $percent( $now ) ) ) ); ?></span>
          </p>
          <div class="atai-relative atai-mt-3" aria-hidden="true">
            <div class="atai-h-2.5 atai-overflow-hidden atai-rounded-full atai-bg-gray-200"><div class="atai-h-full atai-rounded-full atai-bg-primary-600" style="width:<?php echo esc_attr( $percent( $now ) ); ?>%"></div></div>
            <span class="atai-absolute atai--top-[3px] atai-h-4 atai-w-0.5 atai-bg-gray-900" style="left:<?php echo esc_attr( $percent( $cover ) ); ?>%"></span>
          </div>
          <p class="atai-mb-0 atai-mt-2 atai-text-[13px] atai-leading-5 atai-text-gray-700 max-[782px]:atai-hidden"><?php echo esc_html( sprintf( __( '%1$s of %2$s images have alt text.', 'alttext-ai' ), $n( $now['with_alt'] ), $n( $now['total'] ) ) ); ?></p>
        </div>
      <?php endif; ?>
    </section>

    <?php foreach ( $banners as $code => $banner ) : ?>
      <?php if ( $look && ( ! $reason || $reason === $code ) ) : ?>
        <div class="atai-alert <?php echo esc_attr( $banner[0] ); ?> max-[782px]:atai-flex-col">
          <?php ATAI_Settings::the_icon( $banner[1], 'atai-mt-0.5 atai-size-5 atai-shrink-0 max-[782px]:atai-hidden ' . ( 'warning' === $banner[0] ? 'atai-text-amber-600' : 'atai-text-primary-600' ) ); ?>
          <p class="atai-m-0 atai-flex-1 atai-text-sm atai-leading-5"><b class="atai-font-semibold"><?php echo esc_html( $banner[2] ); ?></b> <span class="<?php echo isset( $banner[6] ) ? 'max-[782px]:atai-hidden' : ''; ?>"><?php echo esc_html( $banner[3] ); ?></span><?php if ( isset( $banner[6] ) ) : ?><span class="min-[783px]:atai-hidden"><?php echo esc_html( $banner[6] ); ?></span><?php endif; ?></p>
          <button type="submit" form="<?php echo esc_attr( $banner[4] ); ?>" class="atai-button <?php echo 'warning' === $banner[0] ? 'blue' : 'white'; ?> atai-box-border atai-min-h-8 atai-shrink-0 atai-py-[5px] max-[782px]:atai-min-h-11 max-[782px]:atai-w-full max-[782px]:atai-justify-center"><?php echo esc_html( $banner[5] ); ?></button>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>

    <?php if ( $look ) : ?>
      <section class="atai-overflow-hidden atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white" aria-labelledby="atai-results-look">
        <div class="atai-flex atai-flex-wrap atai-items-center atai-justify-between atai-gap-4 atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-5 atai-py-4">
          <h3 id="atai-results-look" class="atai-m-0 atai-text-base atai-font-semibold atai-text-gray-900"><?php echo esc_html( $failed || empty( $plan['overwrite'] ) || empty( $plan['edit_guard'] ) ? sprintf( _n( '%s image needs a look', '%s images need a look', $look, 'alttext-ai' ), $n( $look ) ) : sprintf( _n( '%s image skipped', '%s images skipped', $look, 'alttext-ai' ), $n( $look ) ) ); ?></h3>
          <?php if ( count( $reasons ) > 1 && $look > 5 ) : ?>
            <nav class="atai-flex atai-flex-wrap atai-gap-1.5" aria-label="<?php esc_attr_e( 'Filter by reason', 'alttext-ai' ); ?>">
              <?php
                echo $chip( __( 'All', 'alttext-ai' ), $look, $base_url, ! $reason ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $chip
                foreach ( array_filter( array_keys( $reasons ) ) as $code ) {
                  echo $chip( $chips[ $code ] ?? ATAI_Bulk_Results::reason_label( $code ), $reasons[ $code ], add_query_arg( 'atai_reason', $code, $base_url ), $code === $reason ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
              ?>
            </nav>
          <?php endif; ?>
        </div>

        <table class="atai-w-full atai-border-collapse atai-text-sm max-[782px]:atai-block">
          <caption class="atai-sr-only"><?php esc_html_e( 'Skipped and failed images with reason and fix', 'alttext-ai' ); ?></caption>
          <thead class="max-[782px]:atai-hidden">
            <tr class="atai-bg-gray-50 atai-text-left atai-text-xs atai-leading-4 atai-text-gray-600">
              <th scope="col" class="atai-px-5 atai-py-2.5 atai-font-semibold"><?php esc_html_e( 'Image', 'alttext-ai' ); ?></th>
              <th scope="col" class="atai-w-[110px] atai-px-3 atai-py-2.5 atai-font-semibold"><?php esc_html_e( 'Status', 'alttext-ai' ); ?></th>
              <th scope="col" class="atai-w-[34%] atai-px-3 atai-py-2.5 atai-font-semibold"><?php esc_html_e( 'Reason', 'alttext-ai' ); ?></th>
              <th scope="col" class="atai-w-[30%] atai-px-5 atai-py-2.5 atai-font-semibold"><?php esc_html_e( 'Fix', 'alttext-ai' ); ?></th>
            </tr>
          </thead>
          <tbody class="max-[782px]:atai-block">
            <?php _prime_post_caches( array_keys( $rows ) ); ?>
            <?php foreach ( $rows as $id => $result ) : ?>
              <?php
                $status = $statuses[ $result['status'] ] ?? $statuses['skipped'];
                list( $fix, $act ) = ATAI_Bulk_Results::reason_fix( $result['reason'] );
                $file   = wp_basename( (string) get_attached_file( $id ) );
                $thumb  = ATAI_Bulk_Results::has_thumbnail( $id ) ? wp_get_attachment_image( $id, array( 40, 40 ), false, array( 'alt' => '', 'class' => 'atai-size-10 atai-rounded-md atai-object-cover' ) ) : '';
                $quiet  = isset( $banners[ $result['reason'] ] );
              ?>
              <tr class="atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 max-[782px]:atai-flex max-[782px]:atai-flex-col max-[782px]:atai-gap-1 max-[782px]:atai-px-4 max-[782px]:atai-py-3">
                <td class="atai-px-5 atai-py-2.5 max-[782px]:atai-flex max-[782px]:atai-items-center max-[782px]:atai-justify-between max-[782px]:atai-gap-3 max-[782px]:atai-p-0">
                  <div class="atai-flex atai-min-w-0 atai-items-center atai-gap-3">
                    <span class="atai-flex atai-size-10 atai-shrink-0 atai-items-center atai-justify-center atai-overflow-hidden atai-rounded-md atai-bg-gray-100 max-[782px]:atai-hidden"><?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup ?></span>
                    <div class="atai-min-w-0">
                      <div class="atai-break-words atai-font-medium atai-text-gray-900"><?php echo esc_html( $file ? $file : sprintf( __( 'Image %s', 'alttext-ai' ), $id ) ); ?></div>
                      <div class="atai-text-xs atai-text-gray-600 max-[782px]:atai-hidden"><?php echo esc_html( sprintf( __( 'ID %s', 'alttext-ai' ), $id ) ); ?></div>
                    </div>
                  </div>
                  <span class="atai-hidden atai-shrink-0 atai-items-center atai-gap-1 atai-font-semibold max-[782px]:atai-inline-flex <?php echo esc_attr( $status[2] ); ?>"><?php ATAI_Settings::the_icon( $status[0], 'atai-size-4 atai-shrink-0 ' . $status[3] ); echo esc_html( $status[1] ); ?></span>
                </td>
                <td class="atai-px-3 atai-py-2.5 max-[782px]:atai-hidden">
                  <span class="atai-inline-flex atai-items-center atai-gap-1.5 atai-font-semibold <?php echo esc_attr( $status[2] ); ?>"><?php ATAI_Settings::the_icon( $status[0], 'atai-size-4 atai-shrink-0 ' . $status[3] ); echo esc_html( $status[1] ); ?></span>
                </td>
                <td class="atai-px-3 atai-py-2.5 atai-text-gray-900 max-[782px]:atai-p-0 max-[782px]:atai-text-[13px]"><span class="min-[783px]:atai-hidden atai-text-gray-600"><?php esc_html_e( 'Reason:', 'alttext-ai' ); ?> </span><?php echo esc_html( ATAI_Bulk_Results::reason_label( $result['reason'] ) ); ?></td>
                <td class="atai-px-5 atai-py-2.5 atai-text-gray-700 max-[782px]:atai-p-0 max-[782px]:atai-text-[13px]">
                  <div class="<?php echo in_array( $act, array( 'retry', 'upload', 'unguarded' ), true ) ? 'atai-flex atai-flex-wrap atai-items-center atai-gap-x-2 atai-gap-y-1' : ''; ?>">
                    <?php if ( ! $quiet && 'upload' !== $act ) : ?>
                      <span><span class="min-[783px]:atai-hidden atai-text-gray-600"><?php esc_html_e( 'Fix:', 'alttext-ai' ); ?> </span><?php echo esc_html( $fix ); ?></span>
                    <?php endif; ?>
                    <?php if ( 'retry' === $act ) : ?>
                      <button type="submit" form="atai-results-retry" name="ids[]" value="<?php echo esc_attr( $id ); ?>" class="<?php echo esc_attr( $small ); ?>"><?php esc_html_e( 'Try again', 'alttext-ai' ); ?></button>
                    <?php elseif ( 'upload' === $act && ! $quiet ) : ?>
                      <button type="submit" form="atai-results-upload-one" name="ids[]" value="<?php echo esc_attr( $id ); ?>" class="<?php echo esc_attr( $small ); ?>"><?php esc_html_e( 'Upload images instead', 'alttext-ai' ); ?></button>
                    <?php elseif ( 'unguarded' === $act && ! $quiet ) : ?>
                      <button type="submit" form="atai-results-unguarded" class="<?php echo esc_attr( $small ); ?>"><?php esc_html_e( 'Run these again without the edit guard', 'alttext-ai' ); ?></button>
                    <?php elseif ( 'media' === $act ) : ?>
                      <a href="<?php echo esc_url( admin_url( 'upload.php?item=' . $id ) ); ?>" class="atai-font-medium atai-text-primary-700 atai-no-underline hover:atai-text-primary-800 hover:atai-underline"><?php esc_html_e( 'Open in Media Library', 'alttext-ai' ); ?></a>
                    <?php elseif ( 'credits' === $act && ! ATAI_Settings::credits_hidden() ) : ?>
                      <a href="<?php echo esc_url( ATAI_Utility::get_credits_url() ); ?>" class="atai-font-medium atai-text-primary-700 atai-no-underline hover:atai-text-primary-800 hover:atai-underline" target="_blank" rel="noopener"><?php esc_html_e( 'Add credits', 'alttext-ai' ); ?></a>
                    <?php elseif ( 'raise' === $act ) : ?>
                      <a href="https://alttext.ai/account/api_keys" class="atai-font-medium atai-text-primary-700 atai-no-underline hover:atai-text-primary-800 hover:atai-underline" target="_blank" rel="noopener"><?php esc_html_e( 'Raise the limit', 'alttext-ai' ); ?></a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div class="atai-flex atai-flex-wrap atai-items-center atai-justify-between atai-gap-3 atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-px-5 atai-py-3 atai-text-[13px] atai-text-gray-700">
          <span><?php echo esc_html( sprintf( __( 'Showing %1$s of %2$s', 'alttext-ai' ), $n( count( $rows ) ), $n( $listed ) ) ); ?></span>
          <span class="atai-flex atai-flex-wrap atai-items-center atai-gap-2">
            <?php if ( ! $all && $listed > count( $rows ) ) : ?>
              <a href="<?php echo esc_url( add_query_arg( array_filter( array( 'atai_all' => 1, 'atai_reason' => $reason ) ), $base_url ) ); ?>" class="<?php echo esc_attr( $small ); ?> max-[782px]:atai-min-h-11 max-[782px]:atai-w-full max-[782px]:atai-text-sm"><?php echo esc_html( sprintf( __( 'Show all %s', 'alttext-ai' ), $n( $listed ) ) ); ?></a>
            <?php elseif ( $all ) : ?>
              <?php
                echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup
                  array(
                    'base'    => add_query_arg( 'paged', '%#%', add_query_arg( array_filter( array( 'atai_all' => 1, 'atai_reason' => $reason ) ), $base_url ) ),
                    'format'  => '',
                    'current' => $paged,
                    'total'   => (int) ceil( $listed / $per_page ),
                  )
                );
              ?>
            <?php endif; ?>
            <a href="<?php echo esc_url( $csv_url ); ?>" class="<?php echo esc_attr( $xs_quiet ); ?>"><?php esc_html_e( 'Download CSV', 'alttext-ai' ); ?></a>
          </span>
        </div>
      </section>
    <?php endif; ?>

    <?php if ( $review ) : ?>
      <section class="atai-flex atai-flex-wrap atai-items-center atai-justify-between atai-gap-4 atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white atai-px-5 atai-py-4" aria-labelledby="atai-review-ask">
        <div class="atai-flex atai-min-w-0 atai-flex-[1_1_320px] atai-items-center atai-gap-3">
          <img src="<?php echo esc_url( plugin_dir_url( ATAI_PLUGIN_FILE ) . 'admin/img/logo-symbol.svg' ); ?>" alt="" width="28" height="28" class="atai-shrink-0">
          <p id="atai-review-ask" class="atai-m-0 atai-text-sm atai-leading-[22px] atai-text-gray-900"><?php esc_html_e( 'Would you leave a review on WordPress.org?', 'alttext-ai' ); ?></p>
        </div>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="atai-flex atai-gap-2">
          <input type="hidden" name="action" value="atai_dismiss">
          <input type="hidden" name="notice" value="review">
          <?php wp_nonce_field( 'atai_dismiss' ); ?>
          <button type="submit" name="go" value="1" class="atai-button white atai-box-border atai-min-h-8 atai-py-[5px]"><?php esc_html_e( 'Leave a review', 'alttext-ai' ); ?></button>
          <button type="submit" class="atai-button atai-box-border atai-min-h-8 atai-py-[5px] atai-border-transparent atai-bg-transparent atai-text-gray-700 hover:atai-bg-gray-200"><?php esc_html_e( 'Not now', 'alttext-ai' ); ?></button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
