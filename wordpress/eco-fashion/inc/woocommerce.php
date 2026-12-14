<?php
/**
 * WooCommerce integration: card, quick-add AJAX, cart fragments.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shop grid columns.
 *
 * @return int
 */
function eco_fashion_loop_columns() {
	return 4;
}
add_filter( 'loop_shop_columns', 'eco_fashion_loop_columns' );
add_filter( 'loop_shop_per_page', function () {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public GET.
	$eco_pp = isset( $_GET['per_page'] ) ? absint( wp_unslash( $_GET['per_page'] ) ) : 0;
	if ( in_array( $eco_pp, array( 12, 24, 48 ), true ) ) {
		return $eco_pp;
	}
	$eco_default = (int) get_theme_mod( 'eco_shop_per_page', '24' );
	return in_array( $eco_default, array( 12, 24, 48 ), true ) ? $eco_default : 24;
} );

/**
 * Cart count fragment for the header bag.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function eco_fashion_cart_fragment( $fragments ) {
	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['.eco-bag-count'] = '<span class="eco-bag-count">' . esc_html( $count ) . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'eco_fashion_cart_fragment' );


/**
 * ROOT CAUSE of PDP double-add: the Woo variations form carries a hidden
 * `add-to-cart` field. Serialising the form into our AJAX request made
 * Woo core's WC_Form_Handler::add_to_cart_action (wp_loaded, priority 20,
 * fires on admin-ajax too whenever $_REQUEST['add-to-cart'] is set) add
 * the item first, then eco_fashion_pdp_add added it again. JS now strips
 * the field; this server guard (priority 5, before Woo) removes the
 * native handler + field for our own AJAX actions regardless of client.
 */
function eco_fashion_suppress_native_add() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
	if ( ! in_array( $action, array( 'eco_fashion_pdp_add', 'eco_fashion_quick_add' ), true ) ) {
		return;
	}
	remove_action( 'wp_loaded', array( 'WC_Form_Handler', 'add_to_cart_action' ), 20 );
	unset( $_REQUEST['add-to-cart'], $_POST['add-to-cart'], $_GET['add-to-cart'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}
add_action( 'wp_loaded', 'eco_fashion_suppress_native_add', 5 );

/**
 * Idempotency claim: one token = one add, even if the request is sent
 * twice (double listener, retry, double tap). add_option is atomic in
 * the DB, so parallel duplicates cannot both claim. Returns true when
 * this request may add; false when it is a duplicate. No token (legacy
 * client) = allow, native-handler guard above still protects it.
 */
function eco_fashion_idem_claim() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by caller.
	$token = isset( $_POST['eco_idem'] ) ? sanitize_text_field( wp_unslash( $_POST['eco_idem'] ) ) : '';
	if ( '' === $token ) {
		return true;
	}
	$key = 'eco_idem_' . substr( hash( 'sha256', $token ), 0, 40 );
	if ( ! add_option( $key, time(), '', false ) ) {
		return false;
	}
	$GLOBALS['eco_fashion_idem_key'] = $key;
	if ( ! wp_next_scheduled( 'eco_fashion_idem_cleanup', array( $key ) ) ) {
		wp_schedule_single_event( time() + 600, 'eco_fashion_idem_cleanup', array( $key ) );
	}
	return true;
}
add_action( 'eco_fashion_idem_cleanup', 'delete_option' );

/** Release this request's claim when the add itself failed, so a
 *  same-token retry is not mistaken for a duplicate of a success. */
function eco_fashion_idem_release() {
	if ( ! empty( $GLOBALS['eco_fashion_idem_key'] ) ) {
		delete_option( $GLOBALS['eco_fashion_idem_key'] );
		unset( $GLOBALS['eco_fashion_idem_key'] );
	}
}

