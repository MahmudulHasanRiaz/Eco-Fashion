<?php
/**
 * Checkout — Next.js storefront parity on WooCommerce rails.
 *
 * Path decision (WooCommerce developer docs, checked 2026-12-13;
 * classic-primary routing added after the live block failure below):
 * - Classic (shortcode) checkout is the PRIMARY surface and the fully
 *   custom Next-like one. The checkout page is intercepted at
 *   `template_include` and rendered by page-checkout-classic.php with
 *   the [woocommerce_checkout] shortcode, whatever the saved page
 *   content is (Checkout block, shortcode, or empty). Root cause of
 *   the live "district absent" report: district had been removed as
 *   an Additional Checkout Field and relied on the block rendering
 *   the core state field from `woocommerce_states` + country locale
 *   — but a theme CSS guard (modern.css) hid
 *   `.wc-block-components-address-form__state` as a supposed
 *   duplicate, and district IS that state field, so the block could
 *   never show it. That guard is fixed, yet block rendering still
 *   depends on the saved inner blocks, the Store API locale schema
 *   and cached assets, none of which the theme controls; the classic
 *   surface is server-rendered from the field filters below, so the
 *   district (state) select with all 64 districts and the searchable
 *   thana select are guaranteed by construction. Customizer →
 *   Checkout → "Checkout rendering" opts out to the saved page
 *   content (block) without losing any block support code below.
 *   Order-pay and order-received endpoints are never intercepted:
 *   Woo renders those from the checkout page content/shortcode
 *   itself, and replacing them would break payment/thank-you.
 * - Classic details:
 *   fields/order via `woocommerce_checkout_fields`, required-state kept
 *   consistent through the country-locale filters (2025-05-13 locale
 *   advisory), validation on `woocommerce_checkout_process`, order data
 *   through WC CRUD (`woocommerce_checkout_create_order`) so HPOS and
 *   posts storage both work. Template override keeps every Woo hook,
 *   nonce and gateway intact.
 * - Block checkout cannot be reshaped by classic hooks (hook
 *   alternatives doc: checkout-fields filters only partially supported,
 *   core fields not editable). It gets the supported APIs instead:
 *   Additional Checkout Fields (`woocommerce_register_additional_
 *   checkout_field`, Woo 8.9+) for thana (district = core state), location validation
 *   hooks, Store API order-processed hook for canonical phone/meta,
 *   plus theme CSS/JS enhancement (searchable thana, delivery info,
 *   sticky CTA). No custom inner blocks: that needs a JS build +
 *   Store API extension and would duplicate the classic surface.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

require_once get_template_directory() . '/inc/checkout-data.php';

/**
 * Compact 3-step progress (Cart -> Checkout -> Thank you), rendered
 * in place of the page title on cart / checkout / order-received.
 *
 * @param int $current 1 = cart, 2 = checkout, 3 = thank you.
 */
function eco_fashion_checkout_steps( $current ) {
	$current = max( 1, min( 3, (int) $current ) );
	$labels  = array(
		__( 'Cart', 'eco-fashion' ),
		__( 'Checkout', 'eco-fashion' ),
		__( 'Thank you', 'eco-fashion' ),
	);
	?>
	<nav class="eco-steps<?php echo 3 === $current ? ' eco-steps--thanks' : ''; ?>" aria-label="<?php esc_attr_e( 'Checkout progress', 'eco-fashion' ); ?>">
		<ol>
			<?php foreach ( $labels as $eco_i => $eco_label ) : ?>
				<?php $eco_n = $eco_i + 1; ?>
				<li class="<?php echo $eco_n < $current ? 'is-done' : ( $eco_n === $current ? 'is-current' : 'is-todo' ); ?>"<?php echo $eco_n === $current ? ' aria-current="step"' : ''; ?>>
					<span class="eco-steps__dot" aria-hidden="true"><?php echo $eco_n < $current ? eco_fashion_icon( 'check', 12 ) : esc_html( $eco_n ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme icon / escaped number. ?></span>
					<span class="eco-steps__label"><?php echo esc_html( $eco_label ); ?><?php if ( $eco_n < $current ) : ?><span class="screen-reader-text"> (<?php esc_html_e( 'completed', 'eco-fashion' ); ?>)</span><?php endif; ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}

/* ------------------------------------------------------------------ */
/* Classic checkout is primary: template_include intercept            */
/* ------------------------------------------------------------------ */

/** Checkout rendering mode: classic (default) or page (opt-out). */
function eco_fashion_checkout_render_mode() {
	$mode = get_theme_mod( 'eco_checkout_render_mode', 'classic' );
	return in_array( $mode, array( 'classic', 'page' ), true ) ? $mode : 'classic';
}

/**
 * Render the classic shortcode checkout on the checkout page,
 * regardless of the saved page content (Checkout block included)?
 *
 * Only the plain checkout page: order-pay / order-received are
 * endpoints Woo serves through the same page and must keep their
 * own rendering, and a missing shortcode (Woo inactive) or the
 * Customizer opt-out falls back to the page exactly as saved.
 * The `eco_fashion_force_classic_checkout` filter is the code-level
 * opt-out for child themes/plugins.
 */
function eco_fashion_force_classic_checkout() {
	$force = 'classic' === eco_fashion_checkout_render_mode()
		&& function_exists( 'is_checkout' ) && is_checkout()
		&& shortcode_exists( 'woocommerce_checkout' )
		&& ! is_feed() && ! is_embed();
	if ( $force && function_exists( 'is_wc_endpoint_url' )
		&& ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) {
		$force = false;
	}
	if ( $force && function_exists( 'wc_get_page_id' ) ) {
		$checkout_id = wc_get_page_id( 'checkout' );
		if ( $checkout_id > 0 && get_queried_object_id() !== $checkout_id ) {
			$force = false;
		}
	}
	return (bool) apply_filters( 'eco_fashion_force_classic_checkout', $force );
}

/**
 * Swap in the theme's classic-checkout page template. The template
 * keeps the normal header/footer/page shell and title, and renders
 * only [woocommerce_checkout] — the saved block/shortcode content is
 * not output, so checkout can never render twice or lose district
 * to a block/locale mismatch. Page content itself is untouched in
 * the database; switching the Customizer mode back restores it.
 *
 * @param string $template Resolved template path.
 * @return string
 */
function eco_fashion_classic_checkout_template( $template ) {
	if ( ! eco_fashion_force_classic_checkout() ) {
		return $template;
	}
	$classic = locate_template( array( 'page-checkout-classic.php' ) );
	return $classic ? $classic : $template;
}
add_filter( 'template_include', 'eco_fashion_classic_checkout_template', 99 );

/* Boss: no coupon box at top. Remove Woo's coupon form server-side
   so it never renders/flashes; summary coupon UI remains. */
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

/**
 * Classic checkout scripts, guaranteed. On a checkout page whose
 * saved content is the Checkout block, Woo may skip enqueueing the
 * classic checkout stack (wc-checkout + wc-country-select +
 * selectWoo) that the shortcode form, district/thana searchable
 * selects and country/state sync depend on. Enqueue the registered
 * handles explicitly when classic rendering is forced; dependencies
 * pull the rest, and re-enqueueing an already-queued handle is a
 * no-op. Priority 15 runs after Woo registers its scripts and
 * before the theme checkout script (priority 20).
 */
function eco_fashion_classic_checkout_scripts() {
	if ( ! eco_fashion_force_classic_checkout() ) {
		return;
	}
	if ( wp_script_is( 'wc-checkout', 'registered' ) ) {
		wp_enqueue_script( 'wc-checkout' );
	}
	if ( wp_style_is( 'select2', 'registered' ) ) {
		wp_enqueue_style( 'select2' );
	}
}
add_action( 'wp_enqueue_scripts', 'eco_fashion_classic_checkout_scripts', 15 );

/** BD store? Base country BD, or BD is the only selling country. */
function eco_fashion_is_bd_store() {
	if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
		return false;
	}
	$base = WC()->countries->get_base_country();
	if ( 'BD' === $base ) {
		return true;
	}
	$allowed = array_keys( (array) WC()->countries->get_allowed_countries() );
	if ( array( 'BD' ) === $allowed ) {
		return true;
	}
	$shipping = array_keys( (array) WC()->countries->get_shipping_countries() );
	return array( 'BD' ) === $shipping;
}

