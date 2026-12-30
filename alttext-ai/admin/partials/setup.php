<?php
/**
 * First-run setup: stepper shell and step 1 (Connect).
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
  $user_id   = get_current_user_id();
  $completed = ATAI_Settings::setup_step();
  $current   = max( 1, min( $completed + 1, ATAI_Settings::SETUP_STEPS ) );
  if ( $completed >= 1 && isset( $_GET['atai_step'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which step to show
    $current = max( 2, min( ATAI_Settings::SETUP_STEPS, absint( $_GET['atai_step'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
  }
  $error     = get_transient( ATAI_Connect_Callback_Handler::FLASH_PREFIX . $user_id );
  $key_error = get_transient( 'atai_key_error_' . $user_id );
  delete_transient( ATAI_Connect_Callback_Handler::FLASH_PREFIX . $user_id );
  delete_transient( 'atai_key_error_' . $user_id );
  $pending   = 1 === $current && ! $error ? ATAI_Connect_Callback_Handler::pending_exchange() : false;
  $key_open  = 'address_mismatch' === $error || $key_error || isset( $_GET['atai_key'] );
  $key_first = 'address_mismatch' === $error;
  $offer     = (int) get_option( 'atai_trial_offer_credits', 0 );

  $steps = array(
    1 => __( 'Connect', 'alttext-ai' ),
    2 => __( 'Your library', 'alttext-ai' ),
    3 => __( 'Try it', 'alttext-ai' ),
    4 => __( 'Turn it on', 'alttext-ai' ),
  );
  $step_words = array(
    'done'    => __( 'Done', 'alttext-ai' ),
    'current' => __( 'In progress', 'alttext-ai' ),
    'todo'    => __( 'Up next', 'alttext-ai' ),
  );
  $errors = array(
    'unknown'          => array( __( "We couldn't finish connecting.", 'alttext-ai' ), __( 'Try again, or paste your API key instead.', 'alttext-ai' ) ),
    'expired'          => array( __( 'The connection took too long.', 'alttext-ai' ), __( 'Try again.', 'alttext-ai' ) ),
    'address_mismatch' => array( __( "We couldn't connect because this site's address didn't match.", 'alttext-ai' ), __( 'If WordPress lives in a subfolder or uses a custom admin path, paste your API key instead.', 'alttext-ai' ) ),
  );
  $usage_copy = __( "Sends your setup steps and when the plugin is activated, deactivated or uninstalled, with your plan and any reason you give. Linked to your AltText.ai account, so we may email the account owner after you deactivate. Never your images. Turning this off sends a final opt-out event, retried if needed, to stop pending follow-up.", 'alttext-ai' );
  $privacy_url = plugin_dir_url( ATAI_PLUGIN_FILE ) . 'PRIVACY.txt';
  $primary    = 'atai-button blue atai-min-h-11 atai-px-5 atai-text-base';
  $secondary  = 'atai-button white atai-min-h-11 atai-px-5 atai-text-base';
  $view       = $this->visible_account();
  $samples    = get_option( 'atai_setup_samples' );
  $step_words['skipped'] = __( 'Skipped', 'alttext-ai' );
?>

<div class="atai-mx-auto atai-mt-10 atai-mb-16 atai-max-w-[760px] atai-pr-5 atai-flex atai-flex-col atai-gap-7">
  <div class="atai-flex atai-items-center atai-gap-3">
    <img src="<?php echo esc_url( plugin_dir_url( ATAI_PLUGIN_FILE ) . 'admin/img/logo-symbol.svg' ); ?>" alt="" width="32" height="32">
    <h1 class="atai-m-0 atai-p-0 atai-text-2xl atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Set up AltText.ai', 'alttext-ai' ); ?></h1>
  </div>

  <nav aria-label="<?php esc_attr_e( 'Setup progress', 'alttext-ai' ); ?>">
    <ol class="atai-m-0 atai-grid atai-list-none atai-grid-cols-4 atai-gap-3 atai-p-0">
      <?php foreach ( $steps as $n => $label ) : ?>
        <?php $state = $n < $current ? ( 3 === $n && 'skipped' === $samples ? 'skipped' : 'done' ) : ( $n === $current ? 'current' : 'todo' ); ?>
        <li class="atai-m-0 atai-flex atai-min-w-0 atai-flex-col atai-gap-2.5" <?php echo 'current' === $state ? 'aria-current="step"' : ''; ?>>
          <span aria-hidden="true" class="atai-block atai-h-1 atai-rounded-full <?php echo 'todo' === $state || 'skipped' === $state ? 'atai-bg-gray-300' : 'atai-bg-primary-600'; ?>"></span>
          <div class="atai-flex atai-items-start atai-gap-2.5">
            <?php if ( 'done' === $state ) : ?>
              <span aria-hidden="true" class="atai-flex atai-size-6 atai-shrink-0 atai-items-center atai-justify-center atai-rounded-full atai-bg-primary-600 atai-text-white"><?php ATAI_Settings::the_icon( 'check-circle' ); ?></span>
            <?php elseif ( 'skipped' === $state ) : ?>
              <span aria-hidden="true" class="atai-flex atai-size-6 atai-shrink-0 atai-items-center atai-justify-center atai-rounded-full atai-bg-gray-100 atai-text-sm atai-font-semibold atai-text-gray-600 atai-ring-1 atai-ring-inset atai-ring-gray-400">&ndash;</span>
            <?php else : ?>
              <span aria-hidden="true" class="atai-flex atai-size-6 atai-shrink-0 atai-items-center atai-justify-center atai-rounded-full atai-bg-white atai-text-xs atai-ring-inset <?php echo 'current' === $state ? 'atai-ring-2 atai-ring-primary-600 atai-font-bold atai-text-primary-700' : 'atai-ring-1 atai-ring-gray-400 atai-font-semibold atai-text-gray-600'; ?>"><?php echo esc_html( number_format_i18n( $n ) ); ?></span>
            <?php endif; ?>
            <div class="atai-min-w-0">
              <div class="atai-text-sm atai-font-semibold atai-text-gray-900"><span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Step %s:', 'alttext-ai' ), number_format_i18n( $n ) ) ); ?> </span><?php echo esc_html( $label ); ?></div>
              <div class="atai-text-xs atai-text-gray-600"><?php echo esc_html( $step_words[ $state ] ); ?></div>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </nav>

  <?php if ( $pending ) : ?>
    <section class="atai-card atai-p-8" aria-labelledby="atai-setup-heading">
      <h2 id="atai-setup-heading" tabindex="-1" data-atai-focus class="focus:atai-outline-none atai-m-0 atai-text-xl atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Almost connected', 'alttext-ai' ); ?></h2>
      <p class="atai-mt-1.5 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-600"><?php esc_html_e( "You signed in, but WordPress couldn't talk to AltText.ai to finish setup.", 'alttext-ai' ); ?></p>
      <section class="atai-mt-5 atai-rounded-xl atai-border atai-border-solid atai-border-gray-900/15" aria-labelledby="atai-checks-heading">
        <h3 id="atai-checks-heading" class="atai-m-0 atai-border-0 atai-border-b atai-border-solid atai-border-gray-200 atai-px-4 atai-py-3 atai-text-sm atai-font-semibold"><?php esc_html_e( 'Site checks', 'alttext-ai' ); ?></h3>
        <ul role="list" class="atai-m-0 atai-list-none atai-p-0 atai-py-1">
          <li class="atai-m-0 atai-grid atai-grid-cols-[20px_minmax(0,1fr)_auto] atai-items-start atai-gap-2.5 atai-px-4 atai-py-2.5">
            <span class="atai-pt-0.5 atai-text-amber-600"><?php ATAI_Settings::the_icon( 'exclamation-triangle' ); ?></span>
            <div class="atai-min-w-0">
              <div class="atai-text-sm atai-leading-5 atai-font-medium"><?php esc_html_e( 'Connected to AltText.ai', 'alttext-ai' ); ?></div>
              <div class="atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php esc_html_e( "Your browser reached alttext.ai, but your server couldn't. This is usually a firewall or host blocking outgoing requests.", 'alttext-ai' ); ?></div>
            </div>
            <div class="atai-flex atai-flex-wrap atai-items-center atai-justify-end atai-gap-2.5">
              <span class="atai-text-[13px] atai-font-semibold atai-text-amber-800"><?php esc_html_e( 'Problem', 'alttext-ai' ); ?></span>
              <a class="atai-button white atai-px-2.5 atai-py-1 atai-text-xs atai-no-underline" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=atai-setup&atai_action=connect-check-again' ), 'atai_connect_check_again' ) ); ?>"><?php esc_html_e( 'Check again', 'alttext-ai' ); ?></a>
            </div>
          </li>
          <?php foreach ( array( __( 'Credits available', 'alttext-ai' ), __( 'We can see your images', 'alttext-ai' ) ) as $check ) : ?>
            <li class="atai-m-0 atai-grid atai-grid-cols-[20px_minmax(0,1fr)_auto] atai-items-start atai-gap-2.5 atai-px-4 atai-py-2.5">
              <span aria-hidden="true" class="atai-mt-0.5 atai-block atai-size-4 atai-rounded-full atai-border-2 atai-border-dashed atai-border-gray-500"></span>
              <div class="atai-min-w-0">
                <div class="atai-text-sm atai-leading-5 atai-font-medium"><?php echo esc_html( $check ); ?></div>
                <div class="atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php esc_html_e( "Can't check until your server can reach us", 'alttext-ai' ); ?></div>
              </div>
              <span class="atai-text-[13px] atai-font-medium atai-text-gray-600"><?php esc_html_e( 'Not run', 'alttext-ai' ); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <div class="atai-mt-5 atai-rounded-xl atai-border atai-border-solid atai-border-gray-200 atai-bg-gray-50 atai-p-4 atai-text-sm atai-leading-[22px]">
        <b class="atai-font-semibold"><?php esc_html_e( 'What usually fixes this', 'alttext-ai' ); ?></b>
        <ul class="atai-mt-1.5 atai-mb-0 atai-list-disc atai-pl-5 atai-text-gray-700">
          <li><?php esc_html_e( 'Ask your host to allow outgoing HTTPS requests to alttext.ai.', 'alttext-ai' ); ?></li>
          <li><?php esc_html_e( 'If a security plugin limits outgoing requests, add alttext.ai to its allow list.', 'alttext-ai' ); ?></li>
        </ul>
        <div class="atai-mt-3 atai-flex atai-flex-wrap atai-gap-4">
          <a class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800" href="https://alttext.ai/docs/integrations/wordpress/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the troubleshooting guide', 'alttext-ai' ); ?></a>
          <a class="atai-font-medium atai-text-primary-700 hover:atai-text-primary-800" href="https://alttext.ai/support" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Contact support', 'alttext-ai' ); ?></a>
        </div>
      </div>
    </section>

  <?php elseif ( 1 === $current ) : ?>
    <form class="atai-card atai-p-8" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" aria-labelledby="atai-setup-heading" data-atai-prefs>
      <input type="hidden" name="action" value="atai_setup">
      <?php wp_nonce_field( ATAI_Connect_Service::NONCE_ACTION ); ?>
      <h2 id="atai-setup-heading" class="atai-m-0 atai-text-xl atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Connect your AltText.ai account', 'alttext-ai' ); ?></h2>

      <?php if ( isset( $errors[ $error ] ) ) : ?>
        <div role="alert" tabindex="-1" <?php echo $key_first ? '' : 'data-atai-focus'; ?> class="focus:atai-outline-none atai-mt-5 atai-flex atai-gap-3 atai-rounded-2xl atai-border atai-border-solid atai-border-rose-900/15 atai-bg-rose-50 atai-p-4">
          <span class="atai-pt-0.5 atai-text-rose-600"><?php ATAI_Settings::the_icon( 'exclamation-circle', 'atai-size-5' ); ?></span>
          <div>
            <h3 class="atai-m-0 atai-mb-1 atai-text-base atai-font-medium atai-text-rose-800"><?php echo esc_html( $errors[ $error ][0] ); ?></h3>
            <p class="atai-m-0 atai-text-sm atai-text-rose-800"><?php echo esc_html( $errors[ $error ][1] ); ?></p>
          </div>
        </div>
      <?php elseif ( 'cancelled' === $error ) : ?>
        <div role="status" aria-live="polite" class="atai-mt-5 atai-flex atai-gap-3 atai-rounded-2xl atai-border atai-border-solid atai-border-primary-900/15 atai-bg-primary-50 atai-p-4">
          <span class="atai-pt-0.5 atai-text-primary-600"><?php ATAI_Settings::the_icon( 'information-circle', 'atai-size-5' ); ?></span>
          <p class="atai-m-0 atai-text-[15px] atai-leading-[22px] atai-text-primary-900"><?php esc_html_e( "Connection cancelled. Connect when you're ready.", 'alttext-ai' ); ?></p>
        </div>
      <?php else : ?>
        <p class="atai-mt-2 atai-mb-0 atai-max-w-[560px] atai-text-sm atai-leading-[22px] atai-text-gray-600"><?php esc_html_e( "We'll open alttext.ai so you can sign in or create an account, then bring you straight back here.", 'alttext-ai' ); ?></p>
      <?php endif; ?>

      <div class="<?php echo $error ? 'atai-mt-5' : 'atai-mt-6'; ?> atai-flex atai-flex-col atai-items-start atai-gap-2.5">
        <button type="submit" name="atai_connect" class="<?php echo esc_attr( $key_first ? 'atai-button white atai-min-h-9' : $primary ); ?>" <?php echo 'cancelled' === $error ? 'data-atai-focus' : ''; ?>>
          <?php echo isset( $errors[ $error ] ) ? esc_html__( 'Try again', 'alttext-ai' ) : esc_html__( 'Connect to AltText.ai', 'alttext-ai' ); ?>
          <?php if ( ! $key_first ) { ATAI_Settings::the_icon( 'arrow-right' ); } ?>
        </button>
        <p class="atai-m-0 atai-text-sm atai-text-gray-700">
          <?php
            echo esc_html(
              $offer > 0
                ? sprintf( __( 'Free to try: %s free credits, no card needed.', 'alttext-ai' ), number_format_i18n( $offer ) )
                : __( 'Free to try, no card needed.', 'alttext-ai' )
            );
          ?>
        </p>
      </div>

      <div class="atai-mt-5 atai-flex atai-max-w-[600px] atai-gap-3">
        <input type="checkbox" id="atai-usage-data" name="atai_usage_data" value="yes" class="!atai-mx-0 !atai-mb-0 !atai-mt-1 !atai-size-4 atai-shrink-0 atai-rounded atai-border-gray-500 atai-text-primary-600 focus-visible:atai-ring-2 focus-visible:atai-ring-primary-500" aria-describedby="atai-usage-data-description" data-atai-pref <?php checked( ATAI_Connect_Service::usage_data_enabled() ); ?>>
        <div class="atai-text-sm atai-leading-6">
          <label for="atai-usage-data" class="atai-font-medium atai-text-gray-900"><?php esc_html_e( 'Share setup and plugin activity with AltText.ai', 'alttext-ai' ); ?></label>
          <p id="atai-usage-data-description" class="atai-m-0 atai-text-sm atai-leading-6 atai-text-gray-500"><?php echo esc_html( $usage_copy ); ?> <a class="atai-text-primary-700 hover:atai-text-primary-800" href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'What we collect', 'alttext-ai' ); ?></a></p>
          <?php echo ATAI_Settings::render_partial( 'usage-sharing-status.php', array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the partial escapes its own output ?>
          <p class="atai-m-0 atai-mt-1 atai-font-medium atai-text-rose-700" data-atai-pref-status hidden role="alert">
            <?php esc_html_e( "Couldn't save this choice.", 'alttext-ai' ); ?>
            <button type="button" class="atai-button white atai-ml-2 atai-px-2 atai-py-0.5 atai-text-xs" data-atai-pref-retry><?php esc_html_e( 'Try again', 'alttext-ai' ); ?></button>
          </p>
        </div>
      </div>

      <?php if ( ! defined( 'ATAI_API_KEY' ) ) : ?>
        <div class="atai-mt-7 atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-pt-5">
          <button type="button" class="atai-button atai-border-transparent atai-bg-transparent atai-px-1.5 atai-py-[5px] atai--ml-1.5 atai-text-primary-700 hover:atai-bg-primary-50" aria-expanded="<?php echo $key_open ? 'true' : 'false'; ?>" aria-controls="atai-setup-key" data-atai-key-toggle>
            <?php ATAI_Settings::the_icon( 'key' ); ?>
            <?php esc_html_e( 'Have an API key? Paste it instead', 'alttext-ai' ); ?>
          </button>
          <div id="atai-setup-key" class="atai-mt-3 atai-max-w-[520px]" <?php echo $key_open ? '' : 'hidden'; ?>>
            <label for="atai-setup-api-key" class="atai-block atai-text-sm atai-leading-6 atai-font-medium atai-text-gray-900"><?php esc_html_e( 'API key', 'alttext-ai' ); ?></label>
            <div class="atai-mt-1.5 atai-flex atai-flex-wrap atai-gap-2">
              <input id="atai-setup-api-key" name="atai_api_key" type="text" autocomplete="off" class="atai-input atai-control atai-flex-1 atai-min-w-0" placeholder="<?php esc_attr_e( 'Paste your key', 'alttext-ai' ); ?>" aria-describedby="atai-setup-api-key-description" <?php echo $key_error ? 'aria-invalid="true"' : ''; ?> <?php echo $key_first || $key_error ? 'data-atai-focus' : ''; ?>>
              <button type="submit" name="atai_add_key" class="<?php echo esc_attr( $key_first ? 'atai-button blue atai-control' : 'atai-button white atai-control' ); ?>"><?php esc_html_e( 'Add API key', 'alttext-ai' ); ?></button>
            </div>
            <?php if ( $key_error ) : ?>
              <p class="atai-mt-2 atai-mb-0 atai-flex atai-items-center atai-gap-1.5 atai-text-sm atai-font-medium atai-text-rose-700"><?php ATAI_Settings::the_icon( 'exclamation-circle' ); ?><?php echo esc_html( $key_error ); ?></p>
            <?php endif; ?>
            <p id="atai-setup-api-key-description" class="atai-mt-2 atai-mb-0 atai-text-[13px] atai-text-gray-600">
              <?php
                printf(
                  wp_kses( __( 'Get your API key at <a href="%s" target="_blank" class="atai-text-primary-700">AltText.ai > Account > API Keys</a>.', 'alttext-ai' ), array( 'a' => array( 'href' => array(), 'target' => array(), 'class' => array() ) ) ),
                  esc_url( 'https://alttext.ai/account/api_keys' )
                );
              ?>
            </p>
          </div>
        </div>
      <?php endif; ?>
    </form>

  <?php else : ?>
    <?php require __DIR__ . '/setup-steps.php'; ?>
  <?php endif; ?>
</div>