/** Duplicate request: report current bag as success, add nothing. */
function eco_fashion_idem_duplicate_response() {
	WC()->cart->calculate_totals();
	wp_send_json_success(
		array(
			'count'     => WC()->cart->get_cart_contents_count(),
			'total'     => WC()->cart->get_cart_total(),
			'body'      => eco_fashion_bag_body(),
			'duplicate' => true,
		)
	);
}

/**
 * Nonce check that answers JSON instead of dying with a plain "-1".
 * Page-cache HTML can carry a nonce past its 12-24h life (or minted
 * for another session); the JS recognises code=bad_nonce, fetches a
 * fresh nonce from eco_fashion_fresh_nonce and retries once with the
 * same idempotency token. check_ajax_referer's default -1/403 body
 * is unparseable, so the add just silently reverted on cached pages.
 */
function eco_fashion_check_nonce() {
	if ( ! check_ajax_referer( 'eco_fashion_quick_add', 'nonce', false ) ) {
		wp_send_json_error(
			array(
				'code'    => 'bad_nonce',
				'message' => __( 'Session expired. Please try again.', 'eco-fashion' ),
			),
			403
		);
	}
}

/** Fresh nonce for stale cached pages (own session only, no-store). */
function eco_fashion_fresh_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'eco_fashion_quick_add' ) ) );
}
add_action( 'wp_ajax_eco_fashion_fresh_nonce', 'eco_fashion_fresh_nonce' );
add_action( 'wp_ajax_nopriv_eco_fashion_fresh_nonce', 'eco_fashion_fresh_nonce' );

/**
 * Quick-add a simple product via AJAX (nonce + Woo cart).
 */
function eco_fashion_quick_add() {
	eco_fashion_check_nonce();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => __( 'Cart unavailable.', 'eco-fashion' ) ), 400 );
	}
	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( ! $product ) {
		wp_send_json_error( array( 'message' => __( 'Product unavailable.', 'eco-fashion' ) ), 400 );
	}
	$variation_id = 0;
	$variation    = array();
	if ( $product->is_type( 'variable' ) ) {
		// A variable product whose choices are already decided (one
		// purchasable variation, or complete default attributes) can
		// cart-add straight from the plus; only a real choice left
		// sends the shopper to the product page/sheet.
		$defaults = $product->get_default_attributes();
		$complete = true;
		foreach ( $product->get_variation_attributes() as $eco_name => $eco_values ) {
			if ( empty( $defaults[ $eco_name ] ) ) { $complete = false; break; }
		}
		if ( $complete ) {
			foreach ( $defaults as $eco_name => $eco_value ) {
				$variation[ 'attribute_' . sanitize_title( $eco_name ) ] = $eco_value;
			}
			$variation_id = WC_Data_Store::load( 'product' )->find_matching_product_variation( $product, $variation );
		}
		if ( ! $variation_id ) {
			$available = array_filter( $product->get_available_variations(), function ( $v ) {
				return ! empty( $v['is_purchasable'] ) && ! empty( $v['is_in_stock'] );
			} );
			if ( 1 === count( $available ) ) {
				$only         = reset( $available );
				$variation_id = (int) $only['variation_id'];
				$variation    = $only['attributes'];
			}
		}
		if ( ! $variation_id ) {
			wp_send_json_error( array( 'message' => __( 'Choose options on the product page.', 'eco-fashion' ), 'redirect' => get_permalink( $product_id ) ), 400 );
		}
	} elseif ( ! $product->is_type( 'simple' ) ) {
		// Grouped/external/custom types can never cart-add directly;
		// stale cached card markup may still offer a pebble for them.
		wp_send_json_error( array( 'message' => __( 'Choose options on the product page.', 'eco-fashion' ), 'redirect' => get_permalink( $product_id ) ), 400 );
	}
	if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		wp_send_json_error( array( 'message' => __( 'Product unavailable.', 'eco-fashion' ) ), 400 );
	}
	if ( ! eco_fashion_idem_claim() ) {
		eco_fashion_idem_duplicate_response();
	}
	wc_clear_notices();
	$added = WC()->cart->add_to_cart( $product_id, 1, $variation_id, $variation );
	if ( ! $added ) {
		eco_fashion_idem_release();
		// Surface Woo's own reason (stock limit, sold individually…)
		// instead of a generic failure the shopper cannot act on.
		$notices = wc_get_notices( 'error' );
		$message = $notices ? wp_strip_all_tags( $notices[0]['notice'] ?? '' ) : '';
		wc_clear_notices();
		wp_send_json_error( array( 'message' => $message ? $message : __( 'Could not add to bag.', 'eco-fashion' ) ), 400 );
	}
	WC()->cart->calculate_totals();
	wp_send_json_success(
		array(
			'count' => WC()->cart->get_cart_contents_count(),
			'total' => WC()->cart->get_cart_total(),
			'body'  => eco_fashion_bag_body(),
		)
	);
}
add_action( 'wp_ajax_eco_fashion_quick_add', 'eco_fashion_quick_add' );
add_action( 'wp_ajax_nopriv_eco_fashion_quick_add', 'eco_fashion_quick_add' );