/** Checkout Customizer flag with a sane default. */
/**
 * Country handling (Boss rule): when only one country is allowed
 * (Woo selling countries), or the merchant locks it in Customizer
 * (Checkout -> Country), the country field is hidden at checkout
 * but the fixed country is always set server-side — hiding the
 * field must never produce a Woo validation error, and district
 * (state) options follow that country. Modes: auto (hide when a
 * single country is allowed), fixed_hide (lock to the store base
 * country and hide), show (always show the selector).
 */
function eco_fashion_checkout_country_mode() {
	$mode = get_theme_mod( 'eco_checkout_country_mode', null );
	if ( in_array( $mode, array( 'auto', 'fixed_hide', 'show' ), true ) ) {
		return $mode;
	}
	// Legacy per-field country mode: required/optional meant show.
	$legacy = get_theme_mod( 'eco_co_field_country', null );
	if ( in_array( $legacy, array( 'required', 'optional' ), true ) ) {
		return 'show';
	}
	return 'fixed_hide';
}

/** The one country checkout is locked to, or '' when shopper chooses. */
function eco_fashion_checkout_fixed_country() {
	if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
		return eco_fashion_is_bd_store() ? 'BD' : '';
	}
	$allowed = array_keys( (array) WC()->countries->get_allowed_countries() );
	if ( 1 === count( $allowed ) ) {
		return $allowed[0];
	}
	if ( 'fixed_hide' === eco_fashion_checkout_country_mode() ) {
		$base = WC()->countries->get_base_country();
		return $base ? $base : ( eco_fashion_is_bd_store() ? 'BD' : '' );
	}
	return '';
}

/** Country selector hidden at checkout? (Value still always set.) */
function eco_fashion_checkout_country_hidden() {
	if ( 'show' === eco_fashion_checkout_country_mode() ) {
		return false;
	}
	return '' !== eco_fashion_checkout_fixed_country();
}

function eco_fashion_checkout_flag( $key, $default = true ) {
	$value = get_theme_mod( $key, $default );
	return true === $value || 1 === $value || '1' === $value;
}

/** Per-field mode: hidden|optional|required (Customizer → Checkout). */
function eco_fashion_checkout_field_mode( $field, $default ) {
	// Single source of truth: the Customizer "Field: X" select.
	// (Legacy show/required checkboxes were removed — they could
	// silently override the select, so config never reflected.)
	$value = get_theme_mod( 'eco_co_field_' . $field, null );
	return in_array( $value, array( 'hidden', 'optional', 'required' ), true ) ? $value : $default;
}
function eco_fashion_checkout_field_on( $field, $default ) {
	return 'hidden' !== eco_fashion_checkout_field_mode( $field, $default );
}
function eco_fashion_checkout_field_required( $field, $default ) {
	return 'required' === eco_fashion_checkout_field_mode( $field, $default );
}

/** District IS the Woo state field: BD states = 64 districts. */
function eco_fashion_bd_states( $states ) {
	// Unconditional: BD has no core states, so block checkout hides
	// the state field entirely unless districts exist here — even
	// when the store base/allowed-country setup is not BD-only.
	// Defining BD states is harmless for non-BD stores and also
	// lets shipping zones target districts.
	$states['BD'] = array_combine( eco_fashion_districts(), eco_fashion_districts() );
	return $states;
}
add_filter( 'woocommerce_states', 'eco_fashion_bd_states' );

/**
 * Admin-configurable field order (Customizer → Checkout), Boss order:
 * phone, name, full address, then district + thana side by side.
 * Unknown keys dropped, missing keys appended in default
 * order — the form can never lose a field to a typo.
 *
 * @return string[]
 */
function eco_fashion_checkout_field_order() {
	$known   = array( 'phone', 'name', 'address', 'district', 'thana', 'email', 'country', 'company', 'address2', 'city', 'postcode' );
	$raw     = (string) get_theme_mod( 'eco_checkout_field_order', implode( ',', $known ) );
	// v1.16.12: the old saved default migrates to the Boss order;
	// a genuinely custom order is still honoured.
	if ( 'phone,name,district,thana,address' === preg_replace( '/\s+/', '', strtolower( $raw ) ) ) {
		$raw = implode( ',', $known );
	}
	$out     = array();
	foreach ( preg_split( '/[\s,]+/', strtolower( $raw ) ) as $key ) {
		if ( in_array( $key, $known, true ) && ! in_array( $key, $out, true ) ) {
			$out[] = $key;
		}
	}
	foreach ( $known as $key ) {
		if ( ! in_array( $key, $out, true ) ) {
			$out[] = $key;
		}
	}
	return $out;
}

/**
 * Bangladesh mobile parser — identical acceptance to the Next
 * storefront / EcoMate: 01712345678, +8801712345678, 8801712345678,
 * bare 1712345678, spaces/dashes/dots/parentheses anywhere, Bangla
 * digits. Operator prefix 013–019, exact length. Canonical
 * +8801XXXXXXXXX, or '' when invalid.
 *
 * @param string $input Raw phone input.
 * @return string
 */
function eco_fashion_parse_bd_phone( $input ) {
	if ( ! is_string( $input ) && ! is_numeric( $input ) ) {
		return '';
	}
	$bangla  = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );
	$cleaned = preg_replace( '/[^\d+]/', '', str_replace( $bangla, range( 0, 9 ), (string) $input ) );
	if ( preg_match( '/^\+880(1[3-9]\d{8})$/', $cleaned, $m ) ) {
		return '+880' . $m[1];
	}
	if ( preg_match( '/^880(1[3-9]\d{8})$/', $cleaned, $m ) ) {
		return '+880' . $m[1];
	}
	if ( preg_match( '/^0(1[3-9]\d{8})$/', $cleaned, $m ) ) {
		return '+880' . $m[1];
	}
	if ( preg_match( '/^(1[3-9]\d{8})$/', $cleaned, $m ) ) {
		return '+880' . $m[1];
	}
	return '';
}

