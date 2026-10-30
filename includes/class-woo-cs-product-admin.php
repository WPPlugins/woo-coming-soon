<?php
/**
 * Product edit screen, product list column and filter.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Woo_CS_Product_Admin {

	const NONCE_ACTION = 'woo_cs_save_product';
	const NONCE_FIELD  = 'woo_cs_product_nonce';

	public function __construct() {
		add_action( 'post_submitbox_misc_actions', array( $this, 'render_box' ) );
		add_action( 'save_post_product', array( $this, 'save' ), 10, 2 );

		add_filter( 'manage_product_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_product_posts_custom_column', array( $this, 'column_value' ), 10, 2 );
		add_filter( 'display_post_states', array( $this, 'post_states' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'filter_dropdown' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_query' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/* ---------------------------------------------------------------------
	 * Edit screen
	 * ------------------------------------------------------------------ */

	public function render_box( $post = null ) {
		if ( ! $post ) {
			$post = get_post();
		}
		if ( ! $post || 'product' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		$id        = (int) $post->ID;
		$enabled   = Woo_CS_Helpers::meta_true( get_post_meta( $id, '_coming_soon', true ) );
		$date      = Woo_CS_Helpers::normalize_date( get_post_meta( $id, '_coming_soon_date', true ) );
		$time      = Woo_CS_Helpers::normalize_time( get_post_meta( $id, '_coming_soon_time', true ) );
		$stock_on  = 'yes' === get_post_meta( $id, '_wcs_stock_based', true );
		$threshold = (int) get_post_meta( $id, '_wcs_stock_threshold', true );
		$label     = Woo_CS_Helpers::button_text();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		?>
		<div class="misc-pub-section woo-cs-box">
			<label for="woo_cs_enabled">
				<input type="checkbox" id="woo_cs_enabled" name="woo_cs_enabled" value="1" <?php checked( $enabled ); ?> />
				<strong><?php echo esc_html( $label ); ?></strong>
			</label>
			<p class="description"><?php esc_html_e( 'Visitors can see this product but cannot buy it.', 'woo-coming-soon' ); ?></p>

			<div class="woo-cs-when-on">
				<?php if ( Woo_CS_Helpers::flag( 'arrival_date' ) ) : ?>
					<p>
						<label for="woo_cs_date"><?php esc_html_e( 'Arrival date', 'woo-coming-soon' ); ?></label><br />
						<input type="date" id="woo_cs_date" name="woo_cs_date" value="<?php echo esc_attr( $date ); ?>" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" />
						<input type="time" id="woo_cs_time" name="woo_cs_time" value="<?php echo esc_attr( $time ); ?>" aria-label="<?php esc_attr_e( 'Arrival time', 'woo-coming-soon' ); ?>" />
					</p>
					<p class="description">
						<?php
						/* translators: %s: site timezone name */
						printf( esc_html__( 'The product is released automatically at this date and time (%s).', 'woo-coming-soon' ), esc_html( wp_timezone_string() ) );
						?>
					</p>
				<?php endif; ?>

				<?php if ( Woo_CS_Helpers::flag( 'stock_based' ) ) : ?>
					<p>
						<label for="woo_cs_stock_based">
							<input type="checkbox" id="woo_cs_stock_based" name="woo_cs_stock_based" value="1" <?php checked( $stock_on ); ?> />
							<?php esc_html_e( 'Stock based availability', 'woo-coming-soon' ); ?>
						</label>
					</p>
					<p class="woo-cs-stock-fields" <?php echo $stock_on ? '' : 'style="display:none"'; ?>>
						<label for="woo_cs_stock_threshold"><?php esc_html_e( 'Show coming soon when stock is at or below', 'woo-coming-soon' ); ?></label><br />
						<input type="number" min="0" step="1" id="woo_cs_stock_threshold" name="woo_cs_stock_threshold" value="<?php echo esc_attr( $threshold ); ?>" class="small-text" />
					</p>
				<?php endif; ?>

				<?php do_action( 'woo_cs_product_fields_after', $post ); ?>
			</div>
		</div>
		<?php
	}

	public function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$was = Woo_CS_Helpers::meta_true( get_post_meta( $post_id, '_coming_soon', true ) );
		$now = ! empty( $_POST['woo_cs_enabled'] );
		update_post_meta( $post_id, '_coming_soon', $now ? 'true' : 'false' );

		if ( isset( $_POST['woo_cs_date'] ) ) {
			$date = Woo_CS_Helpers::normalize_date( sanitize_text_field( wp_unslash( $_POST['woo_cs_date'] ) ) );
			$time = isset( $_POST['woo_cs_time'] ) ? Woo_CS_Helpers::normalize_time( sanitize_text_field( wp_unslash( $_POST['woo_cs_time'] ) ) ) : '';
			if ( '' === $date ) {
				delete_post_meta( $post_id, '_coming_soon_date' );
				delete_post_meta( $post_id, '_coming_soon_time' );
			} else {
				update_post_meta( $post_id, '_coming_soon_date', $date );
				update_post_meta( $post_id, '_coming_soon_time', $time );
			}
		}

		if ( Woo_CS_Helpers::flag( 'stock_based' ) ) {
			update_post_meta( $post_id, '_wcs_stock_based', ! empty( $_POST['woo_cs_stock_based'] ) ? 'yes' : 'no' );
			$threshold = isset( $_POST['woo_cs_stock_threshold'] ) ? absint( wp_unslash( $_POST['woo_cs_stock_threshold'] ) ) : 0;
			update_post_meta( $post_id, '_wcs_stock_threshold', $threshold );
		}

		Woo_CS_Helpers::flush_cache();
		Woo_CS_Cron::schedule_release( $post_id );

		/**
		 * Fires after the coming soon fields of a product were saved (nonce and capability verified).
		 */
		do_action( 'woo_cs_product_saved', $post_id, $post );

		// Switching coming soon off by hand counts as a release.
		if ( $was && ! $now ) {
			do_action( 'woo_cs_product_released', $post_id );
		}
	}

	/* ---------------------------------------------------------------------
	 * List table
	 * ------------------------------------------------------------------ */

	public function columns( $columns ) {
		$columns['woo_coming_soon'] = esc_html( Woo_CS_Helpers::button_text() );
		return $columns;
	}

	public function column_value( $column, $post_id ) {
		if ( 'woo_coming_soon' !== $column ) {
			return;
		}
		$raw_on = Woo_CS_Helpers::meta_true( get_post_meta( $post_id, '_coming_soon', true ) );
		$active = Woo_CS_Helpers::is_coming_soon( $post_id );
		$date   = Woo_CS_Helpers::normalize_date( get_post_meta( $post_id, '_coming_soon_date', true ) );
		$time   = Woo_CS_Helpers::normalize_time( get_post_meta( $post_id, '_coming_soon_time', true ) );

		printf(
			'<span class="woo-cs-flag" data-coming-soon="%1$s" data-date="%2$s" data-time="%3$s" data-stock-based="%4$s" data-threshold="%5$d">',
			$raw_on ? '1' : '0',
			esc_attr( $date ),
			esc_attr( $time ),
			esc_attr( get_post_meta( $post_id, '_wcs_stock_based', true ) ),
			(int) get_post_meta( $post_id, '_wcs_stock_threshold', true )
		);
		if ( $active ) {
			echo '<span class="woo-cs-pill">' . esc_html( Woo_CS_Helpers::button_text() ) . '</span>';
			$text = Woo_CS_Helpers::arrival_text( $post_id );
			if ( $text ) {
				echo '<br /><small>' . esc_html( $text ) . '</small>';
			}
		} else {
			echo '<span aria-hidden="true">&mdash;</span>';
		}
		echo '</span>';
	}

	public function post_states( $states, $post ) {
		if ( $post && 'product' === $post->post_type && Woo_CS_Helpers::is_coming_soon( $post->ID ) ) {
			$states['woo_cs'] = Woo_CS_Helpers::button_text();
		}
		return $states;
	}

	public function filter_dropdown( $post_type ) {
		if ( 'product' !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		$current = isset( $_GET['woo_cs_filter'] ) ? sanitize_key( wp_unslash( $_GET['woo_cs_filter'] ) ) : '';
		?>
		<select name="woo_cs_filter" aria-label="<?php esc_attr_e( 'Filter by coming soon', 'woo-coming-soon' ); ?>">
			<option value=""><?php esc_html_e( 'Coming soon: all', 'woo-coming-soon' ); ?></option>
			<option value="yes" <?php selected( $current, 'yes' ); ?>><?php echo esc_html( Woo_CS_Helpers::button_text() ); ?></option>
		</select>
		<?php
	}

	public function filter_query( $query ) {
		global $pagenow;
		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		if ( isset( $_GET['woo_cs_filter'] ) && 'yes' === sanitize_key( wp_unslash( $_GET['woo_cs_filter'] ) ) ) {
			$meta_query   = (array) $query->get( 'meta_query' );
			$meta_query[] = array(
				'key'   => '_coming_soon',
				'value' => 'true',
			);
			$query->set( 'meta_query', $meta_query );
		}
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	public function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		$post = get_post();
		wp_enqueue_style( 'woo-cs-admin', WOO_CS_URL . 'assets/css/admin.css', array(), WOO_CS_VERSION );
		wp_enqueue_script( 'woo-cs-admin', WOO_CS_URL . 'assets/js/admin.js', array( 'jquery' ), WOO_CS_VERSION, true );
		wp_localize_script(
			'woo-cs-admin',
			'wooCsAdmin',
			array(
				'legacyStatus' => ( $post && 'coming_soon' === $post->post_status ),
				'label'        => Woo_CS_Helpers::button_text(),
			)
		);
	}
}
