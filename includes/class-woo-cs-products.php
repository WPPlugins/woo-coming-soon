<?php
/**
 * Storefront behaviour for coming soon products.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Products {

	/** @var bool Prevents the notice from printing twice. */
	private $notice_printed = false;

	public function __construct() {
		// Purchasing.
		add_filter( 'woocommerce_is_purchasable', array( $this, 'purchasable' ), 20, 2 );
		add_filter( 'woocommerce_variation_is_purchasable', array( $this, 'purchasable' ), 20, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 4 );

		// Shop loop / blocks.
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'loop_button' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'button_url' ), 20, 2 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'price_html' ), 20, 2 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'print_badge' ), 9 );
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'print_badge' ), 9 );

		// Single product.
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 20, 3 );
		add_action( 'wp', array( $this, 'setup_single_product' ) );
		add_filter( 'render_block', array( $this, 'filter_block' ), 10, 2 );
		add_filter( 'body_class', array( $this, 'body_class' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/* ---------------------------------------------------------------------
	 * Purchasing
	 * ------------------------------------------------------------------ */

	public function purchasable( $purchasable, $product ) {
		if ( ! $purchasable || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return $purchasable;
		}
		return ! Woo_CS_Helpers::is_coming_soon( $product->get_id() );
	}

	/**
	 * Hard stop for direct ?add-to-cart= URLs and any custom add-to-cart code.
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity = 1, $variation_id = 0 ) {
		if ( ! $passed ) {
			return $passed;
		}
		foreach ( array( absint( $product_id ), absint( $variation_id ) ) as $id ) {
			if ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) {
				if ( function_exists( 'wc_add_notice' ) ) {
					wc_add_notice( wp_strip_all_tags( Woo_CS_Helpers::notice_message( $id ) ), 'error' );
				}
				return false;
			}
		}
		return $passed;
	}

	/* ---------------------------------------------------------------------
	 * Shop loop
	 * ------------------------------------------------------------------ */

	private function product_id( $product ) {
		return ( is_object( $product ) && method_exists( $product, 'get_id' ) ) ? (int) $product->get_id() : 0;
	}

	public function loop_button( $html, $product ) {
		$id = $this->product_id( $product );
		if ( ! $id || ! Woo_CS_Helpers::is_coming_soon( $id ) ) {
			return $html;
		}
		return sprintf(
			'<a href="%1$s" rel="nofollow" class="button wp-element-button woo_cs_button">%2$s</a>',
			esc_url( get_permalink( $id ) ),
			esc_html( Woo_CS_Helpers::button_text() )
		);
	}

	public function button_text( $text, $product ) {
		$id = $this->product_id( $product );
		return ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) ? Woo_CS_Helpers::button_text() : $text;
	}

	public function button_url( $url, $product ) {
		$id = $this->product_id( $product );
		return ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) ? get_permalink( $id ) : $url;
	}

	public function price_html( $price, $product ) {
		if ( ! Woo_CS_Helpers::flag( 'hide_price' ) || is_admin() ) {
			return $price;
		}
		$id = $this->product_id( $product );
		return ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) ? '' : $price;
	}

	public function print_badge() {
		if ( ! Woo_CS_Helpers::flag( 'show_badge' ) ) {
			return;
		}
		$id = get_the_ID();
		if ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) {
			echo '<span class="woo_cs_badge">' . esc_html( Woo_CS_Helpers::button_text() ) . '</span>';
		}
	}

	/* ---------------------------------------------------------------------
	 * Single product
	 * ------------------------------------------------------------------ */

	public function setup_single_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		add_action( Woo_CS_Helpers::notice_position(), array( $this, 'print_notice' ), 10 );

		$id = get_queried_object_id();
		if ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) {
			// Remove the add to cart form (simple, variable, grouped...) server side.
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		}
	}

	public function body_class( $classes ) {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$id = get_queried_object_id();
			if ( $id && Woo_CS_Helpers::is_coming_soon( $id ) ) {
				$classes[] = 'woo-cs-coming-soon';
			}
		}
		return $classes;
	}

	/**
	 * Notice markup. Every dynamic part is escaped/kses-filtered when built;
	 * add-ons extend it through the `woo_cs_notice_html` filter.
	 */
	public function notice_html( $product_id ) {
		$html = '<div class="woo_csn_notices" role="status"><strong>' . Woo_CS_Helpers::notice_message( $product_id ) . '</strong></div>';
		return (string) apply_filters( 'woo_cs_notice_html', $html, $product_id );
	}

	public function print_notice() {
		if ( $this->notice_printed ) {
			return;
		}
		$id = get_the_ID();
		if ( ! $id ) {
			$id = get_queried_object_id();
		}
		if ( ! $id || ! Woo_CS_Helpers::is_coming_soon( $id ) ) {
			return;
		}
		$this->notice_printed = true;
		echo $this->notice_html( $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in notice_html().
	}

	/**
	 * Block themes: replace the Add to Cart Form block with the notice.
	 */
	public function filter_block( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'woocommerce/add-to-cart-form' !== $block['blockName'] ) {
			return $content;
		}
		$id = get_the_ID();
		if ( ! $id || ! Woo_CS_Helpers::is_coming_soon( $id ) || 'product' !== get_post_type( $id ) ) {
			return $content;
		}
		if ( $this->notice_printed ) {
			return '';
		}
		$this->notice_printed = true;
		return $this->notice_html( $id );
	}

	/**
	 * Variation level message (shown by WooCommerce's own variation script).
	 */
	public function variation_data( $data, $product, $variation ) {
		$variation_id = is_object( $variation ) && method_exists( $variation, 'get_id' ) ? (int) $variation->get_id() : 0;
		if ( $variation_id && Woo_CS_Helpers::is_coming_soon( $variation_id ) ) {
			$data['is_purchasable']    = false;
			$data['woo_cs']            = true;
			$data['availability_html'] = '<div class="woo_csn_notices"><strong>' . Woo_CS_Helpers::notice_message( $variation_id ) . '</strong></div>';
		}
		return $data;
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	public function enqueue() {
		wp_enqueue_style( 'woo-cs-front', WOO_CS_URL . 'assets/css/front.css', array(), WOO_CS_VERSION );
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_add_inline_style( 'woo-cs-front', Woo_CS_Helpers::custom_css() );
		}
	}
}
