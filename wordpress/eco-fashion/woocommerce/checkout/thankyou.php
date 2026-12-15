<?php
/**
 * Thank-you (order received) — Next Eco Fashion parity: narrow
 * transactional column, success card with copyable order number +
 * status pill, COD/call/delivery rows, journey timeline, items +
 * totals + address in one card, Continue shopping / Track order.
 * Woo hooks still fire (before / gateway / thankyou) so payment
 * instructions and tracking plugins keep working; only Woo's default
 * order-details table is unhooked (inc/woocommerce.php) because the
 * items card below replaces it.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<div class="eco-thanks">
	<?php if ( $order ) : ?>
		<?php
		do_action( 'woocommerce_before_thankyou', $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$eco_status   = $order->get_status();
		$eco_failed   = $order->has_status( 'failed' );
		$eco_bad      = in_array( $eco_status, array( 'cancelled', 'refunded', 'failed', 'returned', 'damaged' ), true );
		$eco_terminal = $eco_bad || in_array( $eco_status, array( 'completed' ), true );
		$eco_first    = $order->get_billing_first_name();
		$eco_phone    = $order->get_billing_phone();
		$eco_is_cod   = 'cod' === $order->get_payment_method();
		$eco_awaiting = in_array( $eco_status, array( 'pending', 'on-hold', 'recall', 'no-response' ), true ) || ( $eco_is_cod && 'processing' === $eco_status ); // COD auto-processing = placed, not yet confirmed.
		$eco_eta      = eco_fashion_mod( 'eco_trust_delivery' );
		$eco_store_email = eco_fashion_mod( 'eco_email' );
		$eco_store_phone_top = eco_fashion_mod( 'eco_phone' );
		$eco_items    = $order->get_items();
		$eco_count    = 0;
		foreach ( $eco_items as $eco_item ) {
			$eco_count += $eco_item->get_quantity();
		}
		if ( $eco_failed ) {
			$eco_heading = __( 'Your payment did not go through', 'eco-fashion' );
		} elseif ( 'cancelled' === $eco_status ) {
			$eco_heading = __( 'This order was cancelled', 'eco-fashion' );
		} elseif ( 'refunded' === $eco_status ) {
			$eco_heading = __( 'This order was refunded', 'eco-fashion' );
		} elseif ( 'completed' === $eco_status ) {
			$eco_heading = __( 'Delivered — thank you!', 'eco-fashion' );
		} elseif ( $eco_first ) {
			/* translators: %s: customer first name. */
			$eco_heading = sprintf( __( 'Thank you, %s!', 'eco-fashion' ), $eco_first );
		} else {
			$eco_heading = __( 'Thank you!', 'eco-fashion' );
		}
		?>
		<section class="eco-thanks__hero">
			<span class="eco-thanks__icon<?php echo $eco_bad ? ' is-bad' : ''; ?>" aria-hidden="true"><?php echo eco_fashion_icon( $eco_bad ? 'x' : 'package-check', 20 ); // phpcs:ignore ?></span>
			<h1><?php echo esc_html( $eco_heading ); ?></h1>
			<div class="eco-thanks__meta">
				<button type="button" class="eco-thanks__number" data-eco-copy="<?php echo esc_attr( $order->get_order_number() ); ?>" aria-label="<?php esc_attr_e( 'Copy order number', 'eco-fashion' ); ?>">
					<?php
					/* translators: %s: order number. */
					echo esc_html( sprintf( __( 'Order #%s', 'eco-fashion' ), $order->get_order_number() ) );
					?>
					<small><?php esc_html_e( 'Copy', 'eco-fashion' ); ?></small>
				</button>
				<span class="eco-thanks__status"><?php echo esc_html( wc_get_order_status_name( $eco_status ) ); ?></span>
				<?php if ( $order->get_date_created() ) : ?>
					<span class="eco-thanks__status"><time datetime="<?php echo esc_attr( $order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $order->get_date_created(), 'j M Y' ) ); ?></time></span>
				<?php endif; ?>
				<?php if ( $order->get_payment_method_title() ) : ?>
					<span class="eco-thanks__status"><?php echo esc_html( $order->get_payment_method_title() ); ?><?php echo $eco_is_cod ? ' · ' . esc_html__( 'Pay on delivery', 'eco-fashion' ) : ( $order->is_paid() ? ' · ' . esc_html__( 'Paid', 'eco-fashion' ) : '' ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( $eco_failed ) : ?>
				<p class="eco-thanks__note"><?php esc_html_e( 'Please try again, or choose cash on delivery at checkout.', 'eco-fashion' ); ?></p>
				<p class="eco-thanks__actions">
					<a class="eco-btn eco-btn--black" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Pay now', 'eco-fashion' ); ?></a>
					<?php if ( is_user_logged_in() ) : ?>
						<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'eco-fashion' ); ?></a>
					<?php endif; ?>
				</p>
			<?php elseif ( ! $eco_terminal ) : ?>
				<ul class="eco-thanks__rows">
					<?php if ( $eco_is_cod ) : ?>
						<li>
							<?php echo eco_fashion_icon( 'cash' ); // phpcs:ignore ?>
							<span><?php esc_html_e( 'Keep ready for cash on delivery', 'eco-fashion' ); ?></span>
							<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
						</li>
					<?php elseif ( ! $order->is_paid() ) : ?>
						<li>
							<?php echo eco_fashion_icon( 'cash' ); // phpcs:ignore ?>
							<span><?php esc_html_e( 'Your payment is being verified.', 'eco-fashion' ); ?></span>
						</li>
					<?php endif; ?>
					<?php if ( $eco_awaiting && $eco_phone ) : ?>
						<li>
							<?php echo eco_fashion_icon( 'phone' ); // phpcs:ignore ?>
							<span>
								<?php
								/* translators: %s: customer phone number. */
								echo wp_kses_post( sprintf( __( 'We will call <strong>%s</strong> to confirm — please keep your phone reachable.', 'eco-fashion' ), esc_html( $eco_phone ) ) );
								?>
							</span>
						</li>
					<?php endif; ?>
					<?php if ( $eco_eta ) : ?>
						<li>
							<?php echo eco_fashion_icon( 'truck' ); // phpcs:ignore ?>
							<span><strong><?php esc_html_e( 'Estimated delivery:', 'eco-fashion' ); ?></strong> <?php echo esc_html( $eco_eta ); ?></span>
						</li>
					<?php endif; ?>
					<?php if ( $eco_store_phone_top ) : ?>
						<li>
							<?php echo eco_fashion_icon( 'phone' ); // phpcs:ignore ?>
							<span><?php esc_html_e( 'Questions?', 'eco-fashion' ); ?> <a href="tel:<?php echo esc_attr( preg_replace( '/[^+0-9]/', '', $eco_store_phone_top ) ); ?>"><?php echo esc_html( $eco_store_phone_top ); ?></a></span>
						</li>
					<?php endif; ?>
					<?php if ( $eco_store_email ) : ?>
						<li>
							<?php echo eco_fashion_icon( 'mail' ); // phpcs:ignore ?>
							<span><a href="mailto:<?php echo esc_attr( $eco_store_email ); ?>"><?php echo esc_html( $eco_store_email ); ?></a></span>
						</li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
		</section>

		<?php
		// Journey timeline (Next orderTimeline mapping onto Woo statuses).
		if ( ! $eco_bad ) :
			// COD jumps straight to 'processing' on placement, so
			// pending/on-hold/processing/recall/no-response all mean only
			// 'Order placed' — never claim confirmed/preparing. The
			// EcoMate custom statuses (theme/companion) map onto the
			// journey: confirmed/packed/packing-hold = Preparing,
			// shipping/partial/return-pending = On its way.
			$eco_journey = array(
				'placed'    => __( 'Order placed', 'eco-fashion' ),
				'preparing' => __( 'Preparing', 'eco-fashion' ),
				'shipped'   => __( 'On its way', 'eco-fashion' ),
				'delivered' => __( 'Delivered', 'eco-fashion' ),
			);
			$eco_effective = 'completed' === $eco_status ? 'delivered' : ( in_array( $eco_status, array( 'confirmed', 'packed', 'packing-hold' ), true ) ? 'preparing' : ( in_array( $eco_status, array( 'shipping', 'partial', 'return-pending' ), true ) ? 'shipped' : 'placed' ) );
			$eco_keys      = array_keys( $eco_journey );
			$eco_current   = array_search( $eco_effective, $eco_keys, true );
			$eco_current   = false === $eco_current ? 0 : $eco_current;
			?>
			<section class="eco-thanks__card" aria-label="<?php esc_attr_e( 'Order progress', 'eco-fashion' ); ?>">
				<ol class="eco-thanks__timeline">
					<?php foreach ( array_values( $eco_journey ) as $eco_i => $eco_label ) : // Fresh COD (processing) => only Order placed current. ?>
						<?php
						$eco_state = ( 'completed' === $eco_status || $eco_i < $eco_current ) ? 'done' : ( $eco_i === $eco_current ? 'current' : 'upcoming' );
						?>
						<li class="is-<?php echo esc_attr( $eco_state ); ?>">
							<span class="eco-thanks__dot" aria-hidden="true"><?php echo 'done' === $eco_state ? eco_fashion_icon( 'check' ) : '<i></i>'; // phpcs:ignore ?></span>
							<span class="eco-thanks__step">
								<?php echo esc_html( $eco_label ); ?>
								<?php if ( 0 === $eco_i && $order->get_date_created() ) : ?>
									<time><?php echo esc_html( wc_format_datetime( $order->get_date_created(), 'j M Y' ) ); ?></time>
								<?php endif; ?>
								<?php if ( 'current' === $eco_state && 'on-hold' === $eco_status ) : ?>
									<small><?php esc_html_e( 'On hold — we will contact you if anything is needed.', 'eco-fashion' ); ?></small>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>
		<?php endif; ?>

		<section class="eco-thanks__card" aria-label="<?php esc_attr_e( 'Order summary', 'eco-fashion' ); ?>">
			<h2>
				<?php esc_html_e( 'Items', 'eco-fashion' ); ?>
				<span>(<?php echo esc_html( $eco_count ); ?>)</span>
			</h2>
			<ul class="eco-thanks__items">
				<?php
				foreach ( $eco_items as $eco_item ) :
					$eco_product = $eco_item->get_product();
					$eco_meta    = array();
					foreach ( $eco_item->get_meta_data() as $eco_md ) {
						if ( '_' !== substr( $eco_md->key, 0, 1 ) ) {
							$eco_meta[] = wc_attribute_label( $eco_md->key ) . ': ' . $eco_md->value;
						}
					}
					?>
					<li>
						<?php if ( $eco_product && $eco_product->get_image_id() ) : ?>
							<?php echo $eco_product->get_image( 'thumbnail', array( 'class' => 'eco-thanks__thumb' ) ); // phpcs:ignore ?>
						<?php else : ?>
							<span class="eco-thanks__thumb is-empty" aria-hidden="true"></span>
						<?php endif; ?>
						<span class="eco-thanks__item-main">
							<?php if ( $eco_product ) : ?>
								<a href="<?php echo esc_url( $eco_product->get_permalink() ); ?>"><?php echo esc_html( $eco_item->get_name() ); ?></a>
							<?php else : ?>
								<span><?php echo esc_html( $eco_item->get_name() ); ?></span>
							<?php endif; ?>
							<small><?php echo esc_html( ( $eco_meta ? implode( ' · ', $eco_meta ) . ' ' : '' ) . '× ' . $eco_item->get_quantity() ); ?></small>
						</span>
						<strong><?php echo wp_kses_post( wc_price( $eco_item->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></strong>
					</li>
				<?php endforeach; ?>
			</ul>
			<dl class="eco-thanks__totals">
				<div><dt><?php esc_html_e( 'Subtotal', 'eco-fashion' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $order->get_subtotal(), array( 'currency' => $order->get_currency() ) ) ); ?></dd></div>
				<?php if ( $order->get_total_discount() > 0 ) : ?>
					<div><dt><?php esc_html_e( 'Discount', 'eco-fashion' ); ?></dt><dd>−<?php echo wp_kses_post( wc_price( $order->get_total_discount(), array( 'currency' => $order->get_currency() ) ) ); ?></dd></div>
				<?php endif; ?>
				<div>
					<dt><?php esc_html_e( 'Delivery', 'eco-fashion' ); ?></dt>
					<dd><?php echo $order->get_shipping_total() > 0 ? wp_kses_post( wc_price( $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) ) ) : esc_html__( 'Free', 'eco-fashion' ); ?></dd>
				</div>
				<?php foreach ( $order->get_fees() as $eco_fee ) : ?>
					<div><dt><?php echo esc_html( $eco_fee->get_name() ); ?></dt><dd><?php echo wp_kses_post( wc_price( $eco_fee->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></dd></div>
				<?php endforeach; ?>
				<?php if ( $order->get_total_tax() > 0 ) : ?>
					<div><dt><?php esc_html_e( 'Tax', 'eco-fashion' ); ?></dt><dd><?php echo wp_kses_post( wc_price( $order->get_total_tax(), array( 'currency' => $order->get_currency() ) ) ); ?></dd></div>
				<?php endif; ?>
				<div class="is-total"><dt><?php esc_html_e( 'Total', 'eco-fashion' ); ?></dt><dd><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd></div>
			</dl>
			<?php
			$eco_address = $order->get_formatted_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
			if ( $eco_address ) {
				// Woo formats usually include postcode + country; append any missing part once.
				$eco_postcode = $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode();
				$eco_cc       = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
				$eco_country  = ( $eco_cc && function_exists( 'WC' ) && WC()->countries && isset( WC()->countries->countries[ $eco_cc ] ) ) ? WC()->countries->countries[ $eco_cc ] : '';
				foreach ( array( $eco_postcode, $eco_country ) as $eco_part ) {
					if ( $eco_part && false === stripos( wp_strip_all_tags( $eco_address ), $eco_part ) ) {
						$eco_address .= '<br/>' . esc_html( $eco_part );
					}
				}
			}
			if ( $eco_address ) :
				?>
				<p class="eco-thanks__address">
					<?php echo eco_fashion_icon( 'pin' ); // phpcs:ignore ?>
					<span><?php echo wp_kses_post( str_replace( '<br/>', ', ', $eco_address ) ); ?><?php echo $eco_phone ? ' · ' . esc_html( $eco_phone ) : ''; ?></span>
				</p>
			<?php endif; ?>
		</section>

		<?php
		// Gateway instructions (e.g. bank details) + plugin output.
		do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action( 'woocommerce_thankyou', $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		?>

		<?php if ( ! is_user_logged_in() && ! $eco_bad ) : ?>
			<div class="eco-thanks__card eco-thanks__save">
				<p><strong><?php esc_html_e( 'Save your details for next time', 'eco-fashion' ); ?></strong></p>
				<p><?php esc_html_e( 'Track orders and check out faster with this mobile number.', 'eco-fashion' ); ?></p>
				<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Create account / sign in', 'eco-fashion' ); ?></a>
			</div>
		<?php endif; ?>

		<?php
		$eco_track_page = get_page_by_path( 'order-tracking' );
		$eco_track_url  = $eco_track_page ? get_permalink( $eco_track_page ) : ( is_user_logged_in() ? wc_get_account_endpoint_url( 'orders' ) : wc_get_page_permalink( 'myaccount' ) );
		$eco_store_phone = eco_fashion_mod( 'eco_phone' );
		$eco_digits      = $eco_store_phone ? preg_replace( '/\D+/', '', $eco_store_phone ) : '';
		$eco_contact     = get_page_by_path( 'contact' );
		$eco_returns     = get_page_by_path( 'returns-and-refunds' );
		if ( ! $eco_returns ) {
			$eco_returns = get_page_by_path( 'refund_returns' );
		}
		?>
		<div class="eco-thanks__cta">
			<a class="eco-btn eco-btn--black" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Continue shopping', 'eco-fashion' ); ?></a>
			<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( $eco_track_url ); ?>"><?php esc_html_e( 'Track order', 'eco-fashion' ); ?></a>
		</div>
		<?php
		$eco_courier = $order->get_meta( '_courier_name' );
		$eco_tracking = $order->get_meta( '_tracking_number' );
		if ( ! $eco_tracking ) {
			$eco_tracking = $order->get_meta( '_tracking_id' );
		}
		if ( $eco_courier || $eco_tracking ) :
			?>
			<p class="eco-thanks__help">
				<?php esc_html_e( 'Delivery update', 'eco-fashion' ); ?>:
				<?php if ( $eco_courier ) : ?><?php esc_html_e( 'Courier:', 'eco-fashion' ); ?> <?php echo esc_html( $eco_courier ); ?><?php endif; ?>
				<?php if ( $eco_tracking ) : ?> · <?php echo esc_html( $eco_tracking ); ?><?php endif; ?>
			</p>
		<?php endif; ?>
		<p class="eco-thanks__help"><?php esc_html_e( 'Need help? Contact the store with your order number.', 'eco-fashion' ); ?></p>
		<div class="eco-thanks__links">
			<?php if ( $eco_digits ) : ?>
				<a href="<?php echo esc_url( 'https://wa.me/' . $eco_digits . '?text=' . rawurlencode( 'Hi, I need help with order ' . $order->get_order_number() ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp us about this order', 'eco-fashion' ); ?></a>
			<?php endif; ?>
			<?php if ( $eco_contact ) : ?>
				<a href="<?php echo esc_url( get_permalink( $eco_contact ) ); ?>"><?php esc_html_e( 'Contact us', 'eco-fashion' ); ?></a>
			<?php endif; ?>
			<?php if ( $eco_returns ) : ?>
				<a href="<?php echo esc_url( get_permalink( $eco_returns ) ); ?>"><?php esc_html_e( 'Exchange & returns', 'eco-fashion' ); ?></a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<section class="eco-thanks__hero">
			<span class="eco-thanks__icon" aria-hidden="true"><?php echo eco_fashion_icon( 'check' ); // phpcs:ignore ?></span>
			<h1><?php echo esc_html( apply_filters( 'woocommerce_thankyou_order_received_text', __( 'Thank you. Your order has been received.', 'woocommerce' ), null ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?></h1>
			<p class="eco-thanks__actions">
				<a class="eco-btn eco-btn--black" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Continue shopping', 'eco-fashion' ); ?></a>
			</p>
		</section>
	<?php endif; ?>
</div>
