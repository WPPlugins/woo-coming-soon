<?php
/**
 * Plugin Name:       Products Coming Soon for WooCommerce
 * Plugin URI:        https://androidbubble.com/blog/wordpress/plugins/woo-coming-soon
 * Description:       Mark WooCommerce products as "Coming Soon", release them automatically on a date or by stock level, and put your whole site in Coming Soon mode.
 * Version:           2.0.4
 * Requires at least: 6.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Fahad Mahmood
 * Author URI:        https://www.androidbubbles.com
 * Text Domain:       woo-coming-soon
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * WC requires at least: 7.0
 *
 * Products Coming Soon for WooCommerce is free software: you can redistribute it
 * and/or modify it under the terms of the GNU General Public License as published
 * by the Free Software Foundation, either version 2 of the License, or any later
 * version. It is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
 * PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * NOTE: this file must stay named index.php. Existing installations reference
 * "woo-coming-soon/index.php" in their active plugins list.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WOO_CS_VERSION', '2.0.4' );
define( 'WOO_CS_FILE', __FILE__ );
define( 'WOO_CS_PATH', plugin_dir_path( __FILE__ ) );
define( 'WOO_CS_URL', plugin_dir_url( __FILE__ ) );
define( 'WOO_CS_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Plug and play Pro: if the pro/ directory exists, Pro features are loaded.
 * Without it (e.g. the WordPress.org build) only the free features run.
 */
define( 'WOO_CS_PRO', is_readable( WOO_CS_PATH . 'pro/woo_cs_pro.php' ) );

require_once WOO_CS_PATH . 'includes/class-woo-cs-helpers.php';
require_once WOO_CS_PATH . 'includes/class-woo-cs-cron.php';
require_once WOO_CS_PATH . 'includes/class-woo-cs-upgrade.php';
require_once WOO_CS_PATH . 'includes/class-woo-cs-products.php';
require_once WOO_CS_PATH . 'includes/class-woo-cs-site.php';
require_once WOO_CS_PATH . 'includes/class-woo-cs-rest.php';

if ( is_admin() ) {
	require_once WOO_CS_PATH . 'includes/class-woo-cs-product-admin.php';
	require_once WOO_CS_PATH . 'includes/class-woo-cs-admin.php';
}

register_activation_hook( __FILE__, array( 'Woo_CS_Upgrade', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Woo_CS_Upgrade', 'deactivate' ) );

// Declare compatibility with WooCommerce High-Performance Order Storage and Cart/Checkout blocks.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WOO_CS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WOO_CS_FILE, true );
		}
	}
);

/**
 * Boot the plugin once all plugins (including WooCommerce) are loaded.
 */
function woo_cs_boot() {
	load_plugin_textdomain( 'woo-coming-soon', false, dirname( WOO_CS_BASENAME ) . '/languages' );

	Woo_CS_Cron::init();
	Woo_CS_Upgrade::init();
	new Woo_CS_Site();

	if ( Woo_CS_Helpers::wc_active() ) {
		new Woo_CS_Products();
		new Woo_CS_Rest();
		add_action( 'init', 'woo_cs_register_legacy_status' );
	}

	if ( is_admin() ) {
		new Woo_CS_Admin();
		if ( Woo_CS_Helpers::wc_active() ) {
			new Woo_CS_Product_Admin();
		}
	}

	if ( WOO_CS_PRO ) {
		require_once WOO_CS_PATH . 'pro/woo_cs_pro.php';
	}
}
add_action( 'plugins_loaded', 'woo_cs_boot', 20 );

/**
 * Products saved by older versions may carry the custom "coming_soon" post
 * status. Keep it registered so they keep working.
 */
function woo_cs_register_legacy_status() {
	register_post_status(
		'coming_soon',
		array(
			'label'                     => Woo_CS_Helpers::button_text(),
			'public'                    => true,
			'exclude_from_search'       => true,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of products */
			'label_count'               => _n_noop( 'Coming Soon <span class="count">(%s)</span>', 'Coming Soon <span class="count">(%s)</span>', 'woo-coming-soon' ),
		)
	);
}
