<?php
/**
 * Scheduled release of products when their arrival date is reached.
 *
 * Replaces the legacy approach that queried every product on every page load.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Cron {

	const SWEEP   = 'woo_cs_hourly_sweep';
	const RELEASE = 'woo_cs_release_product';

	public static function init() {
		add_action( self::SWEEP, array( __CLASS__, 'sweep' ) );
		add_action( self::RELEASE, array( __CLASS__, 'release' ), 10, 1 );
	}

	public static function ensure_scheduled() {
		if ( ! wp_next_scheduled( self::SWEEP ) ) {
			wp_schedule_event( time() + 60, 'hourly', self::SWEEP );
		}
	}

	public static function unschedule_all() {
		wp_clear_scheduled_hook( self::SWEEP );
		if ( function_exists( 'wp_unschedule_hook' ) ) {
			wp_unschedule_hook( self::RELEASE );
		}
	}

	/**
	 * (Re)schedule an exact-time release for one product.
	 */
	public static function schedule_release( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id ) {
			return;
		}
		wp_clear_scheduled_hook( self::RELEASE, array( $product_id ) );

		if ( ! Woo_CS_Helpers::meta_true( get_post_meta( $product_id, '_coming_soon', true ) ) ) {
			return;
		}
		$ts = Woo_CS_Helpers::arrival_timestamp( $product_id );
		if ( $ts > time() ) {
			wp_schedule_single_event( $ts, self::RELEASE, array( $product_id ) );
		}
	}

	/**
	 * Release a product whose arrival date has been reached.
	 */
	public static function release( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id ) {
			return;
		}
		if ( ! Woo_CS_Helpers::meta_true( get_post_meta( $product_id, '_coming_soon', true ) ) ) {
			return;
		}
		$ts = Woo_CS_Helpers::arrival_timestamp( $product_id );
		if ( ! $ts || $ts > time() ) {
			return; // Not due (date was changed after scheduling).
		}

		do_action( 'woo_cs_before_release', $product_id );

		update_post_meta( $product_id, '_coming_soon', 'false' );
		delete_post_meta( $product_id, '_coming_soon_date' );
		delete_post_meta( $product_id, '_coming_soon_time' );

		Woo_CS_Helpers::flush_cache();
		clean_post_cache( $product_id );
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $product_id );
		}

		/**
		 * Fires after a product has been released from coming soon.
		 *
		 * @param int $product_id Product or variation ID.
		 */
		do_action( 'woo_cs_product_released', $product_id );
	}

	/**
	 * Safety net: release anything that is overdue.
	 */
	public static function sweep() {
		$ids = get_posts(
			array(
				'post_type'        => array( 'product', 'product_variation' ),
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future', 'coming_soon' ),
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, indexed-by-post lookup run hourly.
				'meta_query'       => array(
					'relation' => 'AND',
					array(
						'key'   => '_coming_soon',
						'value' => 'true',
					),
					array(
						'key'     => '_coming_soon_date',
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			self::release( $id );
		}
	}
}
