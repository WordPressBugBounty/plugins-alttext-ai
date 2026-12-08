<?php
/**
 * Dashboard widget body: live coverage, the daily trend once it exists, and what is left to fix.
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */

if ( ! defined( 'WPINC' ) ) {
  die;
}
?>
<div class="atai-pt-1 atai-text-gray-900">
  <div class="atai-flex atai-items-end atai-justify-between atai-gap-3">
    <div class="atai-min-w-0">
      <div class="atai-text-4xl atai-font-bold atai-tracking-tight"><?php echo esc_html( number_format_i18n( $summary['percent'] ) . '%' ); ?></div>
      <div class="atai-text-[13px] atai-leading-5 atai-text-gray-700">
        <?php
        /* translators: %s: number of images in the media library */
        echo esc_html( sprintf( _n( 'of %s image has alt text', 'of %s images have alt text', $summary['total'], 'alttext-ai' ), number_format_i18n( $summary['total'] ) ) );
        ?>
      </div>
    </div>
    <?php if ( $summary['trend'] ) : ?>
      <?php echo ATAI_Coverage::sparkline( $summary['trend'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <?php else : ?>
      <div class="atai-flex atai-h-14 atai-w-40 atai-shrink-0 atai-items-end atai-justify-end atai-border-0 atai-border-b atai-border-dashed atai-border-gray-400 atai-pb-1 atai-text-right atai-text-xs atai-text-gray-600"><?php esc_html_e( 'Trend starts after 7 days', 'alttext-ai' ); ?></div>
    <?php endif; ?>
  </div>
  <div class="atai-mt-0.5 atai-flex atai-flex-wrap atai-justify-between atai-gap-x-3 atai-text-xs atai-text-gray-600">
    <?php if ( $summary['trend'] ) : ?>
      <span><?php echo esc_html( $summary['trend']['label'] ); ?></span>
      <span><?php echo esc_html( $summary['trend']['was'] ); ?></span>
    <?php else : ?>
      <span><?php echo esc_html( $summary['tracking'] ); ?></span>
    <?php endif; ?>
  </div>
  <p class="atai-mb-0 atai-mt-3.5 atai-text-sm">
    <?php
    /* translators: %s: number of images AltText.ai has described */
    echo esc_html( sprintf( _n( '%s image described since you installed AltText.ai', '%s images described since you installed AltText.ai', $summary['described'], 'alttext-ai' ), number_format_i18n( $summary['described'] ) ) );
    ?>
  </p>
  <div class="atai-mt-3 atai-flex atai-flex-wrap atai-items-center atai-justify-between atai-gap-3 atai-border-0 atai-border-t atai-border-solid atai-border-gray-100 atai-pt-3 atai-text-sm">
    <?php if ( $summary['missing'] > 0 ) : ?>
      <span class="atai-flex atai-items-center atai-gap-2">
        <svg class="atai-h-4 atai-w-4 atai-shrink-0 atai-text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25v9.5A2.25 2.25 0 0 1 16.75 17H3.25A2.25 2.25 0 0 1 1 14.75v-9.5Zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-2.69l-2.22-2.219a.75.75 0 0 0-1.06 0l-1.91 1.909.47.47a.75.75 0 1 1-1.06 1.06L6.53 8.091a.75.75 0 0 0-1.06 0l-2.97 2.97ZM12 7a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z" clip-rule="evenodd" /></svg>
        <?php
        /* translators: %s: number of images without alt text */
        echo esc_html( sprintf( _n( '%s image still missing alt text', '%s images still missing alt text', $summary['missing'], 'alttext-ai' ), number_format_i18n( $summary['missing'] ) ) );
        ?>
      </span>
      <a href="<?php echo esc_url( ATAI_Coverage::fix_url() ); ?>" class="atai-flex atai-items-center atai-gap-1 atai-font-semibold">
        <?php esc_html_e( 'Fix now', 'alttext-ai' ); ?>
        <svg class="atai-h-3.5 atai-w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>
      </a>
    <?php else : ?>
      <span><?php esc_html_e( 'Every image has alt text.', 'alttext-ai' ); ?></span>
    <?php endif; ?>
  </div>
</div>
