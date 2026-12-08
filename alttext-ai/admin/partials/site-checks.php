<?php
/**
 * Site checks component: key, credits and whether AltText.ai can load this site's images.
 *
 * Expects $checks from ATAI_Settings::site_checks(), $view from visible_account() and $expanded; optional $rerun_all (Settings) and $tried (images being probed while checking).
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
  $lines        = array_column( $checks, null, 'id' );
  $rerun_all    = ! empty( $rerun_all );
  $tried        = isset( $tried ) ? (int) $tried : 0;
  $checking     = in_array( 'checking', array_column( $checks, 'status' ), true );
  $key_reason   = $lines['key']['reason'];
  $image        = $lines['images'];
  $all_pass     = array( 'pass' ) === array_values( array_unique( array_column( $checks, 'status' ) ) );
  $waiting      = 'auth' === $key_reason ? __( "Can't check until you reconnect", 'alttext-ai' ) : __( "Can't check until your server can reach us", 'alttext-ai' );
  $whitelabel   = ! empty( $view['whitelabel'] );
  $credit_count = isset( $view['available'] ) ? sprintf( _n( '%s credit', '%s credits', $view['available'], 'alttext-ai' ), number_format_i18n( $view['available'] ) ) : __( 'Available', 'alttext-ai' );
  $rerun        = '<button type="button" class="atai-button white atai-px-2.5 atai-py-1 atai-text-xs" data-atai-checks-rerun>' . esc_html__( 'Check again', 'alttext-ai' ) . '</button>';

  $rows = array(
    'key'     => array(
      __( 'Connected to AltText.ai', 'alttext-ai' ),
      array(
        ''            => __( 'API key valid', 'alttext-ai' ),
        'auth'        => __( "Your API key wasn't accepted. It may have been deleted or replaced.", 'alttext-ai' ),
        'unreachable' => __( "We couldn't reach AltText.ai from your server.", 'alttext-ai' ),
      )[ (string) $key_reason ],
      'auth' === $key_reason ? '<a class="atai-button white atai-px-2.5 atai-py-1 atai-text-xs atai-no-underline" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?atai_action=' . ATAI_Connect_Service::ACTION ), ATAI_Connect_Service::NONCE_ACTION ) ) . '">' . esc_html__( 'Reconnect', 'alttext-ai' ) . '</a>' : ( $key_reason ? $rerun : '' ),
      __( 'OK', 'alttext-ai' ),
    ),
    'credits' => array(
      __( 'Credits available', 'alttext-ai' ),
      array(
        'problem'  => __( 'You have 0 credits, so nothing new will be generated.', 'alttext-ai' ),
        'not_run'  => $waiting,
        'checking' => __( 'Checking your balance', 'alttext-ai' ),
      )[ $lines['credits']['status'] ] ?? $credit_count,
      'problem' === $lines['credits']['status'] && ! $whitelabel ? '<a class="atai-button white atai-px-2.5 atai-py-1 atai-text-xs atai-no-underline" href="' . esc_url( ATAI_Checkout::links()['credits'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Add credits', 'alttext-ai' ) . '</a>' : '',
      __( 'OK', 'alttext-ai' ),
    ),
    'images'  => array(
      __( 'We can see your images', 'alttext-ai' ),
      '',
      'not_run' === $image['status'] && ! $key_reason ? $rerun : '',
      'upload' === $image['reason'] ? __( 'OK (uploading directly)', 'alttext-ai' ) : __( 'OK', 'alttext-ai' ),
    ),
  );

  if ( $key_reason ) {
    $rows['images'][1] = $waiting;
  } elseif ( 'checking' === $image['status'] ) {
    /* translators: %s: number of images being loaded */
    $rows['images'][1] = sprintf( _n( 'Loading %s image from your Media Library by its public URL', 'Loading %s images from your Media Library by their public URL', $tried, 'alttext-ai' ), number_format_i18n( $tried ) );
  } elseif ( 'upload' === $image['reason'] ) {
    $rows['images'][1] = __( 'Your images will be uploaded to AltText.ai instead of loaded by URL.', 'alttext-ai' );
  } elseif ( 'firewall' === $image['reason'] ) {
    /* translators: 1: number of images tried, 2: host name, 3: number blocked */
    $rows['images'][1] = $image['blocked'] >= $image['tried'] && $image['tried'] > 1
      /* translators: 1: number of images tried, 2: host name, 3: same number, all blocked */
      ? sprintf( __( 'Tried %1$s images from %2$s. All %3$s were blocked.', 'alttext-ai' ), number_format_i18n( $image['tried'] ), $image['host'], number_format_i18n( $image['blocked'] ) )
      : sprintf( _n( 'Tried %1$s image from %2$s. %3$s was blocked.', 'Tried %1$s images from %2$s. %3$s were blocked.', $image['tried'], 'alttext-ai' ), number_format_i18n( $image['tried'] ), $image['host'], number_format_i18n( $image['blocked'] ) );
  } elseif ( 'pass' === $image['status'] ) {
    /* translators: 1: images loaded, 2: images tried */
    $rows['images'][1] = sprintf( __( 'Loaded %1$s of %2$s test images by URL', 'alttext-ai' ), number_format_i18n( $image['loaded'] ), number_format_i18n( $image['tried'] ) );
  } else {
    $rows['images'][1] = 'no_images' === $image['reason'] ? __( 'No images to check yet.', 'alttext-ai' ) : __( "Couldn't run this check right now. Your run can still start.", 'alttext-ai' );
  }

  $words = array(
    'problem' => array( __( 'Problem', 'alttext-ai' ), 'atai-font-semibold atai-text-amber-800' ),
    'not_run'  => array( __( 'Not run', 'alttext-ai' ), 'atai-font-medium atai-text-gray-600' ),
    'checking' => array( __( 'Checking', 'alttext-ai' ), 'atai-font-medium atai-text-gray-600' ),
  );
  $announce = $checking ? '' : ( $all_pass ? __( 'All checks passed.', 'alttext-ai' ) : __( 'Site checks finished. Some need attention.', 'alttext-ai' ) );
