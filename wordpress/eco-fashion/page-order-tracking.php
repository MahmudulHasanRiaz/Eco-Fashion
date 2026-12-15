<?php
/**
 * Guest order tracking (slug: order-tracking) — Next /orders parity:
 * order number + mobile number, verified against the order's billing
 * phone before any status is shown. Logged-in customers also get a
 * direct link to their account orders.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

get_header();

$eco_result = null;
$eco_error  = '';
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public lookup, verified by phone match below.
$eco_number = isset( $_GET['order_number'] ) ? sanitize_text_field( wp_unslash( $_GET['order_number'] ) ) : '';
$eco_phone  = isset( $_GET['mobile'] ) ? sanitize_text_field( wp_unslash( $_GET['mobile'] ) ) : '';
// phpcs:enable
if ( '' !== $eco_number && '' !== $eco_phone && function_exists( 'wc_get_orders' ) ) {
	$eco_digits = preg_replace( '/\D+/', '', $eco_phone );
	$eco_clean  = ltrim( $eco_number, '#' );
	$eco_orders = array();
	if ( is_numeric( $eco_clean ) && function_exists( 'wc_get_order' ) ) {
		$eco_direct = wc_get_order( (int) $eco_clean );
		if ( $eco_direct ) {
			$eco_orders[] = $eco_direct;
		}
	}
	if ( ! $eco_orders ) {
		$eco_orders = wc_get_orders(
			array(
				'limit'      => 5,
				'return'     => 'objects',
				'meta_query' => array( array( 'key' => '_order_number', 'value' => $eco_clean ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}
	foreach ( $eco_orders as $eco_order ) {
		if ( (string) $eco_order->get_order_number() !== ltrim( $eco_number, '#' ) ) {
			continue;
		}
		$eco_billing = preg_replace( '/\D+/', '', (string) $eco_order->get_billing_phone() );
		// Compare on the last 10 digits so +880 / 0 prefixes both work.
		if ( substr( $eco_billing, -10 ) === substr( $eco_digits, -10 ) && strlen( $eco_digits ) >= 10 ) {
			$eco_result = $eco_order;
		}
		break;
	}
	if ( ! $eco_result ) {
		$eco_error = __( 'Order not found. Check the order number and mobile number, then try again.', 'eco-fashion' );
	}
}
?>
<div class="eco-container eco-section">
	<div class="eco-track">
		<h1><?php esc_html_e( 'Track your order', 'eco-fashion' ); ?></h1>
		<p class="eco-track__intro"><?php esc_html_e( 'Enter your order number and mobile number.', 'eco-fashion' ); ?></p>

		<?php if ( $eco_error ) : ?>
			<p class="eco-track__error" role="alert"><?php echo esc_html( $eco_error ); ?></p>
		<?php endif; ?>

		<form method="get" action="">
			<label for="eco-track-number"><?php esc_html_e( 'Order number', 'eco-fashion' ); ?></label>
			<input id="eco-track-number" name="order_number" type="text" inputmode="numeric" placeholder="261212-0001" value="<?php echo esc_attr( $eco_number ); ?>" required>
			<label for="eco-track-mobile"><?php esc_html_e( 'Mobile number', 'eco-fashion' ); ?></label>
			<input id="eco-track-mobile" name="mobile" type="tel" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" value="<?php echo esc_attr( $eco_phone ); ?>" required>
			<button type="submit" class="eco-btn eco-btn--black eco-btn--block"><?php esc_html_e( 'Track order', 'eco-fashion' ); ?></button>
		</form>

		<?php if ( $eco_result ) : ?>
			<?php
			$eco_status = $eco_result->get_status();
			$eco_labels = array(
				'pending'    => __( 'Order received', 'eco-fashion' ),
				'on-hold'    => __( 'On hold — waiting to confirm', 'eco-fashion' ),
				'processing' => __( 'Order received', 'eco-fashion' ),
				'recall'         => __( 'We will call you again', 'eco-fashion' ),
				'no-response'    => __( 'We could not reach you', 'eco-fashion' ),
				'confirmed'      => __( 'Confirmed', 'eco-fashion' ),
				'packed'         => __( 'Packed', 'eco-fashion' ),
				'packing-hold'   => __( 'Preparing', 'eco-fashion' ),
				'shipping'       => __( 'On its way', 'eco-fashion' ),
				'partial'        => __( 'Partially delivered', 'eco-fashion' ),
				'return-pending' => __( 'Return in progress', 'eco-fashion' ),
				'returned'       => __( 'Returned', 'eco-fashion' ),
				'damaged'        => __( 'Damaged', 'eco-fashion' ),
				'completed'  => __( 'Delivered', 'eco-fashion' ),
				'cancelled'  => __( 'Cancelled', 'eco-fashion' ),
				'refunded'   => __( 'Refunded', 'eco-fashion' ),
				'failed'     => __( 'Payment failed', 'eco-fashion' ),
			);
			$eco_label  = $eco_labels[ $eco_status ] ?? wc_get_order_status_name( $eco_status );
			$eco_bad    = in_array( $eco_status, array( 'cancelled', 'refunded', 'failed', 'returned', 'damaged' ), true );
			$eco_journey = array(
				'placed'    => __( 'Order placed', 'eco-fashion' ),
				'preparing' => __( 'Preparing', 'eco-fashion' ),
				'shipped'   => __( 'On its way', 'eco-fashion' ),
				'delivered' => __( 'Delivered', 'eco-fashion' ),
			);
			$eco_effective = 'completed' === $eco_status ? 'delivered' : ( in_array( $eco_status, array( 'confirmed', 'packed', 'packing-hold' ), true ) ? 'preparing' : ( in_array( $eco_status, array( 'shipping', 'partial', 'return-pending' ), true ) ? 'shipped' : 'placed' ) );
			$eco_current   = array_search( $eco_effective, array_keys( $eco_journey ), true );
			$eco_current   = false === $eco_current ? 0 : $eco_current;
			?>
			<section class="eco-track__result" aria-label="<?php esc_attr_e( 'Order progress', 'eco-fashion' ); ?>">
				<div class="eco-track__head">
					<h2><?php echo esc_html( sprintf( __( 'Order #%s', 'eco-fashion' ), $eco_result->get_order_number() ) ); ?></h2>
					<span class="eco-track__pill<?php echo $eco_bad ? ' is-bad' : ( in_array( $eco_status, array( 'on-hold', 'recall', 'no-response', 'packing-hold', 'return-pending' ), true ) ? ' is-hold' : '' ); ?>"><?php echo esc_html( $eco_label ); ?></span>
				</div>
				<p class="eco-track__meta">
					<?php echo esc_html( wc_format_datetime( $eco_result->get_date_created(), 'j M Y' ) ); ?> ·
					<?php echo esc_html( sprintf( _n( '%d item', '%d items', $eco_result->get_item_count(), 'eco-fashion' ), $eco_result->get_item_count() ) ); ?> ·
					<?php echo wp_kses_post( $eco_result->get_formatted_order_total() ); ?>
				</p>
				<?php if ( ! $eco_bad ) : ?>
					<ol class="eco-track__timeline">
						<?php foreach ( array_values( $eco_journey ) as $eco_i => $eco_step ) : ?>
							<?php $eco_state = ( 'completed' === $eco_status || $eco_i < $eco_current ) ? 'done' : ( $eco_i === $eco_current ? 'current' : 'upcoming' ); ?>
							<li class="is-<?php echo esc_attr( $eco_state ); ?>">
								<span class="eco-track__dot" aria-hidden="true"><?php echo 'done' === $eco_state ? eco_fashion_icon( 'check' ) : '<i></i>'; // phpcs:ignore ?></span>
								<span class="eco-track__step">
									<?php echo esc_html( $eco_step ); ?>
									<?php if ( 'current' === $eco_state && 'on-hold' === $eco_status ) : ?>
										<small><?php esc_html_e( 'We will contact you if anything is needed.', 'eco-fashion' ); ?></small>
									<?php endif; ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
				<?php
				$eco_courier  = $eco_result->get_meta( '_courier_name' );
				$eco_tracking = $eco_result->get_meta( '_tracking_number' );
				if ( $eco_courier || $eco_tracking ) :
					?>
					<p class="eco-track__meta">
						<?php esc_html_e( 'Delivery update', 'eco-fashion' ); ?>:
						<?php if ( $eco_courier ) : ?><?php echo esc_html( $eco_courier ); ?><?php endif; ?>
						<?php if ( $eco_tracking ) : ?> · <?php echo esc_html( $eco_tracking ); ?><?php endif; ?>
					</p>
				<?php endif; ?>
				<p class="eco-track__help"><?php esc_html_e( 'Need help? Contact the store with your order number.', 'eco-fashion' ); ?></p>
			</section>
		<?php endif; ?>

		<?php if ( is_user_logged_in() && function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
			<p><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View all my orders', 'eco-fashion' ); ?></a></p>
		<?php endif; ?>
	</div>
</div>
<?php get_footer(); ?>
