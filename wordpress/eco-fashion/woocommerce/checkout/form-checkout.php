<?php
/**
 * Checkout form — Next-style layout on WooCommerce rails (v1.13.1).
 * Every Woo action, the form attributes, nonces and the customer-
 * details / order-review structure are the WooCommerce originals;
 * checkout.js only moves the payment/shipping nodes into their
 * Next sections (fragments still replace them by selector) and the
 * compact top summary mirrors the review totals. With JS off the
 * classic Woo flow is untouched.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'eco-parity-account', get_template_directory_uri() . '/assets/css/parity-account.css', array( 'eco-fashion' ), eco_fashion_asset_ver( get_template_directory() . '/assets/css/parity-account.css' ) ); // phpcs:ignore
wp_enqueue_script( 'eco-parity-account', get_template_directory_uri() . '/assets/js/parity-account.js', array(), eco_fashion_asset_ver( get_template_directory() . '/assets/js/parity-account.js' ), true ); // phpcs:ignore

do_action( 'woocommerce_before_checkout_form', $checkout ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) ); // phpcs:ignore
	return;
}

$eco_units = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
?>

<div class="eco-checkout">
<form name="checkout" method="post" class="checkout woocommerce-checkout eco-checkout__form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">

	<?php /* Compact expandable summary first on mobile (Next parity);
	         hidden on desktop where the sticky rail shows instead. */ ?>
	<?php if ( ! function_exists( 'eco_fashion_checkout_flag' ) || eco_fashion_checkout_flag( 'eco_checkout_top_summary', true ) ) : ?>
	<details class="eco-co-topsummary">
		<summary>
			<span><?php echo esc_html( sprintf( _n( '%d item', '%d items', $eco_units, 'eco-fashion' ), $eco_units ) ); ?></span>
			<strong data-eco-co-top-total><?php echo wp_kses_post( WC()->cart->get_total() ); ?></strong>
			<span aria-hidden="true" class="eco-co-topsummary__chev">▾</span>
		</summary>
		<div class="eco-co-topsummary__body" data-eco-co-top-body></div>
	</details>
	<?php endif; ?>

	<?php if ( $checkout->get_checkout_fields() ) : ?>

		<?php do_action( 'woocommerce_checkout_before_customer_details' ); // phpcs:ignore ?>

		<div class="col2-set eco-checkout__details" id="customer_details">
			<div class="col-1">
				<?php do_action( 'woocommerce_checkout_billing' ); // phpcs:ignore ?>
			</div>

			<div class="col-2">
				<?php do_action( 'woocommerce_checkout_shipping' ); // phpcs:ignore ?>
			</div>
		</div>

		<?php do_action( 'woocommerce_checkout_after_customer_details' ); // phpcs:ignore ?>

	<?php endif; ?>

	<?php /* Delivery-method slot (v1.16.18 Boss): shipping options are
	         the LAST form section — after every address/contact field,
	         immediately before Payment, never up among the fields.
	         checkout.js moves Woo's ul#shipping_method here (idempotent
	         across update_checkout fragments). No-JS keeps the methods
	         in the review table as Woo renders them. */ ?>
	<div class="eco-co-shipping-slot" data-eco-co-shipping-slot></div>

	<?php /* Payment slot: checkout.js moves Woo's #payment here so the
	         order Fields → Delivery method → Payment → Place order holds
	         on mobile and desktop. No-JS keeps payment in the review. */ ?>
	<div class="eco-co-payment-slot" data-eco-co-payment-slot></div>

	<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); // phpcs:ignore ?>

	<h3 id="order_review_heading" class="eco-checkout__review-title"><?php esc_html_e( 'Summary', 'eco-fashion' ); ?></h3>

	<?php do_action( 'woocommerce_checkout_before_order_review' ); // phpcs:ignore ?>

	<div id="order_review" class="woocommerce-checkout-review-order eco-checkout__review">
		<?php do_action( 'woocommerce_checkout_order_review' ); // phpcs:ignore ?>
	</div>

	<?php do_action( 'woocommerce_checkout_after_order_review' ); // phpcs:ignore ?>

</form>
</div>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
