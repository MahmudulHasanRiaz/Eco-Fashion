<?php
/**
 * Checkout page — classic (shortcode) rendering, primary surface.
 *
 * Selected by eco_fashion_classic_checkout_template() in
 * inc/checkout.php via `template_include` for the plain checkout
 * page only (never order-pay / order-received), whatever the saved
 * page content holds — Checkout block, shortcode or nothing. The
 * saved content is not output and not modified; Customizer →
 * Checkout → "Checkout rendering" set to the page-content option
 * restores it exactly as saved (block support stays in
 * inc/checkout.php). Rendering [woocommerce_checkout] here is what
 * guarantees the server-rendered district (Woo state, 64 districts)
 * and searchable thana selects from the classic field filters.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<?php while ( have_posts() ) : ?>
	<?php the_post(); ?>
	<div class="eco-container eco-section eco-woo eco-checkout-page">
		<h1 class="screen-reader-text"><?php the_title(); ?></h1>
		<?php eco_fashion_checkout_steps( 2 ); ?>
		<?php if ( post_password_required() ) : ?>
			<?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core password form markup. ?>
		<?php elseif ( shortcode_exists( 'woocommerce_checkout' ) ) : ?>
			<?php echo do_shortcode( '[woocommerce_checkout]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce checkout markup. ?>
		<?php else : ?>
			<?php the_content(); ?>
		<?php endif; ?>
	</div>
<?php endwhile; ?>
<?php get_footer(); ?>