?>

<div data-atai-announce="<?php echo esc_attr( $announce ); ?>" <?php echo $checking ? 'data-atai-checking' : ''; ?>>
<?php if ( $all_pass && ! $expanded ) : ?>
  <details class="atai-group">
    <summary class="atai-flex atai-cursor-pointer atai-list-none atai-flex-wrap atai-items-center atai-justify-between atai-gap-4 atai-rounded-xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white atai-px-4 atai-py-3 focus-visible:atai-outline-none focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500 [&::-webkit-details-marker]:atai-hidden">
      <span class="atai-flex atai-items-center atai-gap-2 atai-text-sm atai-text-gray-700">
        <span class="atai-text-emerald-600"><?php ATAI_Settings::the_icon( 'check-circle' ); ?></span>
        <span><b class="atai-font-semibold atai-text-emerald-800"><?php esc_html_e( 'All checks passed.', 'alttext-ai' ); ?></b> <?php esc_html_e( 'Connected, credits available, and we can see your images.', 'alttext-ai' ); ?></span>
      </span>
      <span class="atai-flex atai-min-h-7 atai-items-center atai-gap-1.5 atai-rounded-lg atai-px-2 atai-text-xs atai-font-medium atai-text-gray-700 hover:atai-bg-gray-200"><?php esc_html_e( 'Show checks', 'alttext-ai' ); ?><?php ATAI_Settings::the_icon( 'chevron-down', 'atai-size-3.5 atai-shrink-0 group-open:atai-rotate-180' ); ?></span>
    </summary>
