<?php
/**
 * View order subpage — status hero + the standard Woo order details
 * rendered through the woocommerce_view_order action (unchanged).
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$notes = $order->get_customer_order_notes();
?>
<div class="eco-view-order">
	<header class="eco-view-order__hero">
		<div>
			<p class="eco-view-order__eyebrow"><?php esc_html_e( 'Order', 'eco-fashion' ); ?> #<?php echo esc_html( $order->get_order_number() ); ?></p>
			<h2 class="eco-acct-title"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></h2>
			<p class="eco-view-order__meta">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: item count */
						_n( '%d item', '%d items', $order->get_item_count(), 'eco-fashion' ),
						$order->get_item_count()
					)
				);
				?>
				· <?php echo wp_kses_post( $order->get_formatted_order_total() ); ?>
				<?php if ( $order->get_payment_method_title() ) : ?>
					· <?php echo esc_html( $order->get_payment_method_title() ); ?>
				<?php endif; ?>
			</p>
		</div>
		<span class="eco-status eco-status--lg eco-status--<?php echo esc_attr( $order->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span>
	</header>

	<?php if ( $notes ) : ?>
		<section class="eco-view-order__notes">
			<h3><?php esc_html_e( 'Order updates', 'woocommerce' ); ?></h3>
			<ol class="woocommerce-OrderUpdates commentlist notes">
				<?php foreach ( $notes as $note ) : ?>
					<li class="woocommerce-OrderUpdate comment note">
						<div class="woocommerce-OrderUpdate-inner comment_container">
							<div class="woocommerce-OrderUpdate-text comment-text">
								<p class="woocommerce-OrderUpdate-meta meta"><?php echo esc_html( date_i18n( __( 'l jS \o\f F Y, h:ia', 'woocommerce' ), strtotime( $note->comment_date ) ) ); ?></p>
								<div class="woocommerce-OrderUpdate-description description">
									<?php echo wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ); ?>
								</div>
							</div>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
	<?php endif; ?>

	<?php do_action( 'woocommerce_view_order', $order_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>

	<p class="eco-view-order__back">
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php echo eco_fashion_icon( 'arrow-left', 19 ); // phpcs:ignore ?> <?php esc_html_e( 'Back to orders', 'eco-fashion' ); ?></a>
	</p>
</div>
