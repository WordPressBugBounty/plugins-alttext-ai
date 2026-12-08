<?php

/**
 * This file is used to markup the history page of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.4.1
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php if (!defined('WPINC')) die; ?>

<?php
  // Fetch all images that the plugin has updated
  global $wpdb;
  $atai_asset_table = $wpdb->prefix . ATAI_DB_ASSET_TABLE;
  $paged = intval( $_GET['paged'] ?? 1 );
  $offset = ($paged - 1) * ATAI_HISTORY_ITEMS_PER_PAGE;
  $pagination_start = floor(($paged - 1)  / ATAI_HISTORY_PAGE_SELECTORS) * ATAI_HISTORY_PAGE_SELECTORS + 1;
  $pagination_end =  $pagination_start + ATAI_HISTORY_PAGE_SELECTORS - 1;

  // Get the total number of assets
  $total_assets = $wpdb->get_var("SELECT COUNT(DISTINCT wp_post_id) FROM {$atai_asset_table}"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
  $total_pages = ceil($total_assets / ATAI_HISTORY_ITEMS_PER_PAGE);
  $pagination_end = min($pagination_end, $total_pages);

  // Get the assets for the current page
  // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
  $atai_assets = $wpdb->get_results( $wpdb->prepare( <<<SQL
    SELECT wp_post_id, MAX(updated_at) as updated_at
    FROM {$atai_asset_table}
    GROUP BY 1
    ORDER BY updated_at DESC
    LIMIT %d OFFSET %d
SQL
    , ATAI_HISTORY_ITEMS_PER_PAGE, $offset)
  );
  // phpcs:enable
  $summary = ATAI_Coverage::summary();
?>

<div class="wrap atai-mr-5">
  <div class="atai-page atai-flex atai-max-w-[1152px] atai-flex-col atai-gap-5 max-[782px]:atai-gap-4">
  <div>
    <h1 class="!atai-m-0 !atai-px-0 !atai-pb-0 !atai-pt-3.5 !atai-text-2xl !atai-font-semibold atai-text-gray-900 max-[782px]:!atai-pt-1 max-[782px]:!atai-text-[22px] max-[782px]:!atai-leading-[30px]"><?php esc_html_e( 'Alt text processing history', 'alttext-ai' ); ?></h1>
  </div>
  <hr class="wp-header-end">

  <dl class="atai-m-0 atai-grid atai-grid-cols-1 atai-gap-4 md:atai-grid-cols-[1.4fr_1fr_1fr]">
    <div class="atai-card atai-mb-0 atai-flex atai-items-end atai-justify-between atai-gap-4 atai-p-5">
      <div class="atai-min-w-0">
        <dt class="atai-text-sm atai-font-medium atai-text-gray-600"><?php esc_html_e( 'Coverage', 'alttext-ai' ); ?></dt>
        <dd class="atai-m-0 atai-mt-2 atai-text-3xl atai-font-semibold atai-text-gray-900"><?php echo esc_html( number_format_i18n( $summary['percent'] ) . '%' ); ?></dd>
        <dd class="atai-m-0 atai-mt-1 atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php echo esc_html( $summary['trend'] ? $summary['trend']['was'] : $summary['tracking'] ); ?></dd>
      </div>
      <?php if ( $summary['trend'] ) : ?>
        <?php echo str_replace( 'atai-h-14 atai-w-40', 'atai-h-[60px] atai-w-[180px]', ATAI_Coverage::sparkline( $summary['trend'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      <?php else : ?>
        <div class="atai-flex atai-h-14 atai-w-40 atai-shrink-0 atai-items-end atai-justify-end atai-border-0 atai-border-b atai-border-dashed atai-border-gray-400 atai-pb-1 atai-text-right atai-text-xs atai-text-gray-600"><?php esc_html_e( 'Trend starts after 7 days', 'alttext-ai' ); ?></div>
      <?php endif; ?>
    </div>
    <div class="atai-card atai-mb-0 atai-p-5">
      <dt class="atai-text-sm atai-font-medium atai-text-gray-600"><?php esc_html_e( 'Described since install', 'alttext-ai' ); ?></dt>
      <dd class="atai-m-0 atai-mt-2 atai-text-3xl atai-font-semibold atai-text-gray-900"><?php echo esc_html( number_format_i18n( $summary['described'] ) ); ?></dd>
      <dd class="atai-m-0 atai-mt-1 atai-text-[13px] atai-leading-5 atai-text-gray-600"><?php echo esc_html( _n( 'image described since you installed AltText.ai', 'images described since you installed AltText.ai', $summary['described'], 'alttext-ai' ) ); ?></dd>
    </div>
    <div class="atai-card atai-mb-0 atai-p-5">
      <dt class="atai-text-sm atai-font-medium atai-text-gray-600"><?php esc_html_e( 'Still missing alt text', 'alttext-ai' ); ?></dt>
      <dd class="atai-m-0 atai-mt-2 atai-text-3xl atai-font-semibold atai-text-gray-900"><?php echo esc_html( number_format_i18n( $summary['missing'] ) ); ?></dd>
      <dd class="atai-m-0 atai-mt-1 atai-text-[13px] atai-leading-5">
        <?php if ( $summary['missing'] > 0 ) : ?>
          <a href="<?php echo esc_url( ATAI_Coverage::fix_url() ); ?>" class="atai-font-semibold"><?php esc_html_e( 'Fix now', 'alttext-ai' ); ?></a>
        <?php else : ?>
          <span class="atai-text-gray-600"><?php esc_html_e( 'Every image has alt text.', 'alttext-ai' ); ?></span>
        <?php endif; ?>
      </dd>
    </div>
  </dl>

  <?php if ( $total_assets == 0 ) : ?>
    <div class="atai-mt-7 atai-text-center">
      <svg class="atai-mx-auto atai-h-12 atai-w-12 atai-text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
      </svg>
      <h3 class="atai-mt-2 atai-text-lg atai-font-semibold atai-text-gray-900"><?php esc_html_e( 'No media files have been processed yet.', 'alttext-ai' ); ?></h3>
      <p class="atai-mt-1 atai-text-sm atai-text-gray-500"><?php echo wp_kses( sprintf( __( 'You can use our <a href="%s">bulk generate tool</a> to get started on your existing images.', 'alttext-ai' ), esc_url( admin_url( 'admin.php?page=atai-bulk-generate' ) ) ), array( 'a' => array( 'href' => array() ) ) ); ?></p>
    </div>
  <?php else : ?>
    <div class="atai-card atai-mb-0 atai-overflow-x-auto atai-p-0">
      <table class="atai-w-full atai-border-collapse atai-text-left atai-text-sm atai-text-gray-600 rtl:atai-text-right">
        <thead class="atai-bg-gray-50 atai-text-xs atai-uppercase atai-text-gray-700">
        <tr>
          <th scope="col" class="atai-hidden atai-whitespace-nowrap atai-px-4 atai-py-3 atai-font-semibold md:atai-table-cell"><?php esc_html_e( 'Media ID', 'alttext-ai' ); ?></th>
          <th scope="col" class="atai-px-6 atai-py-3 atai-font-semibold"><?php esc_html_e( 'Image', 'alttext-ai' ); ?></th>
          <th scope="col" class="atai-w-full atai-px-3 atai-py-3 atai-font-semibold md:atai-px-6"><?php esc_html_e( 'Alt Text', 'alttext-ai' ); ?></th>
          <th scope="col" class="atai-hidden atai-px-6 atai-py-3 atai-font-semibold md:atai-table-cell"><?php esc_html_e( 'Processed On', 'alttext-ai' ); ?></th>
        </tr>
        </thead>
        <tbody>
          <?php
            foreach( $atai_assets as $atai_asset ) :
              $attachment_id = $atai_asset->wp_post_id;
              $attachment_url = wp_get_attachment_url( $attachment_id );
              $alt_text = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
              $updated_at = $atai_asset->updated_at;
          ?>
            <tr class="atai-border-0 atai-border-t atai-border-solid atai-border-gray-200 atai-bg-white">
              <td class="atai-hidden atai-px-4 atai-py-3 atai-font-semibold md:atai-table-cell">
                <a class="atai-no-underline" href="<?php echo esc_url(get_edit_post_link( $attachment_id )); ?>"><?php echo esc_html($attachment_id); ?></a>
              </td>
              <td class="atai-px-6 atai-py-4">
                <a href="<?php echo esc_url(get_edit_post_link( $attachment_id )); ?>">
                  <img src="<?php echo esc_url($attachment_url); ?>" alt="<?php echo esc_attr($alt_text); ?>" class="atai-block atai-aspect-[4/3] atai-w-16 atai-rounded atai-object-cover md:atai-w-24">
                </a>
              </td>
              <td class="atai-px-3 atai-py-4 md:atai-px-6">
                <div class="atai-group/row atai-flex atai-flex-col atai-gap-2 sm:atai-flex-row sm:atai-items-center sm:atai-gap-3 sm:has-[[aria-invalid=true]]:atai-items-start">
                  <div class="atai-min-w-0 atai-flex-1">
                    <label for="edit-history-input-<?php echo esc_attr( $attachment_id ); ?>" class="atai-sr-only">
                      <?php
                      /* translators: %s: media library ID */
                      echo esc_html( sprintf( __( 'Alt text for image %s', 'alttext-ai' ), $attachment_id ) );
                      ?>
                    </label>
                    <textarea id="edit-history-input-<?php echo esc_attr( $attachment_id ); ?>" rows="3" maxlength="1024" aria-describedby="edit-history-error-<?php echo esc_attr( $attachment_id ); ?>" class="atai-input atai-min-h-[72px] atai-resize-none aria-[invalid=true]:atai-border-rose-500"><?php echo esc_html($alt_text); ?></textarea>
                    <p id="edit-history-error-<?php echo esc_attr( $attachment_id ); ?>" role="alert" class="atai-m-0 atai-mt-1.5 atai-flex atai-items-start atai-gap-1.5 atai-text-[13px] atai-leading-5 atai-text-rose-700 empty:atai-hidden"></p>
                    <p class="atai-hint atai-m-0 atai-mt-1 md:atai-hidden"><?php echo esc_html( $updated_at ); ?></p>
                  </div>
                  <div class="atai-flex atai-flex-col atai-items-start atai-gap-1 sm:group-has-[[aria-invalid=true]]/row:atai-mt-5">
                    <button type="button" class="atai-button light-blue atai-min-h-8 !atai-px-3 !atai-py-1.5 !atai-font-medium atai-w-full sm:atai-w-auto" data-attachment-id="<?php echo esc_attr( $attachment_id ); ?>" data-edit-history-trigger><?php esc_html_e( 'Update', 'alttext-ai' ); ?></button>
                    <span id="edit-history-success-<?php echo esc_attr( $attachment_id ); ?>" role="status" class="atai-flex atai-items-center atai-gap-1 atai-text-sm atai-font-semibold atai-text-emerald-700"></span>
                  </div>
                </div>
              </td>
              <td class="atai-hidden atai-whitespace-nowrap atai-px-6 atai-py-4 md:atai-table-cell"><?php echo esc_html($updated_at); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if ( $total_pages > 1 ) : ?>
    <?php
      $page_link = 'atai-flex atai-size-10 atai-items-center atai-justify-center atai-border atai-border-solid atai-text-sm atai-no-underline';
      $plain     = 'atai-border-gray-300 atai-bg-white atai-text-gray-600 hover:atai-bg-gray-100 hover:atai-text-gray-700';
      $pages     = array();
      if ( $paged > 1 ) {
        $pages[] = array( $paged - 1, '‹', __( 'Previous', 'alttext-ai' ) );
      }
      for ( $i = $pagination_start; $i <= $pagination_end; $i++ ) {
        $pages[] = array( $i, number_format_i18n( $i ), null );
      }
      if ( $paged < $total_pages ) {
        $pages[] = array( $paged + 1, '›', __( 'Next', 'alttext-ai' ) );
      }
      $last = count( $pages ) - 1;
    ?>
    <nav aria-label="<?php esc_attr_e( 'Page navigation', 'alttext-ai' ); ?>">
      <ul class="atai-m-0 atai-flex atai-list-none atai-p-0">
        <?php foreach ( $pages as $k => $page ) : ?>
          <?php $current = null === $page[2] && $page[0] == $paged; ?>
          <li class="atai-m-0">
            <a href="<?php echo esc_url( add_query_arg( 'paged', $page[0] ) ); ?>"<?php echo $current ? ' aria-current="page"' : ''; ?><?php echo $page[2] ? ' aria-label="' . esc_attr( $page[2] ) . '"' : ''; ?>
              class="<?php echo esc_attr( $page_link . ' ' . ( $current ? 'atai-relative atai-z-10 atai-border-primary-300 atai-bg-primary-50 atai-text-primary-700' : $plain ) . ( $k ? ' atai--ml-px' : ' atai-rounded-l-lg' ) . ( $k === $last ? ' atai-rounded-r-lg' : '' ) ); ?>"><?php echo esc_html( $page[1] ); ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  <?php endif; ?>
  </div>
</div>
