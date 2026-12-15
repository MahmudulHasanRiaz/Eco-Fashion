<?php
/**
 * Eco Fashion theme bootstrap.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

define( 'ECO_FASHION_VERSION', '1.20.0' );


/** Asset cache-bust version: theme version + file mtime.
 *  filemtime alone can repeat across zip replaces when the staging
 *  copy preserves timestamps, and a repeated ?ver lets browser/CDN
 *  caches keep serving the previous build's CSS/JS (live symptom:
 *  desktop sticky + button heights stuck on an old build). Theme
 *  version in the string guarantees a fresh URL every release. */
function eco_fashion_asset_ver( $path ) {
	return ECO_FASHION_VERSION . '.' . ( file_exists( $path ) ? (string) filemtime( $path ) : '0' );
}

require_once get_template_directory() . '/inc/upsell.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/woocommerce.php';
require_once get_template_directory() . '/inc/order-statuses.php';
require_once get_template_directory() . '/inc/parity-final.php';
require_once get_template_directory() . '/inc/checkout.php';
require_once get_template_directory() . '/inc/legal-pages.php';
require_once get_template_directory() . '/inc/admin-settings.php';

/**
 * Theme setup.
 */
function eco_fashion_setup() {
	load_theme_textdomain( 'eco-fashion', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 96, 'width' => 320, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_editor_style( 'assets/css/main.css' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus(
		array(
			'primary' => __( 'Primary', 'eco-fashion' ),
			'footer'  => __( 'Footer', 'eco-fashion' ),
		)
	);
	add_image_size( 'eco-fashion-card', 720, 960, true );
	add_image_size( 'eco-fashion-pdp', 1080, 1440, true );
}
add_action( 'after_setup_theme', 'eco_fashion_setup' );
/** HPOS + Woo cart/checkout blocks compatibility (2026). */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

/**
 * Enqueue assets.
 */
function eco_fashion_assets() {
	$eco_css = get_template_directory() . '/assets/css/main.css';
	wp_enqueue_style( 'eco-fashion-inter', 'https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..800&family=Playfair+Display:wght@600;700&display=swap', array(), null );
	wp_enqueue_style( 'eco-fashion', get_template_directory_uri() . '/assets/css/main.css', array(), eco_fashion_asset_ver( $eco_css ) );
	$accent = sanitize_hex_color( get_theme_mod( 'eco_accent', '#e11d48' ) );
	$eco_ratios = array( '3-4' => '3/4', '4-5' => '4/5', '1-1' => '1/1' );
	$eco_ratio  = isset( $eco_ratios[ get_theme_mod( 'eco_pdp_ratio', '3-4' ) ] ) ? $eco_ratios[ get_theme_mod( 'eco_pdp_ratio', '3-4' ) ] : '3/4';
	wp_add_inline_style( 'eco-fashion', ':root{--eco-pdp-ratio:' . $eco_ratio . ( $accent ? ';--accent:' . $accent : '' ) . '}' );
	$eco_js = get_template_directory() . '/assets/js/main.js';
	wp_enqueue_script( 'eco-fashion', get_template_directory_uri() . '/assets/js/main.js', array(), eco_fashion_asset_ver( $eco_js ), true );
	/* Conditional enqueue (v1.8.4 perf): page-type layers load only
	   where their surfaces exist. main + parity-final (drawer/search/
	   bottom-nav/quick-add) + modern stay global; relative cascade
	   order is unchanged on pages that load several layers. */
	$eco_is_shop    = function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) );
	$eco_is_pdp     = function_exists( 'is_product' ) && is_product();
	$eco_is_account = function_exists( 'is_account_page' ) && is_account_page();
	$eco_is_cart    = function_exists( 'is_cart' ) && is_cart();
	$eco_is_checkout = function_exists( 'is_checkout' ) && is_checkout();
	$eco_is_wishlist = is_page( 'wishlist' ) || is_page_template( 'page-wishlist.php' );
	$eco_need = array(
		/* home layer: hero/carousels + product-card + PDP polish */
		'parity-home'    => is_front_page() || $eco_is_shop || $eco_is_pdp || is_search() || $eco_is_wishlist,
		/* archive layer: shop/search/blog/article/page/404 + crumbs */
		'parity-archive' => ( $eco_is_shop || is_search() || is_home() || is_archive() || is_singular( 'post' ) || is_page() || is_404() ) && ! $eco_is_account && ! $eco_is_cart && ! $eco_is_checkout && ! $eco_is_wishlist,
		/* account layer: account/cart/checkout/wishlist */
		'parity-account' => $eco_is_account || $eco_is_cart || $eco_is_checkout || $eco_is_wishlist,
	);
	foreach ( array( 'parity-home' => 'eco-fashion-parity-home', 'parity-archive' => 'eco-fashion-parity-archive', 'parity-account' => 'eco-parity-account' ) as $eco_parity => $eco_handle ) {
		if ( empty( $eco_need[ $eco_parity ] ) ) { continue; }
		$eco_p_css = get_template_directory() . '/assets/css/' . $eco_parity . '.css';
		$eco_p_js  = get_template_directory() . '/assets/js/' . $eco_parity . '.js';
		if ( file_exists( $eco_p_css ) ) { wp_enqueue_style( $eco_handle, get_template_directory_uri() . '/assets/css/' . $eco_parity . '.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_p_css ) ); }
		if ( file_exists( $eco_p_js ) ) { wp_enqueue_script( $eco_handle, get_template_directory_uri() . '/assets/js/' . $eco_parity . '.js', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_p_js ), true ); }
	}
	$eco_final_css = get_template_directory() . '/assets/css/parity-final.css';
	wp_enqueue_style( 'eco-fashion-parity-final', get_template_directory_uri() . '/assets/css/parity-final.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_final_css ) );
	$eco_final_js = get_template_directory() . '/assets/js/parity-final.js';
	wp_enqueue_script( 'eco-fashion-parity-final', get_template_directory_uri() . '/assets/js/parity-final.js', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_final_js ), true );
	/* Modern layer: enqueued last so it wins the cascade. */
	$eco_modern_css = get_template_directory() . '/assets/css/modern.css';
	if ( file_exists( $eco_modern_css ) ) { wp_enqueue_style( 'eco-fashion-modern', get_template_directory_uri() . '/assets/css/modern.css', array( 'eco-fashion-parity-final' ), eco_fashion_asset_ver( $eco_modern_css ) ); }
	/* Finishing layer: gutter/token/Woo-leak parity, enqueued last. */
	$eco_fin_css = get_template_directory() . '/assets/css/finishing.css';
	if ( file_exists( $eco_fin_css ) ) { wp_enqueue_style( 'eco-fashion-finishing', get_template_directory_uri() . '/assets/css/finishing.css', array( 'eco-fashion-modern' ), eco_fashion_asset_ver( $eco_fin_css ) ); }
	$eco_modern_js = get_template_directory() . '/assets/js/modern.js';
	if ( file_exists( $eco_modern_js ) ) { wp_enqueue_script( 'eco-fashion-modern', get_template_directory_uri() . '/assets/js/modern.js', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_modern_js ), true ); }
	wp_localize_script(
		'eco-fashion',
		'ecoFashion',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'eco_fashion_quick_add' ),
			'added'   => __( 'Added to bag', 'eco-fashion' ),
			'checkoutUrl' => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' ),
		)
	);
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'eco_fashion_assets' );