/**
 * Mini-cart drawer markup (rendered in footer).
 */
function eco_fashion_cart_drawer() {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	?>
	<div class="eco-drawer" id="eco-cart-drawer" hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Your bag', 'eco-fashion' ); ?>">
		<div class="eco-drawer__scrim" data-eco-close></div>
		<aside class="eco-drawer__panel">
			<header class="eco-drawer__head">
				<strong><?php esc_html_e( 'Your bag', 'eco-fashion' ); ?></strong>
				<button type="button" class="eco-icon-btn" data-eco-close aria-label="<?php esc_attr_e( 'Close', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'x', 18 ); // phpcs:ignore ?></button>
			</header>
			<div class="eco-bag-body"><?php echo eco_fashion_bag_body(); // phpcs:ignore ?></div>
		</aside>
	</div>
	<div class="eco-toast" id="eco-toast" role="status" aria-live="polite" hidden></div>
	<?php
}
add_action( 'wp_footer', 'eco_fashion_cart_drawer' );

/** Archive toolbar wrapper: result count left, ordering right, same row. */
function eco_fashion_shop_toolbar_open() { echo '<div class="eco-shop-toolbar">'; }
function eco_fashion_shop_toolbar_close() { echo '</div>'; }
add_action( 'woocommerce_before_shop_loop', 'eco_fashion_shop_toolbar_open', 15 );
add_action( 'woocommerce_before_shop_loop', 'eco_fashion_shop_toolbar_close', 35 );

/** Pebble quick-add + wishlist heart inside Woo loop cards. */
function eco_fashion_loop_pebble() {
	global $product;
	if ( ! $product || ! $product->is_in_stock() ) { return; }
	$id = $product->get_id();
	echo '<button type="button" class="eco-heart" data-eco-wishlist="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'Add to wishlist', 'eco-fashion' ) . '">' . eco_fashion_icon( 'heart', 16, 1.6 ) . '</button>'; // phpcs:ignore
	if ( ! $product->is_type( 'simple' ) ) {
		echo '<a class="eco-pebble" href="' . esc_url( get_permalink( $id ) ) . '" aria-label="' . esc_attr__( 'Choose options', 'eco-fashion' ) . '"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg>' . eco_fashion_icon( 'plus', 10, 1.8 ) . '</span></a>';
	} else {
		echo '<a class="eco-pebble" href="' . esc_url( $product->add_to_cart_url() ) . '" data-eco-quick-add="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'Add to bag', 'eco-fashion' ) . '"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg>' . eco_fashion_icon( 'plus', 10, 1.8 ) . '</span></a>';
	}
}
add_action( 'woocommerce_before_shop_loop_item_title', 'eco_fashion_loop_pebble', 20 );

