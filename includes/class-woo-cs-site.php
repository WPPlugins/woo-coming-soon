<?php
/**
 * Site-wide "coming soon" / maintenance page.
 *
 * Works entirely through the template_redirect hook: no core file is modified.
 * Visitors get a proper 503 + noindex response so search engines do not
 * index the placeholder page.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Site {

	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_render' ), 0 );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function options() {
		$saved = get_option( Woo_CS_Helpers::SITE_OPTION, array() );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			array(
				'enabled'    => 0,
				'title'      => '',
				'message'    => '',
				'bg_color'   => '#111827',
				'text_color' => '#ffffff',
				'bg_image'   => 0,
				'logo'       => 0,
				'http_503'   => 1,
			)
		);
	}

	public static function is_enabled() {
		$options = self::options();
		return ! empty( $options['enabled'] );
	}

	private function should_block() {
		if ( ! self::is_enabled() ) {
			return false;
		}
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_robots() || is_favicon() || is_customize_preview() ) {
			return false;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		$cap = apply_filters( 'woo_cs_site_bypass_cap', 'edit_posts' );
		if ( is_user_logged_in() && current_user_can( $cap ) ) {
			return false;
		}
		/**
		 * Let add-ons (preview links, IP allow-lists...) skip the placeholder page.
		 */
		if ( apply_filters( 'woo_cs_site_bypass', false ) ) {
			return false;
		}
		return true;
	}

	public function maybe_render() {
		if ( ! $this->should_block() ) {
			return;
		}
		$o = self::options();

		if ( ! headers_sent() ) {
			if ( ! empty( $o['http_503'] ) ) {
				status_header( 503 );
				header( 'Retry-After: 3600' );
			} else {
				status_header( 200 );
			}
			nocache_headers();
			header( 'X-Robots-Tag: noindex, nofollow', true );
			header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		}

		include WOO_CS_PATH . 'templates/site-coming-soon.php';
		exit;
	}

	public function admin_bar( $bar ) {
		if ( ! self::is_enabled() || ! current_user_can( Woo_CS_Helpers::cap() ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'woo-cs-site',
				'title' => '<span class="ab-icon dashicons dashicons-clock" style="font-family:dashicons;margin-top:2px;"></span> ' . esc_html__( 'Coming Soon mode is ON', 'woo-coming-soon' ),
				'href'  => Woo_CS_Helpers::settings_url( 'site' ),
			)
		);
	}
}
