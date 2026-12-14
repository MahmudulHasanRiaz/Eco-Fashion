<?php
/**
 * My Account — overview (profile header, menu cards, recent orders) on the
 * dashboard endpoint; every other endpoint renders its own subpage through
 * the standard woocommerce_account_content action, like the Next reference.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_endpoint = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
$eco_overview = ( empty( $eco_endpoint ) || 'dashboard' === $eco_endpoint );
?>
<div class="woocommerce eco-acct<?php echo $eco_overview ? ' eco-acct--overview' : ''; ?>">
	<?php if ( ! $eco_overview ) : // Overview menu cards are the nav; rendering both duplicates it. ?>
		<?php do_action( 'woocommerce_account_navigation' ); ?>
	<?php endif; ?>

	<div class="woocommerce-MyAccount-content eco-acct__content">
		<?php if ( $eco_overview ) : ?>
			<?php
			$eco_user       = wp_get_current_user();
			$eco_name       = $eco_user->display_name ? $eco_user->display_name : $eco_user->user_login;
			$eco_orders_n   = function_exists( 'wc_get_customer_order_count' ) ? wc_get_customer_order_count( $eco_user->ID ) : 0;
			$eco_recent     = function_exists( 'wc_get_orders' ) ? wc_get_orders(
				array(
					'customer' => $eco_user->ID,
					'limit'    => 3,
					'orderby'  => 'date',
					'order'    => 'DESC',
					'return'   => 'objects',
				)
			) : array();
			$eco_wishlist_p = get_page_by_path( 'wishlist' );
			?>
			<header class="eco-acct-profile">
				<span class="eco-acct-profile__avatar"><?php echo get_avatar( $eco_user->ID, 112, '', $eco_name ); ?></span>
				<div class="eco-acct-profile__main">
					<p class="eco-acct-profile__hello"><?php esc_html_e( 'Hello', 'eco-fashion' ); ?></p>
					<h2 class="eco-acct-profile__name"><?php echo esc_html( $eco_name ); ?></h2>
					<p class="eco-acct-profile__meta">
						<?php echo esc_html( $eco_user->user_email ); ?>
						<?php if ( $eco_orders_n ) : ?>
							· <?php echo esc_html( sprintf( /* translators: %d: order count */ _n( '%d order', '%d orders', $eco_orders_n, 'eco-fashion' ), $eco_orders_n ) ); ?>
						<?php endif; ?>
					</p>
				</div>
				<a class="eco-btn eco-btn--outline eco-acct-profile__edit" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'Edit profile', 'eco-fashion' ); ?></a>
			</header>

			<nav class="eco-acct-cards" aria-label="<?php esc_attr_e( 'Account menu', 'eco-fashion' ); ?>">
				<?php foreach ( wc_get_account_menu_items() as $eco_ep => $eco_label ) : ?>
					<?php if ( 'dashboard' === $eco_ep ) { continue; } ?>
					<a class="eco-acct-card<?php echo 'customer-logout' === $eco_ep ? ' eco-acct-card--danger' : ''; ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( $eco_ep ) ); ?>">
						<span class="eco-acct-card__icon"><?php echo function_exists( 'eco_parity_icon' ) ? eco_parity_icon( $eco_ep ) : ''; // phpcs:ignore ?></span>
						<span class="eco-acct-card__label"><?php echo esc_html( $eco_label ); ?></span>
						<?php if ( 'orders' === $eco_ep && $eco_orders_n ) : ?>
							<span class="eco-acct-card__meta"><?php echo esc_html( $eco_orders_n ); ?></span>
						<?php endif; ?>
						<?php echo function_exists( 'eco_parity_icon' ) ? eco_parity_icon( 'chev' ) : ''; // phpcs:ignore ?>
					</a>
				<?php endforeach; ?>
				<?php if ( $eco_wishlist_p && 'publish' === $eco_wishlist_p->post_status ) : ?>
					<a class="eco-acct-card" href="<?php echo esc_url( get_permalink( $eco_wishlist_p ) ); ?>">
						<span class="eco-acct-card__icon"><?php echo function_exists( 'eco_parity_icon' ) ? eco_parity_icon( 'wishlist' ) : ''; // phpcs:ignore ?></span>
						<span class="eco-acct-card__label"><?php esc_html_e( 'Wishlist', 'eco-fashion' ); ?></span>
						<span class="eco-acct-card__meta" data-eco-wishlist-count hidden></span>
						<?php echo function_exists( 'eco_parity_icon' ) ? eco_parity_icon( 'chev' ) : ''; // phpcs:ignore ?>
					</a>
				<?php endif; ?>
			</nav>

			<section class="eco-acct-recent" aria-labelledby="eco-recent-orders">
				<div class="eco-acct-recent__head">
					<h3 id="eco-recent-orders"><?php esc_html_e( 'Recent orders', 'eco-fashion' ); ?></h3>
					<?php if ( $eco_recent ) : ?>
						<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View all', 'eco-fashion' ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( $eco_recent ) : ?>
					<ul class="eco-order-list">
						<?php foreach ( $eco_recent as $eco_order ) : ?>
							<li>
								<a class="eco-order-row" href="<?php echo esc_url( $eco_order->get_view_order_url() ); ?>">
									<span class="eco-order-row__main">
										<strong>#<?php echo esc_html( $eco_order->get_order_number() ); ?></strong>
										<small><?php echo esc_html( wc_format_datetime( $eco_order->get_date_created() ) ); ?> · <?php echo esc_html( sprintf( /* translators: %d: item count */ _n( '%d item', '%d items', $eco_order->get_item_count(), 'eco-fashion' ), $eco_order->get_item_count() ) ); ?></small>
									</span>
									<span class="eco-status eco-status--<?php echo esc_attr( $eco_order->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $eco_order->get_status() ) ); ?></span>
									<strong class="eco-order-row__total"><?php echo wp_kses_post( $eco_order->get_formatted_order_total() ); ?></strong>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<div class="eco-empty">
						<p><?php esc_html_e( 'No orders yet — when you place one, it will show up here.', 'eco-fashion' ); ?></p>
						<a class="eco-btn eco-btn--black" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Start shopping', 'eco-fashion' ); ?></a>
					</div>
				<?php endif; ?>
			</section>
		<?php else : ?>
			<?php
			/**
			 * My Account content (orders, addresses, account details, …).
			 *
			 * @since 2.6.0
			 */
			do_action( 'woocommerce_account_content' );
			?>
		<?php endif; ?>
	</div>
</div>