/** Discount % sale flash like Next card badge. */
function eco_fashion_sale_flash( $html, $post, $product ) {
	if ( $product && $product->is_on_sale() && $product->get_regular_price() ) {
		$pct = round( ( 1 - (float) $product->get_price() / (float) $product->get_regular_price() ) * 100 );
		if ( $pct > 0 ) { return '<span class="onsale">-' . esc_html( $pct ) . '%</span>'; }
	}
	return '';
}
add_filter( 'woocommerce_sale_flash', 'eco_fashion_sale_flash', 10, 3 );

/* --- Parity round: chips, PDP, compact bag --- */
remove_action( 'woocommerce_before_shop_loop_item_title', 'eco_fashion_loop_pebble', 20 );

function eco_fashion_shop_chips() {
	if ( ! taxonomy_exists( 'product_cat' ) ) { return; }
	$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 20 ) );
	if ( ! $cats || is_wp_error( $cats ) ) { return; }
	$shop = wc_get_page_permalink( 'shop' );
	echo '<nav class="eco-chips" aria-label="' . esc_attr__( 'Categories', 'eco-fashion' ) . '">';
	echo '<a class="eco-chip' . ( is_shop() ? ' is-on' : '' ) . '" href="' . esc_url( $shop ) . '">' . esc_html__( 'All', 'eco-fashion' ) . '</a>';
	foreach ( $cats as $c ) {
		if ( 'uncategorized' === $c->slug ) { continue; }
		$on = is_product_category( $c->slug ) ? ' is-on' : '';
		echo '<a class="eco-chip' . esc_attr( $on ) . '" href="' . esc_url( get_term_link( $c ) ) . '">' . esc_html( $c->name ) . ' <small>' . esc_html( $c->count ) . '</small></a>';
	}
	echo '</nav>';
}
add_action( 'woocommerce_before_shop_loop', 'eco_fashion_shop_chips', 5 );

function eco_fashion_pdp_eyebrow() {
	global $product;
	if ( ! $product ) { return; }
	$cats = wc_get_product_category_list( $product->get_id(), ', ' );
	if ( $cats ) { echo '<p class="eco-eyebrow">' . wp_kses_post( $cats ) . '</p>'; }
	$rating = $product->get_average_rating();
	$count  = $product->get_review_count();
	if ( $count > 0 ) { echo '<p class="eco-pdp-stars">' . eco_fashion_stars( $rating ? $rating : 5, 11 ) . ' ' . esc_html( $rating ? number_format_i18n( $rating, 1 ) : '5.0' ) . ' (' . esc_html( $count ) . ' ' . esc_html__( 'reviews', 'eco-fashion' ) . ')</p>'; }
}
add_action( 'woocommerce_single_product_summary', 'eco_fashion_pdp_eyebrow', 4 );

function eco_fashion_pdp_stock() {
	global $product;
	if ( ! $product ) { return; }
	if ( $product->is_in_stock() ) {
		echo '<p class="eco-stock"><span class="eco-stock__dot"></span>' . esc_html__( 'In stock — cash on delivery available', 'eco-fashion' ) . '</p>';
	} else {
		echo '<p class="eco-stock eco-stock--out">' . esc_html__( 'Out of stock', 'eco-fashion' ) . '</p>';
	}
}
add_action( 'woocommerce_single_product_summary', 'eco_fashion_pdp_stock', 15 );