/** Canonical district spelling, or '' when not a known district. */
function eco_fashion_canonical_district( $district ) {
	$wanted = strtolower( trim( (string) $district ) );
	foreach ( eco_fashion_districts() as $name ) {
		if ( strtolower( $name ) === $wanted ) {
			return $name;
		}
	}
	return '';
}

/** Canonical thana spelling for a district, or '' when not in it. */
function eco_fashion_canonical_thana( $district, $thana ) {
	$district = eco_fashion_canonical_district( $district );
	$wanted   = strtolower( trim( (string) $thana ) );
	if ( ! $district || '' === $wanted ) {
		return '';
	}
	$thanas = eco_fashion_thanas();
	foreach ( $thanas[ $district ] as $name ) {
		if ( strtolower( $name ) === $wanted ) {
			return $name;
		}
	}
	return '';
}

/* ------------------------------------------------------------------ */
/* Classic checkout fields (Next order, minimal set)                   */
/* ------------------------------------------------------------------ */

/**
 * One address group (billing/shipping) reshaped to the Next set:
 * name, mobile, district, thana, address — in the configured order
 * within their Contact/Delivery sections. Woo core fields that stay
 * (country, city, state, postcode, email) keep working for shipping
 * zones/gateways; city/state/postcode render hidden and sync from
 * district/thana, country hides itself when BD is the only option.
 *
 * @param array  $fields Address fields for the group.
 * @param string $group  billing|shipping.
 * @return array
 */
