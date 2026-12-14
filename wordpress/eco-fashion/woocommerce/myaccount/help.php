<?php
/**
 * Account Help subpage — Next parity: track an order, contact,
 * exchange & returns, continue shopping. Only real destinations.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_returns = eco_fashion_page_url( 'returns-and-refunds' );
if ( ! $eco_returns ) {
	$eco_returns = eco_fashion_page_url( 'refund-policy' );
}
?>
<h2 class="eco-acct-title"><?php esc_html_e( 'Help', 'eco-fashion' ); ?></h2>

<nav class="eco-help-links" aria-label="<?php esc_attr_e( 'Help', 'eco-fashion' ); ?>">
	<a href="<?php echo esc_url( eco_fashion_track_url() ); ?>">
		<?php echo eco_fashion_icon( 'truck' ); // phpcs:ignore ?>
		<span><?php esc_html_e( 'Track an order', 'eco-fashion' ); ?><small><?php esc_html_e( 'With your order number and mobile number.', 'eco-fashion' ); ?></small></span>
	</a>
	<?php if ( eco_fashion_wa_digits() ) : ?>
		<a href="<?php echo esc_url( 'https://wa.me/' . eco_fashion_wa_digits() ); ?>" target="_blank" rel="noopener">
			<?php echo eco_fashion_icon( 'message' ); // phpcs:ignore ?>
			<span><?php esc_html_e( 'Chat on WhatsApp', 'eco-fashion' ); ?><small><?php esc_html_e( 'Fastest reply — send your order number.', 'eco-fashion' ); ?></small></span>
		</a>
	<?php endif; ?>
	<?php if ( eco_fashion_page_url( 'contact' ) ) : ?>
		<a href="<?php echo esc_url( eco_fashion_page_url( 'contact' ) ); ?>">
			<?php echo eco_fashion_icon( 'mail' ); // phpcs:ignore ?>
			<span><?php esc_html_e( 'Contact us', 'eco-fashion' ); ?></span>
		</a>
	<?php endif; ?>
	<?php if ( $eco_returns ) : ?>
		<a href="<?php echo esc_url( $eco_returns ); ?>">
			<?php echo eco_fashion_icon( 'return' ); // phpcs:ignore ?>
			<span><?php esc_html_e( 'Exchange & returns', 'eco-fashion' ); ?></span>
		</a>
	<?php endif; ?>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
		<?php echo eco_fashion_icon( 'shop' ); // phpcs:ignore ?>
		<span><?php esc_html_e( 'Continue shopping', 'eco-fashion' ); ?></span>
	</a>
</nav>
