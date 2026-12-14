<?php
/**
 * Customizer: logo mode, colours, hero, delivery/trust, footer,
 * upsell/cross-sell recommendations (defaults in inc/upsell.php).
 * Every claim is config-gated — empty means hidden.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function eco_fashion_settings_schema() {
	$sections = array(
		'eco_fashion_design' => array( 'title' => __( 'Design', 'eco-fashion' ), 'priority' => 30, 'description' => __( 'Logo mode, colours and announcement bar.', 'eco-fashion' ) ),
		'eco_fashion_hero' => array( 'title' => __( 'Homepage hero', 'eco-fashion' ), 'priority' => 31, 'description' => __( 'Hero text, image and promo strip.', 'eco-fashion' ) ),
		'eco_fashion_trust' => array( 'title' => __( 'Delivery & trust', 'eco-fashion' ), 'priority' => 32, 'description' => __( 'Trust lines shown only when filled in.', 'eco-fashion' ) ),
		'eco_fashion_recommendations' => array( 'title' => __( 'Upsell & cross-sell', 'eco-fashion' ), 'priority' => 34, 'description' => __( 'Product recommendations on the product page, in the bag drawer and on the cart page. Products come from WooCommerce linked products (upsells/cross-sells) and, if allowed below, the same category/tag. A section with nothing to show stays hidden.', 'eco-fashion' ) ),
		'eco_fashion_footer' => array( 'title' => __( 'Footer & contact', 'eco-fashion' ), 'priority' => 33, 'description' => __( 'Footer description, address, contact and social links. Empty means hidden.', 'eco-fashion' ) ),
		'eco_fashion_home' => array( 'title' => __( 'Homepage sections', 'eco-fashion' ), 'priority' => 35, 'description' => __( 'Which homepage sections are shown.', 'eco-fashion' ) ),
		'eco_fashion_shop' => array( 'title' => __( 'Shop page', 'eco-fashion' ), 'priority' => 36, 'description' => __( 'Archive defaults and card options.', 'eco-fashion' ) ),
		'eco_fashion_checkout' => array( 'title' => __( 'Checkout', 'eco-fashion' ), 'priority' => 37, 'description' => __( 'Next-style checkout: classic rendering by default (district/thana guaranteed), field order and delivery info. Delivery charges stay in WooCommerce shipping zones; payment methods stay in WooCommerce payments.', 'eco-fashion' ) ),
	);

	$fields = array(
		// key, section, label, type, default.
		array( 'eco_logo_mode', 'eco_fashion_design', __( 'Header logo mode', 'eco-fashion' ), 'select', 'logo' ),
		array( 'eco_accent', 'eco_fashion_design', __( 'Accent colour', 'eco-fashion' ), 'color', '#e11d48' ),
		array( 'eco_pdp_ratio', 'eco_fashion_design', __( 'Product image ratio', 'eco-fashion' ), 'select', '3-4' ),
		array( 'eco_hero_title', 'eco_fashion_hero', __( 'Hero title (max ~30 chars)', 'eco-fashion' ), 'text', '' ),
		array( 'eco_hero_subtitle', 'eco_fashion_hero', __( 'Hero subtitle (max ~60 chars)', 'eco-fashion' ), 'text', '' ),
		array( 'eco_hero_cta', 'eco_fashion_hero', __( 'Hero button text', 'eco-fashion' ), 'text', '' ),
		array( 'eco_hero_url', 'eco_fashion_hero', __( 'Hero button URL', 'eco-fashion' ), 'url', '' ),
		array( 'eco_trust_cod', 'eco_fashion_trust', __( 'Trust: cash on delivery text', 'eco-fashion' ), 'text', 'Cash on delivery' ),
		array( 'eco_trust_delivery', 'eco_fashion_trust', __( 'Trust: delivery text', 'eco-fashion' ), 'text', '' ),
		array( 'eco_trust_exchange', 'eco_fashion_trust', __( 'Trust: exchange text', 'eco-fashion' ), 'text', '' ),
		array( 'eco_trust_support', 'eco_fashion_trust', __( 'Trust: support text', 'eco-fashion' ), 'text', '' ),
		array( 'eco_pay_with', 'eco_fashion_footer', __( 'Pay with line (e.g. COD, bKash, Nagad)', 'eco-fashion' ), 'text', 'COD' ),
		array( 'eco_footer_desc', 'eco_fashion_footer', __( 'Footer description (empty = site tagline)', 'eco-fashion' ), 'textarea', '' ),
		array( 'eco_address', 'eco_fashion_footer', __( 'Address (clear = hidden)', 'eco-fashion' ), 'textarea', ECO_FASHION_DEFAULT_ADDRESS ),
		array( 'eco_phone', 'eco_fashion_footer', __( 'Phone', 'eco-fashion' ), 'text', '' ),
		array( 'eco_email', 'eco_fashion_footer', __( 'Email', 'eco-fashion' ), 'email', '' ),
		array( 'eco_facebook', 'eco_fashion_footer', __( 'Facebook URL (clear = hidden)', 'eco-fashion' ), 'url', 'https://www.facebook.com/' ),
		array( 'eco_instagram', 'eco_fashion_footer', __( 'Instagram URL (clear = hidden)', 'eco-fashion' ), 'url', 'https://www.instagram.com/' ),
		array( 'eco_tiktok', 'eco_fashion_footer', __( 'TikTok URL (clear = hidden)', 'eco-fashion' ), 'url', 'https://www.tiktok.com/' ),
		array( 'eco_youtube', 'eco_fashion_footer', __( 'YouTube URL (clear = hidden)', 'eco-fashion' ), 'url', 'https://www.youtube.com/' ),
		array( 'eco_whatsapp', 'eco_fashion_footer', __( 'WhatsApp URL (clear = hidden)', 'eco-fashion' ), 'url', 'https://wa.me/' ),
		array( 'eco_announce_text', 'eco_fashion_design', __( 'Announcement bar text (empty = hidden)', 'eco-fashion' ), 'text', '' ),
		array( 'eco_announce_url', 'eco_fashion_design', __( 'Announcement bar link URL', 'eco-fashion' ), 'url', '' ),
		array( 'eco_announce_label', 'eco_fashion_design', __( 'Announcement bar link label', 'eco-fashion' ), 'text', '' ),
		array( 'eco_promo_text', 'eco_fashion_hero', __( 'Home promo strip text (empty = hidden)', 'eco-fashion' ), 'text', '' ),
		array( 'eco_promo_body', 'eco_fashion_hero', __( 'Home promo strip sub-text', 'eco-fashion' ), 'text', '' ),
		array( 'eco_promo_url', 'eco_fashion_hero', __( 'Home promo strip URL', 'eco-fashion' ), 'url', '' ),
		array( 'eco_trust_cod_sub', 'eco_fashion_trust', __( 'Trust: cash on delivery sub-line', 'eco-fashion' ), 'text', 'Pay at your door' ),
		array( 'eco_trust_delivery_sub', 'eco_fashion_trust', __( 'Trust: delivery sub-line', 'eco-fashion' ), 'text', '' ),
		array( 'eco_trust_exchange_sub', 'eco_fashion_trust', __( 'Trust: exchange sub-line', 'eco-fashion' ), 'text', '' ),
		array( 'eco_trust_inspect', 'eco_fashion_trust', __( 'Trust: check-before-paying text', 'eco-fashion' ), 'text', '' ),
		array( 'eco_trust_inspect_sub', 'eco_fashion_trust', __( 'Trust: check-before-paying sub-line', 'eco-fashion' ), 'text', '' ),
		array( 'eco_hours', 'eco_fashion_footer', __( 'Opening hours', 'eco-fashion' ), 'text', '' ),
		array( 'eco_home_categories', 'eco_fashion_home', __( 'Show category rail', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_home_featured', 'eco_fashion_home', __( 'Show featured products', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_home_second', 'eco_fashion_home', __( 'Show New in / Best sellers', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_home_reviews', 'eco_fashion_home', __( 'Show customer reviews (real reviews only)', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_shop_per_page', 'eco_fashion_shop', __( 'Products per page (default)', 'eco-fashion' ), 'select', '24' ),
		array( 'eco_shop_quick_view', 'eco_fashion_shop', __( 'Quick view button on product cards', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_shop_rating_filter', 'eco_fashion_shop', __( 'Rating filter on shop page', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_checkout_render_mode', 'eco_fashion_checkout', __( 'Checkout rendering', 'eco-fashion' ), 'select', 'classic' ),
		array( 'eco_checkout_field_order', 'eco_fashion_checkout', __( 'Checkout field sequence — drag to reorder', 'eco-fashion' ), 'text', 'phone,name,address,district,thana,email,country,company,address2,city,postcode' ),
		array( 'eco_co_field_name', 'eco_fashion_checkout', __( 'Field: Name', 'eco-fashion' ), 'select', 'required' ),
		array( 'eco_co_field_phone', 'eco_fashion_checkout', __( 'Field: Mobile', 'eco-fashion' ), 'select', 'required' ),
		array( 'eco_co_field_email', 'eco_fashion_checkout', __( 'Field: Email (block checkout: email stays as Woo contact field)', 'eco-fashion' ), 'select', 'optional' ),
		array( 'eco_co_field_district', 'eco_fashion_checkout', __( 'Field: District (searchable select)', 'eco-fashion' ), 'select', 'required' ),
		array( 'eco_co_field_thana', 'eco_fashion_checkout', __( 'Field: Thana / Upazila', 'eco-fashion' ), 'select', 'required' ),
		array( 'eco_co_field_address', 'eco_fashion_checkout', __( 'Field: Address', 'eco-fashion' ), 'select', 'required' ),
		array( 'eco_co_field_address2', 'eco_fashion_checkout', __( 'Field: Address line 2', 'eco-fashion' ), 'select', 'hidden' ),
		array( 'eco_co_field_city', 'eco_fashion_checkout', __( 'Field: City (hidden = synced from thana)', 'eco-fashion' ), 'select', 'hidden' ),
		array( 'eco_co_field_postcode', 'eco_fashion_checkout', __( 'Field: Postcode', 'eco-fashion' ), 'select', 'hidden' ),
		array( 'eco_co_field_company', 'eco_fashion_checkout', __( 'Field: Company', 'eco-fashion' ), 'select', 'hidden' ),
		array( 'eco_checkout_country_mode', 'eco_fashion_checkout', __( 'Country at checkout', 'eco-fashion' ), 'select', 'fixed_hide' ),
		array( 'eco_co_field_note', 'eco_fashion_checkout', __( 'Field: Order note (block: remove Order Note block to hide)', 'eco-fashion' ), 'select', 'optional' ),
		array( 'eco_checkout_delivery_info', 'eco_fashion_checkout', __( 'Delivery information (i) from shipping zones', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_checkout_top_summary', 'eco_fashion_checkout', __( 'Summary: compact expandable at top', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_checkout_bottom_summary', 'eco_fashion_checkout', __( 'Summary: full summary below Place order (coupon inside)', 'eco-fashion' ), 'checkbox', true ),
		array( 'eco_checkout_payment_desc', 'eco_fashion_checkout', __( 'Payment: show gateway description under method name', 'eco-fashion' ), 'checkbox', false ),
		array( 'eco_checkout_terms_mode', 'eco_fashion_checkout', __( 'Terms & Policy at checkout (classic checkout)', 'eco-fashion' ), 'select', 'text' ),
	);
	// Recommendation fields: defaults come from inc/upsell.php so the
	// Customizer and the render can never disagree. Grouped by
	// placement, then shared source/card behaviour.
	$eco_rec_defaults = eco_rec_defaults();
	$eco_rec_fields   = array(
		array( 'eco_rec_pdp_upsell_enable', __( 'Product page upsell — show section', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_pdp_upsell_heading', __( 'Product page upsell — heading (empty = no heading)', 'eco-fashion' ), 'text' ),
		array( 'eco_rec_pdp_upsell_count', __( 'Product page upsell — product count (1–12)', 'eco-fashion' ), 'number' ),
		array( 'eco_rec_pdp_related_enable', __( 'Product page related — show section', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_pdp_related_heading', __( 'Product page related — heading (empty = no heading)', 'eco-fashion' ), 'text' ),
		array( 'eco_rec_pdp_related_count', __( 'Product page related — product count (1–12)', 'eco-fashion' ), 'number' ),
		array( 'eco_rec_pdp_position', __( 'Product page — upsell position', 'eco-fashion' ), 'select' ),
		array( 'eco_rec_drawer_enable', __( 'Bag drawer cross-sell — show rail', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_drawer_heading', __( 'Bag drawer cross-sell — heading (empty = no heading)', 'eco-fashion' ), 'text' ),
		array( 'eco_rec_drawer_count', __( 'Bag drawer cross-sell — product count (1–12)', 'eco-fashion' ), 'number' ),
		array( 'eco_rec_cart_enable', __( 'Cart page cross-sell — show section', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_cart_heading', __( 'Cart page cross-sell — heading (empty = no heading)', 'eco-fashion' ), 'text' ),
		array( 'eco_rec_cart_count', __( 'Cart page cross-sell — product count (1–12)', 'eco-fashion' ), 'number' ),
		array( 'eco_rec_source', __( 'Product source', 'eco-fashion' ), 'select' ),
		array( 'eco_rec_card_style', __( 'Card style', 'eco-fashion' ), 'select' ),
		array( 'eco_rec_layout', __( 'Layout (product + cart page)', 'eco-fashion' ), 'select' ),
		array( 'eco_rec_show_wishlist', __( 'Show wishlist heart on cards', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_show_rating', __( 'Show rating on cards (only when reviews exist)', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_hide_in_bag', __( 'Hide products already in the bag (product page)', 'eco-fashion' ), 'checkbox' ),
		array( 'eco_rec_hide_out_of_stock', __( 'Hide out-of-stock products', 'eco-fashion' ), 'checkbox' ),
	);
	foreach ( $eco_rec_fields as $eco_rec_field ) {
		$fields[] = array( $eco_rec_field[0], 'eco_fashion_recommendations', $eco_rec_field[1], $eco_rec_field[2], $eco_rec_defaults[ $eco_rec_field[0] ] );
	}

	$eco_choices = array(
		'eco_checkout_render_mode' => array(
			'classic' => __( 'Classic checkout — district/thana guaranteed, ignores page block (default)', 'eco-fashion' ),
			'page'    => __( 'Page content as saved — Checkout block / shortcode (opt-out)', 'eco-fashion' ),
		),
		'eco_checkout_terms_mode' => array(
			'text'              => __( 'Text only — one short line with Terms & Policy links, no checkbox (default)', 'eco-fashion' ),
			'checkbox_optional' => __( 'Checkbox — optional', 'eco-fashion' ),
			'checkbox_required' => __( 'Checkbox — required to place order', 'eco-fashion' ),
			'off'               => __( 'Off — show nothing', 'eco-fashion' ),
		),
		'eco_checkout_country_mode' => array(
			'auto'       => __( 'Auto — hide & lock when only one country is allowed', 'eco-fashion' ),
			'fixed_hide' => __( 'Fixed — lock to store country & hide selector (default)', 'eco-fashion' ),
			'show'       => __( 'Always show country selector', 'eco-fashion' ),
		),
		'eco_rec_pdp_position' => array(
			'before_related' => __( 'Upsell before related (default)', 'eco-fashion' ),
			'after_related'  => __( 'Upsell after related', 'eco-fashion' ),
		),
		'eco_rec_source'       => array(
			'native_fallback' => __( 'Woo linked first, then same category/tag, then best-selling/latest (default)', 'eco-fashion' ),
			'native'          => __( 'Woo linked products only (upsells/cross-sells)', 'eco-fashion' ),
			'category'        => __( 'Same category/tag, then best-selling/latest (no Woo links)', 'eco-fashion' ),
		),
		'eco_rec_card_style'   => array(
			'standard' => __( 'Standard — Add to bag / Choose options button (default)', 'eco-fashion' ),
			'compact'  => __( 'Compact — pebble quick-add', 'eco-fashion' ),
			'minimal'  => __( 'Minimal — image, title, price only', 'eco-fashion' ),
		),
		'eco_rec_layout'       => array(
			'rail_grid' => __( 'Mobile swipe rail, desktop grid (default)', 'eco-fashion' ),
			'rail'      => __( 'Swipe rail on all screens', 'eco-fashion' ),
			'grid'      => __( 'Grid on all screens', 'eco-fashion' ),
		),
	);

	// Choice lists that live next to their control in the Customizer.
	$eco_choices['eco_pdp_ratio'] = array( '3-4' => __( '3:4 portrait (default)', 'eco-fashion' ), '4-5' => __( '4:5 portrait', 'eco-fashion' ), '1-1' => __( '1:1 square', 'eco-fashion' ) );
	$eco_choices['eco_shop_per_page'] = array( '12' => '12', '24' => '24', '48' => '48' );
	$eco_choices['eco_logo_mode'] = array( 'logo' => __( 'Logo only', 'eco-fashion' ), 'icon-name' => __( 'Icon + business name', 'eco-fashion' ), 'name' => __( 'Name only', 'eco-fashion' ) );
	$eco_field_mode_choices = array( 'hidden' => __( 'Hidden / disabled', 'eco-fashion' ), 'optional' => __( 'Optional', 'eco-fashion' ), 'required' => __( 'Required', 'eco-fashion' ) );
	foreach ( $fields as $eco_i => $eco_f ) {
		if ( 0 === strpos( $eco_f[0], 'eco_co_field_' ) ) {
			$eco_choices[ $eco_f[0] ] = $eco_field_mode_choices;
		}
	}
	return array( 'sections' => $sections, 'fields' => $fields, 'choices' => $eco_choices );
}

/**
 * Sanitizer for one setting — shared by Customizer and the Eco
 * Fashion dashboard page so both UIs validate identically.
 */