function eco_fashion_checkout_address_fields( $fields, $group ) {
	$order      = eco_fashion_checkout_field_order();
	$pos        = function ( $key ) use ( $order ) {
		$i = array_search( $key, $order, true );
		return false === $i ? 99 : $i;
	};
	$district_on  = eco_fashion_checkout_field_on( 'district', 'required' );
	$district_req = eco_fashion_checkout_field_required( 'district', 'required' );
	$thana_on     = eco_fashion_checkout_field_on( 'thana', 'required' );
	$thana_req    = eco_fashion_checkout_field_required( 'thana', 'required' );
	$mode = function ( $f, $d ) { return eco_fashion_checkout_field_mode( $f, $d ); };

	// Single full-name field like Next; split into first/last on save.
	unset( $fields[ $group . '_last_name' ] );
	foreach ( array( 'company' => 'company', 'address_2' => 'address2', 'city' => 'city', 'postcode' => 'postcode' ) as $woo_key => $cfg_key ) {
		if ( 'hidden' === $mode( $cfg_key, 'hidden' ) && 'city' !== $cfg_key && 'postcode' !== $cfg_key ) {
			unset( $fields[ $group . '_' . $woo_key ] );
		}
	}
	if ( 'hidden' === $mode( 'name', 'required' ) ) {
		unset( $fields[ $group . '_first_name' ] );
	}

	if ( isset( $fields[ $group . '_first_name' ] ) ) {
		$fields[ $group . '_first_name' ] = array_merge(
			$fields[ $group . '_first_name' ],
			array(
				'label'        => __( 'Name', 'eco-fashion' ),
				'placeholder'  => __( 'Full name', 'eco-fashion' ),
				'required'     => 'required' === $mode( 'name', 'required' ),
				'class'        => array( 'form-row-first', 'eco-co-field', 'eco-co-name' ),
				'autocomplete' => 'name',
				'priority'     => 10 + $pos( 'name' ),
			)
		);
	}
	if ( 'billing' === $group && 'hidden' === $mode( 'phone', 'required' ) ) { unset( $fields['billing_phone'] ); }
	if ( 'billing' === $group && isset( $fields['billing_phone'] ) ) {
		$fields['billing_phone'] = array_merge(
			$fields['billing_phone'],
			array(
				'type'              => 'tel',
				'label'             => __( 'Mobile', 'eco-fashion' ),
				'placeholder'       => '01XXXXXXXXX',
				'required'          => 'required' === $mode( 'phone', 'required' ),
				'class'             => array( 'form-row-last', 'eco-co-field', 'eco-co-phone' ),
				'autocomplete'      => 'tel',
				'validate'          => array(), // BD validation below, not Woo's loose check.
				'custom_attributes' => array( 'inputmode' => 'tel', 'data-eco-bd-phone' => '1' ) + ( 'required' === $mode( 'phone', 'required' ) ? array( 'required' => 'required', 'aria-required' => 'true' ) : array() ),
				'priority'          => 10 + $pos( 'phone' ),
			)
		);
	}
	if ( 'billing' === $group && 'hidden' === $mode( 'email', 'optional' ) ) { unset( $fields['billing_email'] ); }
	if ( 'billing' === $group && isset( $fields['billing_email'] ) ) {
		$email_optional = 'required' !== $mode( 'email', 'optional' );
		$fields['billing_email'] = array_merge(
			$fields['billing_email'],
			array(
				'label'        => $email_optional ? __( 'Email', 'eco-fashion' ) : __( 'Email', 'eco-fashion' ),
				'placeholder'  => __( 'Email', 'eco-fashion' ),
				'required'     => ! $email_optional,
				'class'        => array( 'form-row-wide', 'eco-co-field', 'eco-co-email' ),
				'autocomplete' => 'email',
				'custom_attributes' => array( 'inputmode' => 'email' ),
				'priority'     => 10 + $pos( 'email' ),
			)
		);
	}
	// District = Woo state field itself (label District, searchable
	// selectWoo in checkout.js; BD states are the 64 districts).
	if ( isset( $fields[ $group . '_state' ] ) ) {
		if ( ! $district_on ) {
			$fields[ $group . '_state' ]['required'] = false;
			$fields[ $group . '_state' ]['class'] = array( 'form-row-wide', 'eco-co-geo-hidden' );
			$fields[ $group . '_state' ]['priority'] = 90;
		} else {
			$options = array( '' => __( 'Select district', 'eco-fashion' ) );
			foreach ( eco_fashion_districts() as $name ) { $options[ $name ] = $name; }
			$fields[ $group . '_state' ] = array_merge( $fields[ $group . '_state' ], array(
				'type' => 'select', 'label' => __( 'District', 'eco-fashion' ),
				'required' => $district_req, 'options' => $options,
				'class' => array( 'form-row-first', 'address-field', 'eco-co-field', 'eco-co-district' ),
				'autocomplete' => 'address-level1',
				'custom_attributes' => array( 'data-eco-district' => $group ),
				'priority' => 10 + $pos( 'district' ),
			) );
		}
	}
	if ( $thana_on ) {
		// Options for the already-known district (posted / saved); the
		// checkout script repopulates on district change.
		$known_district = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only prefill.
		if ( isset( $_POST[ $group . '_state' ] ) ) {
			$known_district = eco_fashion_canonical_district( sanitize_text_field( wp_unslash( $_POST[ $group . '_state' ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( ! $known_district && is_user_logged_in() ) {
			$known_district = eco_fashion_canonical_district( get_user_meta( get_current_user_id(), '_eco_district', true ) );
		}
		$options = array( '' => $known_district ? __( 'Select thana', 'eco-fashion' ) : __( 'District first', 'eco-fashion' ) );
		if ( $known_district ) {
			$thanas = eco_fashion_thanas();
			foreach ( $thanas[ $known_district ] as $name ) {
				$options[ $name ] = $name;
			}
		}
		$fields[ $group . '_thana' ] = array(
			'type'              => 'select',
			'label'             => __( 'Thana / Upazila', 'eco-fashion' ),
			'required'          => $thana_req,
			'class'             => array( 'form-row-last', 'address-field', 'eco-co-field', 'eco-co-thana' ),
			'autocomplete'      => 'address-level2',
			'options'           => $options,
			'custom_attributes' => array( 'data-eco-thana' => $group ),
			'priority'          => 10 + $pos( 'thana' ),
		);
	}
	if ( 'hidden' === $mode( 'address', 'required' ) ) { unset( $fields[ $group . '_address_1' ] ); }
	if ( isset( $fields[ $group . '_address_1' ] ) ) {
		$fields[ $group . '_address_1' ] = array_merge(
			$fields[ $group . '_address_1' ],
			array(
				'type'         => 'textarea',
				'label'        => __( 'Full address', 'eco-fashion' ),
				'placeholder'  => __( 'House, road, area', 'eco-fashion' ),
				'required'     => 'required' === $mode( 'address', 'required' ),
				'class'        => array( 'form-row-wide', 'eco-co-field', 'eco-co-address' ),
				'autocomplete' => 'street-address',
				'custom_attributes' => array( 'rows' => '1' ),
				'priority'     => 10 + $pos( 'address' ),
			)
		);
	}
	// Kept for Woo shipping-zone matching, hidden from the shopper:
	// city syncs from thana in checkout.js, state/postcode stay
	// optional (locale filters below agree, per the Woo advisory).
	foreach ( array( 'city' => 'city', 'postcode' => 'postcode', 'company' => 'company', 'address_2' => 'address2' ) as $geo => $cfg ) {
		if ( ! isset( $fields[ $group . '_' . $geo ] ) ) { continue; }
		$m = $mode( $cfg, 'hidden' );
		if ( 'hidden' === $m ) {
			// City/postcode stay in DOM hidden (zone matching + thana sync);
			// company/address2 were already unset above.
			$fields[ $group . '_' . $geo ]['required'] = false;
			$fields[ $group . '_' . $geo ]['class']    = array( 'form-row-wide', 'eco-co-geo-hidden' );
			$fields[ $group . '_' . $geo ]['priority'] = 90;
		} else {
			$fields[ $group . '_' . $geo ]['required'] = 'required' === $m;
			$fields[ $group . '_' . $geo ]['class']    = array( 'form-row-wide', 'eco-co-field' );
			$fields[ $group . '_' . $geo ]['priority'] = 10 + $pos( $cfg );
		}
	}
	if ( isset( $fields[ $group . '_country' ] ) ) {
		$fixed_country = eco_fashion_checkout_fixed_country();
		if ( eco_fashion_checkout_country_hidden() ) {
			// Hidden but present with the fixed value, so the POST
			// always carries a valid country (no Woo error); posted
			// data below forces it again server-side.
			$fields[ $group . '_country' ]['required'] = false;
			$fields[ $group . '_country' ]['default']  = $fixed_country;
			$fields[ $group . '_country' ]['class']    = array( 'form-row-wide', 'eco-co-geo-hidden', 'eco-co-country' );
		} else {
			$fields[ $group . '_country' ]['required'] = true;
			$fields[ $group . '_country' ]['class']    = array( 'form-row-wide', 'eco-co-field', 'eco-co-country' );
		}
		$fields[ $group . '_country' ]['priority'] = eco_fashion_checkout_country_hidden() ? 90 : 10 + $pos( 'country' );
	}
	return $fields;
}

function eco_fashion_checkout_fields( $fields ) {
	if ( ! eco_fashion_is_bd_store() ) {
		return $fields;
	}
	if ( ! empty( $fields['billing'] ) ) {
		$fields['billing'] = eco_fashion_checkout_address_fields( $fields['billing'], 'billing' );
	}
	if ( ! empty( $fields['shipping'] ) ) {
		$fields['shipping'] = eco_fashion_checkout_address_fields( $fields['shipping'], 'shipping' );
	}
	if ( 'hidden' === eco_fashion_checkout_field_mode( 'note', 'optional' ) ) { unset( $fields['order']['order_comments'] ); }
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['required'] = eco_fashion_checkout_field_required( 'note', 'optional' );
		$fields['order']['order_comments'] = array_merge(
			$fields['order']['order_comments'],
			array(
				'label'       => __( 'Order note', 'eco-fashion' ),
				'placeholder' => __( 'Anything we should know?', 'eco-fashion' ),
				'class'       => array( 'form-row-wide', 'eco-co-field', 'eco-co-note' ),
				'custom_attributes' => array( 'rows' => '2' ),
			)
		);
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'eco_fashion_checkout_fields', 50 );

/**
 * Locale must agree with the field changes above (WooCommerce
 * developer advisory 2025-05-13): optional core fields are optional
 * in the BD locale and the default locale too, so block checkout and
 * classic validation never disagree about shipping requirements.
 */
function eco_fashion_checkout_locale_fields( $locale ) {
	// Block checkout reads address-field state from country locale:
	// label/required/hidden/priority per Customizer mode. District is
	// the state field. Email is the block contact field and cannot be
	// hidden/optional via locale (platform limit, stated in Customizer).
	$map = array(
		'first_name' => array( 'name', 'required', __( 'Name', 'eco-fashion' ) ),
		'phone'      => array( 'phone', 'required', __( 'Mobile', 'eco-fashion' ) ),
		// District IS the core Woo state field in block too (BD
		// states = 64 districts via woocommerce_states): label
		// District, visibility/required from Customizer, value
		// lands in billing/shipping state natively — no manual
		// duplicate district field anywhere.
		'state'      => array( 'district', 'required', __( 'District', 'eco-fashion' ) ),
		'address_1'  => array( 'address', 'required', __( 'Full address', 'eco-fashion' ) ),
		'address_2'  => array( 'address2', 'hidden', null ),
		'city'       => array( 'city', 'hidden', null ),
		'postcode'   => array( 'postcode', 'hidden', null ),
		'company'    => array( 'company', 'hidden', null ),
		'country'    => array( 'country', 'hidden', null ),
	);
	foreach ( $map as $key => $cfg ) {
		if ( ! isset( $locale[ $key ] ) ) { $locale[ $key ] = array(); }
		$m = eco_fashion_checkout_field_mode( $cfg[0], $cfg[1] );
		$locale[ $key ]['required'] = 'required' === $m;
		$locale[ $key ]['hidden']   = 'hidden' === $m;
		if ( $cfg[2] ) { $locale[ $key ]['label'] = $cfg[2]; }
	}
	// Country follows the country mode, not the per-field mode:
	// hidden only when locked to one country (value set server-side),
	// otherwise a normal required selector.
	if ( ! isset( $locale['country'] ) ) { $locale['country'] = array(); }
	$locale['country']['hidden']   = eco_fashion_checkout_country_hidden();
	$locale['country']['required'] = ! $locale['country']['hidden'];
	// Field order in block follows locale priority (configured order).
	$eco_order = eco_fashion_checkout_field_order();
	$eco_pos   = function ( $key ) use ( $eco_order ) {
		$i = array_search( $key, $eco_order, true );
		return false === $i ? 9 : $i;
	};
	$eco_prio = array(
		'phone' => 10 + $eco_pos( 'phone' ), 'first_name' => 10 + $eco_pos( 'name' ),
		'address_1' => 10 + $eco_pos( 'address' ), 'state' => 10 + $eco_pos( 'district' ),
		'country' => 10 + $eco_pos( 'country' ), 'city' => 10 + $eco_pos( 'city' ),
		'postcode' => 10 + $eco_pos( 'postcode' ), 'company' => 10 + $eco_pos( 'company' ),
		'address_2' => 10 + $eco_pos( 'address2' ),
	);
	foreach ( $eco_prio as $eco_key => $eco_priority ) {
		if ( ! isset( $locale[ $eco_key ] ) ) { $locale[ $eco_key ] = array(); }
		$locale[ $eco_key ]['priority'] = $eco_priority;
	}
	if ( ! isset( $locale['last_name'] ) ) { $locale['last_name'] = array(); }
	$locale['last_name']['required'] = false;
	$locale['last_name']['hidden']   = true;
	return $locale;
}

/**
 * Phone/company/address-2 visibility is persisted in options
 * (woocommerce_checkout_*_field) and that stored value wins over the
 * locale in block checkout — a store saved as phone=optional showed
 * "Mobile (optional)" despite required=true above (live issue).
 * On a BD store the Next-parity contract is fixed: mobile required,
 * company/address-2 hidden. Filtering the option (not writing it)
 * keeps the merchant's stored value untouched if the theme changes.
 */
function eco_fashion_checkout_field_option( $value, $option ) {
	if ( ! eco_fashion_is_bd_store() ) {
		return $value;
	}
	$map = array(
		'woocommerce_checkout_phone_field'     => array( 'phone', 'required' ),
		'woocommerce_checkout_company_field'   => array( 'company', 'hidden' ),
		'woocommerce_checkout_address_2_field' => array( 'address2', 'hidden' ),
	);
	if ( isset( $map[ $option ] ) ) {
		return eco_fashion_checkout_field_mode( $map[ $option ][0], $map[ $option ][1] );
	}
	return $value;
}
foreach ( array( 'phone', 'company', 'address_2' ) as $eco_field_option ) {
	add_filter( 'option_woocommerce_checkout_' . $eco_field_option . '_field', 'eco_fashion_checkout_field_option', 10, 2 );
	add_filter( 'default_option_woocommerce_checkout_' . $eco_field_option . '_field', 'eco_fashion_checkout_field_option', 10, 2 );
}
unset( $eco_field_option );

function eco_fashion_checkout_country_locale( $locales ) {
	if ( isset( $locales['BD'] ) ) {
		$locales['BD'] = eco_fashion_checkout_locale_fields( $locales['BD'] );
	}
	return $locales;
}
add_filter( 'woocommerce_get_country_locale', 'eco_fashion_checkout_country_locale' );
function eco_fashion_checkout_country_locale_default( $locale ) {
	return eco_fashion_is_bd_store() ? eco_fashion_checkout_locale_fields( $locale ) : $locale;
}
add_filter( 'woocommerce_get_country_locale_default', 'eco_fashion_checkout_country_locale_default' );

/** Default checkout country BD on a BD store (single-address Next flow). */
function eco_fashion_checkout_default_country( $country ) {
	$fixed = eco_fashion_checkout_fixed_country();
	if ( $fixed ) {
		return $fixed;
	}
	return eco_fashion_is_bd_store() ? 'BD' : $country;
}
add_filter( 'default_checkout_billing_country', 'eco_fashion_checkout_default_country' );
add_filter( 'default_checkout_shipping_country', 'eco_fashion_checkout_default_country' );

/** Prefill district/thana from the saved profile (classic or block). */
function eco_fashion_checkout_get_value( $value, $key ) {
	if ( in_array( $key, array( 'billing_country', 'shipping_country' ), true ) ) {
		$fixed = eco_fashion_checkout_fixed_country();
		if ( $fixed && ( eco_fashion_checkout_country_hidden() || ! $value ) ) {
			return $fixed;
		}
		return $value;
	}
	if ( $value || ! is_user_logged_in() ) {
		return $value;
	}
	$user_id = get_current_user_id();
	if ( in_array( $key, array( 'billing_state', 'shipping_state' ), true ) ) {
		$saved = get_user_meta( $user_id, '_eco_district', true );
		if ( ! $saved ) {
			$saved = get_user_meta( $user_id, '_wc_billing/eco-fashion/district', true );
		}
		return $saved ? $saved : $value;
	}
	if ( in_array( $key, array( 'billing_thana', 'shipping_thana' ), true ) ) {
		$saved = get_user_meta( $user_id, '_eco_thana', true );
		if ( ! $saved ) {
			$saved = get_user_meta( $user_id, '_wc_billing/eco-fashion/thana', true );
		}
		return $saved ? $saved : $value;
	}
	return $value;
}
add_filter( 'woocommerce_checkout_get_value', 'eco_fashion_checkout_get_value', 10, 2 );

/* ------------------------------------------------------------------ */
/* Classic validation + canonicalisation + order meta (HPOS CRUD)      */
/* ------------------------------------------------------------------ */

/** Validate one address group's district/thana pair. */
function eco_fashion_validate_district_thana( $group ) {
	$district_on  = eco_fashion_checkout_field_on( 'district', 'required' );
	$thana_on     = eco_fashion_checkout_field_on( 'thana', 'required' );
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Woo checkout nonce verified by Woo.
	$district_raw = isset( $_POST[ $group . '_state' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $group . '_state' ] ) ) : '';
	$thana_raw    = isset( $_POST[ $group . '_thana' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $group . '_thana' ] ) ) : '';
	// phpcs:enable
	// District+thana both disabled: name/phone/address alone must
	// submit cleanly — stale saved values are ignored, never errors.
	if ( ! $district_on && ! $thana_on ) {
		return;
	}
	$district = eco_fashion_canonical_district( $district_raw );
	if ( $district_on && eco_fashion_checkout_field_required( 'district', 'required' ) && ! $district ) {
		wc_add_notice( __( 'Please select your district.', 'eco-fashion' ), 'error' );
		return;
	}
	if ( $district_on && $district_raw && ! $district ) {
		wc_add_notice( __( 'Please select your district.', 'eco-fashion' ), 'error' );
		return;
	}
	if ( $thana_on && $district_on && eco_fashion_checkout_field_required( 'thana', 'required' ) && '' === trim( $thana_raw ) ) {
		wc_add_notice( __( 'Please select your thana / upazila.', 'eco-fashion' ), 'error' );
		return;
	}
	if ( $district_on && $thana_on && $district && '' !== trim( $thana_raw ) && ! eco_fashion_canonical_thana( $district, $thana_raw ) ) {
		wc_add_notice( __( 'Please select a thana / upazila from your district.', 'eco-fashion' ), 'error' );
	}
}

function eco_fashion_checkout_process() {
	if ( ! eco_fashion_is_bd_store() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo checkout nonce verified by Woo.
	$phone = isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
	if ( eco_fashion_checkout_field_on( 'phone', 'required' )
		&& ( eco_fashion_checkout_field_required( 'phone', 'required' ) || '' !== trim( $phone ) )
		&& ! eco_fashion_parse_bd_phone( $phone ) ) {
		wc_add_notice( __( 'Enter a valid mobile number, e.g. 01712345678.', 'eco-fashion' ), 'error' );
	}
	eco_fashion_validate_district_thana( 'billing' );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo checkout nonce verified by Woo.
	if ( ! empty( $_POST['ship_to_different_address'] ) ) {
		eco_fashion_validate_district_thana( 'shipping' );
	}
}
add_action( 'woocommerce_checkout_process', 'eco_fashion_checkout_process' );

/** Store canonical phone + district/thana spellings, whatever was typed. */
function eco_fashion_checkout_posted_data( $data ) {
	if ( ! eco_fashion_is_bd_store() ) {
		return $data;
	}
	if ( ! empty( $data['billing_phone'] ) ) {
		$canonical = eco_fashion_parse_bd_phone( $data['billing_phone'] );
		if ( $canonical ) {
			$data['billing_phone'] = $canonical;
		}
	}
	$fixed_country = eco_fashion_checkout_fixed_country();
	foreach ( array( 'billing', 'shipping' ) as $group ) {
		// Locked/single country is always set server-side, whatever
		// the (possibly hidden) field posted — no country error.
		if ( $fixed_country && ( eco_fashion_checkout_country_hidden() || empty( $data[ $group . '_country' ] ) ) ) {
			$data[ $group . '_country' ] = $fixed_country;
		}
		// Disabled district/thana post nothing: clear stale values so
		// Woo state validation can never reject a name/phone/address
		// only order.
		if ( ! eco_fashion_checkout_field_on( 'district', 'required' ) ) {
			$data[ $group . '_state' ] = '';
		}
		if ( ! eco_fashion_checkout_field_on( 'thana', 'required' ) ) {
			$data[ $group . '_thana' ] = '';
		}
		if ( ! empty( $data[ $group . '_state' ] ) ) {
			$district = eco_fashion_canonical_district( $data[ $group . '_state' ] );
			if ( $district ) {
				$data[ $group . '_state' ] = $district;
				$thana = eco_fashion_canonical_thana( $district, $data[ $group . '_thana' ] ?? '' );
				if ( $thana ) {
					$data[ $group . '_thana' ] = $thana;
					if ( empty( $data[ $group . '_city' ] ) ) {
						$data[ $group . '_city' ] = $thana;
					}
				}
			}
		}
	}
	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'eco_fashion_checkout_posted_data' );

/**
 * Persist district/thana on the order (CRUD only — HPOS-safe), copy
 * billing to shipping when one address was given, split the single
 * name field, canonicalise the phone. Shared by classic + block.
 *
 * @param WC_Order $order    Order being created/processed.
 * @param string   $district Billing district.
 * @param string   $thana    Billing thana.
 * @param string   $s_district Shipping district ('' = same as billing).
 * @param string   $s_thana    Shipping thana ('' = same as billing).
 */
function eco_fashion_checkout_save_order_geo( $order, $district, $thana, $s_district = '', $s_thana = '' ) {
	$district   = eco_fashion_canonical_district( $district );
	$thana      = $district ? eco_fashion_canonical_thana( $district, $thana ) : '';
	$s_district = eco_fashion_canonical_district( $s_district ) ? eco_fashion_canonical_district( $s_district ) : $district;
	$s_thana    = $s_district ? eco_fashion_canonical_thana( $s_district, $s_thana ) : '';
	if ( ! $s_thana && $s_district === $district ) {
		$s_thana = $thana;
	}
	if ( $district ) {
		$order->update_meta_data( '_eco_district', $district );
		$order->set_billing_state( $district );
	}
	if ( $thana ) {
		$order->update_meta_data( '_eco_thana', $thana );
		if ( ! $order->get_billing_city() ) {
			$order->set_billing_city( $thana );
		}
	}
	if ( $s_district ) {
		$order->update_meta_data( '_eco_shipping_district', $s_district );
		$order->set_shipping_state( $s_district );
	}
	if ( $s_thana ) {
		$order->update_meta_data( '_eco_shipping_thana', $s_thana );
		if ( ! $order->get_shipping_city() ) {
			$order->set_shipping_city( $s_thana );
		}
	}
	$fixed_country = eco_fashion_checkout_fixed_country();
	if ( $fixed_country ) {
		if ( eco_fashion_checkout_country_hidden() || ! $order->get_billing_country() ) {
			$order->set_billing_country( $fixed_country );
		}
		if ( eco_fashion_checkout_country_hidden() || ! $order->get_shipping_country() ) {
			$order->set_shipping_country( $fixed_country );
		}
	}
	$phone = eco_fashion_parse_bd_phone( $order->get_billing_phone() );
	if ( $phone ) {
		$order->set_billing_phone( $phone );
	}
	if ( ! $order->get_billing_last_name() ) {
		$parts = preg_split( '/\s+/', trim( $order->get_billing_first_name() ), 2 );
		if ( $parts && count( $parts ) > 1 ) {
			$order->set_billing_first_name( $parts[0] );
			$order->set_billing_last_name( $parts[1] );
		}
	}
}

function eco_fashion_checkout_create_order( $order, $data ) {
	if ( ! eco_fashion_is_bd_store() ) {
		return;
	}
	eco_fashion_checkout_save_order_geo(
		$order,
		$data['billing_state'] ?? '',
		$data['billing_thana'] ?? '',
		$data['shipping_state'] ?? '',
		$data['shipping_thana'] ?? ''
	);
	$user_id = $order->get_customer_id();
	if ( $user_id && ! empty( $data['billing_state'] ) ) {
		update_user_meta( $user_id, '_eco_district', eco_fashion_canonical_district( $data['billing_state'] ) );
		update_user_meta( $user_id, '_eco_thana', eco_fashion_canonical_thana( $data['billing_state'], $data['billing_thana'] ?? '' ) );
	}
}
add_action( 'woocommerce_checkout_create_order', 'eco_fashion_checkout_create_order', 10, 2 );

/** District/thana in admin order screen + customer emails. */
function eco_fashion_admin_order_geo( $order ) {
	$district = $order->get_meta( '_eco_district' );
	$thana    = $order->get_meta( '_eco_thana' );
	if ( $district || $thana ) {
		echo '<p><strong>' . esc_html__( 'District / Thana:', 'eco-fashion' ) . '</strong> '
			. esc_html( trim( $district . ( $thana ? ' / ' . $thana : '' ) ) ) . '</p>';
	}
}
add_action( 'woocommerce_admin_order_data_after_shipping_address', 'eco_fashion_admin_order_geo' );

function eco_fashion_email_order_geo( $fields, $sent_to_admin, $order ) {
	$district = $order->get_meta( '_eco_district' );
	$thana    = $order->get_meta( '_eco_thana' );
	if ( $district ) {
		$fields['eco_district'] = array( 'label' => __( 'District', 'eco-fashion' ), 'value' => $district );
	}
	if ( $thana ) {
		$fields['eco_thana'] = array( 'label' => __( 'Thana / Upazila', 'eco-fashion' ), 'value' => $thana );
	}
	return $fields;
}
add_filter( 'woocommerce_email_order_meta_fields', 'eco_fashion_email_order_geo', 10, 3 );

/* ------------------------------------------------------------------ */
/* Block checkout: Additional Checkout Fields + Store API hooks        */
/* ------------------------------------------------------------------ */

function eco_fashion_register_block_checkout_fields() {
	if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		return;
	}
	// District needs no additional field: it is the core state
	// field (see locale above), thana aligns to it.
	if ( eco_fashion_checkout_field_on( 'thana', 'required' ) ) {
		// Text (not select): thana options depend on the chosen
		// district, which the Additional Fields API cannot express.
		// checkout.js attaches a searchable datalist; the location
		// validation below enforces the district/thana pair.
		woocommerce_register_additional_checkout_field(
			array(
				'id'         => 'eco-fashion/thana',
				'label'      => __( 'Thana / Upazila', 'eco-fashion' ),
				'location'   => 'address',
				'type'       => 'text',
				'required'   => eco_fashion_checkout_field_required( 'thana', 'required' ) && eco_fashion_checkout_field_on( 'district', 'required' ),
				'attributes' => array( 'autocomplete' => 'address-level2', 'data-eco-thana-input' => '1' ),
			)
		);
	}
}
add_action( 'woocommerce_init', 'eco_fashion_register_block_checkout_fields' );

/** Cross-field district/thana validation for block checkout. */
function eco_fashion_block_validate_address_fields( $errors, $fields, $group ) {
	if ( ! eco_fashion_is_bd_store() ) {
		return;
	}
	if ( ! eco_fashion_checkout_field_on( 'district', 'required' )
		&& ! eco_fashion_checkout_field_on( 'thana', 'required' ) ) {
		return; // Both disabled: no geo validation, order submits.
	}
	$district = eco_fashion_canonical_district( $fields['state'] ?? ( $fields['eco-fashion/district'] ?? '' ) );
	if ( eco_fashion_checkout_field_on( 'district', 'required' )
		&& eco_fashion_checkout_field_required( 'district', 'required' ) && ! $district ) {
		$errors->add( 'eco_missing_district', __( 'Please select your district.', 'eco-fashion' ) );
		return;
	}
	$thana    = trim( (string) ( $fields['eco-fashion/thana'] ?? '' ) );
	if ( eco_fashion_checkout_field_on( 'district', 'required' ) && ( $fields['state'] ?? ( $fields['eco-fashion/district'] ?? '' ) ) && ! $district ) {
		$errors->add( 'eco_invalid_district', __( 'Please select your district.', 'eco-fashion' ) );
		return;
	}
	if ( eco_fashion_checkout_field_on( 'district', 'required' ) && eco_fashion_checkout_field_on( 'thana', 'required' ) && $district && '' !== $thana && ! eco_fashion_canonical_thana( $district, $thana ) ) {
		$errors->add( 'eco_invalid_thana', __( 'Please select a thana / upazila from your district.', 'eco-fashion' ) );
	}
}
add_action( 'woocommerce_blocks_validate_location_address_fields', 'eco_fashion_block_validate_address_fields', 10, 3 );

/** Read an additional field from an order via the documented helper. */
function eco_fashion_block_field_value( $order, $field_id, $group ) {
	if ( class_exists( 'Automattic\\WooCommerce\\Blocks\\Package' )
		&& class_exists( 'Automattic\\WooCommerce\\Blocks\\Domain\\Services\\CheckoutFields' ) ) {
		$service = Automattic\WooCommerce\Blocks\Package::container()
			->get( Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );
		if ( $service ) {
			$value = $service->get_field_from_object( $field_id, $order, $group );
			if ( $value ) {
				return $value;
			}
		}
	}
	// Documented meta-key fallback (_wc_billing/…, _wc_shipping/…).
	return $order->get_meta( '_wc_' . $group . '/' . $field_id );
}

/** Block orders get the same canonical phone + district/thana meta. */
function eco_fashion_store_api_order_processed( $order ) {
	if ( ! eco_fashion_is_bd_store() || ! $order ) {
		return;
	}
	// District = core state; additional-field meta is only a
	// fallback for orders placed before v1.16.0.
	$eco_b_district = $order->get_billing_state() ? $order->get_billing_state() : eco_fashion_block_field_value( $order, 'eco-fashion/district', 'billing' );
	$eco_s_district = $order->get_shipping_state() ? $order->get_shipping_state() : eco_fashion_block_field_value( $order, 'eco-fashion/district', 'shipping' );
	eco_fashion_checkout_save_order_geo(
		$order,
		$eco_b_district,
		eco_fashion_block_field_value( $order, 'eco-fashion/thana', 'billing' ),
		$eco_s_district,
		eco_fashion_block_field_value( $order, 'eco-fashion/thana', 'shipping' )
	);
	$order->save();
}
add_action( 'woocommerce_store_api_checkout_order_processed', 'eco_fashion_store_api_order_processed' );

/**
 * Block checkout never runs woocommerce_checkout_process, so enforce
 * the BD mobile server-side on the Store API order submission.
 * Guarded to a fresh POST checkout (not draft PUT updates, not
 * order-pay for an existing order id). RouteException is the
 * documented Store API rejection; the block shows its message.
 */
function eco_fashion_store_api_validate_phone( $order, $request ) {
	if ( ! eco_fashion_is_bd_store() || ! $order || ! $request ) {
		return;
	}
	if ( 'POST' !== $request->get_method() ) {
		return;
	}
	$url_params = $request->get_url_params();
	if ( ! empty( $url_params['id'] ) ) {
		return;
	}
	// Locked/single country + disabled geo, enforced on the order
	// itself so block submission can never fail on a hidden field.
	$fixed_country = eco_fashion_checkout_fixed_country();
	if ( $fixed_country ) {
		if ( eco_fashion_checkout_country_hidden() || ! $order->get_billing_country() ) {
			$order->set_billing_country( $fixed_country );
		}
		if ( eco_fashion_checkout_country_hidden() || ! $order->get_shipping_country() ) {
			$order->set_shipping_country( $fixed_country );
		}
	}
	if ( ! eco_fashion_checkout_field_on( 'district', 'required' ) ) {
		$order->set_billing_state( '' );
		$order->set_shipping_state( '' );
	}
	if ( ! eco_fashion_checkout_field_on( 'phone', 'required' ) ) { return; }
	$phone = eco_fashion_parse_bd_phone( $order->get_billing_phone() );
	if ( ! $phone && ( eco_fashion_checkout_field_required( 'phone', 'required' ) || '' !== trim( (string) $order->get_billing_phone() ) ) ) {
		throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
			'eco_invalid_mobile',
			esc_html__( 'Enter a valid mobile number, e.g. 01712345678.', 'eco-fashion' ),
			400
		);
	}
	if ( $phone ) { $order->set_billing_phone( $phone ); }
}
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'eco_fashion_store_api_validate_phone', 10, 2 );

/* ------------------------------------------------------------------ */
/* Delivery info (config-driven) + checkout assets                     */
/* ------------------------------------------------------------------ */

/**
 * Delivery lines for the (i) popover — derived only from configured
 * Woo shipping zones/methods and the free-shipping threshold. No
 * charge, zone or ETA is ever hardcoded; nothing configured = no
 * popover.
 *
 * @return string[]
 */
function eco_fashion_delivery_info_lines() {
	$lines = array();
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $lines;
	}
	$zones   = WC_Shipping_Zones::get_zones();
	$zones[] = array(
		'zone_name'        => __( 'Other areas', 'eco-fashion' ),
		'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ),
	);
	foreach ( $zones as $zone ) {
		foreach ( (array) ( $zone['shipping_methods'] ?? array() ) as $method ) {
			if ( 'yes' !== $method->enabled ) {
				continue;
			}
			$label = trim( ( $zone['zone_name'] ?? '' ) . ' · ' . $method->get_title() );
			$cost  = '';
			if ( 'flat_rate' === $method->id || 'local_pickup' === $method->id ) {
				$raw  = $method->get_option( 'cost', '' );
				$cost = ( '' !== $raw && is_numeric( $raw ) )
					? ( (float) $raw > 0 ? eco_fashion_plain_price( wc_price( (float) $raw ) ) : __( 'Free', 'eco-fashion' ) )
					: '';
			} elseif ( 'free_shipping' === $method->id ) {
				$min  = (float) $method->get_option( 'min_amount', 0 );
				$cost = $min > 0
					? sprintf( __( 'Free over %s', 'eco-fashion' ), eco_fashion_plain_price( wc_price( $min ) ) )
					: __( 'Free', 'eco-fashion' );
			}
			$line = $cost ? $label . ': ' . $cost : $label;
			if ( ! in_array( $line, $lines, true ) ) {
				$lines[] = $line;
			}
		}
	}
	$threshold = function_exists( 'eco_fashion_free_threshold' ) ? eco_fashion_free_threshold() : 0;
	if ( $threshold > 0 ) {
		$free_line = sprintf( __( 'Free delivery on orders over %s', 'eco-fashion' ), eco_fashion_plain_price( wc_price( $threshold ) ) );
		if ( ! in_array( $free_line, $lines, true ) ) {
			$lines[] = $free_line;
		}
	}
	return array_slice( $lines, 0, 6 );
}