function eco_fashion_pdp_extras() {
	global $product;
	if ( ! $product ) { return; }
	/* Share sits in a compact row right under the CTA row — never
	   between accordions (Boss correction 2026-12-13). Accordion order
	   (Description / Details / Size chart / Delivery & returns) is owned
	   by woocommerce/single-product.php. */
	echo '<p class="eco-pdp-share-row"><button type="button" class="eco-pdp-share" data-eco-share="' . esc_url( $product->get_permalink() ) . '">' . eco_fashion_icon( 'share' ) . esc_html__( 'Share', 'eco-fashion' ) . '</button></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG icon.
	echo '<div class="eco-pdp-trust">';
	$eco_cod = eco_fashion_mod( 'eco_trust_cod', __( 'Cash on delivery', 'eco-fashion' ) );
	if ( $eco_cod ) { echo '<span>' . eco_fashion_icon( 'cash' ) . esc_html( $eco_cod ) . '</span>'; } // phpcs:ignore
	if ( eco_fashion_mod( 'eco_trust_exchange' ) ) { echo '<span>' . eco_fashion_icon( 'return' ) . esc_html( eco_fashion_mod( 'eco_trust_exchange' ) ) . '</span>'; } // phpcs:ignore
	if ( eco_fashion_mod( 'eco_trust_delivery' ) ) { echo '<span>' . eco_fashion_icon( 'truck' ) . esc_html( eco_fashion_mod( 'eco_trust_delivery' ) ) . '</span>'; } // phpcs:ignore
	echo '</div>';
}
add_action( 'woocommerce_single_product_summary', 'eco_fashion_pdp_extras', 35 );

/** Order now: add to bag then straight to checkout. */
function eco_fashion_order_now_redirect( $url ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_REQUEST['eco_order_now'] ) && function_exists( 'wc_get_checkout_url' ) ) { return wc_get_checkout_url(); }
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'eco_fashion_order_now_redirect' );
add_filter( 'woocommerce_product_single_add_to_cart_text', function () { return __( 'Add to bag', 'eco-fashion' ); } );

/** Compact organised bag rows (shared by drawer + fragment). */
function eco_fashion_bag_body() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) { return '<p class="eco-bag-empty">' . esc_html__( 'Your bag is empty.', 'eco-fashion' ) . '</p>'; }
	$cart = WC()->cart;
	if ( $cart->is_empty() ) {
		return '<div class="eco-bag-scroll"><p class="eco-bag-empty">' . esc_html__( 'Your bag is empty.', 'eco-fashion' ) . '</p></div><div class="eco-bag-foot"><a class="eco-btn eco-btn--black eco-btn--block eco-bag-checkout" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Continue shopping', 'eco-fashion' ) . '</a></div>';
	}
	$html = '<div class="eco-bag-scroll"><ul class="eco-bag-list">';
	foreach ( $cart->get_cart() as $key => $item ) {
		$p = $item['data'];
		if ( ! $p ) { continue; }
		$var = '';
		if ( ! empty( $item['variation'] ) ) {
			$parts = array();
			foreach ( $item['variation'] as $k => $v ) { $parts[] = wc_attribute_label( str_replace( 'attribute_', '', $k ) ) . ': ' . $v; }
			$var = implode( ' · ', $parts );
		}
		$html .= '<li class="eco-bag-row" data-key="' . esc_attr( $key ) . '" data-product-id="' . esc_attr( $item['product_id'] ) . '" data-variation-id="' . esc_attr( isset( $item['variation_id'] ) ? $item['variation_id'] : 0 ) . '">';
		$html .= '<a class="eco-bag-row__img" href="' . esc_url( $p->get_permalink() ) . '">' . ( $p->get_image_id() ? $p->get_image( 'thumbnail' ) : eco_fashion_placeholder_html() ) . '</a>';
		$html .= '<div class="eco-bag-row__main"><a class="eco-bag-row__name" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $p->get_name() ) . '</a>';
		if ( $var ) { $html .= '<small>' . esc_html( $var ) . ' <a class="eco-bag-row__change" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html__( 'Change', 'eco-fashion' ) . '</a></small>'; }
		$html .= '<div class="eco-bag-row__foot"><span class="eco-qty-pill"><button type="button" data-eco-qty="-1" aria-label="' . esc_attr__( 'Decrease quantity', 'eco-fashion' ) . '">' . eco_fashion_icon( 'minus', 13 ) . '</button><span>' . esc_html( $item['quantity'] ) . '</span><button type="button" data-eco-qty="1" aria-label="' . esc_attr__( 'Increase quantity', 'eco-fashion' ) . '">' . eco_fashion_icon( 'plus', 13 ) . '</button></span>';
		$html .= '<strong>' . wp_kses_post( wc_price( $item['line_total'] ) ) . '</strong></div></div>';
		$html .= '<button type="button" class="eco-bag-row__remove" data-eco-remove aria-label="' . esc_attr__( 'Remove', 'eco-fashion' ) . '">' . eco_fashion_icon( 'trash' ) . '</button></li>';
	}
	$html .= '</ul>';
	// Cross-sell rail: re-rendered with every bag refresh, so items
	// added from the rail leave it at once. Empty = no rail.
	$html .= eco_rec_drawer_html();
	$html .= '</div><div class="eco-bag-foot">';
	$html .= eco_fashion_free_progress();
	$html .= '<div class="eco-bag-summary"><div class="eco-bag-total"><span>' . esc_html__( 'Subtotal', 'eco-fashion' ) . '</span><strong>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</strong></div>';
	$html .= '<p class="eco-bag-note">' . esc_html__( 'Delivery charge calculated at checkout · Cash on delivery', 'eco-fashion' ) . '</p></div>';
	$html .= '<a class="eco-btn eco-btn--black eco-btn--block eco-bag-checkout" href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html__( 'Checkout — cash on delivery', 'eco-fashion' ) . '</a>';
	$html .= '<div class="eco-bag-links"><a href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'View bag', 'eco-fashion' ) . '</a>';
	if ( eco_fashion_wa_digits() ) {
		$html .= '<a class="eco-bag-wa" href="' . esc_url( 'https://wa.me/' . eco_fashion_wa_digits() ) . '" target="_blank" rel="noopener">' . esc_html__( 'WhatsApp help', 'eco-fashion' ) . '</a>';
	}
	$html .= '</div>';
	$html .= '</div>';
	return $html;
}

