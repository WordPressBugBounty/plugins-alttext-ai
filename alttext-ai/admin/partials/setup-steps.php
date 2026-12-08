<?php
/**
 * First-run setup steps 2–4: your library, try it, turn it on.
 *
 * Included from setup.php with $current, $view, $samples, $primary and $secondary set.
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
  $plan       = $this->setup_plan();
  $library    = $plan->summary();
  $picks      = 2 === $current || ( 3 === $current && ! is_array( $samples ) ) ? $plan->samples() : array();
  $credits    = isset( $view['available'] ) ? (int) $view['available'] : null;
  $is_trial   = empty( $view['whitelabel'] ) && 'none' === ( $view['billing_rail'] ?? '' );
  $coverage   = ATAI_Coverage::percent( $library['total'] - $library['missing'], $library['total'] );
  $heading    = 'tabindex="-1" data-atai-focus class="focus:atai-outline-none atai-m-0 atai-text-xl atai-font-semibold atai-text-gray-900"';
  $text       = 'atai-mt-1.5 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-600';
  $primary    = 'atai-button blue atai-py-[7px] atai-no-underline';
  $secondary  = 'atai-button white atai-py-[7px] atai-no-underline';
  $quiet      = 'atai-button atai-border-transparent atai-bg-transparent atai-py-[7px] atai-text-gray-700 hover:atai-bg-gray-200';
  $badge      = 'atai-inline-flex atai-items-center atai-gap-1.5 atai-rounded-full atai-border atai-border-solid atai-px-2.5 atai-py-1 atai-text-xs atai-font-medium';
  $track      = 'atai-h-3 atai-overflow-hidden atai-rounded-full atai-bg-gray-200';
  $bar_labels = 'atai-mb-2 atai-flex atai-items-center atai-justify-between atai-text-sm atai-font-medium atai-text-gray-900';
  $setup_form = admin_url( 'admin-post.php' );
  $filename   = function ( $id ) {
    return wp_basename( (string) get_attached_file( $id ) );
  };
  $seo_names  = array_filter(
    array(
      'Yoast SEO'           => ATAI_Utility::has_yoast(),
      'All in One SEO'      => ATAI_Utility::has_aioseo(),
      'Rank Math'           => ATAI_Utility::has_rankmath(),
      'SEOPress'            => ATAI_Utility::has_seopress(),
      'Squirrly SEO'        => ATAI_Utility::has_squirrly(),
      'SmartCrawl'          => ATAI_Utility::has_smartcrawl(),
    )
  );
?>

<form class="atai-card atai-p-8" method="post" action="<?php echo esc_url( $setup_form ); ?>" aria-labelledby="atai-setup-heading" <?php echo 4 === $current ? 'data-atai-prefs' : ''; ?>>
  <input type="hidden" name="action" value="atai_setup_step">
  <?php wp_nonce_field( 'atai_setup_step' ); ?>

  <?php if ( 2 === $current ) : ?>
    <?php $no_credits = 0 === $credits && $library['missing'] > 0; ?>
    <?php if ( ! empty( $view['owner_email'] ) && $library['missing'] > 0 ) : ?>
      <div class="<?php echo esc_attr( $badge ); ?> atai-mb-3.5 atai-border-emerald-900/10 atai-bg-emerald-50/80 atai-text-emerald-600"><?php ATAI_Settings::the_icon( 'check-circle', 'atai-size-3.5 atai-shrink-0' ); ?><?php echo esc_html( sprintf( __( 'Connected as %s', 'alttext-ai' ), $view['owner_email'] ) ); ?></div>
    <?php endif; ?>

    <?php if ( 0 === $library['total'] || 0 === $library['missing'] ) : ?>
      <span aria-hidden="true" class="atai-mb-3.5 atai-flex atai-size-10 atai-items-center atai-justify-center atai-rounded-full atai-bg-emerald-50 atai-text-emerald-600"><?php ATAI_Settings::the_icon( 'check-circle', 'atai-size-6 atai-shrink-0' ); ?></span>
      <h2 id="atai-setup-heading" <?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
        <?php echo esc_html( 0 === $library['total'] ? __( 'No images yet. New uploads will get alt text automatically.', 'alttext-ai' ) : __( 'Every image has alt text. New uploads will get it automatically.', 'alttext-ai' ) ); ?>
      </h2>
      <?php if ( $library['total'] > 0 ) : ?>
        <div class="atai-mt-5">
          <div class="<?php echo esc_attr( $bar_labels ); ?>"><span><?php esc_html_e( 'Coverage', 'alttext-ai' ); ?></span><span class="atai-text-gray-700"><?php echo esc_html( sprintf( __( '%1$s%%, %2$s of %3$s images', 'alttext-ai' ), number_format_i18n( 100 ), number_format_i18n( $library['total'] ), number_format_i18n( $library['total'] ) ) ); ?></span></div>
          <div class="<?php echo esc_attr( $track ); ?>" role="progressbar" aria-label="<?php esc_attr_e( 'Alt text coverage', 'alttext-ai' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100"><div class="atai-h-full atai-w-full atai-rounded-full atai-bg-primary-600"></div></div>
        </div>
      <?php endif; ?>
    <?php else : ?>
      <p aria-hidden="true" class="atai-m-0 atai-mb-1 atai-text-[44px] atai-font-bold atai-leading-[52px] atai-tracking-[-0.02em] atai-tabular-nums atai-text-gray-900"><?php echo esc_html( number_format_i18n( $library['missing'] ) ); ?></p>
      <h2 id="atai-setup-heading" <?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo wp_kses( sprintf( esc_html( _n( '%s image in your Media Library is missing alt text', '%s images in your Media Library are missing alt text', $library['missing'], 'alttext-ai' ) ), '<span class="screen-reader-text">' . esc_html( number_format_i18n( $library['missing'] ) ) . '</span>' ), array( 'span' => array( 'class' => array() ) ) ); ?></h2>
      <?php if ( ! $no_credits ) : ?>
        <p class="<?php echo esc_attr( $text ); ?>"><?php esc_html_e( "Screen readers announce these as a file name or skip them, and search engines can't tell what they show.", 'alttext-ai' ); ?></p>
      <?php endif; ?>
      <div class="<?php echo $no_credits ? 'atai-mt-4' : 'atai-mt-5'; ?>">
        <div class="<?php echo esc_attr( $bar_labels ); ?>"><span><?php esc_html_e( 'Coverage', 'alttext-ai' ); ?></span><span class="atai-text-gray-700"><?php echo esc_html( sprintf( __( '%s%% have alt text', 'alttext-ai' ), number_format_i18n( $coverage ) ) ); ?></span></div>
        <div class="<?php echo esc_attr( $track ); ?>" role="progressbar" aria-label="<?php esc_attr_e( 'Alt text coverage', 'alttext-ai' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $coverage ); ?>"><div class="atai-h-full atai-rounded-full atai-bg-primary-600" style="width:<?php echo esc_attr( $coverage ); ?>%"></div></div>
        <?php if ( ! $no_credits ) : ?>
          <p class="atai-mt-2 atai-mb-0 atai-flex atai-flex-wrap atai-gap-x-5 atai-text-[13px] atai-leading-5 atai-text-gray-700">
            <span class="atai-flex atai-items-center atai-gap-1.5"><span aria-hidden="true" class="atai-size-2.5 atai-rounded-sm atai-bg-primary-600"></span><?php echo esc_html( sprintf( __( '%s with alt text', 'alttext-ai' ), number_format_i18n( $library['total'] - $library['missing'] ) ) ); ?></span>
            <span class="atai-flex atai-items-center atai-gap-1.5"><span aria-hidden="true" class="atai-size-2.5 atai-rounded-sm atai-bg-gray-200 atai-ring-1 atai-ring-inset atai-ring-gray-400"></span><?php echo esc_html( sprintf( __( '%s missing', 'alttext-ai' ), number_format_i18n( $library['missing'] ) ) ); ?></span>
            <span><?php echo esc_html( sprintf( __( '%s images total', 'alttext-ai' ), number_format_i18n( $library['total'] ) ) ); ?></span>
          </p>
        <?php endif; ?>
      </div>

      <?php if ( ! $no_credits && ! $picks ) : ?>
        <p class="atai-mt-5 atai-mb-0 atai-text-sm atai-text-gray-700"><?php esc_html_e( "The images missing alt text are AVIF or SVG files, so there's nothing to sample. Bulk Generate can still describe them.", 'alttext-ai' ); ?></p>
      <?php endif; ?>
    <?php endif; ?>

    <div class="atai-mt-6" data-atai-site-checks></div>

    <?php if ( $no_credits ) : ?>
      <div class="atai-mt-5 atai-rounded-xl atai-border atai-border-solid atai-border-primary-200 atai-bg-primary-50 atai-px-5 atai-py-4">
        <h3 class="atai-m-0 atai-text-[15px] atai-font-semibold atai-leading-[22px] atai-text-gray-900"><?php esc_html_e( 'Your account has no credits right now', 'alttext-ai' ); ?></h3>
        <p class="atai-mt-1 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700"><?php esc_html_e( "This account has used its credits, so we'll skip the samples. Everything else can be set up now, and it starts working as soon as you add credits.", 'alttext-ai' ); ?></p>
        <div class="atai-mt-3.5 atai-flex atai-flex-wrap atai-gap-2">
          <?php if ( empty( $view['whitelabel'] ) ) : ?>
            <a class="<?php echo esc_attr( $primary ); ?>" href="<?php echo esc_url( ATAI_Checkout::links()['credits'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Add credits', 'alttext-ai' ); ?></a>
          <?php endif; ?>
          <button type="submit" name="atai_do" value="library" class="<?php echo esc_attr( $secondary ); ?>"><?php esc_html_e( 'Continue without samples', 'alttext-ai' ); ?><?php ATAI_Settings::the_icon( 'arrow-right' ); ?></button>
        </div>
      </div>
    <?php else : ?>
      <div class="atai-mt-6 atai-flex atai-flex-wrap atai-items-center atai-gap-2">
        <button type="submit" name="atai_do" value="library" class="<?php echo esc_attr( $primary ); ?>">
          <?php echo esc_html( $picks ? sprintf( _n( 'Next: try it on %s image', 'Next: try it on %s images', count( $picks ), 'alttext-ai' ), number_format_i18n( count( $picks ) ) ) : __( 'Next: turn it on', 'alttext-ai' ) ); ?>
          <?php ATAI_Settings::the_icon( 'arrow-right' ); ?>
        </button>
      </div>
    <?php endif; ?>

  <?php elseif ( 3 === $current && is_array( $samples ) ) : ?>
    <div class="atai-flex atai-flex-wrap atai-items-start atai-justify-between atai-gap-4">
      <div>
        <h2 id="atai-setup-heading" <?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( sprintf( _n( '%s sample written', '%s samples written', count( $samples ), 'alttext-ai' ), number_format_i18n( count( $samples ) ) ) ); ?></h2>
        <p class="<?php echo esc_attr( $text ); ?>"><?php esc_html_e( "Edit anything that's off. Your changes are saved to the image when you continue.", 'alttext-ai' ); ?></p>
      </div>
      <?php if ( null !== $credits ) : ?>
        <span class="<?php echo esc_attr( $badge ); ?> atai-border-gray-900/10 atai-bg-gray-50/80 atai-text-gray-600"><?php ATAI_Settings::the_icon( 'bolt', 'atai-size-3.5 atai-shrink-0' ); ?><?php echo esc_html( sprintf( _n( '%s credit left', '%s credits left', $credits, 'alttext-ai' ), number_format_i18n( $credits ) ) ); ?></span>
      <?php endif; ?>
    </div>
    <ul role="list" class="atai-mt-5 atai-mb-0 atai-flex atai-list-none atai-flex-col atai-divide-x-0 atai-divide-y atai-divide-solid atai-divide-gray-200 atai-rounded-xl atai-border atai-border-solid atai-border-gray-200 atai-p-0">
      <?php foreach ( $samples as $id ) : ?>
        <li class="atai-m-0 atai-grid atai-grid-cols-[88px_minmax(0,1fr)] atai-gap-4 atai-px-4 atai-py-3.5">
          <?php echo wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => '', 'class' => 'atai-size-[88px] atai-rounded-[10px] atai-bg-gray-100 atai-object-cover' ) ); ?>
          <div class="atai-min-w-0">
            <label for="atai-sample-<?php echo esc_attr( $id ); ?>" class="atai-flex atai-items-center atai-gap-2 atai-text-[13px] atai-font-medium atai-leading-5 atai-text-gray-700">
              <span class="atai-break-all"><?php echo esc_html( sprintf( __( 'Alt text for %s', 'alttext-ai' ), $filename( $id ) ) ); ?></span>
              <span id="atai-sample-edited-<?php echo esc_attr( $id ); ?>" class="atai-rounded-full atai-border atai-border-solid atai-border-primary-900/10 atai-bg-primary-50/80 atai-px-2 atai-text-xs atai-font-medium atai-text-primary-600" hidden><?php esc_html_e( 'Edited', 'alttext-ai' ); ?></span>
            </label>
            <textarea id="atai-sample-<?php echo esc_attr( $id ); ?>" name="atai_alt[<?php echo esc_attr( $id ); ?>]" rows="2" class="atai-input atai-mt-1 atai-min-h-14 atai-w-full atai-resize-none atai-leading-6" data-atai-sample="atai-sample-edited-<?php echo esc_attr( $id ); ?>"><?php echo esc_textarea( get_post_meta( $id, '_wp_attachment_image_alt', true ) ); ?></textarea>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="atai-mt-6 atai-flex atai-flex-wrap atai-gap-2">
      <button type="submit" name="atai_do" value="review" class="<?php echo esc_attr( $primary ); ?>"><?php esc_html_e( 'Save and continue', 'alttext-ai' ); ?><?php ATAI_Settings::the_icon( 'arrow-right' ); ?></button>
      <button type="submit" name="atai_do" value="skip_review" class="<?php echo esc_attr( $quiet ); ?>"><?php esc_html_e( 'Skip for now', 'alttext-ai' ); ?></button>
    </div>

  <?php elseif ( 3 === $current ) : ?>
    <h2 id="atai-setup-heading" <?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'See it on your own images', 'alttext-ai' ); ?></h2>
    <p class="<?php echo esc_attr( $text ); ?>">
      <?php
        echo esc_html(
          count( $picks ) < ATAI_Selection_Plan::SAMPLES && count( $picks ) === $library['missing']
            ? sprintf( _n( "Only %s image in your library is missing alt text, so we'll try it.", "Only %s images in your library are missing alt text, so we'll try those.", count( $picks ), 'alttext-ai' ), number_format_i18n( count( $picks ) ) )
            : sprintf( _n( 'We picked %s image from your library that is missing alt text. Judge the result before you commit to the rest.', 'We picked %s images from your library that are missing alt text. Judge the results before you commit to the rest.', count( $picks ), 'alttext-ai' ), number_format_i18n( count( $picks ) ) )
        );
      ?>
    </p>
    <?php if ( isset( $_GET['atai_samples_failed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only ?>
      <p class="atai-mb-0 atai-mt-3 atai-text-sm atai-font-medium atai-text-rose-700" role="alert"><?php esc_html_e( "We couldn't write the samples. Nothing was saved, so you can try again.", 'alttext-ai' ); ?></p>
    <?php endif; ?>
    <ul role="list" class="atai-mt-5 atai-mb-0 atai-grid atai-list-none atai-grid-cols-5 atai-gap-3 atai-p-0">
      <?php foreach ( $picks as $id ) : ?>
        <li class="atai-m-0 atai-flex atai-min-w-0 atai-flex-col atai-gap-1.5">
          <?php echo wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => $filename( $id ), 'class' => 'atai-aspect-square atai-h-auto atai-w-full atai-rounded-[10px] atai-bg-gray-100 atai-object-cover' ) ); ?>
          <span class="atai-text-xs atai-leading-4 atai-text-gray-700 atai-[overflow-wrap:anywhere]"><?php echo esc_html( $filename( $id ) ); ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php $count = count( $picks ); ?>
    <div class="atai-mt-6 atai-flex atai-flex-wrap atai-items-center atai-gap-2">
      <?php if ( $picks ) : ?>
        <button type="submit" name="atai_do" value="samples" class="<?php echo esc_attr( $primary ); ?>" <?php echo null === $credits ? '' : 'aria-describedby="atai-sample-cost"'; ?>><?php echo esc_html( sprintf( _n( 'Generate %s sample', 'Generate %s samples', $count, 'alttext-ai' ), number_format_i18n( $count ) ) ); ?></button>
      <?php endif; ?>
      <button type="submit" name="atai_do" value="skip_samples" class="<?php echo esc_attr( $quiet ); ?>"><?php esc_html_e( 'Skip for now', 'alttext-ai' ); ?></button>
    </div>
    <?php if ( $picks && null !== $credits ) : ?>
      <p id="atai-sample-cost" class="atai-mb-0 atai-mt-2 atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php echo esc_html( sprintf( $is_trial ? _n( 'Uses %1$s of your %2$s free credit.', 'Uses %1$s of your %2$s free credits.', $credits, 'alttext-ai' ) : _n( 'Uses %1$s of your %2$s credit.', 'Uses %1$s of your %2$s credits.', $credits, 'alttext-ai' ), number_format_i18n( $count ), number_format_i18n( $credits ) ) ); ?></p>
    <?php endif; ?>

  <?php else : ?>
    <h2 id="atai-setup-heading" <?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Turn it on', 'alttext-ai' ); ?></h2>
    <div class="atai-mt-4 atai-divide-x-0 atai-divide-y atai-divide-solid atai-divide-gray-200 atai-rounded-xl atai-border atai-border-solid atai-border-gray-200">
      <?php
        $rows = array(
          'atai_enabled' => array( __( 'Auto-generate alt text for new uploads', 'alttext-ai' ), __( 'Each image you upload gets alt text a few seconds later. It uses 1 credit per image (2 for AVIF and SVG).', 'alttext-ai' ), '' ),
        );
        if ( $seo_names ) {
          /* translators: %s: SEO plugin name, e.g. Yoast SEO */
          $rows['atai_keywords'] = array( __( 'Use focus keyphrases from my SEO plugin', 'alttext-ai' ), __( 'Adds your keyphrase where it fits naturally. Turn off if your alt text reads keyword-stuffed.', 'alttext-ai' ), sprintf( __( '%s detected', 'alttext-ai' ), array_key_first( $seo_names ) ) );
        }
      ?>
      <?php foreach ( $rows as $name => $row ) : ?>
        <div class="atai-grid atai-grid-cols-[minmax(0,1fr)_auto] atai-items-start atai-gap-6 atai-px-5 atai-py-[18px]">
          <div class="atai-min-w-0">
            <div class="atai-flex atai-flex-wrap atai-items-center atai-gap-2.5">
              <span id="<?php echo esc_attr( $name ); ?>-label" class="atai-text-[15px] atai-font-semibold atai-leading-[22px] atai-text-gray-900"><?php echo esc_html( $row[0] ); ?></span>
              <?php if ( $row[2] ) : ?><span class="<?php echo esc_attr( $badge ); ?> atai-border-emerald-900/10 atai-bg-emerald-50/80 atai-text-emerald-600"><?php ATAI_Settings::the_icon( 'check-circle', 'atai-size-3.5 atai-shrink-0' ); ?><?php echo esc_html( $row[2] ); ?></span><?php endif; ?>
            </div>
            <p id="<?php echo esc_attr( $name ); ?>-description" class="atai-mb-0 atai-mt-1 atai-text-sm atai-leading-[22px] atai-text-gray-600"><?php echo esc_html( $row[1] ); ?></p>
          </div>
          <?php
            $switch = array( 'name' => $name, 'checked' => 'no' !== get_option( $name, 'yes' ), 'labelledby' => $name . '-label', 'describedby' => $name . '-description' );
            require __DIR__ . '/switch.php';
          ?>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="atai-m-0 atai-mt-2 atai-text-sm atai-font-medium atai-text-rose-700" data-atai-pref-status hidden role="alert">
      <?php esc_html_e( "Couldn't save this choice.", 'alttext-ai' ); ?>
      <button type="button" class="atai-button white atai-ml-2 atai-px-2 atai-py-0.5 atai-text-xs" data-atai-pref-retry><?php esc_html_e( 'Try again', 'alttext-ai' ); ?></button>
    </p>

    <?php ob_start(); ?>
      <button type="submit" name="atai_do" value="finish" class="<?php echo esc_attr( $primary ); ?>"><?php esc_html_e( 'Finish and go to Bulk Generate', 'alttext-ai' ); ?><?php ATAI_Settings::the_icon( 'arrow-right' ); ?></button>
      <button type="submit" name="atai_do" value="skip_finish" class="<?php echo esc_attr( $quiet ); ?>"><?php esc_html_e( 'Skip for now', 'alttext-ai' ); ?></button>
    <?php $finish = ob_get_clean(); ?>

    <?php if ( $library['missing'] > 0 ) : ?>
      <div class="atai-mt-6 atai-rounded-xl atai-border atai-border-solid atai-border-gray-200 atai-bg-gray-50 atai-p-5">
        <h3 class="atai-m-0 atai-text-[15px] atai-font-semibold atai-leading-[22px] atai-text-gray-900"><?php esc_html_e( 'Next: your existing images', 'alttext-ai' ); ?></h3>
        <p class="atai-mt-1 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700">
          <?php
            echo esc_html( sprintf( _n( '%s image still needs alt text.', '%s images still need alt text.', $library['missing'], 'alttext-ai' ), number_format_i18n( $library['missing'] ) ) );
            if ( null !== $credits ) {
              echo ' ' . esc_html( sprintf( _n( 'You have %s credit.', 'You have %s credits.', $credits, 'alttext-ai' ), number_format_i18n( $credits ) ) );
            }
            echo ' ' . esc_html__( "On the next page you'll see exactly what a full run needs before anything starts.", 'alttext-ai' );
          ?>
        </p>
        <div class="atai-mt-4 atai-flex atai-flex-wrap atai-gap-2"><?php echo $finish; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?></div>
      </div>
    <?php else : ?>
      <div class="atai-mt-6 atai-flex atai-flex-wrap atai-gap-2"><?php echo $finish; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above ?></div>
    <?php endif; ?>
  <?php endif; ?>
</form>