/** BD checkout marker so geo-field guards never touch other stores. */
function eco_fashion_checkout_body_class( $classes ) {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		if ( ! ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) ) {
			$classes[] = 'eco-checkout-minimal';
		}
		$classes[] = eco_fashion_force_classic_checkout()
			? 'eco-checkout-classic'
			: 'eco-checkout-page-content';
		if ( eco_fashion_is_bd_store() ) {
			$classes[] = 'eco-bd-checkout';
		}
		$classes[] = eco_fashion_checkout_flag( 'eco_checkout_payment_desc', false ) ? 'eco-pay-desc-on' : 'eco-pay-desc-off';
		if ( ! eco_fashion_checkout_flag( 'eco_checkout_top_summary', true ) ) { $classes[] = 'eco-co-no-top-summary'; }
		if ( ! eco_fashion_checkout_flag( 'eco_checkout_bottom_summary', true ) ) { $classes[] = 'eco-co-no-bottom-summary'; }
	}
	return $classes;
}
add_filter( 'body_class', 'eco_fashion_checkout_body_class' );

/** Checkout-only script (classic + block enhancement), nothing global. */
function eco_fashion_checkout_assets() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) {
		return;
	}
	$path = get_template_directory() . '/assets/js/checkout.js';
	if ( ! file_exists( $path ) ) {
		return;
	}
	/* Classic primary: run after Woo's checkout stack (jQuery +
	   selectWoo) so district/thana enhancement finds selectWoo on
	   first paint. Guarded on registration — an unregistered dep
	   would make WP drop this script entirely (block opt-out and
	   Woo-inactive keep the dependency-free enqueue). */
	$eco_co_deps = ( eco_fashion_force_classic_checkout() && wp_script_is( 'wc-checkout', 'registered' ) )
		? array( 'wc-checkout' )
		: array();
	wp_enqueue_script( 'eco-fashion-checkout', get_template_directory_uri() . '/assets/js/checkout.js', $eco_co_deps, eco_fashion_asset_ver( $path ), true );
	wp_localize_script(
		'eco-fashion-checkout',
		'ecoCheckout',
		array(
			'bd'           => eco_fashion_is_bd_store(),
			'districts'    => eco_fashion_districts(),
			'thanas'       => eco_fashion_thanas(),
			'deliveryInfo' => eco_fashion_checkout_flag( 'eco_checkout_delivery_info', true ) ? eco_fashion_delivery_info_lines() : array(),
			'phoneHint'    => __( 'Enter a valid mobile number, e.g. 01712345678.', 'eco-fashion' ),
			'placeOrder'   => __( 'Place order', 'eco-fashion' ),
			'trustLine'    => ( function () {
				$cod = get_option( 'woocommerce_cod_settings', array() );
				$text = trim( (string) get_theme_mod( 'eco_trust_cod', 'Cash on delivery' ) );
				return ( $text && is_array( $cod ) && 'yes' === ( $cod['enabled'] ?? '' ) ) ? $text : '';
			} )(),
			'fieldModes'   => array(
				'name' => eco_fashion_checkout_field_mode( 'name', 'required' ),
				'phone' => eco_fashion_checkout_field_mode( 'phone', 'required' ),
				'email' => eco_fashion_checkout_field_mode( 'email', 'optional' ),
				'district' => eco_fashion_checkout_field_mode( 'district', 'required' ),
				'thana' => eco_fashion_checkout_field_mode( 'thana', 'required' ),
				'address' => eco_fashion_checkout_field_mode( 'address', 'required' ),
				'address2' => eco_fashion_checkout_field_mode( 'address2', 'hidden' ),
				'city' => eco_fashion_checkout_field_mode( 'city', 'hidden' ),
				'postcode' => eco_fashion_checkout_field_mode( 'postcode', 'hidden' ),
				'company' => eco_fashion_checkout_field_mode( 'company', 'hidden' ),
				'note' => eco_fashion_checkout_field_mode( 'note', 'optional' ),
			),
			'topSummary'    => eco_fashion_checkout_flag( 'eco_checkout_top_summary', true ),
			'bottomSummary' => eco_fashion_checkout_flag( 'eco_checkout_bottom_summary', true ),
			'paymentDesc'   => eco_fashion_checkout_flag( 'eco_checkout_payment_desc', false ),
			'countryHidden' => eco_fashion_checkout_country_hidden(),
			'fixedCountry'  => eco_fashion_checkout_fixed_country(),
			'deliveryLabel' => __( 'Delivery', 'eco-fashion' ),
			'deliveryPending' => __( 'To be calculated', 'eco-fashion' ),
			'labels'       => array(
				'contact'  => __( 'Contact', 'eco-fashion' ),
				'delivery' => __( 'Delivery', 'eco-fashion' ),
				'payment'  => __( 'Payment', 'eco-fashion' ),
				'summary'  => __( 'Summary', 'eco-fashion' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'eco_fashion_checkout_assets', 20 );
