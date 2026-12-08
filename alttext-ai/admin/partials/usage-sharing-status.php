<?php if ( ! defined( 'WPINC' ) ) die; ?>
<p class="atai-m-0 atai-mt-2 atai-text-sm atai-text-rose-700" data-atai-usage-status role="status" aria-live="polite" <?php echo ATAI_Lifecycle::usage_retry_needed() ? '' : 'hidden'; ?>>
  <span data-atai-usage-message><?php esc_html_e( 'Sharing needs your confirmation. Retry sharing to continue.', 'alttext-ai' ); ?></span>
  <button type="button" class="atai-button white atai-ml-2 atai-px-2 atai-py-0.5 atai-text-xs" data-atai-usage-retry><?php esc_html_e( 'Retry sharing', 'alttext-ai' ); ?></button>
</p>