function eco_fashion_bag_fragment( $fragments ) {
	$fragments['.eco-bag-body'] = '<div class="eco-bag-body">' . eco_fashion_bag_body() . '</div>';
	$count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['.eco-bag-count'] = '<span class="eco-bag-count' . ( $count ? '' : ' is-empty' ) . '">' . esc_html( $count ) . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'eco_fashion_bag_fragment' );

function eco_fashion_bag_qty() {
	eco_fashion_check_nonce();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) { wp_send_json_error( null, 400 ); }
	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$qty = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;
	if ( ! $key || ! isset( WC()->cart->get_cart()[ $key ] ) ) { wp_send_json_error( null, 400 ); }
	if ( 0 === $qty ) { WC()->cart->remove_cart_item( $key ); } else { WC()->cart->set_quantity( $key, $qty ); }
	WC()->cart->calculate_totals();
	wp_send_json_success( array( 'count' => WC()->cart->get_cart_contents_count(), 'body' => eco_fashion_bag_body() ) );
}
add_action( 'wp_ajax_eco_fashion_bag_qty', 'eco_fashion_bag_qty' );
add_action( 'wp_ajax_nopriv_eco_fashion_bag_qty', 'eco_fashion_bag_qty' );

/** Fresh bag body (drawer must never open on stale fragment HTML). */
function eco_fashion_bag_refresh() {
	eco_fashion_check_nonce();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) { wp_send_json_error( array(), 400 ); }
	wp_send_json_success( array( 'count' => WC()->cart->get_cart_contents_count(), 'body' => eco_fashion_bag_body() ) );
}
add_action( 'wp_ajax_eco_fashion_bag_refresh', 'eco_fashion_bag_refresh' );
add_action( 'wp_ajax_nopriv_eco_fashion_bag_refresh', 'eco_fashion_bag_refresh' );

/** Consistent price decimals everywhere (never ৳100 beside ৳100.00). */
add_filter( 'woocommerce_price_trim_zeros', '__return_false' );

