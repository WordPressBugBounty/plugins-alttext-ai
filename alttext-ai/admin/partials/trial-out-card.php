<?php
/**
 * Bulk Generate when the free trial's credits are spent: what's left, coverage, the recommended plan and uploads refused since.
 *
 * Rendered from bulk-generate.php with $view, $library, $with_alt, $recommend and $woo in scope.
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
  $samples  = get_option( 'atai_setup_samples' );
  $samples  = is_array( $samples ) ? count( $samples ) : 0;
  $coverage = ATAI_Coverage::percent( $with_alt, $library['total'] );
  $refused  = count( ATAI_Settings::refused_ids() );
?>

<section class="atai-rounded-2xl atai-border atai-border-solid atai-border-gray-900/15 atai-bg-white atai-p-7 max-[782px]:atai-p-5" aria-labelledby="atai-trial-out">
  <div class="atai-grid atai-items-start atai-gap-6 lg:atai-grid-cols-[minmax(0,1fr)_340px] lg:atai-gap-8">
    <div>
      <h2 id="atai-trial-out" class="atai-m-0 atai-text-[22px] atai-font-semibold atai-leading-[30px] atai-text-gray-900 atai-[text-wrap:pretty] max-[782px]:atai-text-lg max-[782px]:atai-leading-[26px]">
        <?php echo esc_html( sprintf( _n( "You've used your %1\$s free credits. Your library still has %2\$s image without alt text.", "You've used your %1\$s free credits. Your library still has %2\$s images without alt text.", $library['missing'], 'alttext-ai' ), number_format_i18n( $view['limit'] ), number_format_i18n( $library['missing'] ) ) ); ?>
      </h2>
      <?php if ( $samples && $view['used'] > $samples ) : ?>
        <p class="atai-mt-2 atai-mb-0 atai-text-sm atai-leading-[22px] atai-text-gray-700"><?php echo esc_html( sprintf( __( 'The %1$s you used covered %2$s samples and your first %3$s images.', 'alttext-ai' ), number_format_i18n( $view['used'] ), number_format_i18n( $samples ), number_format_i18n( $view['used'] - $samples ) ) ); ?></p>
      <?php endif; ?>
    </div>
    <div class="atai-rounded-xl atai-border atai-border-solid atai-border-gray-200 atai-bg-gray-50 atai-p-4">
      <div class="atai-mb-2 atai-flex atai-items-center atai-justify-between atai-text-sm atai-font-medium atai-leading-5 atai-text-gray-900"><span><?php esc_html_e( 'Coverage', 'alttext-ai' ); ?></span><span class="atai-text-gray-700"><?php echo esc_html( number_format_i18n( $coverage ) . '%' ); ?></span></div>
      <div class="atai-h-2 atai-overflow-hidden atai-rounded-full atai-bg-gray-200" role="progressbar" aria-label="<?php esc_attr_e( 'Alt text coverage', 'alttext-ai' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $coverage ); ?>"><div class="atai-h-full atai-rounded-full atai-bg-primary-600" style="width:<?php echo esc_attr( $coverage ); ?>%"></div></div>
      <p class="atai-mt-2 atai-mb-0 atai-text-[13px] atai-leading-5 atai-text-gray-700"><?php echo esc_html( sprintf( _n( '%1$s of %2$s image has alt text.', '%1$s of %2$s images have alt text.', $library['total'], 'alttext-ai' ), number_format_i18n( $with_alt ), number_format_i18n( $library['total'] ) ) ); ?></p>
    </div>
  </div>

  <?php if ( $recommend ) : ?>
    <?php require __DIR__ . '/plan-recommendation.php'; ?>
  <?php endif; ?>

  <?php if ( $refused ) : ?>
    <p class="atai-mt-5 atai-mb-0 atai-flex atai-flex-wrap atai-items-center atai-gap-2.5 atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-pt-4 atai-text-sm atai-leading-[22px] atai-text-gray-900">
      <span class="atai-flex atai-text-amber-600"><?php ATAI_Settings::the_icon( 'photo' ); ?></span>
      <span><strong class="atai-font-semibold"><?php echo esc_html( sprintf( _n( '%s image uploaded without alt text', '%s images uploaded without alt text', $refused, 'alttext-ai' ), number_format_i18n( $refused ) ) ); ?></strong> <?php esc_html_e( 'since you ran out.', 'alttext-ai' ); ?></span>
      <a class="atai-font-medium" href="<?php echo esc_url( admin_url( 'upload.php?mode=list&atai_filter=missing' ) ); ?>"><?php esc_html_e( 'Fix these once you have credits', 'alttext-ai' ); ?></a>
    </p>
  <?php endif; ?>
</section>
