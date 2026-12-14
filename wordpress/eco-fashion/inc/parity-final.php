<?php
/**
 * Final parity layer (v1.6.0): account Preferences/Security/Help
 * endpoints, search suggestions, quick-add sheet data, free-delivery
 * progress, bag undo payload, contact form handler. All Woo-native:
 * no order/cart behaviour is replaced, only read + standard actions.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/** WhatsApp digits from the configured store phone (empty = hidden). */
function eco_fashion_wa_digits() {
	$phone = eco_fashion_mod( 'eco_phone' );
	return $phone ? preg_replace( '/\D+/', '', $phone ) : '';
}

/** Page permalink by slug, empty when the page does not exist. */
function eco_fashion_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
}

/** Categories destination: real page when it exists, shop otherwise. */
function eco_fashion_categories_url() {
	$url = eco_fashion_page_url( 'categories' );
	return $url ? $url : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );
}

/** Guest order-tracking destination (page, else account orders). */
function eco_fashion_track_url() {
	foreach ( array( 'order-tracking', 'track-order', 'orders' ) as $slug ) {
		$url = eco_fashion_page_url( $slug );
		if ( $url ) {
			return $url;
		}
	}
	return function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : home_url( '/' );
}

/**
 * Lowest free-shipping threshold configured in Woo shipping zones.
 * 0 when no free-shipping method with a minimum exists — the progress
 * bar then stays hidden instead of inventing a claim.
 */
function eco_fashion_free_threshold() {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return 0.0;
	}
	$best = 0.0;
	$zones = WC_Shipping_Zones::get_zones();
	$zones[] = array( 'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) );
	foreach ( $zones as $zone ) {
		foreach ( (array) ( $zone['shipping_methods'] ?? array() ) as $method ) {
			if ( 'free_shipping' !== $method->id || 'yes' !== $method->enabled ) {
				continue;
			}
			$min = (float) $method->get_option( 'min_amount', 0 );
			if ( $min > 0 && ( 0.0 === $best || $min < $best ) ) {
				$best = $min;
			}
		}
	}
	return $best;
}

/** Free-delivery progress markup for bag drawer / cart (Next parity). */
function eco_fashion_free_progress() {
	$threshold = eco_fashion_free_threshold();
	if ( $threshold <= 0 || ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}
	$subtotal = (float) WC()->cart->get_subtotal();
	$pct      = min( 100, (int) round( $subtotal / $threshold * 100 ) );
	if ( $subtotal >= $threshold ) {
		$label = __( 'You have unlocked free delivery', 'eco-fashion' );
	} else {
		/* translators: %s: amount still needed. */
		$label = sprintf( __( 'Add %s more for free delivery', 'eco-fashion' ), eco_fashion_plain_price( wc_price( $threshold - $subtotal ) ) );
	}
	return '<div class="eco-free-progress" role="progressbar" aria-label="' . esc_attr__( 'Progress to free delivery', 'eco-fashion' )
		. '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( $pct ) . '">'
		. '<p>' . esc_html( $label ) . '</p>'
		. '<span class="eco-free-progress__track"><span style="width:' . esc_attr( $pct ) . '%"></span></span></div>';
}

/* ------------------------------------------------------------------ */
/* Account endpoints: Preferences / Security / Help (Next subpages)    */
/* ------------------------------------------------------------------ */

function eco_fashion_account_endpoints() {
	add_rewrite_endpoint( 'preferences', EP_ROOT | EP_PAGES );
	add_rewrite_endpoint( 'security', EP_ROOT | EP_PAGES );
	add_rewrite_endpoint( 'help', EP_ROOT | EP_PAGES );
}
add_action( 'init', 'eco_fashion_account_endpoints' );
add_action( 'after_switch_theme', function () { eco_fashion_account_endpoints(); flush_rewrite_rules(); } );

function eco_fashion_account_menu( $items ) {
	$out = array();
	if ( ! isset( $items['dashboard'] ) ) {
		$out['dashboard'] = __( 'Dashboard', 'eco-fashion' );
	}
	foreach ( $items as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'edit-account' === $key ) {
			$out['preferences'] = __( 'Preferences', 'eco-fashion' );
			$out['security']    = __( 'Security', 'eco-fashion' );
			$out['help']        = __( 'Help', 'eco-fashion' );
		}
	}
	if ( ! isset( $out['preferences'] ) ) {
		$out['preferences'] = __( 'Preferences', 'eco-fashion' );
		$out['security']    = __( 'Security', 'eco-fashion' );
		$out['help']        = __( 'Help', 'eco-fashion' );
	}
	return $out;
}
add_filter( 'woocommerce_account_menu_items', 'eco_fashion_account_menu' );

