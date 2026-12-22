<?php
/**
 * One canonical selection of images: the count, quote, samples and approved run membership all come from it.
 *
 * @link       https://alttext.ai
 * @since      1.11.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */
class ATAI_Selection_Plan {
  const COSTS          = array( 'image/jpeg' => 1, 'image/png' => 1, 'image/gif' => 1, 'image/webp' => 1, 'image/bmp' => 1, 'image/avif' => 2, 'image/svg+xml' => 2 );
  const MEMBERS_OPTION = 'atai_bulk_run_members';
  const PLAN_OPTION    = 'atai_bulk_plan';
  const FINGERPRINT    = '_atai_alt_fingerprint';
  const SAMPLES        = 5;
  const CHUNK          = 10000;
  const HELD           = "COALESCE(r.meta_value, '') LIKE '%s:11:\"unconfirmed\"%'";
  const NO_TRANSACTIONS = 'no_transactions';
  const STATE          = "CASE WHEN TRIM(COALESCE(a.meta_value, '')) = '' THEN 'missing' WHEN f.meta_id IS NULL THEN 'legacy_unknown' WHEN f.meta_value = CONVERT(SHA2(CONVERT(a.meta_value USING utf8mb4), 256) USING ascii) THEN 'plugin' ELSE 'user_alt' END";

  public $intent;
  public $overwrite;
  public $edit_guard;
  public $credits;
  public $error;
  private $ids;
  private $filters;
  private $walked = array( -1, array(), array() );

  public function __construct( $args, $credits ) {
    $this->overwrite  = get_option( 'atai_bulk_overwrite' ) === 'yes';
    $this->edit_guard = get_option( 'atai_bulk_edit_guard' ) !== 'no';
    $this->credits    = null === $credits ? null : (int) $credits;
    $this->filters    = array_filter( array_intersect_key( $args, array_flip( array( 'attached', 'only_new', 'wc_products', 'wc_featured' ) ) ) );
    $this->intent     = $this->overwrite ? 'all' : 'missing';
    if ( isset( $args['ids'] ) ) {
      $this->intent = $args['intent'] ?? 'selection';
      $this->ids    = $this->expand( array_map( 'absint', (array) $args['ids'] ) );
      if ( isset( $args['edit_guard'] ) && ! $args['edit_guard'] ) {
        $this->overwrite  = true;
        $this->edit_guard = false;
      }
    }
  }

  /**
   * The plan a Bulk Generate request describes: a Media Library selection batch, or the library with its filters.
   *
   * @param array    $request Query or form fields (intent=retry with ids[], atai_batch_id with optional atai_edit_guard=0, atai_attached, atai_only_new, atai_wc_products, atai_wc_only_featured).
   * @param int|null $credits Spendable credits.
   * @return self
   */
  public static function from_request( $request, $credits ) {
    if ( 'retry' === ( $request['intent'] ?? '' ) && ! empty( $request['ids'] ) ) {
      return new self( array( 'intent' => 'retry', 'ids' => (array) $request['ids'] ), $credits );
    }

    if ( isset( $request['atai_batch_id'] ) ) {
      $ids  = get_transient( 'alttext_bulk_select_generate_' . sanitize_text_field( $request['atai_batch_id'] ) );
      $plan = new self( array( 'intent' => 'selection', 'ids' => is_array( $ids ) ? $ids : array(), 'edit_guard' => '0' !== ( $request['atai_edit_guard'] ?? '' ) ), $credits );
      if ( ! is_array( $ids ) ) {
        $plan->error = new WP_Error( 'atai_selection_expired', __( 'Your Media Library selection expired, so nothing was generated. Select the images again in the Media Library.', 'alttext-ai' ) );
      }
      return $plan;
    }

    $params = array( 'attached' => 'atai_attached', 'only_new' => 'atai_only_new', 'wc_products' => 'atai_wc_products', 'wc_featured' => 'atai_wc_only_featured' );
    foreach ( $params as $filter => $param ) {
      $params[ $filter ] = '1' === ( $request[ $param ] ?? '' );
    }

    return new self( $params, $credits );
  }

