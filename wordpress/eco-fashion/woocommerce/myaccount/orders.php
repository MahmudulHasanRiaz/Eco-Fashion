<?php
/**
 * Orders subpage — compact order cards. Keeps Woo actions, the
 * my-orders actions filter and endpoint pagination intact.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

if ( $has_orders ) :
	?>
	<h2 class="eco-acct-title"><?php esc_html_e( 'Orders', 'eco-fashion' ); ?></h2>
	<ul class="eco-order-list eco-order-list--full">
		<?php
		foreach ( $customer_orders->orders as $customer_order ) :
			$order      = wc_get_order( $customer_order );
			$item_count = $order->get_item_count();
			$actions    = wc_get_account_orders_actions( $order );
			?>
			<li class="eco-order-card">
				<a class="eco-order-row" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
					<?php
					$eco_thumbs = array();
					foreach ( $order->get_items() as $eco_item ) {
						$eco_p = $eco_item->get_product();
						if ( $eco_p && $eco_p->get_image_id() && count( $eco_thumbs ) < 3 ) {
							$eco_thumbs[] = $eco_p->get_image( 'thumbnail' );
						}
					}
					if ( $eco_thumbs ) {
						echo '<span class="eco-order-row__thumbs">' . implode( '', $eco_thumbs ) . '</span>'; // phpcs:ignore
					}
					?>
					<span class="eco-order-row__main">
						<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
						<small>
							<?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?>
							· <?php echo esc_html( sprintf( /* translators: %d: item count */ _n( '%d item', '%d items', $item_count, 'eco-fashion' ), $item_count ) ); ?>
						</small>
					</span>
					<span class="eco-status eco-status--<?php echo esc_attr( $order->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span>
					<strong class="eco-order-row__total"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
				</a>
				<div class="eco-order-card__actions">
				<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" class="woocommerce-button button"><?php esc_html_e( 'View order', 'eco-fashion' ); ?></a>
				<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'order_again', $order->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ) ); ?>" class="woocommerce-button button"><?php esc_html_e( 'Buy again', 'eco-fashion' ); ?></a>
			</div>
			<?php if ( ! empty( $actions ) ) : ?>
					<div class="eco-order-card__actions">
						<?php foreach ( $actions as $key => $action ) : ?>
							<a href="<?php echo esc_url( $action['url'] ); ?>" class="woocommerce-button button <?php echo esc_attr( sanitize_html_class( $key ) ); ?>"><?php echo esc_html( $action['name'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
		<div class="woocommerce-pagination woocommerce-pagination--without-numbers eco-acct-pagination">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'woocommerce' ); ?></a>
			<?php endif; ?>
			<?php if ( intval( $customer_orders->max_num_pages ) !== $current_page ) : ?>
				<a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'woocommerce' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

<?php else : ?>
	<h2 class="eco-acct-title"><?php esc_html_e( 'Orders', 'eco-fashion' ); ?></h2>
	<div class="eco-empty woocommerce-Message woocommerce-Message--info woocommerce-info">
		<p><?php esc_html_e( 'No order has been made yet.', 'woocommerce' ); ?></p>
		<a class="woocommerce-Button button eco-btn eco-btn--black" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Browse products', 'woocommerce' ); ?></a>
	</div>
<?php endif; ?>

<?php do_action( 'woocommerce_after_account_orders', $has_orders ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
