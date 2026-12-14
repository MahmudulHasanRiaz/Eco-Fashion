<?php
/**
 * Empty cart — compact empty state, Woo hook + shop redirect unchanged.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'eco-parity-account', get_template_directory_uri() . '/assets/css/parity-account.css', array( 'eco-fashion' ), eco_fashion_asset_ver( get_template_directory() . '/assets/css/parity-account.css' ) ); // phpcs:ignore
wp_enqueue_script( 'eco-parity-account', get_template_directory_uri() . '/assets/js/parity-account.js', array(), eco_fashion_asset_ver( get_template_directory() . '/assets/js/parity-account.js' ), true ); // phpcs:ignore

$eco_wishlist_p = get_page_by_path( 'wishlist' );
?>
<div class="eco-empty eco-empty--cart">
	<span class="eco-empty__icon"><?php echo function_exists( 'eco_fashion_icon' ) ? eco_fashion_icon( 'bag' ) : ''; // phpcs:ignore ?></span>
	<h2><?php esc_html_e( 'Your bag is empty', 'eco-fashion' ); ?></h2>
	<?php
	/*
	 * @hooked wc_empty_cart_message - 10
	 */
	do_action( 'woocommerce_cart_is_empty' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	?>
	<p><?php esc_html_e( 'Add something you love — cash on delivery all over Bangladesh.', 'eco-fashion' ); ?></p>
	<p class="return-to-shop">
		<a class="button wc-backward eco-btn eco-btn--black" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Return to shop', 'woocommerce' ); ?></a>
		<?php if ( $eco_wishlist_p && 'publish' === $eco_wishlist_p->post_status ) : ?>
			<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( get_permalink( $eco_wishlist_p ) ); ?>"><?php esc_html_e( 'View wishlist', 'eco-fashion' ); ?></a>
		<?php endif; ?>
	</p>
</div>