/** Purge page/object caches when the theme is switched or upgraded,
 *  so cached HTML cannot keep pointing at old asset URLs. Guarded:
 *  only calls purge APIs that actually exist on the host. */
function eco_fashion_purge_caches() {
	if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }
	if ( function_exists( 'litespeed_purge_all' ) ) { litespeed_purge_all(); }
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'rocket_clean_domain' ) ) { rocket_clean_domain(); }
	if ( function_exists( 'w3tc_flush_all' ) ) { w3tc_flush_all(); }
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) { sg_cachepress_purge_cache(); }
}
add_action( 'after_switch_theme', 'eco_fashion_purge_caches' );
add_action( 'upgrader_process_complete', function ( $upgrader, $options ) {
	if ( ! empty( $options['type'] ) && 'theme' === $options['type'] ) { eco_fashion_purge_caches(); }
}, 10, 2 );


/**
 * Config value helper: empty means hidden, never assumed.
 *
 * @param string $key     Theme mod key.
 * @param string $default Default value.
 * @return string
 */
function eco_fashion_mod( $key, $default = '' ) {
	$value = get_theme_mod( $key, $default );
	return is_string( $value ) ? trim( $value ) : $default;
}

/** Default store address (Boss, 2026-12-13). Customizer default +
 *  unset-mod fallback only: clearing the field saves '' and hides it. */