function eco_fashion_endpoint_template( $endpoint ) {
	$file = get_template_directory() . '/woocommerce/myaccount/' . $endpoint . '.php';
	if ( file_exists( $file ) ) {
		include $file;
	}
}
add_action( 'woocommerce_account_preferences_endpoint', function () { eco_fashion_endpoint_template( 'preferences' ); } );
add_action( 'woocommerce_account_security_endpoint', function () { eco_fashion_endpoint_template( 'security' ); } );
add_action( 'woocommerce_account_help_endpoint', function () { eco_fashion_endpoint_template( 'help' ); } );

/** Preferences save: notification toggles in user meta (no fake send). */
function eco_fashion_save_preferences() {
	if ( ! isset( $_POST['eco_preferences_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['eco_preferences_nonce'] ) ), 'eco_preferences' ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	$prefs = array();
	foreach ( array( 'order_updates', 'offers', 'back_in_stock' ) as $key ) {
		$prefs[ $key ] = isset( $_POST[ 'eco_pref_' . $key ] ) ? 1 : 0;
	}
	update_user_meta( get_current_user_id(), 'eco_preferences', $prefs );
	if ( function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( __( 'Preferences saved.', 'eco-fashion' ) );
	}
}
add_action( 'template_redirect', 'eco_fashion_save_preferences' );

/** Security: sign out every other session (WP core session tokens). */
function eco_fashion_signout_others() {
	if ( ! isset( $_POST['eco_security_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['eco_security_nonce'] ) ), 'eco_security' ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		return;
	}
	$sessions = WP_Session_Tokens::get_instance( get_current_user_id() );
	$sessions->destroy_others( wp_get_session_token() );
	if ( function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( __( 'Other devices have been signed out.', 'eco-fashion' ) );
	}
}
add_action( 'template_redirect', 'eco_fashion_signout_others' );

/* ------------------------------------------------------------------ */
/* Search suggestions (header overlay): products by name / SKU        */
/* ------------------------------------------------------------------ */

function eco_fashion_search_suggest() {
	eco_fashion_check_nonce();
	$q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	if ( strlen( $q ) < 2 || ! function_exists( 'wc_get_products' ) ) {
		wp_send_json_success( array( 'products' => array(), 'categories' => array() ) );
	}
	/* Thumbnail fallback chain: variable parents often carry no featured
	   image (it lives on a variation / in the gallery), so get_image_id()
	   alone returned '' and the row rendered with no thumb. Parent ->
	   gallery -> first variation image -> Woo placeholder. */
	$eco_thumb = function ( $p ) {
		$id = $p->get_image_id();
		if ( ! $id ) { $gallery = $p->get_gallery_image_ids(); $id = $gallery ? (int) $gallery[0] : 0; }
		if ( ! $id && $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child && $child->get_image_id() ) { $id = $child->get_image_id(); break; }
			}
		}
		$url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
		return $url ? $url : ( function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'thumbnail' ) : '' );
	};
	$eco_row = function ( $p ) use ( $eco_thumb ) {
		return array(
			'name'  => html_entity_decode( $p->get_name(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url'   => $p->get_permalink(),
			'price' => eco_fashion_plain_price( $p->get_price_html() ),
			'image' => $eco_thumb( $p ),
		);
	};
	$products = array();
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 6, 's' => $q, 'type' => array( 'simple', 'variable', 'grouped', 'external' ), 'visibility' => array( 'catalog', 'search', 'visible' ) ) ) as $p ) {
		$products[] = $eco_row( $p );
	}
	if ( ! $products ) { // SKU fallback, like the Next search.
		$by_sku = wc_get_product_id_by_sku( $q );
		if ( $by_sku && ( $p = wc_get_product( $by_sku ) ) ) {
			if ( $p->is_type( 'variation' ) && $p->get_parent_id() ) { $p = wc_get_product( $p->get_parent_id() ); }
			if ( $p ) { $products[] = $eco_row( $p ); }
		}
	}
	$categories = array();
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'search' => $q, 'number' => 4 ) );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( 'uncategorized' !== $term->slug ) {
				$categories[] = array( 'name' => $term->name, 'url' => get_term_link( $term ) );
			}
		}
	}
	wp_send_json_success( array( 'products' => $products, 'categories' => $categories ) );
}
add_action( 'wp_ajax_eco_fashion_search_suggest', 'eco_fashion_search_suggest' );
add_action( 'wp_ajax_nopriv_eco_fashion_search_suggest', 'eco_fashion_search_suggest' );

/* ------------------------------------------------------------------ */
/* Quick-add sheet data for variable products (Next QuickAddSheet)     */
/* ------------------------------------------------------------------ */

