<?php
/**
 * Shared helpers: options, date handling and the single source of truth for
 * "is this product coming soon?".
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Helpers {

	const OPTION      = 'woo_cs_options';
	const SITE_OPTION = 'woo_cs_site';

	/** @var array|null */
	private static $options = null;

	/** @var array<int,bool> */
	private static $cache = array();

	/* ---------------------------------------------------------------------
	 * Environment
	 * ------------------------------------------------------------------ */

	public static function is_pro() {
		return defined( 'WOO_CS_PRO' ) && WOO_CS_PRO;
	}

	public static function wc_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Capability required to manage the plugin.
	 */
	public static function cap() {
		return self::wc_active() ? 'manage_woocommerce' : 'manage_options';
	}

	public static function premium_url() {
		return apply_filters( 'woo_cs_premium_url', 'https://shop.androidbubbles.com/product/woo-coming-soon' );
	}

	public static function settings_url( $tab = '' ) {
		$url = self::wc_active()
			? admin_url( 'admin.php?page=woo_cs_settings' )
			: admin_url( 'options-general.php?page=woo_cs_general' );
		if ( $tab ) {
			$url = add_query_arg( 'tab', sanitize_key( $tab ), $url );
		}
		return $url;
	}

	/**
	 * Feature list shown on the "Go Pro" tab.
	 *
	 * @return array<int,array{0:string,1:string}>
	 */
	public static function pro_features() {
		return array(
			array( __( 'Notify me when available', 'woo-coming-soon' ), __( 'Collect visitor emails on every coming soon product and email them automatically the moment the product is released.', 'woo-coming-soon' ) ),
			array( __( 'Live countdown timer', 'woo-coming-soon' ), __( 'Show a ticking countdown to the arrival date on product pages, in shortcodes and on the site-wide page.', 'woo-coming-soon' ) ),
			array( __( 'Quick Edit & Bulk Edit', 'woo-coming-soon' ), __( 'Mark dozens of products as coming soon, or set one arrival date for all of them, straight from the product list.', 'woo-coming-soon' ) ),
			array( __( 'Variation level control', 'woo-coming-soon' ), __( 'Set coming soon status and arrival date on individual variations (sizes, colours) instead of the whole product.', 'woo-coming-soon' ) ),
			array( __( 'Per-product messages', 'woo-coming-soon' ), __( 'Override the global message for specific products, for example a teaser for your hero product.', 'woo-coming-soon' ) ),
			array( __( 'Subscriber manager', 'woo-coming-soon' ), __( 'Browse, filter, delete and export (CSV) your subscribers. GDPR export and erase tools are built in.', 'woo-coming-soon' ) ),
			array( __( 'Site mode extras', 'woo-coming-soon' ), __( 'Secret preview link, IP allow-list, launch countdown and an email capture form on the site-wide coming soon page.', 'woo-coming-soon' ) ),
			array( __( 'Shortcodes', 'woo-coming-soon' ), __( 'Place the coming soon message or countdown anywhere with [woo_coming_soon] and [woo_cs_countdown].', 'woo-coming-soon' ) ),
		);
	}

	/**
	 * Hooks on which the product-page message can be printed.
	 *
	 * @return array<string,string>
	 */
	public static function positions() {
		return array(
			'woocommerce_before_single_product'          => __( 'Before the product (top of page)', 'woo-coming-soon' ),
			'woocommerce_before_single_product_summary'  => __( 'Before the product summary (above image)', 'woo-coming-soon' ),
			'woocommerce_single_product_summary'         => __( 'Inside the product summary', 'woo-coming-soon' ),
			'woocommerce_product_meta_start'             => __( 'Start of product meta', 'woo-coming-soon' ),
			'woocommerce_product_meta_end'               => __( 'End of product meta', 'woo-coming-soon' ),
			'woocommerce_share'                          => __( 'Share area', 'woo-coming-soon' ),
			'woocommerce_after_single_product_summary'   => __( 'After the product summary', 'woo-coming-soon' ),
			'woocommerce_after_single_product'           => __( 'After the product (bottom of page)', 'woo-coming-soon' ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Options
	 * ------------------------------------------------------------------ */

	public static function default_style() {
		return ".single-product .woo_csn_notices {\n\tfont-size: 18px;\n\tbackground-color: #f0b60933;\n\tpadding: 10px 40px;\n\tcolor: #643c2c;\n\tborder-bottom: 1px solid #643c2c80;\n\tmargin: 0 0 10px;\n}";
	}

	public static function get_options() {
		if ( null === self::$options ) {
			$saved         = get_option( self::OPTION, array() );
			self::$options = is_array( $saved ) ? $saved : array();
		}
		return self::$options;
	}

	public static function option( $key, $default = '' ) {
		$options = self::get_options();
		return isset( $options[ $key ] ) ? $options[ $key ] : $default;
	}

	/**
	 * Boolean option. Legacy versions stored "enabled" as the mere presence of a key.
	 */
	public static function flag( $key ) {
		$options = self::get_options();
		return ! empty( $options[ $key ] );
	}

	public static function flush_cache() {
		self::$cache   = array();
		self::$options = null;
	}

	public static function button_text() {
		$text = trim( (string) self::option( 'product_page_edit', '' ) );
		return '' !== $text ? $text : __( 'Coming Soon', 'woo-coming-soon' );
	}

	public static function message_template() {
		$message = trim( (string) self::option( 'product_page_text', '' ) );
		if ( '' === $message ) {
			$message = __( 'This product is Coming Soon!', 'woo-coming-soon' );
		}
		return $message;
	}

	/**
	 * Message for a product, placeholders resolved and safely filtered.
	 */
	public static function notice_message( $product_id = 0 ) {
		$product_id = absint( $product_id );
		$raw        = apply_filters( 'woo_cs_notice_message_raw', self::message_template(), $product_id );
		$raw        = str_replace( '{date}', self::arrival_text( $product_id ), (string) $raw );
		return wp_kses_post( $raw );
	}

	public static function custom_css() {
		$css = trim( (string) self::option( 'product_page_style', '' ) );
		if ( '' === $css ) {
			$css = self::default_style();
		}
		return wp_strip_all_tags( $css );
	}

	public static function notice_position() {
		$position  = (string) self::option( 'product_page_position', '' );
		$positions = self::positions();
		return isset( $positions[ $position ] ) ? $position : 'woocommerce_before_single_product';
	}

	/* ---------------------------------------------------------------------
	 * Dates
	 * ------------------------------------------------------------------ */

	public static function meta_true( $value ) {
		return in_array( strtolower( trim( (string) $value ) ), array( 'true', '1', 'yes', 'on' ), true );
	}

	/**
	 * Convert a stored date (Y-m-d or legacy d-m-Y) and optional H:i time to a UTC timestamp.
	 *
	 * @return int 0 when the date is empty or invalid.
	 */
	public static function timestamp( $date, $time = '' ) {
		$date = trim( (string) $date );
		if ( '' === $date ) {
			return 0;
		}
		$time = self::normalize_time( $time );
		if ( '' === $time ) {
			$time = '00:00';
		}
		$tz = wp_timezone();
		foreach ( array( 'Y-m-d', 'd-m-Y' ) as $format ) {
			$dt     = DateTimeImmutable::createFromFormat( '!' . $format . ' H:i', $date . ' ' . $time, $tz );
			$errors = DateTimeImmutable::getLastErrors();
			$clean  = empty( $errors ) || ( 0 === (int) $errors['warning_count'] && 0 === (int) $errors['error_count'] );
			if ( $dt && $clean ) {
				return $dt->getTimestamp();
			}
		}
		return 0;
	}

	/**
	 * Normalise any supported date string to Y-m-d (or '' if invalid).
	 */
	public static function normalize_date( $date ) {
		$ts = self::timestamp( $date, '00:00' );
		return $ts ? wp_date( 'Y-m-d', $ts ) : '';
	}

	/**
	 * Normalise a time string to H:i (or '' if invalid).
	 */
	public static function normalize_time( $time ) {
		$time = trim( (string) $time );
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $m ) ) {
			return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
		}
		return '';
	}

	public static function arrival_timestamp( $product_id ) {
		return self::timestamp(
			get_post_meta( $product_id, '_coming_soon_date', true ),
			get_post_meta( $product_id, '_coming_soon_time', true )
		);
	}

	public static function arrival_text( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id ) {
			return '';
		}
		$ts = self::arrival_timestamp( $product_id );
		if ( ! $ts ) {
			return '';
		}
		$has_time = '' !== self::normalize_time( get_post_meta( $product_id, '_coming_soon_time', true ) );
		$format   = get_option( 'date_format' ) . ( $has_time ? ' ' . get_option( 'time_format' ) : '' );
		return wp_date( $format, $ts );
	}

	/* ---------------------------------------------------------------------
	 * Coming soon evaluation
	 * ------------------------------------------------------------------ */

	/**
	 * Is the given product / variation currently "coming soon"?
	 * Pure function of stored data: it never writes anything.
	 */
	public static function is_coming_soon( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id ) {
			return false;
		}
		if ( ! isset( self::$cache[ $product_id ] ) ) {
			$result                    = self::evaluate( $product_id );
			self::$cache[ $product_id ] = (bool) apply_filters( 'woo_cs_is_coming_soon', $result, $product_id );
		}
		return self::$cache[ $product_id ];
	}

	private static function evaluate( $product_id ) {
		if ( 'coming_soon' === get_post_status( $product_id ) ) {
			return true; // Legacy custom post status.
		}

		// A variation inherits the status of its parent product.
		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$parent = wp_get_post_parent_id( $product_id );
			if ( $parent && self::is_coming_soon( $parent ) ) {
				return true;
			}
		}

		// Stock based availability overrides the manual switch.
		if ( self::flag( 'stock_based' ) && 'yes' === get_post_meta( $product_id, '_wcs_stock_based', true ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				$threshold = (int) get_post_meta( $product_id, '_wcs_stock_threshold', true );
				if ( $product->get_manage_stock() ) {
					$available = (int) $product->get_stock_quantity() > $threshold;
				} else {
					$available = 'instock' === $product->get_stock_status();
				}
				return ! $available;
			}
		}

		if ( ! self::meta_true( get_post_meta( $product_id, '_coming_soon', true ) ) ) {
			return false;
		}

		// An arrival date in the past means the product has arrived.
		$ts = self::arrival_timestamp( $product_id );
		if ( $ts && $ts <= time() ) {
			return false;
		}

		return true;
	}
}
