<?php
/**
 * Cart — compact rows with qty pill (like the bag drawer / Next cart),
 * coupon + summary card via the standard cart-collaterals hooks.
 * Form action, nonce, field names and all Woo hooks/filters unchanged.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'eco-parity-account', get_template_directory_uri() . '/assets/css/parity-account.css', array( 'eco-fashion' ), eco_fashion_asset_ver( get_template_directory() . '/assets/css/parity-account.css' ) ); // phpcs:ignore
wp_enqueue_script( 'eco-parity-account', get_template_directory_uri() . '/assets/js/parity-account.js', array(), eco_fashion_asset_ver( get_template_directory() . '/assets/js/parity-account.js' ), true ); // phpcs:ignore

do_action( 'woocommerce_before_cart' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
?>

<form class="woocommerce-cart-form eco-cart" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
	<?php do_action( 'woocommerce_before_cart_table' ); // phpcs:ignore ?>

	<div class="eco-cart__layout">
		<div class="eco-cart__main">
			<ul class="eco-cart-list">
				<?php do_action( 'woocommerce_before_cart_contents' ); // phpcs:ignore ?>

				<?php
				foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
					$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key ); // phpcs:ignore
					$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key ); // phpcs:ignore

					if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) : // phpcs:ignore
						$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key ); // phpcs:ignore
						$eco_var           = '';
						if ( ! empty( $cart_item['variation'] ) ) {
							$eco_parts = array();
							foreach ( $cart_item['variation'] as $eco_k => $eco_v ) {
								$eco_parts[] = wc_attribute_label( str_replace( 'attribute_', '', $eco_k ) ) . ': ' . $eco_v;
							}
							$eco_var = implode( ' · ', $eco_parts );
						}
						?>
						<li class="woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?> eco-cart-row" data-key="<?php echo esc_attr( $cart_item_key ); ?>">
							<?php
							$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image(), $cart_item, $cart_item_key ); // phpcs:ignore
							if ( $product_permalink ) {
								printf( '<a class="eco-cart-row__img" href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore
							} else {
								printf( '<span class="eco-cart-row__img">%s</span>', $thumbnail ); // phpcs:ignore
							}
							?>
							<div class="eco-cart-row__main">
								<?php
								if ( $product_permalink ) {
									printf( '<a class="eco-cart-row__name" href="%s">%s</a>', esc_url( $product_permalink ), wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) ) ); // phpcs:ignore
								} else {
									printf( '<span class="eco-cart-row__name">%s</span>', wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) ) ); // phpcs:ignore
								}
								do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key ); // phpcs:ignore
								echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore
								if ( $eco_var ) {
									echo '<small class="eco-cart-row__var">' . esc_html( $eco_var ) . '</small>';
								}
								if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
									echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'woocommerce' ) . '</p>', $product_id ) ); // phpcs:ignore
								}
								?>
								<div class="eco-cart-row__foot">
									<?php if ( $_product->is_sold_individually() ) : ?>
										<span class="eco-cart-row__sold"><?php echo wp_kses( apply_filters( 'woocommerce_cart_item_quantity', sprintf( '1 <input type="hidden" name="cart[%s][qty]" value="1" />', $cart_item_key ), $cart_item_key, $cart_item ), array( 'input' => array( 'type' => array(), 'name' => array(), 'value' => array() ) ) ); // phpcs:ignore ?></span>
									<?php else : ?>
										<span class="eco-qty-pill eco-cart-qty" data-eco-cart-qty>
											<button type="button" data-eco-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'minus', 13 ); // phpcs:ignore ?></button>
											<?php
											echo apply_filters( // phpcs:ignore
												'woocommerce_cart_item_quantity',
												woocommerce_quantity_input(
													array(
														'input_name'   => "cart[{$cart_item_key}][qty]",
														'input_value'  => $cart_item['quantity'],
														'max_value'    => $_product->get_max_purchase_quantity(),
														'min_value'    => '0',
														'product_name' => $_product->get_name(),
													),
													$_product,
													false
												),
												$cart_item_key,
												$cart_item
											);
											?>
											<button type="button" data-eco-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'plus', 13 ); // phpcs:ignore ?></button>
										</span>
									<?php endif; ?>
									<span class="eco-cart-row__price">
										<?php if ( $cart_item['quantity'] > 1 ) : ?>
											<small><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key ) ); ?> × <?php echo esc_html( $cart_item['quantity'] ); ?></small>
										<?php endif; ?>
										<strong><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ) ); // phpcs:ignore ?></strong>
									</span>
								</div>
							</div>
							<?php
							echo apply_filters( // phpcs:ignore
								'woocommerce_cart_item_remove_link',
								sprintf(
									'<a href="%s" class="remove eco-cart-row__remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">' . eco_fashion_icon( 'trash', 15 ) . '</a>',
									esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
									esc_attr__( 'Remove this item', 'woocommerce' ),
									esc_attr( $product_id ),
									esc_attr( $_product->get_sku() )
								),
								$cart_item_key
							);
							?>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php do_action( 'woocommerce_cart_contents' ); // phpcs:ignore ?>
			</ul>

			<div class="eco-cart__actions">
				<?php if ( wc_coupons_enabled() ) : ?>
					<div class="coupon eco-cart__coupon">
						<label for="coupon_code" class="screen-reader-text"><?php esc_html_e( 'Coupon:', 'woocommerce' ); ?></label>
						<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Coupon code', 'woocommerce' ); ?>" />
						<button type="submit" class="button eco-btn eco-btn--outline" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>"><?php esc_html_e( 'Apply coupon', 'woocommerce' ); ?></button>
						<?php do_action( 'woocommerce_cart_coupon' ); // phpcs:ignore ?>
					</div>
				<?php endif; ?>

				<button type="submit" class="button eco-btn eco-btn--outline" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Update cart', 'woocommerce' ); ?></button>

				<?php do_action( 'woocommerce_cart_actions' ); // phpcs:ignore ?>

				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
			</div>

			<?php do_action( 'woocommerce_after_cart_contents' ); // phpcs:ignore ?>
		</div>

		<aside class="eco-cart__summary">
			<?php echo eco_fashion_free_progress(); // phpcs:ignore ?>
			<p><a class="eco-cart__continue" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php echo eco_fashion_icon( 'arrow-left', 16 ); // phpcs:ignore ?> <?php esc_html_e( 'Continue shopping', 'eco-fashion' ); ?></a>
			<?php if ( eco_fashion_wa_digits() ) : ?> · <a class="eco-cart__continue" href="<?php echo esc_url( 'https://wa.me/' . eco_fashion_wa_digits() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp help with this bag', 'eco-fashion' ); ?></a><?php endif; ?></p>
			<?php do_action( 'woocommerce_after_cart_table' ); // phpcs:ignore ?>
			<div class="cart-collaterals">
				<?php
				/**
				 * Cart collaterals hook. Woo's default cross-sell block is
				 * removed (inc/upsell.php); our configurable cross-sell
				 * section renders below the cart layout instead.
				 *
				 * @hooked woocommerce_cart_totals - 10
				 */
				do_action( 'woocommerce_cart_collaterals' ); // phpcs:ignore
				?>
			</div>
		</aside>
	</div>
</form>

<?php echo eco_rec_cart_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in inc/upsell.php. ?>

<?php do_action( 'woocommerce_after_cart' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
