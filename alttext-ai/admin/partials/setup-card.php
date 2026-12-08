<?php
/**
 * "Finish setting up" card on Settings while setup is unfinished.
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
  $setup_done = ATAI_Settings::setup_step();
  if ( $setup_done >= ATAI_Settings::SETUP_STEPS ) {
    return;
  }

  $setup_next = array(
    0 => array( __( 'Connect', 'alttext-ai' ), false !== get_option( 'atai_setup_step' ) ? __( 'Connect your AltText.ai account to start generating alt text again.', 'alttext-ai' ) : __( 'Connect your AltText.ai account to start generating alt text.', 'alttext-ai' ) ),
    1 => array( __( 'Your library', 'alttext-ai' ), __( 'See how many images are missing alt text and run the site checks.', 'alttext-ai' ) ),
    2 => array( __( 'Try it', 'alttext-ai' ), '' ),
    3 => array( __( 'Turn it on', 'alttext-ai' ), '' ),
  );
?>

<section aria-labelledby="atai-finish-setup" class="atai-my-5 atai-flex atai-flex-wrap atai-items-center atai-justify-between atai-gap-5 atai-rounded-2xl atai-border atai-border-solid atai-border-primary-900/15 atai-bg-white atai-px-6 atai-py-5">
  <div class="atai-flex atai-flex-[1_1_420px] atai-items-start atai-gap-3.5">
    <img src="<?php echo esc_url( plugin_dir_url( ATAI_PLUGIN_FILE ) . 'admin/img/logo-symbol.svg' ); ?>" alt="" width="28" height="28" class="atai-shrink-0">
    <div>
      <h2 id="atai-finish-setup" class="atai-m-0 atai-p-0 atai-text-[17px] atai-leading-6 atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'Finish setting up AltText.ai', 'alttext-ai' ); ?></h2>
      <p class="atai-mt-0.5 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700">
        <?php echo esc_html( sprintf( __( "You're on step %1\$s of %2\$s.", 'alttext-ai' ), number_format_i18n( $setup_done + 1 ), number_format_i18n( ATAI_Settings::SETUP_STEPS ) ) ); ?>
        <?php esc_html_e( 'Next:', 'alttext-ai' ); ?> <b class="atai-font-semibold atai-text-gray-900"><?php echo esc_html( $setup_next[ $setup_done ][0] ); ?></b>.
        <?php echo esc_html( $setup_next[ $setup_done ][1] ); ?>
      </p>
    </div>
  </div>
  <a href="<?php echo esc_url( admin_url( 'admin.php?page=atai-setup' ) ); ?>" class="atai-button blue atai-min-h-11 atai-px-5 atai-no-underline">
    <?php esc_html_e( 'Continue setup', 'alttext-ai' ); ?>
    <?php ATAI_Settings::the_icon( 'arrow-right' ); ?>
  </a>
</section>
