<?php
/**
 * Activation, deactivation and migration from legacy (< 2.0) installs.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Upgrade {

	const VERSION_OPTION = 'woo_cs_version';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 5 );
		add_action( 'admin_init', array( 'Woo_CS_Cron', 'ensure_scheduled' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_restore_index' ) );
	}

	public static function activate() {
		if ( false === get_option( Woo_CS_Helpers::OPTION ) ) {
			add_option( Woo_CS_Helpers::OPTION, array( 'arrival_date' => '1' ) );
		}
		Woo_CS_Cron::ensure_scheduled();
	}

	public static function deactivate() {
		Woo_CS_Cron::unschedule_all();
	}

	public static function maybe_upgrade() {
		$installed = get_option( self::VERSION_OPTION );
		if ( WOO_CS_VERSION === $installed ) {
			return;
		}
		self::run( $installed );
		update_option( self::VERSION_OPTION, WOO_CS_VERSION, false );
	}

	private static function run( $from ) {
		Woo_CS_Cron::ensure_scheduled();

		if ( false === $from ) {
			// Either a fresh install or an upgrade from a pre-2.0 release (which never stored a version).
			self::remove_legacy_credentials();
			self::schedule_existing_releases();
		}

		do_action( 'woo_cs_upgraded', $from, WOO_CS_VERSION );
	}

	/**
	 * Versions before 2.0 shipped an unauthenticated REST API for a companion
	 * mobile app. Remove the credentials it generated.
	 */
	private static function remove_legacy_credentials() {
		delete_option( 'woo_cs_qrcode_hash' );
		delete_option( str_replace( ' ', '_', get_bloginfo( 'name' ) ) . '_login_key' );
	}

	/**
	 * Old versions (together with the Chameleon plugin) could overwrite the
	 * site's root index.php. Put the stock WordPress file back if we find it.
	 * Runs once, on the first admin request by an administrator.
	 */
	public static function maybe_restore_index() {
		if ( get_option( 'woo_cs_index_checked' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( 'woo_cs_index_checked', 1, false );
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$home = wp_normalize_path( trailingslashit( get_home_path() ) );
		if ( $home !== wp_normalize_path( ABSPATH ) ) {
			return; // Non-standard layout: leave it alone.
		}
		$file = $home . 'index.php';
		if ( ! is_readable( $file ) || ! is_writable( $file ) || filesize( $file ) > 4096 ) {
			return;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $file );
		if ( false === $contents || false === strpos( $contents, 'woo_cs_function_frontend' ) ) {
			return;
		}
		$stock  = "<?php\n";
		$stock .= "/**\n * Front to the WordPress application. This file doesn't do anything, but loads\n * wp-blog-header.php which does and tells WordPress to load the theme.\n *\n * @package WordPress\n */\n\n";
		$stock .= "/**\n * Tells WordPress to load the WordPress theme and output it.\n *\n * @var bool\n */\n";
		$stock .= "define( 'WP_USE_THEMES', true );\n\n";
		$stock .= "/** Loads the WordPress Environment and Template */\n";
		$stock .= "require __DIR__ . '/wp-blog-header.php';\n";
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $file, $stock );
	}

	/**
	 * Create exact-time release events for products that already have an arrival date.
	 */
	private static function schedule_existing_releases() {
		$ids = get_posts(
			array(
				'post_type'        => array( 'product', 'product_variation' ),
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'posts_per_page'   => 500,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off migration.
				'meta_query'       => array(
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
			Woo_CS_Cron::schedule_release( $id );
		}
	}
}
