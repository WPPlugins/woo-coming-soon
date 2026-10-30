<?php
/**
 * Settings screens.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Admin {

	const GROUP_PRODUCTS = 'woo_cs_products_group';
	const GROUP_SITE     = 'woo_cs_site_group';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . WOO_CS_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_notices', array( $this, 'site_mode_notice' ) );
		add_action( 'update_option_' . Woo_CS_Helpers::OPTION, array( 'Woo_CS_Helpers', 'flush_cache' ) );
		add_action( 'add_option_' . Woo_CS_Helpers::OPTION, array( 'Woo_CS_Helpers', 'flush_cache' ) );
	}

	/* ---------------------------------------------------------------------
	 * Menus and links
	 * ------------------------------------------------------------------ */

	public function menu() {
		$cap = Woo_CS_Helpers::cap();
		if ( Woo_CS_Helpers::wc_active() ) {
			add_submenu_page(
				'woocommerce',
				__( 'Products Coming Soon', 'woo-coming-soon' ),
				__( 'Coming Soon', 'woo-coming-soon' ),
				$cap,
				'woo_cs_settings',
				array( $this, 'render' )
			);
		}
		add_options_page(
			__( 'Coming Soon', 'woo-coming-soon' ),
			__( 'Coming Soon', 'woo-coming-soon' ),
			$cap,
			'woo_cs_general',
			array( $this, 'render' )
		);
	}

	public function action_links( $links ) {
		$extra = array( '<a href="' . esc_url( Woo_CS_Helpers::settings_url() ) . '">' . esc_html__( 'Settings', 'woo-coming-soon' ) . '</a>' );
		if ( ! Woo_CS_Helpers::is_pro() ) {
			$extra[] = '<a href="' . esc_url( Woo_CS_Helpers::premium_url() ) . '" target="_blank" rel="noopener" style="font-weight:600;color:#b32d2e;">' . esc_html__( 'Go Pro', 'woo-coming-soon' ) . '</a>';
		}
		return array_merge( $extra, $links );
	}

	public function site_mode_notice() {
		if ( ! Woo_CS_Site::is_enabled() || ! current_user_can( Woo_CS_Helpers::cap() ) || $this->is_our_screen() ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		printf(
			/* translators: %s: link to settings */
			esc_html__( 'Your site is in Coming Soon mode: visitors who are not logged in see a placeholder page. %s', 'woo-coming-soon' ),
			'<a href="' . esc_url( Woo_CS_Helpers::settings_url( 'site' ) ) . '">' . esc_html__( 'Manage', 'woo-coming-soon' ) . '</a>'
		);
		echo '</p></div>';
	}

	private function is_our_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only identifies the current screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return in_array( $page, array( 'woo_cs_settings', 'woo_cs_general' ), true );
	}

	public function enqueue() {
		if ( ! $this->is_our_screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'woo-cs-admin', WOO_CS_URL . 'assets/css/admin.css', array(), WOO_CS_VERSION );
		wp_enqueue_script( 'woo-cs-admin', WOO_CS_URL . 'assets/js/admin.js', array( 'jquery' ), WOO_CS_VERSION, true );
		wp_localize_script(
			'woo-cs-admin',
			'wooCsAdmin',
			array(
				'legacyStatus' => false,
				'label'        => '',
				'chooseImage'  => __( 'Choose image', 'woo-coming-soon' ),
				'useImage'     => __( 'Use this image', 'woo-coming-soon' ),
			)
		);
		do_action( 'woo_cs_enqueue_admin' );
	}

	/* ---------------------------------------------------------------------
	 * Settings API
	 * ------------------------------------------------------------------ */

	public function register_settings() {
		register_setting(
			self::GROUP_PRODUCTS,
			Woo_CS_Helpers::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_product_options' ),
				'default'           => array(),
			)
		);
		register_setting(
			self::GROUP_SITE,
			Woo_CS_Helpers::SITE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_site_options' ),
				'default'           => array(),
			)
		);
		add_filter( 'option_page_capability_' . self::GROUP_PRODUCTS, array( 'Woo_CS_Helpers', 'cap' ) );
		add_filter( 'option_page_capability_' . self::GROUP_SITE, array( 'Woo_CS_Helpers', 'cap' ) );
	}

	public function sanitize_product_options( $input ) {
		$in  = is_array( $input ) ? $input : array();
		$out = array();

		$out['product_page_text']  = isset( $in['product_page_text'] ) ? wp_kses_post( trim( (string) $in['product_page_text'] ) ) : '';
		$out['product_page_style'] = isset( $in['product_page_style'] ) ? trim( wp_strip_all_tags( (string) $in['product_page_style'] ) ) : '';
		$out['product_page_edit']  = isset( $in['product_page_edit'] ) ? sanitize_text_field( (string) $in['product_page_edit'] ) : '';

		$position                     = isset( $in['product_page_position'] ) ? sanitize_text_field( (string) $in['product_page_position'] ) : '';
		$out['product_page_position'] = array_key_exists( $position, Woo_CS_Helpers::positions() ) ? $position : '';

		foreach ( array( 'arrival_date', 'stock_based', 'hide_price', 'show_badge' ) as $flag ) {
			if ( ! empty( $in[ $flag ] ) ) {
				$out[ $flag ] = '1';
			}
		}
		return $out;
	}

	public function sanitize_site_options( $input ) {
		$in  = is_array( $input ) ? $input : array();
		$out = array(
			'enabled'    => ! empty( $in['enabled'] ) ? 1 : 0,
			'http_503'   => ! empty( $in['http_503'] ) ? 1 : 0,
			'title'      => isset( $in['title'] ) ? sanitize_text_field( (string) $in['title'] ) : '',
			'message'    => isset( $in['message'] ) ? wp_kses_post( trim( (string) $in['message'] ) ) : '',
			'bg_color'   => '#111827',
			'text_color' => '#ffffff',
			'bg_image'   => 0,
			'logo'       => 0,
		);
		if ( isset( $in['bg_color'] ) && sanitize_hex_color( (string) $in['bg_color'] ) ) {
			$out['bg_color'] = sanitize_hex_color( (string) $in['bg_color'] );
		}
		if ( isset( $in['text_color'] ) && sanitize_hex_color( (string) $in['text_color'] ) ) {
			$out['text_color'] = sanitize_hex_color( (string) $in['text_color'] );
		}
		foreach ( array( 'bg_image', 'logo' ) as $image_key ) {
			$attachment_id = isset( $in[ $image_key ] ) ? absint( $in[ $image_key ] ) : 0;
			if ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) {
				$out[ $image_key ] = $attachment_id;
			}
		}
		return apply_filters( 'woo_cs_sanitize_site_options', $out, $in );
	}

	/* ---------------------------------------------------------------------
	 * Page rendering
	 * ------------------------------------------------------------------ */

	private function tabs() {
		if ( ! Woo_CS_Helpers::wc_active() ) {
			return array( 'site' => __( 'Site Coming Soon', 'woo-coming-soon' ) );
		}
		$tabs = array(
			'overview' => __( 'Overview', 'woo-coming-soon' ),
			'products' => __( 'Products', 'woo-coming-soon' ),
			'site'     => __( 'Site Coming Soon', 'woo-coming-soon' ),
		);
		$tabs = apply_filters( 'woo_cs_settings_tabs', $tabs );
		if ( ! Woo_CS_Helpers::is_pro() ) {
			$tabs['pro'] = __( 'Go Pro', 'woo-coming-soon' );
		}
		return $tabs;
	}

	public function render() {
		if ( ! current_user_can( Woo_CS_Helpers::cap() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'woo-coming-soon' ) );
		}
		$tabs = $this->tabs();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- navigation only.
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'woo_cs_settings';
		$default = ( 'woo_cs_general' === $page || ! Woo_CS_Helpers::wc_active() ) ? 'site' : 'overview';
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $default;
		// phpcs:enable
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = key( $tabs );
		}
		?>
		<div class="wrap woo-cs-wrap">
			<h1 class="woo-cs-title">
				<span class="dashicons dashicons-clock" aria-hidden="true"></span>
				<?php esc_html_e( 'Products Coming Soon', 'woo-coming-soon' ); ?>
				<span class="woo-cs-version">v<?php echo esc_html( WOO_CS_VERSION ); ?></span>
				<?php if ( Woo_CS_Helpers::is_pro() ) : ?>
					<span class="woo-cs-badge-pro">PRO</span>
				<?php endif; ?>
			</h1>

			<?php if ( ! Woo_CS_Helpers::wc_active() ) : ?>
				<div class="notice notice-info inline"><p>
					<?php esc_html_e( 'Install and activate WooCommerce to unlock the product features. Site-wide Coming Soon mode works without it.', 'woo-coming-soon' ); ?>
				</p></div>
			<?php endif; ?>

			<?php settings_errors(); ?>

			<nav class="nav-tab-wrapper woo-cs-tabs">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="nav-tab <?php echo $slug === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $slug, menu_page_url( $page, false ) ) ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="woo-cs-panel">
				<?php
				switch ( $tab ) {
					case 'overview':
						$this->tab_overview();
						break;
					case 'products':
						$this->tab_products();
						break;
					case 'site':
						$this->tab_site();
						break;
					case 'pro':
						$this->tab_pro();
						break;
					default:
						do_action( 'woo_cs_render_tab_' . $tab );
				}
				?>
			</div>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Tabs
	 * ------------------------------------------------------------------ */

	private function upcoming_releases( $limit = 8 ) {
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin overview only.
				'meta_query'     => array(
					array(
						'key'   => '_coming_soon',
						'value' => 'true',
					),
				),
			)
		);
		$rows = array();
		foreach ( $ids as $id ) {
			$rows[] = array(
				'id' => $id,
				'ts' => Woo_CS_Helpers::arrival_timestamp( $id ),
			);
		}
		usort(
			$rows,
			function ( $a, $b ) {
				if ( $a['ts'] === $b['ts'] ) {
					return 0;
				}
				if ( ! $a['ts'] ) {
					return 1;
				}
				if ( ! $b['ts'] ) {
					return -1;
				}
				return $a['ts'] < $b['ts'] ? -1 : 1;
			}
		);
		return array(
			'total' => count( $rows ),
			'rows'  => array_slice( $rows, 0, $limit ),
		);
	}

	private function tab_overview() {
		$data = $this->upcoming_releases();
		$list = admin_url( 'edit.php?post_type=product&woo_cs_filter=yes' );
		?>
		<div class="woo-cs-cards">
			<div class="woo-cs-card">
				<span class="woo-cs-stat"><?php echo esc_html( number_format_i18n( $data['total'] ) ); ?></span>
				<span class="woo-cs-stat-label"><?php esc_html_e( 'Coming soon products', 'woo-coming-soon' ); ?></span>
				<a href="<?php echo esc_url( $list ); ?>"><?php esc_html_e( 'View in product list', 'woo-coming-soon' ); ?></a>
			</div>
			<div class="woo-cs-card">
				<span class="woo-cs-stat <?php echo Woo_CS_Site::is_enabled() ? 'is-on' : 'is-off'; ?>">
					<?php echo Woo_CS_Site::is_enabled() ? esc_html__( 'ON', 'woo-coming-soon' ) : esc_html__( 'OFF', 'woo-coming-soon' ); ?>
				</span>
				<span class="woo-cs-stat-label"><?php esc_html_e( 'Site-wide Coming Soon mode', 'woo-coming-soon' ); ?></span>
				<a href="<?php echo esc_url( Woo_CS_Helpers::settings_url( 'site' ) ); ?>"><?php esc_html_e( 'Configure', 'woo-coming-soon' ); ?></a>
			</div>
		</div>

		<h2><?php esc_html_e( 'Upcoming releases', 'woo-coming-soon' ); ?></h2>
		<?php if ( empty( $data['rows'] ) ) : ?>
			<p><?php esc_html_e( 'No products are marked as coming soon yet. Open any product and tick the Coming Soon box in the Publish panel.', 'woo-coming-soon' ); ?></p>
		<?php else : ?>
			<table class="widefat striped woo-cs-table">
				<thead><tr>
					<th><?php esc_html_e( 'Product', 'woo-coming-soon' ); ?></th>
					<th><?php esc_html_e( 'Arrival', 'woo-coming-soon' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $data['rows'] as $row ) : ?>
					<tr>
						<td>
							<a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php echo esc_html( get_the_title( $row['id'] ) ); ?></a>
						</td>
						<td>
							<?php
							$text = Woo_CS_Helpers::arrival_text( $row['id'] );
							echo $text ? esc_html( $text ) : '&mdash;';
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<p class="woo-cs-muted">
			<?php esc_html_e( 'Enjoying the plugin?', 'woo-coming-soon' ); ?>
			<a href="https://wordpress.org/support/plugin/woo-coming-soon/reviews/#new-post" target="_blank" rel="noopener"><?php esc_html_e( 'A quick review helps a lot.', 'woo-coming-soon' ); ?></a>
		</p>
		<?php
	}

	private function tab_products() {
		$o        = Woo_CS_Helpers::get_options();
		$message  = isset( $o['product_page_text'] ) ? $o['product_page_text'] : '';
		$label    = isset( $o['product_page_edit'] ) ? $o['product_page_edit'] : '';
		$position = isset( $o['product_page_position'] ) ? $o['product_page_position'] : '';
		$css      = isset( $o['product_page_style'] ) && '' !== trim( $o['product_page_style'] ) ? $o['product_page_style'] : Woo_CS_Helpers::default_style();
		$name     = Woo_CS_Helpers::OPTION;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( self::GROUP_PRODUCTS ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="woo_cs_msg"><?php esc_html_e( 'Product page message', 'woo-coming-soon' ); ?></label></th>
					<td>
						<textarea id="woo_cs_msg" name="<?php echo esc_attr( $name ); ?>[product_page_text]" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'This product is Coming Soon!', 'woo-coming-soon' ); ?>"><?php echo esc_textarea( $message ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Basic HTML is allowed. Use {date} to insert the arrival date.', 'woo-coming-soon' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="woo_cs_label"><?php esc_html_e( 'Button / label text', 'woo-coming-soon' ); ?></label></th>
					<td>
						<input type="text" id="woo_cs_label" class="regular-text" name="<?php echo esc_attr( $name ); ?>[product_page_edit]" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( 'Coming Soon', 'woo-coming-soon' ); ?>" />
						<p class="description"><?php esc_html_e( 'Replaces "Add to cart" in the shop and is used as the badge and admin label.', 'woo-coming-soon' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="woo_cs_position"><?php esc_html_e( 'Message position', 'woo-coming-soon' ); ?></label></th>
					<td>
						<select id="woo_cs_position" name="<?php echo esc_attr( $name ); ?>[product_page_position]">
							<option value=""><?php esc_html_e( 'Default', 'woo-coming-soon' ); ?></option>
							<?php foreach ( Woo_CS_Helpers::positions() as $hook => $hook_label ) : ?>
								<option value="<?php echo esc_attr( $hook ); ?>" <?php selected( $position, $hook ); ?>><?php echo esc_html( $hook_label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Block themes: the message replaces the Add to Cart Form block automatically.', 'woo-coming-soon' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Options', 'woo-coming-soon' ); ?></th>
					<td>
						<fieldset>
							<?php
							$checks = array(
								'arrival_date' => __( 'Enable arrival date & time (released automatically)', 'woo-coming-soon' ),
								'stock_based'  => __( 'Enable stock based availability', 'woo-coming-soon' ),
								'hide_price'   => __( 'Hide the price of coming soon products', 'woo-coming-soon' ),
								'show_badge'   => __( 'Show a "Coming Soon" badge on product images', 'woo-coming-soon' ),
							);
							foreach ( $checks as $key => $text ) :
								?>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( Woo_CS_Helpers::flag( $key ) ); ?> />
									<?php echo esc_html( $text ); ?>
								</label><br />
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="woo_cs_css"><?php esc_html_e( 'Message style (CSS)', 'woo-coming-soon' ); ?></label></th>
					<td>
						<textarea id="woo_cs_css" name="<?php echo esc_attr( $name ); ?>[product_page_style]" rows="9" class="large-text code"><?php echo esc_textarea( $css ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Applied on single product pages. HTML tags are stripped for safety.', 'woo-coming-soon' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	private function tab_site() {
		$o    = Woo_CS_Site::options();
		$name = Woo_CS_Helpers::SITE_OPTION;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( self::GROUP_SITE ); ?>
			<p class="woo-cs-muted">
				<?php esc_html_e( 'Show a placeholder page to visitors while you build your store. Logged-in team members (anyone who can edit posts) still see the real site. No WordPress core file is modified.', 'woo-coming-soon' ); ?>
			</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'woo-coming-soon' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $o['enabled'] ) ); ?> /> <strong><?php esc_html_e( 'Turn on Coming Soon mode for the whole site', 'woo-coming-soon' ); ?></strong></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[http_503]" value="1" <?php checked( ! empty( $o['http_503'] ) ); ?> /> <?php esc_html_e( 'Send a 503 "temporarily unavailable" status (recommended for SEO)', 'woo-coming-soon' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="woo_cs_site_title"><?php esc_html_e( 'Heading', 'woo-coming-soon' ); ?></label></th>
					<td><input type="text" id="woo_cs_site_title" class="regular-text" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="woo_cs_site_message"><?php esc_html_e( 'Message', 'woo-coming-soon' ); ?></label></th>
					<td><textarea id="woo_cs_site_message" class="large-text" rows="4" name="<?php echo esc_attr( $name ); ?>[message]" placeholder="<?php esc_attr_e( 'We are working on something great. Please check back soon.', 'woo-coming-soon' ); ?>"><?php echo esc_textarea( $o['message'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colours', 'woo-coming-soon' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Background', 'woo-coming-soon' ); ?> <input type="color" name="<?php echo esc_attr( $name ); ?>[bg_color]" value="<?php echo esc_attr( $o['bg_color'] ); ?>" /></label>
						&nbsp;
						<label><?php esc_html_e( 'Text', 'woo-coming-soon' ); ?> <input type="color" name="<?php echo esc_attr( $name ); ?>[text_color]" value="<?php echo esc_attr( $o['text_color'] ); ?>" /></label>
					</td>
				</tr>
				<?php
				$images = array(
					'bg_image' => __( 'Background image', 'woo-coming-soon' ),
					'logo'     => __( 'Logo', 'woo-coming-soon' ),
				);
				foreach ( $images as $key => $text ) :
					$attachment = ! empty( $o[ $key ] ) ? (int) $o[ $key ] : 0;
					$thumb      = $attachment ? wp_get_attachment_image_url( $attachment, 'medium' ) : '';
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $text ); ?></th>
						<td>
							<div class="woo-cs-media-preview" id="woo_cs_prev_<?php echo esc_attr( $key ); ?>">
								<?php if ( $thumb ) : ?>
									<img src="<?php echo esc_url( $thumb ); ?>" alt="" />
								<?php endif; ?>
							</div>
							<input type="hidden" id="woo_cs_img_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $attachment ); ?>" />
							<button type="button" class="button woo-cs-media-select" data-target="woo_cs_img_<?php echo esc_attr( $key ); ?>" data-preview="woo_cs_prev_<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Choose image', 'woo-coming-soon' ); ?></button>
							<button type="button" class="button-link woo-cs-media-remove" data-target="woo_cs_img_<?php echo esc_attr( $key ); ?>" data-preview="woo_cs_prev_<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Remove', 'woo-coming-soon' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php do_action( 'woo_cs_site_settings_fields', $o ); ?>
			</table>
			<?php submit_button(); ?>
			<p>
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open site', 'woo-coming-soon' ); ?></a>
				<span class="woo-cs-muted"><?php esc_html_e( 'You are logged in, so you will see the normal site. Use a private window to preview the placeholder.', 'woo-coming-soon' ); ?></span>
			</p>
		</form>
		<?php
	}

	private function tab_pro() {
		?>
		<div class="woo-cs-pro-hero">
			<h2><?php esc_html_e( 'Turn waiting visitors into customers', 'woo-coming-soon' ); ?></h2>
			<p><?php esc_html_e( 'Pro adds the tools stores use to build hype before a launch.', 'woo-coming-soon' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( Woo_CS_Helpers::premium_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'woo-coming-soon' ); ?></a>
		</div>
		<div class="woo-cs-features">
			<?php foreach ( Woo_CS_Helpers::pro_features() as $feature ) : ?>
				<div class="woo-cs-feature">
					<h3><?php echo esc_html( $feature[0] ); ?></h3>
					<p><?php echo esc_html( $feature[1] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="woo-cs-muted"><?php esc_html_e( 'Pro is a plug and play add-on: upload the Pro build over this plugin and it activates itself.', 'woo-coming-soon' ); ?></p>
		<?php
	}
}