/* Colour chip face fallback (Next ColourChip parity): known colour
   name -> hex block; multi -> gradient; unknown -> initial letter.
   The variation's own photo always leads when one exists. */
function eco_fashion_colour_swatch( $name ) {
	$map = array(
		'black' => '#171717', 'white' => '#ffffff', 'offwhite' => '#faf7f0', 'ivory' => '#fffff0',
		'cream' => '#fffdd0', 'beige' => '#e8dcc3', 'brown' => '#7c4a2d', 'chocolate' => '#4b2e2b',
		'tan' => '#d2b48c', 'khaki' => '#b8a888', 'olive' => '#6b7c3f', 'green' => '#1e7d46',
		'emerald' => '#0f7a5c', 'teal' => '#0f766e', 'mint' => '#a7e8c9', 'sage' => '#9caf88',
		'blue' => '#2563eb', 'navy' => '#1e2a5a', 'sky' => '#7dd3fc', 'sky blue' => '#7dd3fc',
		'denim' => '#3b5b8c', 'turquoise' => '#2bb3a3', 'purple' => '#7c3aed', 'lavender' => '#c4b5fd',
		'violet' => '#8b5cf6', 'pink' => '#f472b6', 'hot pink' => '#ec4899', 'magenta' => '#d946ef',
		'red' => '#dc2626', 'maroon' => '#7f1d2d', 'burgundy' => '#800020', 'wine' => '#722f37',
		'orange' => '#f97316', 'coral' => '#ff7f50', 'peach' => '#ffdab9', 'yellow' => '#facc15',
		'mustard' => '#d4a017', 'gold' => '#c9a227', 'golden' => '#daa520', 'silver' => '#c0c0c0',
		'grey' => '#8a8a8a', 'gray' => '#8a8a8a', 'charcoal' => '#36454f', 'ash' => '#b2beb5',
		'light blue' => '#7dd3fc', 'dark blue' => '#1e3a8a', 'light green' => '#86efac',
		'dark green' => '#14532d', 'light pink' => '#fbcfe8', 'dark red' => '#991b1b',
		'light grey' => '#d4d4d8', 'light gray' => '#d4d4d8', 'dark grey' => '#52525b',
		'dark gray' => '#52525b', 'baby pink' => '#f9a8d4', 'royal blue' => '#1d4ed8',
		'bottle green' => '#064e3b', 'off white' => '#faf7f0',
	);
	$key = preg_replace( '/\s+/', ' ', str_replace( array( '-', '_' ), ' ', strtolower( trim( (string) $name ) ) ) );
	if ( isset( $map[ $key ] ) ) {
		return $map[ $key ];
	}
	$words = explode( ' ', $key );
	for ( $i = count( $words ) - 1; $i >= 0; $i-- ) {
		if ( isset( $map[ $words[ $i ] ] ) ) {
			return $map[ $words[ $i ] ];
		}
	}
	return '';
}

function eco_fashion_is_colour_attribute( $taxonomy, $label ) {
	$slug = preg_replace( '/^pa_/', '', strtolower( (string) $taxonomy ) );
	$slug = str_replace( array( '-', '_' ), ' ', $slug );
	$lab  = strtolower( trim( (string) $label ) );
	return in_array( $slug, array( 'color', 'colour' ), true ) || in_array( $lab, array( 'color', 'colour' ), true );
}