  /**
   * Library and run figures from grouped SQL; reads only.
   *
   * @return array
   */
  public function summary() {
    global $wpdb;
    $rows    = $wpdb->get_results( 'SELECT ' . self::STATE . ' AS state, ' . $this->held() . ' AS held, p.post_mime_type AS mime, COUNT(DISTINCT p.ID) AS n FROM ' . $this->from() . ' GROUP BY state, held, mime' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
    $summary = array_fill_keys( array( 'total', 'missing', 'count', 'credits_needed', 'double', 'protected', 'unsupported', 'replacing' ), 0 );
    foreach ( $rows as $row ) {
      $n     = (int) $row->n;
      $cost  = self::COSTS[ $row->mime ] ?? null;
      $taken = in_array( $row->state, $this->states(), true ) && ! $row->held;
      $summary['total']       += $n;
      $summary['missing']     += 'missing' === $row->state ? $n : 0;
      $summary['protected']   += ! $taken && ! $row->held && $this->overwrite ? $n : 0;
      $summary['unsupported'] += $taken && null === $cost ? $n : 0;
      if ( $taken && $cost ) {
        $summary['count']          += $n;
        $summary['credits_needed'] += $n * $cost;
        $summary['double']         += $cost > 1 ? $n : 0;
        $summary['replacing']      += 'missing' === $row->state ? 0 : $n;
      }
    }
    $summary['affordable'] = $this->affordable( $summary );

    return $summary;
  }

  /**
   * Up to five images missing alt text that cost one credit each, WooCommerce product images first.
   *
   * @return int[]
   */
  public function samples() {
    global $wpdb;
    $limit = min( self::SAMPLES, max( 0, (int) $this->credits ) );
    $ones  = "'" . implode( "','", array_keys( self::COSTS, 1, true ) ) . "'";
    $sql   = "SELECT DISTINCT p.ID, EXISTS (SELECT 1 FROM {$wpdb->posts} pr WHERE pr.ID = p.post_parent AND pr.post_type = 'product') AS product FROM " . $this->from() . ' AND (' . self::STATE . ") = 'missing' AND NOT " . $this->held() . " AND p.post_mime_type IN ({$ones}) ORDER BY product DESC, p.ID DESC LIMIT " . ( $limit * 4 );
    $picks = array();
    $check = new ATAI_Attachment();
    foreach ( $limit ? array_map( 'intval', $wpdb->get_col( $sql ) ) : array() as $id ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
      if ( count( $picks ) < $limit && $check->is_attachment_eligible( $id, 'check', true ) ) {
        $picks[] = $id;
      }
    }

    return $picks;
  }

  /**
   * Freeze the membership (newest first, the affordable prefix when credits are short) and its quote.
   *
   * @return string|WP_Error Plan ID.
   */
  public function approve() {
    global $wpdb;
    $run = get_option( 'atai_bulk_run' );
    if ( ATAI_Bulk_Run::active( $run ) ) {
      return new WP_Error( 'atai_run_active', __( 'A bulk run is already in progress.', 'alttext-ai' ) );
    }
    if ( $this->error ) {
      return $this->error;
    }

    $summary = $this->summary();
    $targets = $this->targets( $summary['affordable'] ?? $summary['count'] );
    if ( ! $targets && ! $this->refused() ) {
      return new WP_Error( 'atai_nothing_to_generate', __( 'No images need alt text, or there are no credits to generate it.', 'alttext-ai' ) );
    }

    $plan = array(
      'id'             => bin2hex( random_bytes( 16 ) ),
      'owner'          => get_current_user_id(),
      'intent'         => $this->intent,
      'overwrite'      => $this->overwrite,
      'edit_guard'     => $this->edit_guard,
      'approved'       => count( $targets ),
      'credits_needed' => array_sum( array_map( array( __CLASS__, 'cost' ), $targets ) ),
      'approved_at'    => time(),
    );
    foreach ( array( self::MEMBERS_OPTION => self::encode_members( array_keys( $targets ) ), self::PLAN_OPTION => $plan ) as $option => $value ) {
      update_option( $option, $value, false );
      wp_cache_delete( $option, 'options' );
      $stored = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $option ) );
      if ( maybe_unserialize( $stored ) !== $value ) {
        return new WP_Error( 'atai_plan_unsaved', __( "We couldn't save your image selection, so nothing was generated. Try again.", 'alttext-ai' ) );
      }
    }