function eco_fashion_setting_sanitizer( $key, $type, $default, $choices ) {
	if ( 'eco_checkout_field_order' === $key ) {
		return function ( $value ) {
			$known = array( 'phone', 'name', 'address', 'district', 'thana', 'email', 'country', 'company', 'address2', 'city', 'postcode' );
			$out = array();
			foreach ( preg_split( '/[\s,]+/', strtolower( (string) $value ) ) as $part ) {
				if ( in_array( $part, $known, true ) && ! in_array( $part, $out, true ) ) { $out[] = $part; }
			}
			foreach ( $known as $part ) { if ( ! in_array( $part, $out, true ) ) { $out[] = $part; } }
			return implode( ',', $out );
		};
	}
	if ( isset( $choices[ $key ] ) ) {
		$allowed = array_keys( $choices[ $key ] );
		return function ( $value ) use ( $allowed, $default ) {
			return in_array( (string) $value, array_map( 'strval', $allowed ), true ) ? (string) $value : $default;
		};
	}
	switch ( $type ) {
		case 'url': return 'esc_url_raw';
		case 'email': return 'sanitize_email';
		case 'color': return 'sanitize_hex_color';
		case 'textarea': return 'sanitize_textarea_field';
		case 'checkbox': return 'eco_fashion_sanitize_checkbox';
		case 'number': return 'eco_fashion_sanitize_rec_count';
		default: return 'sanitize_text_field';
	}
}

