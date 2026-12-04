<?php
/**
 * Exposes Coming Soon as custom fields of the WooCommerce REST API, so it can be
 * edited from the official WooCommerce mobile apps (Custom Fields section).
 *
 * The stored keys stay private (_coming_soon, _coming_soon_date, _coming_soon_time),
 * because WooCommerce hides underscore-prefixed meta from the API. This class adds
 * three virtual, always-present custom fields to every product response and maps
 * them back to the private keys on save:
 *
 *   coming_soon       yes / no
 *   coming_soon_date  YYYY-MM-DD (empty = no arrival date)
 *   coming_soon_time  HH:MM      (empty = no arrival time)
 *
 * Authentication and permissions are WooCommerce's own: only users who may edit
 * the product can change these fields. Nothing is registered outside WooCommerce.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Rest {

	const KEYS = array( 'coming_soon', 'coming_soon_date', 'coming_soon_time' );

	public function __construct() {
		add_filter( 'woocommerce_rest_prepare_product_object', array( $this, 'add_fields' ), 10, 3 );
		add_filter( 'woocommerce_rest_pre_insert_product_object', array( $this, 'save_fields' ), 10, 3 );
		add_action( 'woocommerce_rest_insert_product_object', array( $this, 'after_save' ), 10, 3 );
	}

	/**
	 * Add the three fields to the meta_data array of a product response.
	 *
	 * @param WP_REST_Response $response Response.
	 * @param WC_Product       $product  Product.
	 */
	public function add_fields( $response, $product ) {
		if ( ! $response instanceof WP_REST_Response || ! $product instanceof WC_Product ) {
			return $response;
		}
		$data = $response->get_data();
		if ( ! is_array( $data ) ) {
			return $response;
		}

		$id   = $product->get_id();
		$meta = isset( $data['meta_data'] ) && is_array( $data['meta_data'] ) ? $data['meta_data'] : array();

		// Drop stray public copies of these keys so the app never shows duplicates.
		$meta = array_values(
			array_filter(
				$meta,
				static function ( $item ) {
					$key = is_object( $item ) && method_exists( $item, 'get_data' ) ? ( $item->get_data()['key'] ?? '' ) : ( $item['key'] ?? '' );
					return ! in_array( $key, Woo_CS_Rest::KEYS, true );
				}
			)
		);

		$on   = Woo_CS_Helpers::meta_true( $product->get_meta( '_coming_soon', true, 'edit' ) );
		$date = Woo_CS_Helpers::normalize_date( $product->get_meta( '_coming_soon_date', true, 'edit' ) );
		$time = Woo_CS_Helpers::normalize_time( $product->get_meta( '_coming_soon_time', true, 'edit' ) );

		$values = array(
			'coming_soon'      => $on ? 'yes' : 'no',
			'coming_soon_date' => $date,
			'coming_soon_time' => $time,
		);
		foreach ( $values as $key => $value ) {
			$meta[] = array(
				'id'    => $this->meta_id( $product, '_' . $key ),
				'key'   => $key,
				'value' => $value,
			);
		}

		$data['meta_data'] = $meta;
		$response->set_data( $data );
		return $response;
	}

	/**
	 * Read the three fields from the request and store them in the private keys.
	 *
	 * @param WC_Product      $product  Product about to be saved.
	 * @param WP_REST_Request $request  Request.
	 * @param bool            $creating True when creating.
	 */
	public function save_fields( $product, $request, $creating ) {
		if ( ! $product instanceof WC_Product || ! $request instanceof WP_REST_Request ) {
			return $product;
		}
		$items = $request->get_param( 'meta_data' );
		if ( ! is_array( $items ) ) {
			return $product;
		}

		$incoming = array();
		foreach ( $items as $item ) {
			if ( is_array( $item ) && isset( $item['key'] ) && in_array( $item['key'], self::KEYS, true ) ) {
				$incoming[ $item['key'] ] = isset( $item['value'] ) && is_scalar( $item['value'] ) ? trim( (string) $item['value'] ) : '';
			}
		}
		if ( ! $incoming ) {
			return $product;
		}

		// WooCommerce already queued these as public meta: remove that copy.
		foreach ( self::KEYS as $key ) {
			$product->delete_meta_data( $key );
		}

		if ( isset( $incoming['coming_soon'] ) ) {
			$product->update_meta_data( '_coming_soon', Woo_CS_Helpers::meta_true( $incoming['coming_soon'] ) ? 'true' : 'false' );
		}

		if ( isset( $incoming['coming_soon_date'] ) ) {
			$date = Woo_CS_Helpers::normalize_date( $incoming['coming_soon_date'] );
			if ( '' === $date ) {
				$product->delete_meta_data( '_coming_soon_date' );
				$product->delete_meta_data( '_coming_soon_time' );
			} else {
				$product->update_meta_data( '_coming_soon_date', $date );
			}
		}

		if ( isset( $incoming['coming_soon_time'] ) && '' !== Woo_CS_Helpers::normalize_date( $product->get_meta( '_coming_soon_date', true, 'edit' ) ) ) {
			$time = Woo_CS_Helpers::normalize_time( $incoming['coming_soon_time'] );
			if ( '' === $time ) {
				$product->delete_meta_data( '_coming_soon_time' );
			} else {
				$product->update_meta_data( '_coming_soon_time', $time );
			}
		}

		return $product;
	}

	/**
	 * Refresh caches and the release schedule once the product is saved.
	 */
	public function after_save( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		Woo_CS_Helpers::flush_cache();
		Woo_CS_Cron::schedule_release( $product->get_id() );
	}

	private function meta_id( $product, $key ) {
		foreach ( $product->get_meta_data() as $meta ) {
			$d = $meta->get_data();
			if ( isset( $d['key'], $d['id'] ) && $key === $d['key'] ) {
				return (int) $d['id'];
			}
		}
		return 0;
	}
}