/**
 * PDP add-to-bag via AJAX: drawer opens with fresh body, no page reload
 * and no Woo success notice. Order now keeps the normal submit so its
 * checkout redirect still works. Woo validates variation/stock inside
 * add_to_cart; failures surface as a toast, never a silent reload.
 */
function eco_fashion_pdp_add() {
	eco_fashion_check_nonce();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		wp_send_json_error( array( 'message' => __( 'Cart unavailable.', 'eco-fashion' ) ), 400 );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked above.
	$product_id   = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
	$quantity     = isset( $_POST['quantity'] ) ? max( 1, absint( wp_unslash( $_POST['quantity'] ) ) ) : 1;
	$variation    = array();
	// Woo's own form fields (attribute_*) are the fallback if a client
	// does not send the nested variation[] array.
	foreach ( $_POST as $eco_k => $eco_v ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( 0 === strpos( (string) $eco_k, 'attribute_' ) && is_scalar( $eco_v ) ) {
			$variation[ sanitize_key( $eco_k ) ] = sanitize_text_field( wp_unslash( $eco_v ) );
		}
	}
	if ( isset( $_POST['variation'] ) && is_array( $_POST['variation'] ) ) {
		foreach ( wp_unslash( $_POST['variation'] ) as $eco_k => $eco_v ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_scalar( $eco_v ) ) {
				$variation[ sanitize_key( $eco_k ) ] = sanitize_text_field( $eco_v );
			}
		}
	}
	// phpcs:enable
	$product = $product_id ? wc_get_product( $product_id ) : null;
	// A variation ID sent as product_id resolves to its parent.
	if ( $product && $product->is_type( 'variation' ) ) {
		$variation_id = $product->get_id();
		$product_id   = $product->get_parent_id();
		$product      = $product_id ? wc_get_product( $product_id ) : null;
	}
	if ( ! $product || ! $product->is_purchasable() ) {
		wp_send_json_error( array( 'message' => __( 'Product unavailable.', 'eco-fashion' ) ), 400 );
	}
	if ( $product->is_type( 'variable' ) ) {
		if ( $variation_id && ! $variation ) {
			$eco_v = wc_get_product( $variation_id );
			if ( $eco_v && $eco_v->is_type( 'variation' ) ) {
				$variation = $eco_v->get_variation_attributes();
			}
		}
		// Every variation attribute must be chosen with an allowed value.
		foreach ( $product->get_variation_attributes() as $eco_name => $eco_values ) {
			$eco_key = 'attribute_' . sanitize_title( $eco_name );
			if ( empty( $variation[ $eco_key ] ) || ! in_array( $variation[ $eco_key ], array_map( 'strval', $eco_values ), true ) ) {
				wp_send_json_error( array( 'message' => __( 'Please choose options first.', 'eco-fashion' ) ), 400 );
			}
		}
		if ( ! $variation_id ) {
			// Complete attributes but no ID (stale JS): resolve it.
			$variation_id = WC_Data_Store::load( 'product' )->find_matching_product_variation( $product, $variation );
		}
		$eco_variation = $variation_id ? wc_get_product( $variation_id ) : null;
		if ( ! $eco_variation || ! $eco_variation->is_type( 'variation' ) || $eco_variation->get_parent_id() !== $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Please choose options first.', 'eco-fashion' ) ), 400 );
		}
		// Submitted attributes must match the variation ("any" slots keep
		// the customer's chosen value for the cart line).
		foreach ( $eco_variation->get_variation_attributes() as $eco_key => $eco_value ) {
			if ( '' !== $eco_value && ( ! isset( $variation[ $eco_key ] ) || (string) $eco_value !== $variation[ $eco_key ] ) ) {
				wp_send_json_error( array( 'message' => __( 'Please choose options first.', 'eco-fashion' ) ), 400 );
			}
		}
		if ( ! $eco_variation->is_purchasable() || ! $eco_variation->is_in_stock() ) {
			wp_send_json_error( array( 'message' => __( 'This option is unavailable.', 'eco-fashion' ) ), 400 );
		}
	} else {
		$variation_id = 0;
		$variation    = array();
		if ( ! $product->is_in_stock() ) {
			wp_send_json_error( array( 'message' => __( 'Product unavailable.', 'eco-fashion' ) ), 400 );
		}
	}
	if ( ! eco_fashion_idem_claim() ) {
		eco_fashion_idem_duplicate_response();
	}
	wc_clear_notices();
	$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );
	if ( ! $added ) {
		eco_fashion_idem_release();
		$eco_notices = wc_get_notices( 'error' );
		$eco_msg     = $eco_notices ? wp_strip_all_tags( $eco_notices[0]['notice'] ) : __( 'Could not add to bag.', 'eco-fashion' );
		wc_clear_notices();
		wp_send_json_error( array( 'message' => $eco_msg ), 400 );
	}
	wc_clear_notices();
	WC()->cart->calculate_totals();
	wp_send_json_success(
		array(
			'count' => WC()->cart->get_cart_contents_count(),
			'body'  => eco_fashion_bag_body(),
		)
	);
}
add_action( 'wp_ajax_eco_fashion_pdp_add', 'eco_fashion_pdp_add' );
add_action( 'wp_ajax_nopriv_eco_fashion_pdp_add', 'eco_fashion_pdp_add' );