function eco_fashion_sheet_data() {
	eco_fashion_check_nonce();
	$id      = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0;
	$product = $id ? wc_get_product( $id ) : null;
	if ( ! $product || 'publish' !== $product->get_status() ) {
		wp_send_json_error( array( 'message' => __( 'Product unavailable.', 'eco-fashion' ) ), 400 );
	}
	$variations = array();
	foreach ( $product->get_available_variations() as $v ) {
		$variations[] = array(
			'id'         => $v['variation_id'],
			'attributes' => $v['attributes'],
			'price'      => isset( $v['display_price'] ) ? eco_fashion_plain_price( wc_price( $v['display_price'] ) ) : '',
			'in_stock'   => ! empty( $v['is_in_stock'] ),
			'image'      => ! empty( $v['image']['thumb_src'] ) ? $v['image']['thumb_src'] : ( ! empty( $v['image']['src'] ) ? $v['image']['src'] : '' ),
			'own_image'  => ! empty( $v['image_id'] ) && (int) $v['image_id'] !== (int) $product->get_image_id(),
			'max_qty'    => isset( $v['max_qty'] ) && '' !== $v['max_qty'] ? max( 1, (int) $v['max_qty'] ) : 99,
		);
	}
	$groups = array();
	foreach ( $product->get_variation_attributes() as $name => $values ) {
		$taxonomy  = str_replace( 'attribute_', '', $name );
		$key       = 'attribute_' . sanitize_title( $taxonomy );
		$label     = wc_attribute_label( $taxonomy );
		$is_colour = eco_fashion_is_colour_attribute( $taxonomy, $label );
		$options   = array();
		foreach ( $values as $value ) {
			$opt_label = $value;
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term ) {
					$opt_label = $term->name;
				}
			}
			$option = array( 'value' => $value, 'label' => $opt_label );
			if ( $is_colour ) {
				/* Chip face = that colour's own variation photo (first
				   match), else hex/multi/initial from the name. */
				$option['image']  = '';
				$option['swatch'] = eco_fashion_colour_swatch( $opt_label );
				$option['multi']  = (bool) preg_match( '/^multi/i', trim( (string) $opt_label ) );
				foreach ( $variations as $v ) {
					if ( isset( $v['attributes'][ $key ] ) && (string) $v['attributes'][ $key ] === (string) $value && ! empty( $v['own_image'] ) && ! empty( $v['image'] ) ) {
						$option['image'] = $v['image'];
						break;
					}
				}
			}
			$options[] = $option;
		}
		$groups[] = array(
			'key'       => $key,
			'label'     => $label,
			'is_colour' => $is_colour,
			'options'   => $options,
		);
	}
	$eco_short = $product->get_short_description();
	if ( ! $eco_short ) {
		$eco_short = $product->get_description();
	}
	wp_send_json_success(
		array(
			'id'           => $id,
			'name'         => $product->get_name(),
			'url'          => $product->get_permalink(),
			'price'        => eco_fashion_plain_price( $product->get_price_html() ),
			'image'        => $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'medium' ) : ( $product->get_gallery_image_ids() ? wp_get_attachment_image_url( (int) $product->get_gallery_image_ids()[0], 'medium' ) : '' ),
			'groups'       => $groups,
			'variations'   => $variations,
			/* Quick-view fields (v1.10.0) */
			'type'         => $product->get_type(),
			'in_stock'     => $product->is_in_stock(),
			'purchasable'  => $product->is_purchasable() && $product->is_in_stock(),
			'rating'       => (float) $product->get_average_rating(),
			'review_count' => (int) $product->get_review_count(),
			'short'        => wp_trim_words( html_entity_decode( wp_strip_all_tags( $eco_short ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 28 ),
			/* Quick-view v1.13.0: no SKU (Boss); qty cap for the stepper. */
			'max_qty'      => $product->is_sold_individually() ? 1 : ( $product->managing_stock() && null !== $product->get_stock_quantity() ? max( 1, (int) $product->get_stock_quantity() ) : 99 ),
		)
	);
}
add_action( 'wp_ajax_eco_fashion_sheet_data', 'eco_fashion_sheet_data' );
add_action( 'wp_ajax_nopriv_eco_fashion_sheet_data', 'eco_fashion_sheet_data' );

/* ------------------------------------------------------------------ */
/* Contact form (Next contact page): mail to store email / admin      */
/* ------------------------------------------------------------------ */

function eco_fashion_contact_submit() {
	if ( ! isset( $_POST['eco_contact_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['eco_contact_nonce'] ) ), 'eco_contact' ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	$name    = isset( $_POST['eco_contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['eco_contact_name'] ) ) : '';
	$contact = isset( $_POST['eco_contact_from'] ) ? sanitize_text_field( wp_unslash( $_POST['eco_contact_from'] ) ) : '';
	$message = isset( $_POST['eco_contact_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['eco_contact_message'] ) ) : '';
	$back    = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	if ( '' === $name || '' === $contact || '' === $message ) {
		wp_safe_redirect( add_query_arg( 'eco_contact', 'missing', $back ) );
		exit;
	}
	$to = eco_fashion_mod( 'eco_email' );
	if ( ! $to ) {
		$to = get_option( 'admin_email' );
	}
	/* translators: %s: store name. */
	$subject = sprintf( __( 'Website message — %s', 'eco-fashion' ), eco_fashion_brand_name() );
	$body    = $name . ' (' . $contact . ")\n\n" . $message;
	$sent    = wp_mail( $to, $subject, $body );
	wp_safe_redirect( add_query_arg( 'eco_contact', $sent ? 'sent' : 'failed', $back ) );
	exit;
}
add_action( 'admin_post_eco_fashion_contact', 'eco_fashion_contact_submit' );
add_action( 'admin_post_nopriv_eco_fashion_contact', 'eco_fashion_contact_submit' );