define( 'ECO_FASHION_DEFAULT_ADDRESS', 'Mostul, 300 Feet Purbachal Express Highway, Dhaka-1229' );
function eco_fashion_address() {
	$value = get_theme_mod( 'eco_address', ECO_FASHION_DEFAULT_ADDRESS );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Plain-text price for JSON / text contexts (search suggest, quick
 * view, quick-add sheet, trust lines). wc_price()/get_price_html()
 * encode the currency symbol as an HTML entity (e.g. &#2547; for ৳);
 * wp_strip_all_tags() removes the tags but leaves the entity, which
 * then renders literally once the value is escaped again in JS or
 * esc_html(). Decode entities so the real character travels.
 *
 * @param string $html Price HTML from WooCommerce.
 * @return string
 */
function eco_fashion_plain_price( $html ) {
	/* Woo sale HTML carries screen-reader-only spans ("Original price
	   was: X." / "Current price is: Y.") beside the visible del/ins
	   amounts. wp_strip_all_tags() alone keeps that text, so plain-text
	   contexts (search suggest, quick view, sheet) showed the price
	   twice, visibly, and the long nowrap string squeezed the product
	   name/thumbnail out of the search row. Drop SR spans first. */
	$html = preg_replace( '#<span[^>]*class="[^"]*screen-reader-text[^"]*"[^>]*>.*?</span>#is', ' ', (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = str_replace( "\xc2\xa0", ' ', $text );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Footer social defaults (Boss, 2026-12-13): icons must show out of
 * the box under the footer logo/description. Placeholder platform
 * URLs pre-configured; each is Customizer-editable and clearing the
 * field saves '' and hides that icon (same contract as the address).
 * An unset mod falls back to the placeholder; a saved value wins.
 *
 * @return array<string,string> Mod key => default URL.
 */
function eco_fashion_social_defaults() {
	return array(
		'eco_facebook'  => 'https://www.facebook.com/',
		'eco_instagram' => 'https://www.instagram.com/',
		'eco_tiktok'    => 'https://www.tiktok.com/',
		'eco_youtube'   => 'https://www.youtube.com/',
		'eco_whatsapp'  => 'https://wa.me/',
	);
}

/**
 * Resolved footer social URL: saved mod wins ('' = hidden), unset
 * mod uses the placeholder default so the icon is visible.
 *
 * @param string $key Theme mod key.
 * @return string
 */
function eco_fashion_social_url( $key ) {
	$defaults = eco_fashion_social_defaults();
	$value    = get_theme_mod( $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Brand inner markup shared by header + footer (logo mode aware).
 * Custom logo is rendered as a plain <img>: the_custom_logo() prints
 * its own <a>, which nested an anchor inside the brand <a> (invalid
 * HTML, broken click target). Falls back icon -> logo -> leaf+name.
 */
/**
 * Mobile drawer category tree: recursive child/grandchild explore
 * with +/- toggles, same pattern as the shop filter tree. One
 * get_terms query, pruned in memory: a branch shows only when it
 * or a descendant has products (empty test categories stay hidden,
 * Uncategorized never shows). Active category + ancestors open.
 */
function eco_fashion_drawer_cat_tree() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}
	$by_parent = array();
	foreach ( $terms as $term ) {
		if ( 'uncategorized' === $term->slug ) {
			continue;
		}
		$by_parent[ (int) $term->parent ][] = $term;
	}
	$visible = array();
	$mark    = function ( $term ) use ( &$mark, &$visible, $by_parent ) {
		$show = (int) $term->count > 0;
		foreach ( $by_parent[ (int) $term->term_id ] ?? array() as $kid ) {
			if ( $mark( $kid ) ) {
				$show = true;
			}
		}
		$visible[ (int) $term->term_id ] = $show;
		return $show;
	};
	foreach ( $by_parent[0] ?? array() as $top ) {
		$mark( $top );
	}
	$queried   = get_queried_object();
	$active_id = ( $queried instanceof WP_Term && 'product_cat' === $queried->taxonomy ) ? (int) $queried->term_id : 0;
	$ancestors = $active_id ? array_map( 'intval', get_ancestors( $active_id, 'product_cat' ) ) : array();
	$render    = function ( $parent_id, $depth ) use ( &$render, $by_parent, $visible, $active_id, $ancestors ) {
		$kids = array_values( array_filter( $by_parent[ $parent_id ] ?? array(), function ( $t ) use ( $visible ) { return ! empty( $visible[ (int) $t->term_id ] ); } ) );
		if ( ! $kids ) {
			return;
		}
		echo '<ul class="eco-shop-tree eco-drawer-tree eco-shop-tree--d' . esc_attr( $depth ) . '">';
		foreach ( $kids as $term ) {
			$has_kids  = ! empty( array_filter( $by_parent[ (int) $term->term_id ] ?? array(), function ( $t ) use ( $visible ) { return ! empty( $visible[ (int) $t->term_id ] ); } ) );
			$is_active = ( $active_id === (int) $term->term_id );
			$is_open   = $is_active || in_array( (int) $term->term_id, $ancestors, true );
			echo '<li class="eco-shop-tree__item' . ( $is_active ? ' is-on' : '' ) . '">';
			if ( $has_kids ) {
				echo '<details class="eco-shop-tree__branch"' . ( $is_open ? ' open' : '' ) . '><summary>';
				echo '<a class="eco-shop-tree__link" href="' . esc_url( get_term_link( $term ) ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '><span>' . esc_html( $term->name ) . '</span><small>' . esc_html( number_format_i18n( $term->count ) ) . '</small></a>';
				echo '<span class="eco-shop-tree__toggle" aria-hidden="true"><span class="eco-shop-tree__plus">' . eco_fashion_icon( 'plus', 15 ) . '</span><span class="eco-shop-tree__minus">' . eco_fashion_icon( 'minus', 15 ) . '</span></span></summary>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon helper returns static SVG.
				$render( (int) $term->term_id, $depth + 1 );
				echo '</details>';
			} else {
				echo '<a class="eco-shop-tree__link" href="' . esc_url( get_term_link( $term ) ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '><span>' . esc_html( $term->name ) . '</span><small>' . esc_html( number_format_i18n( $term->count ) ) . '</small></a>';
			}
			echo '</li>';
		}
		echo '</ul>';
	};
	$has_top = ! empty( array_filter( $by_parent[0] ?? array(), function ( $t ) use ( $visible ) { return ! empty( $visible[ (int) $t->term_id ] ); } ) );
	if ( ! $has_top ) {
		return;
	}
	echo '<p class="eco-drawer-menu__label">' . esc_html__( 'Categories', 'eco-fashion' ) . '</p>';
	$render( 0, 0 );
}

function eco_fashion_brand_html() {
	$mode = eco_fashion_mod( 'eco_logo_mode', 'logo' );
	$name = '<span class="eco-brand__name">' . esc_html( eco_fashion_brand_name() ) . '</span>';
	if ( 'name' !== $mode && eco_fashion_mod( 'eco_icon' ) ) {
		$img = '<img class="eco-brand__icon" src="' . esc_url( eco_fashion_mod( 'eco_icon' ) ) . '" alt="">';
		return $img . ( 'icon-name' === $mode ? $name : '' );
	}
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( 'name' !== $mode && $logo_id ) {
		$img = wp_get_attachment_image( $logo_id, 'full', false, array( 'class' => 'custom-logo', 'alt' => eco_fashion_brand_name() ) );
		if ( $img ) {
			return $img . ( 'icon-name' === $mode ? $name : '' );
		}
	}
	return eco_fashion_leaf() . $name;
}

/**
 * Inline SVG icon — exact Lucide paths, size and stroke as the Next.js
 * storefront (lucide-react; default strokeWidth 2, round caps/joins,
 * currentColor). $size/$stroke only where Next uses a non-default value
 * for that context (e.g. card heart 16/1.6, quick-add plus 10/1.8);
 * otherwise the context CSS sets the exact Next pixel size.
 *
 * @param string $name   Icon name.
 * @param int    $size   Exact pixel size (0 = context CSS).
 * @param float  $stroke Exact stroke width (0 = Lucide default 2).
 * @param string $class  Extra class.
 * @return string
 */
function eco_fashion_icon( $name, $size = 0, $stroke = 0, $class = '' ) {
	$paths = array(
		'menu' => '<path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/>',
		'search' => '<path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/>',
		'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'user-round' => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
		'bag' => '<path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/>',
		'home' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
		'grid' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
		'shop' => '<path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/><path d="M17.774 10.31a1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.451 0 1.12 1.12 0 0 0-1.548 0 2.5 2.5 0 0 1-3.452 0 1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 4.192a2.5 2.5 0 0 1-3.774 3.244"/><path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/>',
		'heart' => '<path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/>',
		'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'minus' => '<path d="M5 12h14"/>',
		'check' => '<path d="M20 6 9 17l-5-5"/>',
		'phone' => '<path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>',
		'phone-call' => '<path d="M13 2a9 9 0 0 1 9 9"/><path d="M13 6a5 5 0 0 1 5 5"/><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>',
		'moon' => '<path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"/>',
		'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
		'cash' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
		'banknote' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
		'truck' => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
		'return' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
		'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
		'chev' => '<path d="m9 18 6-6-6-6"/>',
		'chev-left' => '<path d="m15 18-6-6 6-6"/>',
		'chev-down' => '<path d="m6 9 6 6 6-6"/>',
		'pin' => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'package' => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><polyline points="3.29 7 12 12 20.71 7"/><path d="m7.5 4.27 9 5.15"/>',
		'package-check' => '<path d="M12 22V12"/><path d="m16 17 2 2 4-4"/><path d="M21 11.127V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.729l7 4a2 2 0 0 0 2 .001l1.32-.753"/><path d="M3.29 7 12 12l8.71-5"/><path d="m7.5 4.27 8.997 5.148"/>',
		'package-search' => '<path d="M12 22V12"/><path d="M20.27 18.27 22 20"/><path d="M21 10.498V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.729l7 4a2 2 0 0 0 2 .001l.98-.559"/><path d="M3.29 7 12 12l8.71-5"/><path d="m7.5 4.27 8.997 5.148"/><circle cx="18.5" cy="16.5" r="2.5"/>',
		'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'mail' => '<path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/>',
		'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		'message' => '<path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719"/>',
		'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>',
		'trash' => '<path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
		'list' => '<path d="M3 5h.01"/><path d="M3 12h.01"/><path d="M3 19h.01"/><path d="M8 5h13"/><path d="M8 12h13"/><path d="M8 19h13"/>',
		'star' => '<path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.12 2.12 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.12 2.12 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.12 2.12 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.12 2.12 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.12 2.12 0 0 0 1.597-1.16z"/>',
		'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
		'eye-off' => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.8 10.8 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>',
		'sliders' => '<path d="M10 5H3"/><path d="M12 19H3"/><path d="M14 3v4"/><path d="M16 17v4"/><path d="M21 12h-9"/><path d="M21 19h-5"/><path d="M21 5h-7"/><path d="M8 10v4"/><path d="M8 12H3"/>',
		'zap' => '<path d="M15.914 4a1.5 1.5 0 0 0-2.474-1.561l-9 9A1.5 1.5 0 0 0 5.5 14h4.002a.5.5 0 0 1 .471.666L8.086 20a1.5 1.5 0 0 0 2.475 1.56l9-9A1.5 1.5 0 0 0 18.5 10h-3.997a.5.5 0 0 1-.472-.667z"/>',
		'copy' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
		'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
		'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
		'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/>',
		'loader' => '<path d="M21 12a9 9 0 1 1-6.219-8.56"/>',
		'play' => '<path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z"/>',
		'pause' => '<rect x="14" y="3" width="5" height="18" rx="1"/><rect x="5" y="3" width="5" height="18" rx="1"/>',
		'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
		'sparkles' => '<path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"/><path d="M20 2v4"/><path d="M22 4h-4"/><circle cx="4" cy="20" r="2"/>',
		'headset' => '<path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zm0 0a9 9 0 1 1 18 0m0 0v5a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2z"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/>',
		'bell' => '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
		'lock' => '<circle cx="12" cy="16" r="1"/><rect x="3" y="10" width="18" height="12" rx="2"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/>',
		'logout' => '<path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>',
		'pencil' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
		'download' => '<path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/>',
		'help' => '<circle cx="12" cy="12" r="10"/><path d="M9 9.5a3 2.5 0 0 1 6 0c0 2-2 2-3 3.5"/><path d="M12 17h.01"/>',
		'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
		'file-text' => '<path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'zoom' => '<circle cx="11" cy="11" r="8"/><line x1="21" x2="16.65" y1="21" y2="16.65"/><line x1="11" x2="11" y1="8" y2="14"/><line x1="8" x2="14" y1="11" y2="11"/>',
		'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
		'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'arrow-up' => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
		'arrow-down' => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
		'refresh' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) { return ''; }
	$size   = (int) $size;
	$stroke = $stroke ? (string) (float) $stroke : '2';
	$attrs  = $size ? ' width="' . $size . '" height="' . $size . '" style="width:' . $size . 'px;height:' . $size . 'px"' : '';
	return '<svg class="eco-ic' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"' . $attrs . '>' . $paths[ $name ] . '</svg>';
}

/** Exact Next footer social icons (17px; brand glyphs, not Lucide). */
function eco_fashion_social_icon( $name ) {
	$icons = array(
		'facebook'  => '<svg class="eco-ic eco-ic--social" viewBox="0 0 24 24" width="17" height="17" style="width:17px;height:17px" fill="currentColor" aria-hidden="true" focusable="false"><path d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5Z"/></svg>',
		'instagram' => '<svg class="eco-ic eco-ic--social" viewBox="0 0 24 24" width="17" height="17" style="width:17px;height:17px" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="4.5"/><circle cx="12" cy="12" r="3.8"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/></svg>',
		'youtube'   => '<svg class="eco-ic eco-ic--social" viewBox="0 0 24 24" width="17" height="17" style="width:17px;height:17px" fill="currentColor" aria-hidden="true" focusable="false"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8c1.5.4 7.8.4 7.8.4s6.3 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8ZM10 15.2V8.8L15.5 12 10 15.2Z"/></svg>',
		'whatsapp'  => '<svg class="eco-ic eco-ic--social" viewBox="0 0 24 24" width="17" height="17" style="width:17px;height:17px" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1.1 2.2 1.4 2.5 1.6.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4 0 .1 0 .7-.2 1.2Z"/></svg>',
		'tiktok'    => '<svg class="eco-ic eco-ic--social" viewBox="0 0 24 24" width="17" height="17" style="width:17px;height:17px" fill="currentColor" aria-hidden="true" focusable="false"><path d="M16.6 3c.4 2 1.7 3.4 3.9 3.6v3c-1.5 0-2.8-.5-3.9-1.3v6.2c0 3.4-2.4 5.5-5.4 5.5A5.2 5.2 0 0 1 6 14.8c0-3 2.4-5.3 5.6-5.1v3.1c-1.4-.3-2.6.6-2.6 2 0 1.2 1 2.1 2.2 2.1 1.3 0 2.3-1 2.3-2.6V3h3.1Z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/** Lucide star row (filled = rated, outline = unrated), Next card star 11px. */
function eco_fashion_stars( $rating, $size = 11 ) {
	$rating = max( 0, min( 5, (int) round( (float) $rating ) ) );
	$out    = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= eco_fashion_icon( 'star', $size, 2, $i <= $rating ? 'eco-ic--fill' : 'eco-ic--star-off' );
	}
	return $out;
}

/** Leaf brand mark fallback (no logo uploaded). */
function eco_fashion_leaf() {
	return '<svg class="eco-leaf" viewBox="0 0 48 48" aria-hidden="true"><path d="M40 6C22 8 10 18 8 36c18-2 30-12 32-30Z" fill="#16a34a"/><path d="M10 38C18 26 28 16 38 10" stroke="#fff" stroke-width="2.4" fill="none" stroke-linecap="round"/><circle cx="38" cy="38" r="5" fill="#e11d48"/></svg>';
}

/** Image placeholder: leaf mark on gradient, never the product title. */
function eco_fashion_placeholder_html() {
	return '<span class="eco-img-placeholder" aria-hidden="true">' . eco_fashion_leaf() . '</span>';
}

/** Brand display name: never show a raw hosting domain as the shop name. */
function eco_fashion_brand_name() {
	$name = trim( get_bloginfo( 'name' ) );
	if ( ! $name || false !== strpos( $name, '.' ) || strlen( $name ) > 28 ) { return __( 'Eco Fashion', 'eco-fashion' ); }
	return $name;
}

/** Defer theme scripts (performance). */
add_filter( 'script_loader_tag', function ( $tag, $handle ) { if ( 0 === strpos( $handle, 'eco-' ) && false === strpos( $tag, ' defer' ) ) { $tag = str_replace( ' src=', ' defer src=', $tag ); } return $tag; }, 10, 2 );

/** Account menu icon (used by overview cards + navigation). */
if ( ! function_exists( 'eco_parity_icon' ) ) {
	/**
	 * Account icon — same Lucide glyphs as the Next account menu
	 * (UserRound/Package/MapPin/Pencil/LogOut/Heart/ShoppingBag/
	 * LockKeyhole/Bell/CircleHelp, ChevronRight 16).
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	function eco_parity_icon( $name ) {
		$map = array(
			'dashboard'       => 'user-round',
			'orders'          => 'package',
			'downloads'       => 'download',
			'edit-address'    => 'pin',
			'edit-account'    => 'pencil',
			'customer-logout' => 'logout',
			'wishlist'        => 'heart',
			'bag'             => 'bag',
			'chev'            => 'chev',
			'preferences'     => 'bell',
			'security'        => 'lock',
			'help'            => 'help',
		);
		return eco_fashion_icon( isset( $map[ $name ] ) ? $map[ $name ] : 'user-round' );
	}
}

/**
 * Perf (v1.8.4): drop Woo/WP assets the theme replaces with its own
 * drawer/AJAX, on surfaces that never use them. Cart fragments fire an
 * admin-ajax request on every page load; the theme bag refresh covers
 * the drawer, and no mini-cart widget area is registered.
 */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) { return; }
	wp_dequeue_script( 'wc-cart-fragments' );
	wp_dequeue_script( 'wp-embed' );
	if ( ! is_user_logged_in() ) { wp_dequeue_style( 'dashicons' ); }
	$eco_woo_page = ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
	if ( ! $eco_woo_page ) {
		foreach ( array( 'woocommerce', 'wc-add-to-cart', 'wc-add-to-cart-variation', 'jquery-blockui', 'js-cookie' ) as $eco_h ) {
			wp_dequeue_script( $eco_h );
		}
	}
	/* Woo styles only where Woo markup renders (shop/PDP/cart/
	   checkout/account + generic pages that may hold shortcodes). */
	if ( ! $eco_woo_page && ! is_page() ) {
		foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style', 'wc-blocks-vendors-style' ) as $eco_h ) {
			wp_dequeue_style( $eco_h );
		}
	}
}, 100 );

/* Head bloat the storefront never uses (emoji script also blocks). */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );

/**
 * Speculation Rules (v1.8.4): prerender/prefetch same-origin pages on
 * hover/touch intent (eagerness: moderate) so taps feel instant.
 * Cart/checkout/account/admin/auth/action URLs are never speculated;
 * main.js adds a prefetch fallback for browsers without support.
 */
add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous' );
	}
	return $urls;
}, 10, 2 );

add_action( 'wp_head', function () {
	if ( is_admin() ) { return; }
	$eco_exclude = array(
		array( 'href_matches' => '/*' ),
		array( 'not' => array( 'selector_matches' => 'a[href*="/cart"],a[href*="/checkout"],a[href*="/my-account"],a[href*="/wp-admin"],a[href*="/wp-login"],a[href*="add-to-cart"],a[href*="logout"],a[href*="remove_item"],a[target="_blank"],a[download],[data-eco-cart],[data-eco-no-speculate]' ) ),
	);
	/* Drawer + bottom-nav destinations are the tap targets Boss
	   felt freeze: prefetch them eagerly (cheap HTML only), keep
	   prerender moderate so shared hosting is not flooded. */
	$eco_nav_where = array( 'and' => array(
		array( 'selector_matches' => '.eco-drawer-menu__nav a[href],.eco-bottom-nav a[href]' ),
		array( 'not' => array( 'selector_matches' => 'a[href*="/cart"],a[href*="/checkout"],a[href*="/my-account"],a[href*="/wp-admin"],a[target="_blank"],a[download]' ) ),
	) );
	$eco_rules = array(
		'prerender' => array( array( 'source' => 'document', 'where' => array( 'and' => $eco_exclude ), 'eagerness' => 'moderate' ) ),
		'prefetch'  => array(
			array( 'source' => 'document', 'where' => $eco_nav_where, 'eagerness' => 'eager' ),
			array( 'source' => 'document', 'where' => array( 'and' => $eco_exclude ), 'eagerness' => 'moderate' ),
		),
	);
	echo '<script type="speculationrules">' . wp_json_encode( $eco_rules ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded rules.
	/* LCP: preload the configured hero image on the front page. */
	if ( is_front_page() && function_exists( 'eco_fashion_mod' ) && eco_fashion_mod( 'eco_hero_image' ) ) {
		echo '<link rel="preload" as="image" fetchpriority="high" href="' . esc_url( eco_fashion_mod( 'eco_hero_image' ) ) . '">' . "\n";
	}
}, 1 );