function eco_fashion_customize( $wp_customize ) {
	$schema = eco_fashion_settings_schema();
	$fields = $schema['fields'];
	$eco_choices = $schema['choices'];
	foreach ( $schema['sections'] as $eco_section_id => $eco_section ) {
		$wp_customize->add_section( $eco_section_id, $eco_section );
	}

	foreach ( $fields as $field ) {
		list( $key, $section, $label, $type, $default ) = $field;
		$sanitize = eco_fashion_setting_sanitizer( $key, $type, $default, $eco_choices );
		$wp_customize->add_setting( $key, array( 'default' => $default, 'sanitize_callback' => $sanitize, 'transport' => 'refresh' ) );
		$args = array( 'label' => $label, 'section' => $section, 'type' => $type );
		if ( isset( $eco_choices[ $key ] ) ) {
			$args['choices'] = $eco_choices[ $key ];
		}
		if ( 'number' === $type ) {
			$args['input_attrs'] = array( 'min' => 1, 'max' => 12, 'step' => 1 );
		}
		if ( 'eco_checkout_field_order' === $key ) {
			$wp_customize->add_control( new Eco_Fashion_Sortable_Field_Control( $wp_customize, $key, $args ) );
		} elseif ( 'color' === $type ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $key, $args ) );
		} else {
			$wp_customize->add_control( $key, $args );
		}
	}

	$wp_customize->add_setting( 'eco_hero_image', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'eco_hero_image', array( 'label' => __( 'Hero image (1600×900)', 'eco-fashion' ), 'section' => 'eco_fashion_hero' ) ) );
	$wp_customize->add_setting( 'eco_icon', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'eco_icon', array( 'label' => __( 'Icon / favicon image', 'eco-fashion' ), 'section' => 'eco_fashion_design' ) ) );
}
add_action( 'customize_register', 'eco_fashion_customize' );

