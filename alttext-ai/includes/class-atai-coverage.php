<?php
class ATAI_Coverage {
  const SNAPSHOT_HOOK  = 'atai_coverage_snapshot';
  const HISTORY_OPTION = 'atai_coverage_history';
  const RETAINED_DAYS  = 90;
  const TREND_MIN_DAYS = 7;

  public static function live() {
    global $wpdb;

    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
    $counts = $wpdb->get_row(
      "SELECT COUNT(*) AS total, COALESCE(SUM(EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = '_wp_attachment_image_alt' AND TRIM(pm.meta_value) <> '')), 0) AS with_alt FROM {$wpdb->posts} p WHERE p.post_type = 'attachment' AND p.post_status = 'inherit' AND p.post_mime_type LIKE 'image/%'"
    );
    // phpcs:enable

    return array( 'with_alt' => (int) ( $counts->with_alt ?? 0 ), 'total' => (int) ( $counts->total ?? 0 ) );
  }

  public static function cached() {
    $counts = get_transient( 'atai_coverage_live' );
    if ( ! is_array( $counts ) ) {
      $counts = self::live();
      set_transient( 'atai_coverage_live', $counts, 10 * MINUTE_IN_SECONDS );
    }

    return $counts;
  }

  public static function record_snapshot( $now = null ) {
    $now     = $now ? (int) $now : time();
    $today   = wp_date( 'Y-m-d', $now );
    $history = self::history();
    if ( isset( $history[ $today ] ) ) {
      return;
    }

    $live              = self::live();
    $history[ $today ] = array( $live['with_alt'], $live['total'] );
    $oldest            = wp_date( 'Y-m-d', $now - ( self::RETAINED_DAYS - 1 ) * DAY_IN_SECONDS );
    $history           = array_filter(
      $history,
      function ( $day ) use ( $oldest ) {
        return $day >= $oldest;
      },
      ARRAY_FILTER_USE_KEY
    );
    ksort( $history );
    update_option( self::HISTORY_OPTION, $history, false );
  }

  /**
   * Everything the widget and the History summary show.
   *
   * @param int|null $now Unix timestamp.
   * @return array
   */
  public static function summary( $now = null ) {
    $now     = $now ? (int) $now : time();
    $live    = self::cached();
    $history = self::history();
    $first   = $history ? array_key_first( $history ) : null;

    $summary = array(
      'with_alt'  => $live['with_alt'],
      'total'     => $live['total'],
      'missing'   => $live['total'] - $live['with_alt'],
      'percent'   => self::percent( $live['with_alt'], $live['total'] ),
      'described' => self::described_since_install(),
      'trend'     => null,
      'tracking'  => null,
    );

    if ( count( $history ) < self::TREND_MIN_DAYS ) {
      $summary['tracking'] = ( ! $first || wp_date( 'Y-m-d', $now ) === $first )
        /* translators: %s: today's date, e.g. Oct 12 */
        ? sprintf( __( 'Tracking since today, %s', 'alttext-ai' ), wp_date( 'M j', $now ) )
        /* translators: %s: date of the first coverage point, e.g. Oct 12 */
        : sprintf( __( 'Tracking since %s', 'alttext-ai' ), self::day_label( $first ) );
      return $summary;
    }

    $full_window = $first <= wp_date( 'Y-m-d', $now - ( self::RETAINED_DAYS - 1 ) * DAY_IN_SECONDS );
    $percents    = array_map(
      function ( $point ) {
        return self::percent( $point[0], $point[1] );
      },
      array_values( $history )
    );

    $summary['trend'] = array(
      'points' => $percents,
      /* translators: %s: date of the first coverage point, e.g. Oct 12 */
      'label'  => $full_window ? __( 'Last 90 days', 'alttext-ai' ) : sprintf( __( 'Since %s', 'alttext-ai' ), self::day_label( $first ) ),
      /* translators: 1: coverage percentage, 2: date, e.g. Jul 14 */
      'was'    => sprintf( __( 'Was %1$s%% on %2$s', 'alttext-ai' ), number_format_i18n( $percents[0] ), self::day_label( $first ) ),
    );

    return $summary;
  }

  public static function sparkline( $trend ) {
    $last   = count( $trend['points'] ) - 1;
    $coords = array();
    foreach ( $trend['points'] as $i => $percent ) {
      $coords[] = round( $i * 160 / max( $last, 1 ), 1 ) . ',' . round( 55 - $percent * 0.54, 1 );
    }
    /* translators: 1: earlier coverage text, e.g. Was 38% on Jul 14, 2: current coverage percentage */
    $label = sprintf( __( 'Coverage trend. %1$s, now %2$s%%', 'alttext-ai' ), $trend['was'], number_format_i18n( end( $trend['points'] ) ) );

    return sprintf(
      '<svg role="img" aria-label="%s" viewBox="0 0 160 56" class="atai-h-14 atai-w-40 atai-shrink-0 atai-overflow-visible"><line x1="0" y1="55" x2="160" y2="55" class="atai-stroke-gray-300" /><polyline fill="none" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" class="atai-stroke-primary-600" points="%s" /><circle cx="%s" cy="%s" r="3" class="atai-fill-primary-600" /></svg>',
      esc_attr( $label ),
      esc_attr( implode( ' ', $coords ) ),
      esc_attr( explode( ',', end( $coords ) )[0] ),
      esc_attr( explode( ',', end( $coords ) )[1] )
    );
  }

  public function ensure_scheduled() {
    if ( ! wp_next_scheduled( self::SNAPSHOT_HOOK ) ) {
      wp_schedule_event( time(), 'daily', self::SNAPSHOT_HOOK );
    }
  }

  public function register_widget() {
    if ( ! ATAI_Utility::can_manage() ) {
      return;
    }

    wp_enqueue_style( 'atai-admin', plugin_dir_url( dirname( __FILE__ ) ) . 'admin/css/admin.css', array(), ATAI_VERSION );
    wp_add_dashboard_widget( 'atai_coverage', __( 'Alt text coverage', 'alttext-ai' ), array( $this, 'render_widget' ) );
  }

  public function render_widget() {
    $summary = self::summary();
    require plugin_dir_path( dirname( __FILE__ ) ) . 'admin/partials/coverage-widget.php';
  }

  public static function fix_url() {
    return admin_url( ATAI_Utility::get_api_key() ? 'admin.php?page=atai-bulk-generate' : 'admin.php?page=atai' );
  }

  private static function history() {
    $history = get_option( self::HISTORY_OPTION, array() );
    return is_array( $history ) ? $history : array();
  }

  private static function described_since_install() {
    global $wpdb;
    $table = $wpdb->prefix . ATAI_DB_ASSET_TABLE;
    return (int) $wpdb->get_var( "SELECT COUNT(DISTINCT wp_post_id) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
  }

  /**
   * whole-percent coverage without rounding partial coverage to empty or complete
   */
  public static function percent( $with_alt, $total ) {
    if ( $total <= 0 ) {
      return 100;
    }
    $percent = (int) round( $with_alt * 100 / $total );
    return $with_alt > 0 && $with_alt < $total ? min( 99, max( 1, $percent ) ) : $percent;
  }

  private static function day_label( $day ) {
    return wp_date( 'M j', ( new DateTimeImmutable( $day, wp_timezone() ) )->getTimestamp() );
  }
}
