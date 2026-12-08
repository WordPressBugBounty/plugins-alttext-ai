<?php
/**
 * The one credit notice, including key limit, with the refused-upload catch-up.
 *
 * Expects $notice from ATAI_Settings::credit_notice(). WordPress's notice frame, so it renders on the Media Library without the plugin stylesheet.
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
  $icons   = array( 'error' => 'exclamation-circle', 'warning' => 'exclamation-triangle', 'info' => 'information-circle' );
  $count   = count( $notice['refused'] );
  $waiting = sprintf( _n( '%s image uploaded without alt text.', '%s images uploaded without alt text.', $count, 'alttext-ai' ), number_format_i18n( $count ) );
  $can_fix = $count && ! $notice['out'];
?>

<div class="notice notice-<?php echo esc_attr( $notice['tone'] ); ?> atai-credit-notice<?php echo $notice['out'] ? ' atai-credit-notice--stacked' : ''; ?><?php echo $notice['dismissible'] ? ' is-dismissible' : ''; ?>" role="region" aria-label="<?php esc_attr_e( 'AltText.ai credits', 'alttext-ai' ); ?>">
  <div class="atai-credit-notice__body">
    <?php ATAI_Settings::the_icon( $icons[ $notice['tone'] ], 'atai-credit-notice__icon' ); ?>
    <div class="atai-credit-notice__text">
      <p><strong><?php esc_html_e( 'AltText.ai:', 'alttext-ai' ); ?></strong> <?php echo esc_html( $notice['message'] ? $notice['message'] : $waiting ); ?></p>
      <?php if ( $count && $notice['message'] ) : ?>
        <p class="atai-credit-notice__waiting"><?php echo esc_html( $waiting ); ?><?php if ( $notice['out'] ) : ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=atai-bulk-generate' ) ); ?>"><?php esc_html_e( 'Fix these once you have credits', 'alttext-ai' ); ?></a><?php endif; ?></p>
      <?php endif; ?>
      <?php if ( $notice['out'] && $notice['actions'] ) : ?>
        <div class="atai-credit-notice__actions">
          <?php foreach ( $notice['actions'] as $label => $url ) : ?>
            <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $label ); ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php if ( ! $notice['out'] && ( $can_fix || $notice['actions'] ) ) : ?>
      <div class="atai-credit-notice__actions">
        <?php if ( $can_fix ) : ?>
          <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="atai_start_run">
            <input type="hidden" name="intent" value="retry">
            <input type="hidden" name="source" value="refused">
            <?php wp_nonce_field( 'atai_start_run' ); ?>
            <button type="submit" class="button-link"><?php esc_html_e( 'Fix these', 'alttext-ai' ); ?></button>
          </form>
        <?php endif; ?>
        <?php foreach ( $notice['actions'] as $label => $url ) : ?>
          <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $label ); ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