/**
 * Checkbox sanitizer for Customizer settings.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function eco_fashion_sanitize_checkbox( $value ) {
	return true === $value || 1 === $value || '1' === $value;
}

/**
 * Recommendation count sanitizer: integer clamped to 1–12.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function eco_fashion_sanitize_rec_count( $value ) {
	return max( 1, min( 12, absint( $value ) ) );
}

/**
 * Drag & drop checkout field sequence control (Boss): merchant drags
 * fields into their own order (phone first / name first / …); the
 * saved value stays the same comma list the checkout already reads,
 * default = our sequence. Up/down buttons keep it usable on touch
 * screens and keyboards where drag does not work.
 */
if ( class_exists( 'WP_Customize_Control' ) ) {
	class Eco_Fashion_Sortable_Field_Control extends WP_Customize_Control {
		public $type = 'eco_sortable_fields';

		public function render_content() {
			$labels = array(
				'phone'    => __( 'Mobile', 'eco-fashion' ),
				'name'     => __( 'Name', 'eco-fashion' ),
				'address'  => __( 'Full address', 'eco-fashion' ),
				'district' => __( 'District', 'eco-fashion' ),
				'thana'    => __( 'Thana / Upazila', 'eco-fashion' ),
				'email'    => __( 'Email', 'eco-fashion' ),
				'country'  => __( 'Country / Region', 'eco-fashion' ),
				'company'  => __( 'Company', 'eco-fashion' ),
				'address2' => __( 'Address line 2', 'eco-fashion' ),
				'city'     => __( 'City', 'eco-fashion' ),
				'postcode' => __( 'Postcode', 'eco-fashion' ),
			);
			$order = array();
			foreach ( preg_split( '/[\s,]+/', strtolower( (string) $this->value() ) ) as $key ) {
				if ( isset( $labels[ $key ] ) && ! in_array( $key, $order, true ) ) {
					$order[] = $key;
				}
			}
			foreach ( array_keys( $labels ) as $key ) {
				if ( ! in_array( $key, $order, true ) ) {
					$order[] = $key;
				}
			}
			?>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<span class="description customize-control-description">
				<?php esc_html_e( 'Drag fields into your preferred order. Hidden fields stay in the list so their place is ready when you enable them. District + Thana sit side by side when they are next to each other.', 'eco-fashion' ); ?>
			</span>
			<ul class="eco-sortable-fields">
				<?php foreach ( $order as $key ) : ?>
					<li class="eco-sortable-fields__item" data-key="<?php echo esc_attr( $key ); ?>">
						<span class="eco-sortable-fields__handle" aria-hidden="true">&#9776;</span>
						<span class="eco-sortable-fields__label"><?php echo esc_html( $labels[ $key ] ); ?></span>
						<button type="button" class="eco-sortable-fields__move" data-dir="-1" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s up', 'eco-fashion' ), $labels[ $key ] ) ); ?>">&#8593;</button>
						<button type="button" class="eco-sortable-fields__move" data-dir="1" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s down', 'eco-fashion' ), $labels[ $key ] ) ); ?>">&#8595;</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" class="eco-sortable-fields__value" <?php $this->link(); ?> value="<?php echo esc_attr( implode( ',', $order ) ); ?>">
			<?php
		}
	}
}

