<?php
/**
 * This file is used to markup the CSV import page of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.1.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php  if ( ! defined( 'WPINC' ) ) die; ?>

<?php
  $message = '';

  if ( isset( $_POST['submit'] ) && isset( $_FILES['csv'] ) ) {
    $attachment = new ATAI_Attachment();
    $response = $attachment->process_csv();

    if ($response['status'] === 'success') {
      // Generate a success message
      $message = '<div class="atai-mt-2 atai-ml-0 atai-p-4  notice notice-success is-dismissible">';
      $message .= '<p>' . esc_html($response['message']) . '</p>';
      $message .= '</div>';
    } elseif ($response['status'] === 'error') {
      // Generate an error message
      $message = '<div class="atai-mt-2 atai-ml-0 atai-p-4  notice notice-error is-dismissible">';
      $message .= '<p>' . esc_html($response['message']) . '</p>';
      $message .= '</div>';
    }
  }
?>

<div class="atai-mr-5 atai-mt-4 atai-max-w-2xl">
  <div class="atai-page atai-mb-4">
    <h2 class="atai-text-2xl atai-font-bold"><?php esc_html_e( 'Sync Alt Text Library', 'alttext-ai' ); ?></h2>

    <p class="atai-mt-2">
      Synchronize any changes or edits from your online AltText.ai image library to WordPress.
      Any matching images in WordPress will be updated with the corresponding alt text
      from your library.
    </p>
    <hr class="wp-header-end">

    <?php echo wp_kses( $message, array( 'div' => array( 'class' => array() ), 'p' => array() ) ); ?>

    <div class="atai-mt-6">
      <p class="atai-block atai-mb-2 atai-text-base atai-font-medium atai-text-gray-900">Step 1: Export your online library</p>
      <ul class="atai-ml-4 atai-list-inside atai-list-disc">
        <li>Go to your <a href="https://alttext.ai/images" target="_blank" class="atai-font-medium atai-text-primary-600 hover:atai-text-primary-500">AltText.ai Image Library</a></li>
        <li>Click the Export button.</li>
        <li>Start the export, then download the CSV file when it's done.</li>
      </ul>
    </div>

    <div class="atai-mt-8">
      <p class="atai-block atai-mb-2 atai-text-base atai-font-medium atai-text-gray-900">Step 2: Upload your CSV</p>
      <form method="post" enctype="multipart/form-data" id="alttextai-csv-import" class="atai-group" data-file-loaded="false">
        <?php wp_nonce_field( 'atai_csv_import', 'atai_csv_import_nonce' ); ?>
        <div class=" atai-relative atai-flex atai-flex-col atai-items-center atai-gap-2  atai-w-full atai-px-6 atai-py-10 sm:atai-flex atai-mt-2 atai-text-center atai-rounded-lg atai-border-gray-500 hover:atai-bg-gray-200 atai-group atai-transition-colors atai-duration-200 atai-ease-in-out atai-border atai-border-dashed atai-box-border">
            <label class="atai-absolute -atai-inset-px atai-size-[calc(100%+2px)] atai-cursor-pointer group-hover:atai-border-gray-500 atai-border atai-border-transparent atai-rounded-lg atai-font-semibold atai-transition-colors atai-duration-200 atai-ease-in-out">
              <input
                id="file_input"
                type="file"
                name="csv"
                accept=".csv"
                required
                class="atai-sr-only"
              >
            </label>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="atai-size-6">
              <path fill-rule="evenodd" d="M1.5 5.625c0-1.036.84-1.875 1.875-1.875h17.25c1.035 0 1.875.84 1.875 1.875v12.75c0 1.035-.84 1.875-1.875 1.875H3.375A1.875 1.875 0 0 1 1.5 18.375V5.625ZM21 9.375A.375.375 0 0 0 20.625 9h-7.5a.375.375 0 0 0-.375.375v1.5c0 .207.168.375.375.375h7.5a.375.375 0 0 0 .375-.375v-1.5Zm0 3.75a.375.375 0 0 0-.375-.375h-7.5a.375.375 0 0 0-.375.375v1.5c0 .207.168.375.375.375h7.5a.375.375 0 0 0 .375-.375v-1.5Zm0 3.75a.375.375 0 0 0-.375-.375h-7.5a.375.375 0 0 0-.375.375v1.5c0 .207.168.375.375.375h7.5a.375.375 0 0 0 .375-.375v-1.5ZM10.875 18.75a.375.375 0 0 0 .375-.375v-1.5a.375.375 0 0 0-.375-.375h-7.5a.375.375 0 0 0-.375.375v1.5c0 .207.168.375.375.375h7.5ZM3.375 15h7.5a.375.375 0 0 0 .375-.375v-1.5a.375.375 0 0 0-.375-.375h-7.5a.375.375 0 0 0-.375.375v1.5c0 .207.168.375.375.375Zm0-3.75h7.5a.375.375 0 0 0 .375-.375v-1.5A.375.375 0 0 0 10.875 9h-7.5A.375.375 0 0 0 3 9.375v1.5c0 .207.168.375.375.375Z" clip-rule="evenodd" />
            </svg>
            <p class="atai-text-center atai-mx-auto atai-hidden atai-items-center atai-gap-1.5 group-data-[file-loaded=false]:atai-inline-flex"><span class="atai-text-primary-600 atai-font-medium atai-rounded atai-border atai-border-gray-200 atai-bg-gray-50  atai-px-1.5 atai-py-0.5 ">Choose File</span> or drag and drop.</p>
            <p class="atai-text-center atai-mx-auto atai-hidden atai-items-center atai-gap-1.5 group-data-[file-loaded=true]:atai-inline-flex">File added, import to continue.</p>
        </div>

        <div id="atai-csv-language-selector" class="atai-mt-6 atai-hidden">
          <label for="atai-csv-language" class="atai-block atai-mb-2 atai-text-base atai-font-medium atai-text-gray-900">
            <?php esc_html_e( 'Step 3: Select Language', 'alttext-ai' ); ?>
          </label>
          <p class="atai-text-sm atai-text-gray-600 atai-mb-3">
            <?php esc_html_e( 'Your CSV contains alt text in multiple languages. Choose which language to import:', 'alttext-ai' ); ?>
          </p>

          <select id="atai-csv-language" name="csv_language" class="atai-w-full atai-max-w-xs atai-px-3 atai-py-2 atai-border atai-border-gray-300 atai-rounded-md atai-shadow-sm focus:atai-outline-none focus:atai-ring-primary-500 focus:atai-border-primary-500">
            <option value="">
              <?php esc_html_e( 'Default (alt_text column)', 'alttext-ai' ); ?>
            </option>
            <!-- Language options populated via JavaScript -->
          </select>

          <p class="atai-mt-2 atai-text-xs atai-text-gray-500">
            <?php esc_html_e( 'Selecting "Default" uses the main alt_text column. This is backward compatible with older exports.', 'alttext-ai' ); ?>
          </p>
        </div>

        <div class="atai-mt-4">
          <input type="submit" name="submit" value="Import" class="atai-button blue atai-mt-4 atai-cursor-pointer atai-appearance-none atai-no-underline atai-shadow-sm">
        </div>
      </form>
    </div>
</div>
