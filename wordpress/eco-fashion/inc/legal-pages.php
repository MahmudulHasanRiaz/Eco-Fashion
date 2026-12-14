<?php
/**
 * Legal pages (Terms & Conditions + Privacy Policy) + checkout agree line.
 *
 * Boss rule: under Place order only ONE short line —
 * "By placing this order you agree to our Terms and Policy" — with
 * Terms linked to /terms-and-conditions/ and Policy linked to
 * /privacy-policy/. Both pages are created with editable default
 * content on theme activation/update when missing; existing pages are
 * never overwritten, they just get the theme's readable page design.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/** URL of a legal page: existing page permalink, else its default slug. */
function eco_fashion_legal_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return get_permalink( $page );
	}
	return home_url( '/' . $slug . '/' );
}

/** One-line agree text at checkout (replaces Woo's long privacy text). */
function eco_fashion_checkout_agree_text() {
	return sprintf(
		/* translators: 1: Terms link, 2: Policy link. */
		__( 'By placing this order you agree to our %1$s and %2$s.', 'eco-fashion' ),
		'<a href="' . esc_url( eco_fashion_legal_url( 'terms-and-conditions' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Terms', 'eco-fashion' ) . '</a>',
		'<a href="' . esc_url( eco_fashion_legal_url( 'privacy-policy' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Policy', 'eco-fashion' ) . '</a>'
	);
}
add_filter( 'woocommerce_checkout_privacy_policy_text', 'eco_fashion_checkout_agree_text' );

/** One short line on Register (replaces Woo's long privacy paragraph). */
function eco_fashion_register_agree_text() {
	return sprintf(
		/* translators: 1: Terms link, 2: Policy link. */
		__( 'By creating an account you agree to our %1$s and %2$s.', 'eco-fashion' ),
		'<a href="' . esc_url( eco_fashion_legal_url( 'terms-and-conditions' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Terms', 'eco-fashion' ) . '</a>',
		'<a href="' . esc_url( eco_fashion_legal_url( 'privacy-policy' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Policy', 'eco-fashion' ) . '</a>'
	);
}
add_filter( 'woocommerce_registration_privacy_policy_text', 'eco_fashion_register_agree_text' );

/**
 * Terms presentation mode (Boss, v1.17.1; Woo-system rework v1.17.2).
 *
 * How WooCommerce itself works (official docs):
 * - Classic checkout: a Terms page set in WooCommerce > Settings >
 *   Advanced makes Woo render a REQUIRED checkbox + privacy text;
 *   order cannot be placed unchecked. Text hooks:
 *   woocommerce_checkout_privacy_policy_text and
 *   woocommerce_get_terms_and_conditions_checkbox_text.
 *   woocommerce_checkout_show_terms (server-side) decides whether
 *   Woo renders that whole area at all — no CSS hiding involved.
 * - Block checkout: the Terms and Conditions BLOCK owns this
 *   (Require Checkbox toggle + editable text in the editor); its
 *   default is already a text-only agreement line. A theme setting
 *   cannot and should not override saved block content, so this
 *   setting governs the classic checkout (our default rendering).
 *
 * Modes: text (default, one short line, no checkbox), checkbox
 * required (Woo native checkbox + Woo validation), checkbox
 * optional (Woo has no native optional, so our own checkbox with
 * no validation), off (nothing).
 */
function eco_fashion_checkout_terms_mode() {
	$mode = get_theme_mod( 'eco_checkout_terms_mode', 'text' );
	return in_array( $mode, array( 'text', 'checkbox_optional', 'checkbox_required', 'off' ), true ) ? $mode : 'text';
}

/** Woo renders its terms area only in required-checkbox mode. */
function eco_fashion_checkout_show_terms() {
	return 'checkbox_required' === eco_fashion_checkout_terms_mode();
}
add_filter( 'woocommerce_checkout_show_terms', 'eco_fashion_checkout_show_terms' );

/** Native checkbox label (required mode): short, both pages linked. */
function eco_fashion_terms_checkbox_text() {
	return sprintf(
		/* translators: 1: Terms link, 2: Policy link. */
		__( 'I have read and agree to the %1$s and %2$s.', 'eco-fashion' ),
		'<a href="' . esc_url( eco_fashion_legal_url( 'terms-and-conditions' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Terms', 'eco-fashion' ) . '</a>',
		'<a href="' . esc_url( eco_fashion_legal_url( 'privacy-policy' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Policy', 'eco-fashion' ) . '</a>'
	);
}
add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', 'eco_fashion_terms_checkbox_text' );

/**
 * Privacy text inside Woo's terms area: in required mode the
 * checkbox label already carries both links, so no second line.
 * (Other modes: Woo area is not rendered; our own line below.)
 */
function eco_fashion_checkout_privacy_text( $text ) {
	return 'checkbox_required' === eco_fashion_checkout_terms_mode() ? '' : $text;
}
add_filter( 'woocommerce_checkout_privacy_policy_text', 'eco_fashion_checkout_privacy_text', 20 );

/** Text / optional modes render under Place order; required = Woo native. */
function eco_fashion_render_checkout_terms() {
	$mode = eco_fashion_checkout_terms_mode();
	if ( 'text' === $mode ) {
		echo '<p class="eco-co-terms eco-co-terms--text">' . wp_kses_post( eco_fashion_checkout_agree_text() ) . '</p>';
		return;
	}
	if ( 'checkbox_optional' !== $mode ) {
		return; // off = nothing; required = Woo native checkbox above.
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo checkout nonce verified by Woo.
	$checked = ! empty( $_POST['eco_terms'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	echo '<p class="eco-co-terms eco-co-terms--checkbox"><label class="eco-co-terms__label">'
		. '<input type="checkbox" name="eco_terms" value="1" class="eco-co-terms__input"'
		. ( $checked ? ' checked' : '' ) . ' />'
		. '<span>' . wp_kses_post( eco_fashion_terms_checkbox_text() )
		. ' <span class="eco-co-terms__optional">(' . esc_html__( 'optional', 'eco-fashion' ) . ')</span>'
		. '</span></label></p>';
}
add_action( 'woocommerce_review_order_after_submit', 'eco_fashion_render_checkout_terms' );

/** Default Terms content (editable; merchant replaces with their own). */
function eco_fashion_terms_default_content() {
	$store = get_bloginfo( 'name' );
	return '<!-- wp:paragraph --><p>' . sprintf(
		/* translators: %s: store name. */
		esc_html__( 'Welcome to %s. By using this website and placing an order, you agree to the terms below. Please read them carefully before ordering.', 'eco-fashion' ),
		esc_html( $store )
	) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Orders', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'When you place an order, you confirm that the name, mobile number and delivery address you provide are correct. We may call you to confirm your order before dispatch. An order is accepted once we confirm it; if a product is unavailable, we will inform you and cancel or adjust the order with your consent.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Prices and payment', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'All prices are shown on the product page. The delivery charge, if any, is shown at checkout before you place your order. For cash on delivery, please keep the total amount ready when your parcel arrives.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Delivery', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'We deliver to the address you provide at checkout. Delivery time can vary by district and courier availability. Please check your parcel in front of the delivery person where possible, and let us know immediately if anything is missing or damaged.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Exchange and returns', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'If you receive a wrong, damaged or defective product, contact us as soon as possible with your order number so we can arrange an exchange or return according to our policy. Products must be unused and in their original condition unless they arrived damaged.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Product information', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'We try to show product colours, sizes and details as accurately as possible. Small differences in colour can happen because of screen settings and lighting.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Changes to these terms', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'We may update these terms from time to time. The version published on this page applies to orders placed after it is published.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->';
}

/** Default Privacy Policy content (editable; merchant replaces with their own). */
function eco_fashion_privacy_default_content() {
	$store = get_bloginfo( 'name' );
	return '<!-- wp:paragraph --><p>' . sprintf(
		/* translators: %s: store name. */
		esc_html__( 'This policy explains what information %s collects when you shop with us, why we collect it, and how we protect it.', 'eco-fashion' ),
		esc_html( $store )
	) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'What we collect', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:list --><ul>'
		. '<li>' . esc_html__( 'Your name, mobile number and delivery address, so we can confirm and deliver your order.', 'eco-fashion' ) . '</li>'
		. '<li>' . esc_html__( 'Your email address, only if you choose to provide it.', 'eco-fashion' ) . '</li>'
		. '<li>' . esc_html__( 'Order details such as products, amounts and delivery status.', 'eco-fashion' ) . '</li>'
		. '</ul><!-- /wp:list -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'How we use it', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'We use your information only to process your order, arrange delivery, provide support and prevent fraud or misuse. We do not sell your personal information.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Sharing with delivery partners', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'To deliver your parcel, we share your name, mobile number and address with the courier company handling your delivery. They may use it only to complete the delivery.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Cookies', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'This website uses cookies to keep your bag, remember your preferences and understand how the shop is used. You can block cookies in your browser, but some parts of the shop may not work correctly.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Your choices', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'You can contact us at any time to ask what information we hold about you, or to correct or delete it, as long as we are not required to keep it for order or legal records.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->'
		. '<!-- wp:heading --><h2>' . esc_html__( 'Changes to this policy', 'eco-fashion' ) . '</h2><!-- /wp:heading -->'
		. '<!-- wp:paragraph --><p>' . esc_html__( 'We may update this policy from time to time. The latest version will always be published on this page.', 'eco-fashion' ) . '</p><!-- /wp:paragraph -->';
}

/**
 * Create the two legal pages when missing (never overwrite existing),
 * and point WordPress/WooCommerce settings at them when unset.
 */
function eco_fashion_ensure_legal_pages() {
	$pages = array(
		'terms-and-conditions' => array(
			'title'   => __( 'Terms and Conditions', 'eco-fashion' ),
			'content' => eco_fashion_terms_default_content(),
		),
		'privacy-policy'       => array(
			'title'   => __( 'Privacy Policy', 'eco-fashion' ),
			'content' => eco_fashion_privacy_default_content(),
		),
	);
	$ids = array();
	foreach ( $pages as $slug => $def ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$ids[ $slug ] = $existing->ID;
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $def['title'],
				'post_name'    => $slug,
				'post_content' => $def['content'],
			),
			true
		);
		if ( ! is_wp_error( $id ) && $id ) {
			$ids[ $slug ] = $id;
		}
	}
	// WordPress privacy policy setting (Settings > Privacy), only if unset.
	if ( ! empty( $ids['privacy-policy'] ) && ! (int) get_option( 'wp_page_for_privacy_policy' ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] );
	}
	// WooCommerce terms page (Settings > Advanced), only if unset.
	if ( ! empty( $ids['terms-and-conditions'] ) && ! (int) get_option( 'woocommerce_terms_page_id' ) ) {
		update_option( 'woocommerce_terms_page_id', $ids['terms-and-conditions'] );
	}
}
add_action( 'after_switch_theme', 'eco_fashion_ensure_legal_pages' );

/**
 * Theme replace/update does not fire after_switch_theme, so also ensure
 * once per theme version from admin (cheap option check otherwise).
 */
function eco_fashion_ensure_legal_pages_on_update() {
	if ( get_option( 'eco_fashion_legal_pages_ver' ) === ECO_FASHION_VERSION ) {
		return;
	}
	eco_fashion_ensure_legal_pages();
	update_option( 'eco_fashion_legal_pages_ver', ECO_FASHION_VERSION );
}
add_action( 'admin_init', 'eco_fashion_ensure_legal_pages_on_update' );