/** Sortable behaviour + styling inside the Customizer only. */
function eco_fashion_customizer_sortable_assets() {
	wp_enqueue_script( 'jquery-ui-sortable' );
	$css = '.eco-sortable-fields{margin:8px 0 0;padding:0;list-style:none}'
		. '.eco-sortable-fields__item{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:7px 10px;margin:0 0 5px;cursor:grab}'
		. '.eco-sortable-fields__item.ui-sortable-helper{cursor:grabbing;box-shadow:0 4px 14px rgba(0,0,0,.15)}'
		. '.eco-sortable-fields__handle{color:#787c82;flex:none}'
		. '.eco-sortable-fields__label{flex:1;font-weight:600}'
		. '.eco-sortable-fields__move{border:1px solid #dcdcde;background:#f6f7f7;border-radius:4px;width:26px;height:26px;cursor:pointer;flex:none;line-height:1}'
		. '.eco-sortable-fields__move:hover{background:#fff}';
	wp_add_inline_style( 'customize-controls', $css );
	$js = <<<'JS'
jQuery(function ($) {
	$('.eco-sortable-fields').each(function () {
		var $list = $(this);
		var $input = $list.next('.eco-sortable-fields__value');
		function sync() {
			var keys = $list.children('.eco-sortable-fields__item').map(function () {
				return $(this).data('key');
			}).get();
			$input.val(keys.join(',')).trigger('change');
		}
		$list.sortable({ handle: '.eco-sortable-fields__handle', axis: 'y', update: sync });
		$list.on('click', '.eco-sortable-fields__move', function () {
			var $item = $(this).closest('.eco-sortable-fields__item');
			if ('-1' === $(this).data('dir').toString()) { $item.prev().before($item); }
			else { $item.next().after($item); }
			sync();
		});
	});
});
JS;
	wp_add_inline_script( 'customize-controls', $js );
}
add_action( 'customize_controls_enqueue_scripts', 'eco_fashion_customizer_sortable_assets' );
