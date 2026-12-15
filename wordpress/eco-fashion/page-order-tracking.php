<?php
/**
 * Guest order tracking (slug: order-tracking) — dual-number lookup
 * (Boss, 2026-12-15): standalone stores track with the WooCommerce
 * order number; EcoMate-connected stores ALSO have an EcoMate order
 * number. Either number works, always with the matching billing
 * mobile. A phone mismatch reveals nothing — the same generic
 * not-found message covers unknown number and wrong phone alike.
 *
 * EcoMate number contract: the companion plugin (or EcoMate backend
 * write-back) stores the EcoMate order number on the Woo order in
 * meta `_ecomate_order_number`. Aliases `_ecomate_order_id` and
 * `ecomate_order_number` are read-only fallbacks for compatibility;
 * writers must use the canonical key only. Logged-in customers also
 * get a direct link to their account orders.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'eco_fashion_tracking_ascii_digits' ) ) {
	/** Bangla/Arabic-Indic digits → ASCII, so either keyboard works. */
	function eco_fashion_tracking_ascii_digits( $value ) {
		return strtr(
			(string) $value,
			array(
				'০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
				'৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}
}

if ( ! function_exists( 'eco_fashion_tracking_phone' ) ) {
	/**
	 * Canonical BD mobile +8801XXXXXXXXX, or '' when invalid.
	 * Accepts 017…, +88017…, 88017…, bare 17…, Bangla digits and
	 * spaces/dashes/parentheses. Operator prefix must be 013–019.
	 */
	function eco_fashion_tracking_phone( $phone ) {
		$clean = preg_replace( '/[\s\-()]+/', '', eco_fashion_tracking_ascii_digits( trim( (string) $phone ) ) );
		if ( null === $clean || '' === $clean ) {
			return '';
		}
		if ( 1 === preg_match( '/^(?:\+880|880|0)?(1[3-9]\d{8})$/', $clean, $m ) ) {
			return '+880' . $m[1];
		}
		return '';
	}
}

if ( ! function_exists( 'eco_fashion_tracking_number_key' ) ) {
	/** Comparison key for an order number: case/hyphen/space-insensitive. */
	function eco_fashion_tracking_number_key( $number ) {
		$ascii = eco_fashion_tracking_ascii_digits( trim( (string) $number ) );
		return strtoupper( (string) preg_replace( '/[^A-Za-z0-9]+/', '', ltrim( $ascii, '#' ) ) );
	}
}

if ( ! function_exists( 'eco_fashion_tracking_ecomate_number' ) ) {
	/** EcoMate order number on a Woo order (canonical key, then aliases). */
	function eco_fashion_tracking_ecomate_number( $order ) {
		foreach ( array( '_ecomate_order_number', '_ecomate_order_id', 'ecomate_order_number' ) as $key ) {
			$value = trim( (string) $order->get_meta( $key ) );
			if ( '' !== $value ) {
				return $value;
			}
		}
		return '';
	}
}

get_header();

$eco_result = null;
$eco_error  = '';
$eco_number = '';
$eco_phone  = '';
// POST + nonce: phone stays out of the URL/logs and page caches.
if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified just below.
	$eco_number = isset( $_POST['order_number'] ) ? sanitize_text_field( wp_unslash( $_POST['order_number'] ) ) : '';
	$eco_phone  = isset( $_POST['mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) : '';
	$eco_nonce  = isset( $_POST['eco_track_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['eco_track_nonce'] ) ) : '';
	// phpcs:enable
	$eco_generic = __( 'Order not found. Check the order number and mobile number, then try again.', 'eco-fashion' );
	if ( '' !== $eco_number && '' !== $eco_phone && function_exists( 'wc_get_orders' ) ) {
		// Abuse guard: 30 attempts / 10 min per IP (generous for
		// carrier NAT). Excess gets the same generic message.
		$eco_ip        = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$eco_rate_key  = 'eco_track_' . md5( $eco_ip . wp_salt() );
		$eco_attempts  = (int) get_transient( $eco_rate_key );
		$eco_throttled = $eco_attempts >= 30;
		if ( ! $eco_throttled ) {
			set_transient( $eco_rate_key, $eco_attempts + 1, 10 * MINUTE_IN_SECONDS );
		}
		$eco_input_phone = eco_fashion_tracking_phone( $eco_phone );
		$eco_clean       = ltrim( trim( eco_fashion_tracking_ascii_digits( $eco_number ) ), '#' );
		$eco_wanted      = eco_fashion_tracking_number_key( $eco_clean );
		if ( ! $eco_throttled && wp_verify_nonce( $eco_nonce, 'eco_track_order' ) && '' !== $eco_input_phone && '' !== $eco_wanted ) {
			$eco_candidates = array();
			// 1) WooCommerce order ID / order number.
			if ( ctype_digit( $eco_clean ) && function_exists( 'wc_get_order' ) ) {
				$eco_direct = wc_get_order( (int) $eco_clean );
				if ( $eco_direct ) {
					$eco_candidates[ $eco_direct->get_id() ] = $eco_direct;
				}
			}
			// 2) EcoMate order number in meta (+ _order_number for
			// sequential-number plugins). Query the typed form plus
			// case/hyphen variants; verification below is exact on
			// the normalized key, so variants never widen a match.
			$eco_variants = array( $eco_clean, strtoupper( $eco_clean ), strtolower( $eco_clean ) );
			if ( 1 === preg_match( '/^([A-Za-z]+)-?(\d{6})-?(\d+)$/', $eco_clean, $m ) ) {
				$eco_variants[] = strtoupper( $m[1] ) . '-' . $m[2] . '-' . $m[3];
				$eco_variants[] = strtolower( $m[1] ) . '-' . $m[2] . '-' . $m[3];
				$eco_variants[] = strtoupper( $m[1] ) . $m[2] . $m[3];
			} elseif ( 1 === preg_match( '/^(\d{6})-?(\d+)$/', $eco_clean, $m ) ) {
				$eco_variants[] = $m[1] . '-' . $m[2];
				$eco_variants[] = $m[1] . $m[2];
			}
			$eco_meta_query = array( 'relation' => 'OR' );
			foreach ( array( '_ecomate_order_number', '_ecomate_order_id', 'ecomate_order_number', '_order_number' ) as $eco_meta_key ) {
				$eco_meta_query[] = array(
					'key'     => $eco_meta_key,
					'value'   => array_values( array_unique( $eco_variants ) ),
					'compare' => 'IN',
				);
			}
			$eco_found = wc_get_orders(
				array(
					'limit'      => 10,
					'return'     => 'objects',
					'meta_query' => $eco_meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			foreach ( (array) $eco_found as $eco_candidate ) {
				$eco_candidates[ $eco_candidate->get_id() ] = $eco_candidate;
			}
			foreach ( $eco_candidates as $eco_order ) {
				$eco_identifiers = array(
					(string) $eco_order->get_id(),
					(string) $eco_order->get_order_number(),
					eco_fashion_tracking_ecomate_number( $eco_order ),
				);
				$eco_id_match = false;
				foreach ( $eco_identifiers as $eco_identifier ) {
					if ( '' !== $eco_identifier && eco_fashion_tracking_number_key( $eco_identifier ) === $eco_wanted ) {
						$eco_id_match = true;
						break;
					}
				}
				if ( ! $eco_id_match ) {
					continue;
				}
				$eco_billing = eco_fashion_tracking_phone( (string) $eco_order->get_billing_phone() );
				if ( '' === $eco_billing ) {
					// Legacy billing phone in an odd format: still
					// require the full 10-digit national number.
					$eco_billing_digits = preg_replace( '/\D+/', '', eco_fashion_tracking_ascii_digits( (string) $eco_order->get_billing_phone() ) );
					$eco_billing        = ( null !== $eco_billing_digits && strlen( $eco_billing_digits ) >= 10 )
						? eco_fashion_tracking_phone( substr( $eco_billing_digits, -10 ) )
						: '';
				}
				if ( '' !== $eco_billing && hash_equals( $eco_billing, $eco_input_phone ) ) {
					$eco_result = $eco_order;
					break;
				}
				// Identifier matched but phone did not: keep
				// scanning, reveal nothing.
			}
		}
		if ( ! $eco_result ) {
			$eco_error = $eco_generic;
		}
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

		<form method="post" action="">
			<?php wp_nonce_field( 'eco_track_order', 'eco_track_nonce' ); ?>
			<label for="eco-track-number"><?php esc_html_e( 'Order number (WooCommerce or EcoMate)', 'eco-fashion' ); ?></label>
			<input id="eco-track-number" name="order_number" type="text" autocomplete="off" placeholder="1234 or 261212-0001" value="<?php echo esc_attr( $eco_number ); ?>" required>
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
				<?php $eco_ecomate_number = eco_fashion_tracking_ecomate_number( $eco_result ); ?>
				<?php if ( '' !== $eco_ecomate_number ) : ?>
					<p class="eco-track__meta"><?php echo esc_html( sprintf( __( 'EcoMate order #%s', 'eco-fashion' ), $eco_ecomate_number ) ); ?></p>
				<?php endif; ?>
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