/**
 * Thank-you page renders its own Next-parity items card
 * (woocommerce/checkout/thankyou.php), so Woo's default order-details
 * table must not also print. Only that one callback is removed — the
 * woocommerce_thankyou hook itself still fires for gateway
 * instructions and tracking/plugin output.
 */
function eco_fashion_thankyou_unhook_details() {
	remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
}
add_action( 'init', 'eco_fashion_thankyou_unhook_details' );

/**
 * Archive routing guarantee (v1.14.2): the advanced filter sidebar lives
 * in woocommerce/archive-product.php, reached via woocommerce.php. A shop
 * page whose content holds Woo blocks (Product Collection) or the
 * [products] shortcode renders through page.php instead and the sidebar
 * silently disappears — the live "no advanced filter" complaint. Force
 * every product-archive surface through the archive template: shop page
 * (block or not), category/tag/brand/attribute taxonomy archives, and a
 * standalone page whose sole content is a product collection/[products]
 * (a landing page with a product rail among other content is untouched).
 * Product search delegates in search.php.
 *
 * @param string $template Resolved template path.
 * @return string
 */
function eco_fashion_archive_template( $template ) {
	if ( is_admin() || ! function_exists( 'is_shop' ) ) {
		return $template;
	}
	$eco_force = is_shop() || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );
	if ( ! $eco_force && is_page() && ! is_front_page() ) {
		$eco_post    = get_queried_object();
		$eco_content = ( $eco_post instanceof WP_Post ) ? (string) $eco_post->post_content : '';
		$eco_is_grid = $eco_content && (
			( function_exists( 'has_block' ) && ( has_block( 'woocommerce/product-collection', $eco_content ) || has_block( 'woocommerce/all-products', $eco_content ) ) )
			|| has_shortcode( $eco_content, 'products' )
		);
		if ( $eco_is_grid ) {
			/* Sole-content check: strip block delimiters + the shortcode;
			   any remaining visible text means a designed landing page. */
			$eco_rest = preg_replace( '/<!--\s*\/?wp:[^>]*-->/', '', $eco_content );
			$eco_rest = preg_replace( '/\[products\b[^\]]*\]/', '', (string) $eco_rest );
			$eco_force = '' === trim( wp_strip_all_tags( (string) $eco_rest ) );
		}
	}
	if ( $eco_force ) {
		$eco_archive = locate_template( 'woocommerce.php' );
		if ( $eco_archive ) {
			return $eco_archive;
		}
	}
	return $template;
}
add_filter( 'template_include', 'eco_fashion_archive_template', 99 );
