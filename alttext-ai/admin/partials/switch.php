<?php
/**
 * On/off switch with its state word, for a yes/no preference that autosaves.
 *
 * Expects $switch: name, checked, labelledby, describedby.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php if ( ! defined( 'WPINC' ) ) die; ?>

<label class="atai-inline-flex atai-shrink-0 atai-cursor-pointer atai-items-center atai-gap-2 atai-text-[13px] atai-font-semibold atai-text-gray-900">
  <input type="checkbox" role="switch" name="<?php echo esc_attr( $switch['name'] ); ?>" value="yes" class="atai-peer atai-sr-only" data-atai-pref aria-labelledby="<?php echo esc_attr( $switch['labelledby'] ); ?>" aria-describedby="<?php echo esc_attr( $switch['describedby'] ); ?>" <?php checked( $switch['checked'] ); ?>>
  <span aria-hidden="true" class="atai-relative atai-h-6 atai-w-11 atai-rounded-full atai-bg-gray-500 atai-transition-colors after:atai-absolute after:atai-left-0.5 after:atai-top-0.5 after:atai-size-5 after:atai-rounded-full after:atai-bg-white after:atai-shadow-sm after:atai-transition-transform after:atai-content-[''] peer-checked:atai-bg-primary-600 peer-checked:after:atai-translate-x-5 peer-focus-visible:atai-ring-2 peer-focus-visible:atai-ring-primary-500 peer-focus-visible:atai-ring-offset-2"></span>
  <span aria-hidden="true" class="atai-order-first peer-checked:atai-hidden"><?php esc_html_e( 'Off', 'alttext-ai' ); ?></span>
  <span aria-hidden="true" class="atai-order-first atai-hidden peer-checked:atai-inline"><?php esc_html_e( 'On', 'alttext-ai' ); ?></span>
</label>
