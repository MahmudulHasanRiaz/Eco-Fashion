<?php
/**
 * Template Name: Wishlist
 *
 * Device-local wishlist (localStorage, same key the product-card hearts
 * use). Items are rendered client-side from the Woo Store API by
 * assets/js/parity-account.js — no account or plugin needed.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'eco-parity-account', get_template_directory_uri() . '/assets/css/parity-account.css', array( 'eco-fashion' ), eco_fashion_asset_ver( get_template_directory() . '/assets/css/parity-account.css' ) ); // phpcs:ignore
wp_enqueue_script( 'eco-parity-account', get_template_directory_uri() . '/assets/js/parity-account.js', array(), eco_fashion_asset_ver( get_template_directory() . '/assets/js/parity-account.js' ), true ); // phpcs:ignore

get_header();

$eco_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<div class="eco-container eco-section eco-woo">
	<main class="eco-wishlist" data-eco-wishlist-page
		data-rest="<?php echo esc_url( rest_url( 'wc/store/v1/products' ) ); ?>"
		data-shop="<?php echo esc_url( $eco_shop_url ); ?>">
		<div class="eco-wishlist__head">
			<h1><?php the_title(); ?></h1>
			<span class="eco-wishlist__count" data-eco-wishlist-count hidden></span>
		</div>

		<div class="eco-wishlist__bar" data-eco-wishlist-bar hidden>
			<p data-eco-wishlist-summary role="status"></p>
			<button type="button" class="eco-btn eco-btn--black" data-eco-wishlist-add-all><?php esc_html_e( 'Add all to bag', 'eco-fashion' ); ?></button>
		</div>
		<p class="eco-wishlist__note" data-eco-wishlist-note role="status" hidden></p>

		<div class="eco-wishlist__stale" data-eco-wishlist-stale hidden>
			<p data-eco-wishlist-stale-text role="status"></p>
			<button type="button" class="eco-btn eco-btn--outline" data-eco-wishlist-clean><?php esc_html_e( 'Remove unavailable', 'eco-fashion' ); ?></button>
		</div>

		<div class="eco-grid eco-wishlist__grid" data-eco-wishlist-grid role="status" aria-label="<?php esc_attr_e( 'Loading wishlist', 'eco-fashion' ); ?>">
			<?php for ( $eco_i = 0; $eco_i < 5; $eco_i++ ) : ?>
				<div class="eco-wishlist__skeleton" aria-hidden="true"><span></span><i></i><i class="is-short"></i></div>
			<?php endfor; ?>
		</div>

		<div class="eco-empty eco-wishlist__empty" data-eco-wishlist-empty hidden>
			<span class="eco-empty__icon"><?php echo function_exists( 'eco_fashion_icon' ) ? eco_fashion_icon( 'heart' ) : ''; // phpcs:ignore ?></span>
			<h2><?php esc_html_e( 'Nothing saved yet', 'eco-fashion' ); ?></h2>
			<p><?php esc_html_e( 'Tap the heart on any product and it will wait for you here.', 'eco-fashion' ); ?></p>
			<a class="eco-btn eco-btn--black" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Browse products', 'eco-fashion' ); ?></a>
		</div>

		<div class="eco-empty eco-wishlist__error" data-eco-wishlist-error hidden>
			<h2><?php esc_html_e( 'Could not load your wishlist', 'eco-fashion' ); ?></h2>
			<p><?php esc_html_e( 'Your saved items are still on this device — check your connection and try again.', 'eco-fashion' ); ?></p>
			<button type="button" class="eco-btn eco-btn--black" data-eco-wishlist-retry><?php esc_html_e( 'Try again', 'eco-fashion' ); ?></button>
		</div>

		<noscript>
			<p class="eco-wishlist__note"><?php esc_html_e( 'Your wishlist is saved on this device and needs JavaScript to display.', 'eco-fashion' ); ?></p>
		</noscript>
	</main>
</div>
<?php
get_footer();