    return $plan['id'];
  }

  /**
   * @return array<int,string> Attachment ID to reason.
   */
  public function refused() {
    return $this->walked[2];
  }

  /**
   * Images an overwrite run leaves alone: alt text a person wrote, and with the guard on, alt text from before fingerprints.
   *
   * @return array<int,string> Attachment ID to legacy_unknown or user_alt.
   */
  public function protected_states() {
    global $wpdb;
    $states = "'" . implode( "','", $this->states() ) . "'";
    $rows   = $this->overwrite ? $wpdb->get_results( 'SELECT DISTINCT p.ID, ' . self::STATE . ' FROM ' . $this->from() . ' AND (' . self::STATE . ") NOT IN ({$states}) AND NOT " . $this->held(), ARRAY_N ) : array(); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- internal states, MIME types and integers

    return array_column( $rows, 1, 0 );
  }

  public static function encode_members( $ids ) {
    $deltas = array();
    $prev   = 0;
    foreach ( array_values( $ids ) as $i => $id ) {
      $deltas[] = $i ? $prev - $id : $id;
      $prev     = $id;
    }

    return base64_encode( gzcompress( implode( ',', $deltas ), 9 ) );
  }

  public static function decode_members( $blob ) {
    static $decoded = array( null, array() );
    if ( is_string( $blob ) && $blob === $decoded[0] ) {
      return $decoded[1];
    }
    $text = is_string( $blob ) && '' !== $blob ? gzuncompress( base64_decode( $blob ) ) : '';
    $ids  = array();
    foreach ( '' === (string) $text ? array() : explode( ',', $text ) as $i => $delta ) {
      $ids[] = $i ? end( $ids ) - (int) $delta : (int) $delta;
    }
    $decoded = array( $blob, $ids );

    return $ids;
  }

  /**
   * The approved run's membership, newest first.
   *
   * @return int[]
   */
  public static function members() {
    return self::decode_members( get_option( self::MEMBERS_OPTION ) );
  }

  /**
   * SHA-256, which SQL can compute as SHA2(text, 256); MySQL 26 has no SHA1().
   */
  public static function fingerprint( $alt_text ) {
    return hash( 'sha256', (string) $alt_text );
  }

  public static function remember_generated( $attachment_id ) {
    update_post_meta( $attachment_id, self::FINGERPRINT, self::fingerprint( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) );
  }

  /**
   * An empty fingerprint marks alt text a person saved, even when it matches what was generated.
   */
  public static function mark_human( $attachment_id, $alt_text = null ) {
    static $saving = array();
    if ( isset( $saving[ $attachment_id ] ) ) {
      return;
    }
    $saving[ $attachment_id ] = true;
    $save = function () use ( $attachment_id, $alt_text ) {
      wp_cache_delete( $attachment_id, 'post_meta' );
      // cleared first, so a replacement already under way without a lock fails or is overwritten here
      update_post_meta( $attachment_id, self::FINGERPRINT, '' );
      if ( null !== $alt_text ) {
        update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $alt_text ) );
      }
      return true;
    };
    try {
      if ( null === $alt_text || is_wp_error( self::with_alt_lock( $attachment_id, $save ) ) ) {
        $save();
      }
    } finally {
      unset( $saving[ $attachment_id ] );
    }
  }

  public static function with_alt_lock( $attachment_id, $write ) {
    global $wpdb;
    static $sequence = 0;
    $failure = new WP_Error( 'atai_alt_write', __( 'The alt text could not be saved safely. Try again.', 'alttext-ai' ) );
    $storage = new WP_Error( 'atai_alt_storage', __( 'The database does not support the transaction needed to protect edited alt text.', 'alttext-ai' ) );
    $tables  = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name IN (%s, %s)', $wpdb->posts, $wpdb->postmeta ) );
    if ( $wpdb->last_error ) {
      return $failure;
    }
    if ( 2 !== count( $tables ) || array_filter( $tables, fn( $table ) => 'InnoDB' !== $table->Engine ) ) {
      $storage->add_data( 2 === count( array_filter( $tables, fn( $table ) => $table->Engine ) ) ? self::NO_TRANSACTIONS : null );
      return $storage;
    }

    // a savepoint probe detects explicit transactions without committing the caller's work
    $point    = 'atai_alt_' . ++$sequence;
    $previous = $wpdb->suppress_errors();
    $created  = false !== $wpdb->query( "SAVEPOINT {$point}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal savepoint name
    $nested   = $created && false !== $wpdb->query( "ROLLBACK TO SAVEPOINT {$point}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal savepoint name
    $absent   = false !== strpos( $wpdb->last_error, 'does not exist' );
    $wpdb->suppress_errors( $previous );
    if ( ! $created || ( ! $nested && ! $absent ) ) {
      return $failure;
    }
    if ( $nested ) {
      $previous  = $wpdb->suppress_errors();
      $isolation = $wpdb->get_var( "SELECT e.ISOLATION_LEVEL FROM performance_schema.events_transactions_current e JOIN performance_schema.threads t ON e.THREAD_ID = t.THREAD_ID WHERE t.PROCESSLIST_ID = CONNECTION_ID() AND e.STATE = 'ACTIVE'" );
      $wpdb->suppress_errors( $previous );
      if ( ! in_array( $isolation, array( 'REPEATABLE READ', 'SERIALIZABLE' ), true ) ) {
        $wpdb->query( "RELEASE SAVEPOINT {$point}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal savepoint name
        return $storage;
      }
    } elseif ( false === $wpdb->query( 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ' ) || false === $wpdb->query( 'START TRANSACTION' ) ) {
      return $failure;
    }

    $success = false;
    $result  = $failure;
    try {
      $post = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID = %d FOR UPDATE", $attachment_id ) );
      if ( ! $post || $wpdb->last_error ) {
        return $failure;
      }
      $index = self::post_id_index();
      // match core's update lock order before taking the wider post-id gap lock
      foreach ( array( '_wp_attachment_image_alt', self::FINGERPRINT ) as $key ) {
        if ( false === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} {$index} SET meta_value = meta_value WHERE post_id = %d AND meta_key = %s", $attachment_id, $key ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- key name read from the table
          return $failure;
        }
      }
      $sql    = $wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} {$index} WHERE post_id = %d ORDER BY meta_id", $attachment_id ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- key name read from the table
      $locked = $wpdb->get_results( $sql . ' FOR UPDATE', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above
      if ( $wpdb->last_error || $locked !== $wpdb->get_results( $sql, ARRAY_A ) || $wpdb->last_error ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above
        return $failure;
      }
      clean_post_cache( $attachment_id );
      wp_cache_delete( $attachment_id, 'post_meta' );
      $result  = $write();
      $success = ! is_wp_error( $result ) && false !== $result && 'write_failed' !== $result;
    } finally {
      if ( ! $success ) {
        $wpdb->query( $nested ? "ROLLBACK TO SAVEPOINT {$point}" : 'ROLLBACK' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal savepoint name
      }
      $ended = ! $nested && ! $success ? true : false !== $wpdb->query( $nested ? "RELEASE SAVEPOINT {$point}" : 'COMMIT' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal savepoint name
      if ( ! $ended && ! $nested ) {
        $wpdb->query( 'ROLLBACK' );
      }
      wp_cache_delete( $attachment_id, 'post_meta' );
    }

    return $ended ? $result : $failure;
  }

  /**
   * Keeps the lock to one attachment's rows; index plugins replace core's post_id key with a primary key that starts with post_id.
   */
  private static function post_id_index() {
    global $wpdb;
    $keys = (array) $wpdb->get_results( "SHOW INDEX FROM {$wpdb->postmeta} WHERE Column_name = 'post_id' AND Seq_in_index = 1" );
    // mysql hides a key as invisible and mariadb as ignored, and forcing a hidden one is an error
    $usable = array_filter( $keys, fn( $key ) => 'NO' !== ( $key->Visible ?? '' ) && 'YES' !== ( $key->Ignored ?? '' ) );

    return $usable ? 'FORCE INDEX (`' . str_replace( '`', '``', reset( $usable )->Key_name ) . '`)' : '';
  }

  public static function lacks_transactions( $result ) {
    return is_wp_error( $result ) && self::NO_TRANSACTIONS === $result->get_error_data( 'atai_alt_storage' );
  }

  /**
   * Save generated alt text without a transaction: each write lands only if the row still holds what was checked.
   */
  public static function swap_generated( $attachment_id, $alt_text, $may_write ) {
    for ( $try = 0; $try < 3; $try++ ) {
      $alt  = self::meta_row( $attachment_id, '_wp_attachment_image_alt' );
      $mark = self::meta_row( $attachment_id, self::FINGERPRINT );
      if ( false === $alt || false === $mark ) {
        return 'write_failed';
      }
      wp_cache_delete( $attachment_id, 'post_meta' );
      $verdict = call_user_func( $may_write );
      if ( true !== $verdict ) {
        return $verdict;
      }

      // the fingerprint goes first, so an edit that lands between the two writes never looks like generated text
      $hash = self::fingerprint( $alt_text );
      if ( ! self::swap_meta( $attachment_id, self::FINGERPRINT, $mark, $hash ) ) {
        continue;
      }
      if ( self::swap_meta( $attachment_id, '_wp_attachment_image_alt', $alt, $alt_text, $hash ) ) {
        return true;
      }
      if ( (array) $alt === (array) self::meta_row( $attachment_id, '_wp_attachment_image_alt' ) ) {
        self::unswap_mark( $attachment_id, $mark, $hash );
      }
    }

    return 'write_failed';
  }

  private static function meta_row( $attachment_id, $key ) {
    global $wpdb;
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s ORDER BY meta_id LIMIT 1", $attachment_id, $key ) );

    return $wpdb->last_error ? false : $row;
  }

  private static function swap_meta( $attachment_id, $key, $row, $value, $mark = null ) {
    global $wpdb;
    if ( $value !== sanitize_meta( $key, $value, 'post' ) || $value !== $wpdb->strip_invalid_text_for_column( $wpdb->postmeta, 'meta_value', $value ) ) {
      return false;
    }
    if ( $row && (string) $row->meta_value === $value ) {
      return true;
    }
    $filtered = apply_filters( 'update_post_metadata', null, $attachment_id, $key, $value, '' );
    if ( null === $filtered && ! $row ) {
      $filtered = apply_filters( 'add_post_metadata', null, $attachment_id, $key, $value, false );
    }
    if ( null !== $filtered ) {
      wp_cache_delete( $attachment_id, 'post_meta' );
      return get_post_meta( $attachment_id, $key, true ) === $value;
    }

    // saving in the media pop-up clears the fingerprint even when the text stays the same
    $marked = null === $mark ? '' : $wpdb->prepare( "JOIN {$wpdb->postmeta} f ON f.post_id = %d AND f.meta_key = %s AND f.meta_value = %s", $attachment_id, self::FINGERPRINT, $mark );
    // one statement each, which a table without transactions still runs to completion before any other write
    if ( $row ) {
      do_action( 'update_post_meta', $row->meta_id, $attachment_id, $key, $value );
      $done = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} m {$marked} SET m.meta_value = %s WHERE m.meta_id = %d AND m.meta_key = %s AND SHA2(CONVERT(COALESCE(m.meta_value, '') USING utf8mb4), 256) = SHA2(CONVERT(%s USING utf8mb4), 256)", $value, $row->meta_id, $key, (string) $row->meta_value ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $marked is prepared above
    } else {
      do_action( 'add_post_meta', $attachment_id, $key, $value );
      $done = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT %d, %s, %s FROM {$wpdb->posts} p {$marked} WHERE p.ID = %d AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s) LIMIT 1", $attachment_id, $key, $value, $attachment_id, $attachment_id, $key ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $marked is prepared above
    }
    $meta_id = $row ? $row->meta_id : $wpdb->insert_id;
    wp_cache_delete( $attachment_id, 'post_meta' );
    if ( 1 !== $done ) {
      return false;
    }
    do_action( $row ? 'updated_post_meta' : 'added_post_meta', $meta_id, $attachment_id, $key, $value );

    return true;
  }

  private static function unswap_mark( $attachment_id, $mark, $hash ) {
    global $wpdb;
    $ours = array( 'post_id' => $attachment_id, 'meta_key' => self::FINGERPRINT, 'meta_value' => $hash );
    $mark ? $wpdb->update( $wpdb->postmeta, array( 'meta_value' => $mark->meta_value ), $ours ) : $wpdb->delete( $wpdb->postmeta, $ours );
    wp_cache_delete( $attachment_id, 'post_meta' );
  }

  public static function cost( $mime ) {
    return self::COSTS[ $mime ] ?? null;
  }

  /**
   * Provenance states a run may write over.
   */
  public static function allowed_states( $overwrite, $edit_guard ) {
    if ( ! $overwrite ) {
      return array( 'missing' );
    }

    return $edit_guard ? array( 'missing', 'plugin' ) : array( 'missing', 'plugin', 'legacy_unknown' );
  }

  /**
   * One attachment's live provenance, by the same rule as STATE.
   *
   * @return string missing, legacy_unknown, plugin or user_alt.
   */
  public static function state( $attachment_id ) {
    $alt = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
    if ( '' === trim( $alt ) ) {
      return 'missing';
    }
    if ( ! metadata_exists( 'post', $attachment_id, self::FINGERPRINT ) ) {
      return 'legacy_unknown';
    }

    return get_post_meta( $attachment_id, self::FINGERPRINT, true ) === self::fingerprint( $alt ) ? 'plugin' : 'user_alt';
  }

  private function states() {
    return self::allowed_states( $this->overwrite, $this->edit_guard );
  }

  /**
   * Images held after an unconfirmed request stay out of every run but a retry.
   */
  private function held() {
    return 'retry' === $this->intent ? '0' : self::HELD;
  }

  private function expand( $ids ) {
    $attachment = new ATAI_Attachment();
    $targets    = array();
    foreach ( array_chunk( $ids, self::CHUNK ) as $chunk ) {
      _prime_post_caches( $chunk, false, false );
    }
    foreach ( $ids as $id ) {
      foreach ( array_merge( array( $id ), $attachment->translation_ids( $id ) ) as $target ) {
        if ( current_user_can( 'edit_post', $target ) ) {
          $targets[ $target ] = true;
        }
      }
    }

    return array_keys( $targets );
  }

  /**
   * How many targets the credits cover, newest first; when every eligible target fits, the quote shrinks to them.
   */
  private function affordable( &$summary ) {
    if ( null === $this->credits || $this->credits >= $summary['credits_needed'] ) {
      return null === $this->credits ? null : $summary['count'];
    }

    $spent   = 0;
    $count   = 0;
    $targets = $this->targets( $this->credits + 1 );
    foreach ( $targets as $mime ) {
      if ( $spent + self::COSTS[ $mime ] > $this->credits ) {
        return $count;
      }
      $spent += self::COSTS[ $mime ];
      $count++;
    }
    if ( count( $targets ) <= $this->credits ) {
      $summary['count']          = $count;
      $summary['credits_needed'] = $spent;
      $summary['double']         = count( array_filter( $targets, fn( $mime ) => self::COSTS[ $mime ] > 1 ) );
    }

    return $count;
  }

  /**
   * Approved-eligible targets newest first, read in keyset chunks; the plugin's per-image eligibility checks run on each chunk.
   *
   * @param int $limit Most targets to return.
   * @return array<int,string> Attachment ID to MIME type.
   */
  private function targets( $limit ) {
    global $wpdb;
    list( $walked, $found ) = $this->walked;
    if ( $limit <= $walked ) {
      return array_slice( $found, 0, max( 0, $limit ), true );
    }
    $targets    = array();
    $refused    = array();
    $below      = PHP_INT_MAX;
    $states     = "'" . implode( "','", $this->states() ) . "'";
    $mimes      = "'" . implode( "','", array_keys( self::COSTS ) ) . "'";
    $from       = $this->from();
    $attachment = new ATAI_Attachment();
    do {
      $size = min( self::CHUNK, $limit - count( $targets ) );
      $rows = $size > 0 ? $wpdb->get_results( "SELECT DISTINCT p.ID, p.post_mime_type FROM {$from} AND p.ID < {$below} AND (" . self::STATE . ") IN ({$states}) AND NOT " . $this->held() . " AND p.post_mime_type IN ({$mimes}) ORDER BY p.ID DESC LIMIT {$size}", ARRAY_N ) : array(); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- internal states, MIME types and integers
      _prime_post_caches( array_column( $rows, 0 ), false, true );
      foreach ( $rows as $row ) {
        $below = (int) $row[0];
        $reason = $attachment->ineligible_reason( $below, 'check', true );
        if ( null === $reason ) {
          $targets[ $below ] = $row[1];
        } else {
          $refused[ $below ] = $reason;
        }
        wp_cache_delete( $below, 'posts' );
        wp_cache_delete( $below, 'post_meta' );
      }
    } while ( $size > 0 && count( $rows ) === $size );
    $this->walked = array( $limit, $targets, $refused );

    return $targets;
  }

  private function from() {
    global $wpdb;
    $where = "p.post_type = 'attachment' AND p.post_status = 'inherit' AND p.post_mime_type LIKE 'image/%'";
    if ( null !== $this->ids ) {
      $where .= ' AND p.ID IN (' . implode( ',', $this->ids ?: array( 0 ) ) . ')';
    } else {
      $where .= $this->library_filters();
    }

    return "{$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_wp_attachment_image_alt' LEFT JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '" . self::FINGERPRINT . "' LEFT JOIN {$wpdb->postmeta} r ON r.post_id = p.ID AND r.meta_key = '_atai_bulk_result' WHERE {$where}";
  }

  private function library_filters() {
    global $wpdb;
    $sql = empty( $this->filters['attached'] ) ? '' : ' AND p.post_parent > 0';
    if ( ! empty( $this->filters['only_new'] ) ) {
      $sql .= " AND NOT EXISTS (SELECT 1 FROM {$wpdb->prefix}" . ATAI_DB_ASSET_TABLE . ' WHERE wp_post_id = p.ID)';
    }
    if ( ! empty( $this->filters['wc_products'] ) || ! empty( $this->filters['wc_featured'] ) ) {
      $sql .= " AND EXISTS (SELECT 1 FROM {$wpdb->posts} pp WHERE pp.ID = p.post_parent AND pp.post_type = 'product')";
    }
    if ( ! empty( $this->filters['wc_featured'] ) ) {
      $sql .= " AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} t WHERE t.post_id = p.post_parent AND t.meta_key = '_thumbnail_id' AND CAST(t.meta_value AS UNSIGNED) = p.ID)";
    }
    $excluded = array_values( array_filter( array_map( 'trim', explode( ',', (string) ATAI_Utility::get_setting( 'atai_excluded_post_types' ) ) ) ) );
    if ( $excluded ) {
      $sql .= $wpdb->prepare( " AND (p.post_parent = 0 OR NOT EXISTS (SELECT 1 FROM {$wpdb->posts} px WHERE px.ID = p.post_parent AND px.post_type IN (" . implode( ',', array_fill( 0, count( $excluded ), '%s' ) ) . ')))', $excluded ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
    if ( ! current_user_can( 'edit_others_posts' ) ) {
      $sql .= $wpdb->prepare( ' AND p.post_author = %d', get_current_user_id() );
    }
    $languages = ( new ATAI_Attachment() )->wpml_auto_languages();
    if ( null !== $languages ) {
      $sql .= " AND p.ID NOT IN (SELECT element_id FROM {$wpdb->prefix}icl_translations WHERE element_type = 'post_attachment' AND language_code NOT IN ('" . implode( "','", array_map( 'esc_sql', $languages ) ) . "'))";
    }

    return $sql;
  }
}
