<?php
/**
 * Exposes Coming Soon as plain custom fields (no leading underscore) in the WooCommerce REST API,
 * so they can be edited from the WooCommerce mobile apps (Custom Fields).
 *
 * Keys: coming_soon (yes/no), coming_soon_date (YYYY-MM-DD), coming_soon_time (HH:MM).
 * Writes go through the normal WooCommerce REST permission check, plus edit_post on the product.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Rest {

	const MAP = array(
		'coming_soon'      => '_coming_soon',
		'coming_soon_date' => '_coming_soon_date',
		'coming_soon_time' => '_coming_soon_time',
	);

	public function __construct() {
		add_filter( 'woocommerce_rest_prepare_product_object', array( $this, 'add_fields' ), 10, 2 );
		add_action( 'woocommerce_rest_insert_product_object', array( $this, 'save_fields' ), 20, 2 );
	}

	public function add_fields( $response, $product ) {
		if ( ! $response instanceof WP_REST_Response || ! $product instanceof WC_Product ) {
			return $response;
		}
		$id = $product->get_id();
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return $response;
		}
		$data = $response->get_data();
		if ( ! isset( $data['meta_data'] ) || ! is_array( $data['meta_data'] ) ) {
			$data['meta_data'] = array();
		}
		$on = Woo_CS_Helpers::meta_true( get_post_meta( $id, '_coming_soon', true ) );
		$data['meta_data'][] = array( 'id' => 0, 'key' => 'coming_soon', 'value' => $on ? 'yes' : 'no' );
		$data['meta_data'][] = array( 'id' => 0, 'key' => 'coming_soon_date', 'value' => Woo_CS_Helpers::normalize_date( get_post_meta( $id, '_coming_soon_date', true ) ) );
		$data['meta_data'][] = array( 'id' => 0, 'key' => 'coming_soon_time', 'value' => Woo_CS_Helpers::normalize_time( get_post_meta( $id, '_coming_soon_time', true ) ) );
		$response->set_data( $data );
		return $response;
	}

	public function save_fields( $product, $request ) {
		$id   = $product->get_id();
		$meta = $request->get_param( 'meta_data' );
		if ( ! $id || ! is_array( $meta ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$found = array();
		foreach ( $meta as $item ) {
			if ( is_array( $item ) && isset( $item['key'], $item['value'] ) && isset( self::MAP[ $item['key'] ] ) ) {
				$found[ $item['key'] ] = is_scalar( $item['value'] ) ? sanitize_text_field( (string) $item['value'] ) : '';
			}
		}
		if ( ! $found ) {
			return;
		}

		if ( isset( $found['coming_soon'] ) ) {
			$on = in_array( strtolower( $found['coming_soon'] ), array( '1', 'yes', 'true', 'on' ), true );
			update_post_meta( $id, '_coming_soon', $on ? 'true' : 'false' );
		}
		if ( isset( $found['coming_soon_date'] ) ) {
			$date = Woo_CS_Helpers::normalize_date( $found['coming_soon_date'] );
			if ( '' === $date ) {
				delete_post_meta( $id, '_coming_soon_date' );
				delete_post_meta( $id, '_coming_soon_time' );
			} else {
				update_post_meta( $id, '_coming_soon_date', $date );
				$time = isset( $found['coming_soon_time'] ) ? Woo_CS_Helpers::normalize_time( $found['coming_soon_time'] ) : (string) get_post_meta( $id, '_coming_soon_time', true );
				update_post_meta( $id, '_coming_soon_time', $time );
			}
		} elseif ( isset( $found['coming_soon_time'] ) ) {
			update_post_meta( $id, '_coming_soon_time', Woo_CS_Helpers::normalize_time( $found['coming_soon_time'] ) );
		}

		// WooCommerce saved the public keys as real meta; remove them so only the protected keys remain.
		foreach ( array_keys( self::MAP ) as $key ) {
			delete_post_meta( $id, $key );
		}

		Woo_CS_Helpers::flush_cache();
		Woo_CS_Cron::schedule_release( $id );
	}
}
