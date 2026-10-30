<?php
/**
 * Site-wide coming soon page.
 *
 * Variables: $o (array) - see Woo_CS_Site::options().
 * Add-ons can print extra content with the woo_cs_site_head, woo_cs_site_after_message
 * and woo_cs_site_footer actions.
 *
 * @package WooComingSoon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$woo_cs_title = '' !== trim( (string) $o['title'] ) ? $o['title'] : get_bloginfo( 'name' );
$woo_cs_bg    = sanitize_hex_color( (string) $o['bg_color'] );
$woo_cs_fg    = sanitize_hex_color( (string) $o['text_color'] );
$woo_cs_bg    = $woo_cs_bg ? $woo_cs_bg : '#111827';
$woo_cs_fg    = $woo_cs_fg ? $woo_cs_fg : '#ffffff';
$woo_cs_image = ! empty( $o['bg_image'] ) ? wp_get_attachment_image_url( (int) $o['bg_image'], 'full' ) : '';
$woo_cs_logo  = ! empty( $o['logo'] ) ? wp_get_attachment_image_url( (int) $o['logo'], 'medium' ) : '';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo esc_html( $woo_cs_title ); ?></title>
	<style>
		*{box-sizing:border-box}
		html,body{margin:0;min-height:100%}
		body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;text-align:center;
			font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;line-height:1.6;
			background-color:<?php echo esc_html( $woo_cs_bg ); ?>;color:<?php echo esc_html( $woo_cs_fg ); ?>;
			<?php if ( $woo_cs_image ) : ?>background-image:url("<?php echo esc_url_raw( $woo_cs_image ); ?>");background-size:cover;background-position:center;<?php endif; ?>}
		.woo-cs-site{max-width:640px;width:100%;padding:40px 28px;border-radius:16px;
			<?php if ( $woo_cs_image ) : ?>background:rgba(0,0,0,.55);<?php endif; ?>}
		.woo-cs-site img.logo{max-width:220px;max-height:120px;height:auto;margin:0 auto 24px;display:block}
		.woo-cs-site h1{margin:0 0 16px;font-size:clamp(28px,6vw,48px);line-height:1.15;color:inherit}
		.woo-cs-site .msg{font-size:18px;opacity:.92}
		.woo-cs-site .msg p{margin:0 0 1em}
		.woo-cs-site a{color:inherit}
	</style>
	<?php do_action( 'woo_cs_site_head', $o ); ?>
</head>
<body>
	<main class="woo-cs-site">
		<?php if ( $woo_cs_logo ) : ?>
			<img class="logo" src="<?php echo esc_url( $woo_cs_logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
		<?php endif; ?>
		<h1><?php echo esc_html( $woo_cs_title ); ?></h1>
		<div class="msg">
			<?php
			$woo_cs_message = trim( (string) $o['message'] );
			if ( '' === $woo_cs_message ) {
				$woo_cs_message = __( 'We are working on something great. Please check back soon.', 'woo-coming-soon' );
			}
			echo wp_kses_post( wpautop( $woo_cs_message ) );
			?>
		</div>
		<?php do_action( 'woo_cs_site_after_message', $o ); ?>
	</main>
	<?php do_action( 'woo_cs_site_footer', $o ); ?>
</body>
</html>