<?php endif; ?>
  <section class="atai-rounded-xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white <?php echo $all_pass && ! $expanded ? 'atai-mt-2' : ''; ?>" aria-label="<?php esc_attr_e( 'Site checks', 'alttext-ai' ); ?>">
    <div class="atai-flex atai-items-center atai-justify-between atai-gap-3 atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-4 atai-py-3">
      <h3 class="atai-m-0 atai-text-sm atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Site checks', 'alttext-ai' ); ?></h3>
      <?php if ( $rerun_all ) : ?>
        <button type="button" class="atai-button white atai-px-2.5 atai-py-1 atai-text-xs" data-atai-checks-rerun <?php disabled( $checking ); ?>><?php esc_html_e( 'Run checks again', 'alttext-ai' ); ?></button>
      <?php endif; ?>
    </div>
    <ul role="list" class="atai-m-0 atai-list-none atai-p-0 atai-py-1">
      <?php foreach ( $rows as $id => $row ) : ?>
        <?php $status = $lines[ $id ]['status']; ?>
        <li class="atai-m-0 atai-px-4 atai-py-2.5">
          <div class="atai-grid atai-grid-cols-[20px_minmax(0,1fr)_auto] atai-items-start atai-gap-2.5">
            <?php if ( 'pass' === $status ) : ?>
              <span class="atai-pt-0.5 atai-text-emerald-600"><?php ATAI_Settings::the_icon( 'check-circle' ); ?></span>
            <?php elseif ( 'checking' === $status ) : ?>
              <span aria-hidden="true" class="atai-mt-0.5 atai-box-border atai-block atai-size-4 atai-animate-spin atai-rounded-full atai-border-2 atai-border-solid atai-border-gray-300 atai-border-r-primary-600 atai-border-t-primary-600"></span>
            <?php elseif ( 'problem' === $status ) : ?>
              <span class="atai-pt-0.5 atai-text-amber-600"><?php ATAI_Settings::the_icon( 'exclamation-triangle' ); ?></span>
            <?php else : ?>
              <span aria-hidden="true" class="atai-mt-0.5 atai-box-border atai-block atai-size-4 atai-rounded-full atai-border-2 atai-border-dashed atai-border-gray-500"></span>
            <?php endif; ?>
            <div class="atai-min-w-0">
              <div class="atai-text-sm atai-font-medium atai-text-gray-900"><?php echo esc_html( $row[0] ); ?></div>
              <div class="atai-break-words atai-text-[13px] atai-text-gray-600"><?php echo esc_html( $row[1] ); ?></div>
            </div>
            <div class="atai-flex atai-flex-wrap atai-items-center atai-justify-end atai-gap-2.5">
              <?php if ( 'pass' === $status ) : ?>
                <span class="atai-text-[13px] atai-font-semibold atai-text-emerald-700"><?php echo esc_html( $row[3] ); ?></span>
              <?php else : ?>
                <span class="atai-text-[13px] <?php echo esc_attr( $words[ $status ][1] ); ?>"><?php echo esc_html( $words[ $status ][0] ); ?></span>
              <?php endif; ?>
              <?php echo $row[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above ?>
            </div>
          </div>
          <?php if ( 'images' === $id && 'firewall' === $image['reason'] ) : ?>
            <div class="atai-mt-3 atai-mb-1 atai-ml-[30px] atai-rounded-xl atai-border atai-border-solid atai-border-amber-500/40 atai-bg-amber-50 atai-p-4 atai-text-amber-900">
              <p class="atai-m-0 atai-text-sm"><?php esc_html_e( "We couldn't load your images from outside your site. Usually that's Cloudflare, a security plugin like Wordfence, or a site that isn't public yet.", 'alttext-ai' ); ?></p>
              <div class="atai-mt-3 atai-flex atai-gap-3 atai-rounded-lg atai-border atai-border-solid atai-border-amber-500/40 atai-bg-white atai-p-3">
                <input type="checkbox" id="atai-check-public" class="!atai-mx-0 !atai-mb-0 !atai-mt-1 !atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600" aria-describedby="atai-check-public-description" data-atai-public checked>
                <div class="atai-text-sm atai-leading-6">
                  <label for="atai-check-public" class="atai-font-medium atai-text-gray-900"><?php esc_html_e( 'This site is reachable over the public internet.', 'alttext-ai' ); ?></label>
                  <p id="atai-check-public-description" class="atai-m-0 atai-text-sm atai-leading-6 atai-text-gray-600"><?php esc_html_e( "Uncheck this and we'll upload your images instead of loading them by URL. Works behind firewalls and on private sites.", 'alttext-ai' ); ?></p>
                </div>
              </div>
              <div class="atai-mt-3 atai-flex atai-flex-wrap atai-gap-2">
                <button type="button" class="atai-button blue atai-py-[5px]" data-atai-upload-instead><?php ATAI_Settings::the_icon( 'cloud-arrow-up' ); ?><?php esc_html_e( 'Upload images instead', 'alttext-ai' ); ?></button>
                <button type="button" class="atai-button white atai-py-[5px]" data-atai-checks-rerun><?php esc_html_e( 'Check again', 'alttext-ai' ); ?></button>
              </div>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php if ( $all_pass && ! $expanded ) : ?>
  </details>
<?php endif; ?>
</div>
