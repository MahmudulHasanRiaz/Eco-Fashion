<?php
/**
 * My Account navigation — icon menu mirroring the Next account hub.
 * Keeps Woo menu items, endpoint classes and is-active state intact.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'eco-parity-account', get_template_directory_uri() . '/assets/css/parity-account.css', array( 'eco-fashion' ), eco_fashion_asset_ver( get_template_directory() . '/assets/css/parity-account.css' ) ); // phpcs:ignore
wp_enqueue_script( 'eco-parity-account', get_template_directory_uri() . '/assets/js/parity-account.js', array(), eco_fashion_asset_ver( get_template_directory() . '/assets/js/parity-account.js' ), true ); // phpcs:ignore


do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation eco-acct-nav" aria-label="<?php esc_attr_e( 'Account', 'eco-fashion' ); ?>">
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
			<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>"<?php echo wc_is_current_account_menu_item( $endpoint ) ? ' aria-current="page"' : ''; ?>>
					<?php echo eco_parity_icon( $endpoint ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="eco-acct-nav__label"><?php echo esc_html( $label ); ?></span>
					<?php echo eco_parity_icon( 'chev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
