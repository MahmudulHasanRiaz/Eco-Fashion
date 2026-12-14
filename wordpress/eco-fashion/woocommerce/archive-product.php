<?php
/**
 * Shop / product-category archive — parity with Next storefront /shop.
 *
 * Rendered inside woocommerce.php wrapper (header/footer already printed),
 * so this template outputs inner content only and self-enqueues its assets
 * (WordPress prints late-enqueued assets in the footer; wiring
 * parity-archive in functions.php would move them to <head>).
 *
 * Filtering is manual: a dedicated WP_Query built from GET params
 * product_cat / brand / tag / filter_<attribute> / min_price / max_price /
 * on_sale / stock / q (or s on product search), with WooCommerce catalog
 * ordering (orderby) preserved. No pre_get_posts. This one template serves
 * shop, category, tag, brand, attribute archives and product search;
 * inc/woocommerce.php forces it even when the shop page holds Woo blocks,
 * which would otherwise bypass the filter sidebar entirely (v1.14.2).
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_arc_css = get_template_directory() . '/assets/css/parity-archive.css';
$eco_arc_js  = get_template_directory() . '/assets/js/parity-archive.js';
wp_enqueue_style( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/css/parity-archive.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_arc_css ) );
wp_enqueue_script( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/js/parity-archive.js', array(), eco_fashion_asset_ver( $eco_arc_js ), true );

/** Build a shop URL from a param set, dropping empties. */
if ( ! function_exists( 'eco_arc_url' ) ) {
	function eco_arc_url( $base, $params ) {
		$params = array_filter( (array) $params, static function ( $v ) { return null !== $v && '' !== $v; } );
		return $params ? add_query_arg( $params, $base ) : $base;
	}
}

/** Recursive category tree rows (counts, active state, ancestor expansion). */
if ( ! function_exists( 'eco_arc_cat_tree' ) ) {
	function eco_arc_cat_tree( $parent_id, $active_id, $base, $params, $depth = 0 ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $parent_id ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return;
		}
		echo '<ul class="eco-shop-tree eco-shop-tree--d' . esc_attr( $depth ) . '">';
		foreach ( $terms as $term ) {
			if ( 'uncategorized' === $term->slug ) {
				continue;
			}
			$children  = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $term->term_id, 'fields' => 'ids' ) );
			$has_kids  = $children && ! is_wp_error( $children );
			$is_active = ( $active_id === $term->term_id );
			$is_open   = $is_active || ( $active_id && in_array( $term->term_id, array_map( 'intval', get_ancestors( $active_id, 'product_cat' ) ), true ) );
			$link      = eco_arc_url( $base, array_merge( $params, array( 'product_cat' => $term->slug ) ) );
			echo '<li class="eco-shop-tree__item' . ( $is_active ? ' is-on' : '' ) . '" data-eco-facet-item="' . esc_attr( strtolower( $term->name ) ) . '">';
			if ( $has_kids ) {
				echo '<details class="eco-shop-tree__branch"' . ( $is_open ? ' open' : '' ) . '><summary>';
				echo '<a class="eco-shop-tree__link" href="' . esc_url( $link ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '><span>' . esc_html( $term->name ) . '</span><small>' . esc_html( number_format_i18n( $term->count ) ) . '</small></a>';
				echo '<span class="eco-shop-tree__toggle" aria-hidden="true"><span class="eco-shop-tree__plus">' . eco_fashion_icon( 'plus', 15 ) . '</span><span class="eco-shop-tree__minus">' . eco_fashion_icon( 'minus', 15 ) . '</span></span></summary>';
				eco_arc_cat_tree( $term->term_id, $active_id, $base, $params, $depth + 1 );
				echo '</details>';
			} else {
				echo '<a class="eco-shop-tree__link" href="' . esc_url( $link ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '><span>' . esc_html( $term->name ) . '</span><small>' . esc_html( number_format_i18n( $term->count ) ) . '</small></a>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
}

/* ---- Read + sanitise filter params ------------------------------------ */
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public GET filters.
$eco_shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_queried    = get_queried_object();
/* Archive context: ANY product taxonomy term (category, tag, brand,
   attribute), not just product_cat — a tag/brand/attribute archive must
   open pre-filtered with its own heading, never as an unfiltered shop. */
$eco_ctx_term   = ( $eco_queried instanceof WP_Term ) ? $eco_queried : null;
$eco_ctx_tax    = $eco_ctx_term ? $eco_ctx_term->taxonomy : '';
$eco_cat_slug   = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : '';
$eco_active_cat = $eco_cat_slug ? get_term_by( 'slug', $eco_cat_slug, 'product_cat' ) : ( 'product_cat' === $eco_ctx_tax ? $eco_ctx_term : null );
if ( $eco_active_cat && is_wp_error( $eco_active_cat ) ) {
	$eco_active_cat = null;
}
$eco_min_price = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? max( 0, (float) wp_unslash( $_GET['min_price'] ) ) : null;
$eco_max_price = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? max( 0, (float) wp_unslash( $_GET['max_price'] ) ) : null;
if ( null !== $eco_min_price && null !== $eco_max_price && $eco_min_price > $eco_max_price ) {
	$eco_swap      = $eco_min_price;
	$eco_min_price = $eco_max_price;
	$eco_max_price = $eco_swap;
}
$eco_on_sale  = ! empty( $_GET['on_sale'] ) || ! empty( $_GET['onsale'] ); // onsale = legacy header Sale link.
$eco_in_stock = isset( $_GET['stock'] ) && in_array( sanitize_key( wp_unslash( $_GET['stock'] ) ), array( 'instock', 'in_stock', '1' ), true );
$eco_orderby  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'menu_order';
$eco_paged    = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ), isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
/* q = in-archive search; s = header product search (search.php delegates
   product searches here so they get the same filter sidebar). */
$eco_search_q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ( isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '' );
$eco_is_search = function_exists( 'is_search' ) && is_search();
$eco_rating   = isset( $_GET['rating'] ) ? absint( wp_unslash( $_GET['rating'] ) ) : 0;
$eco_rating   = in_array( $eco_rating, array( 3, 4 ), true ) ? $eco_rating : 0;
/* per_page: the GET param wins explicitly. (It also flows through the
   loop_shop_per_page filter in inc/woocommerce.php, but the archive must
   not depend on that filter surviving other plugins' overrides.) */
$eco_pp_param = isset( $_GET['per_page'] ) && in_array( absint( wp_unslash( $_GET['per_page'] ) ), array( 12, 24, 48 ), true ) ? absint( wp_unslash( $_GET['per_page'] ) ) : null;
$eco_per_page = $eco_pp_param ? $eco_pp_param : (int) apply_filters( 'loop_shop_per_page', 24 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WooCommerce filter.
if ( $eco_per_page < 1 ) {
	$eco_per_page = 24;
}
/* Multi-value facet param: comma list (JS submit) OR array (no-JS
   checkbox submit, name="brand[]") OR a single slug. Several legacy key
   spellings may carry the same facet; the first present key wins. */
$eco_parse_list = static function ( $keys ) {
	foreach ( (array) $keys as $eco_key ) {
		if ( ! isset( $_GET[ $eco_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public GET filters.
			continue;
		}
		$eco_raw  = wp_unslash( $_GET[ $eco_key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised below.
		$eco_vals = is_array( $eco_raw ) ? $eco_raw : explode( ',', (string) $eco_raw );
		return array_values( array_unique( array_filter( array_map( 'sanitize_title', $eco_vals ) ) ) );
	}
	return null; // Key absent entirely (vs present-but-empty).
};
/* Brand facet: Woo core product_brand and/or a pa_brand attribute,
   merged into ONE Brand section by slug (counts summed). */
$eco_brand_taxes = array_values( array_filter( array( 'product_brand', 'pa_brand' ), 'taxonomy_exists' ) );
$eco_brand_terms = array(); // slug => array(name, count)
foreach ( $eco_brand_taxes as $eco_tax ) {
	$eco_terms = get_terms( array( 'taxonomy' => $eco_tax, 'hide_empty' => true, 'orderby' => 'name' ) );
	if ( ! $eco_terms || is_wp_error( $eco_terms ) ) {
		continue;
	}
	foreach ( $eco_terms as $eco_term ) {
		if ( isset( $eco_brand_terms[ $eco_term->slug ] ) ) {
			$eco_brand_terms[ $eco_term->slug ]['count'] += (int) $eco_term->count;
		} else {
			$eco_brand_terms[ $eco_term->slug ] = array( 'name' => $eco_term->name, 'count' => (int) $eco_term->count );
		}
	}
}
uasort( $eco_brand_terms, static function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ); } );
$eco_brand_sel      = $eco_parse_list( array( 'brand', 'filter_brand', 'filter_product_brand' ) );
$eco_brand_from_ctx = false;
if ( null === $eco_brand_sel ) {
	$eco_brand_sel = array();
	if ( $eco_ctx_term && in_array( $eco_ctx_tax, $eco_brand_taxes, true ) ) {
		$eco_brand_sel      = array( $eco_ctx_term->slug );
		$eco_brand_from_ctx = true;
	}
}
/* Tag facet: product_tag (previously missing entirely). */
$eco_tag_terms = array(); // slug => array(name, count)
if ( taxonomy_exists( 'product_tag' ) ) {
	$eco_terms = get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => true, 'orderby' => 'name' ) );
	if ( $eco_terms && ! is_wp_error( $eco_terms ) ) {
		foreach ( $eco_terms as $eco_term ) {
			$eco_tag_terms[ $eco_term->slug ] = array( 'name' => $eco_term->name, 'count' => (int) $eco_term->count );
		}
	}
}
$eco_tag_sel      = $eco_parse_list( array( 'tag', 'filter_tag', 'product_tag' ) );
$eco_tag_from_ctx = false;
if ( null === $eco_tag_sel ) {
	$eco_tag_sel = array();
	if ( $eco_ctx_term && 'product_tag' === $eco_ctx_tax ) {
		$eco_tag_sel      = array( $eco_ctx_term->slug );
		$eco_tag_from_ctx = true;
	}
}
/* Attribute filters: EVERY Woo attribute taxonomy with terms
   (size/colour/fabric/...), not a hardcoded list. Brand taxonomies are
   excluded here — they render once, as the Brand facet above. */
$eco_attr_taxes = array();
$eco_tax_names  = array();
if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
	foreach ( (array) wc_get_attribute_taxonomies() as $eco_attr ) {
		$eco_tax_names[] = 'pa_' . $eco_attr->attribute_name;
	}
}
if ( ! $eco_tax_names ) {
	$eco_tax_names = array( 'pa_size', 'pa_sizes', 'pa_color', 'pa_colour' );
}
foreach ( array_unique( $eco_tax_names ) as $eco_tax ) {
	if ( 'pa_brand' === $eco_tax || ! taxonomy_exists( $eco_tax ) ) {
		continue;
	}
	$eco_terms = get_terms( array( 'taxonomy' => $eco_tax, 'hide_empty' => true, 'orderby' => 'name' ) );
	if ( $eco_terms && ! is_wp_error( $eco_terms ) ) {
		$eco_attr_taxes[ $eco_tax ] = $eco_terms;
	}
}
/* Next order: size, then colour, then the rest alphabetically. */
uksort( $eco_attr_taxes, static function ( $a, $b ) {
	$eco_prio = array( 'pa_size' => 0, 'pa_sizes' => 0, 'pa_color' => 1, 'pa_colour' => 1 );
	$eco_pa   = isset( $eco_prio[ $a ] ) ? $eco_prio[ $a ] : 2;
	$eco_pb   = isset( $eco_prio[ $b ] ) ? $eco_prio[ $b ] : 2;
	return $eco_pa === $eco_pb ? strcmp( $a, $b ) : $eco_pa - $eco_pb;
} );
$eco_attr_sel = array();
foreach ( array_keys( $eco_attr_taxes ) as $eco_tax ) {
	$eco_vals = $eco_parse_list( array( 'filter_' . str_replace( 'pa_', '', $eco_tax ) ) );
	if ( null === $eco_vals && $eco_ctx_term && $eco_ctx_tax === $eco_tax ) {
		$eco_vals = array( $eco_ctx_term->slug );
	}
	if ( $eco_vals ) {
		$eco_attr_sel[ $eco_tax ] = $eco_vals;
	}
}
/* Category count decides whether the category facet gets a search box. */
$eco_cat_ids   = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'fields' => 'ids' ) ) : array();
$eco_cat_total = ( $eco_cat_ids && ! is_wp_error( $eco_cat_ids ) ) ? count( $eco_cat_ids ) : 0;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$eco_params = array(
	'product_cat' => $eco_active_cat ? $eco_active_cat->slug : null,
	'min_price'   => null !== $eco_min_price ? $eco_min_price : null,
	'max_price'   => null !== $eco_max_price ? $eco_max_price : null,
	'on_sale'     => $eco_on_sale ? '1' : null,
	'stock'       => $eco_in_stock ? 'instock' : null,
	'orderby'     => 'menu_order' !== $eco_orderby ? $eco_orderby : null,
	'q'           => $eco_search_q ? $eco_search_q : null,
	'rating'      => $eco_rating ? $eco_rating : null,
	'per_page'    => $eco_pp_param,
	'brand'       => $eco_brand_sel ? implode( ',', $eco_brand_sel ) : null,
	'tag'         => $eco_tag_sel ? implode( ',', $eco_tag_sel ) : null,
);
foreach ( $eco_attr_sel as $eco_tax => $eco_vals ) {
	$eco_params[ 'filter_' . str_replace( 'pa_', '', $eco_tax ) ] = implode( ',', $eco_vals );
}

/* ---- Manual product query ---------------------------------------------- */
$eco_tax_query = array();
if ( $eco_active_cat ) {
	$eco_tax_query[] = array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $eco_active_cat->term_id, 'include_children' => true );
}
if ( function_exists( 'wc_get_product_visibility_term_ids' ) ) {
	$eco_vis         = wc_get_product_visibility_term_ids();
	$eco_exclude     = array( $eco_vis['exclude-from-catalog'] );
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$eco_exclude[] = $eco_vis['outofstock'];
	}
	$eco_tax_query[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => $eco_exclude, 'operator' => 'NOT IN' );
}
foreach ( $eco_attr_sel as $eco_tax => $eco_vals ) {
	$eco_tax_query[] = array( 'taxonomy' => $eco_tax, 'field' => 'slug', 'terms' => $eco_vals );
}
if ( $eco_brand_sel && $eco_brand_taxes ) {
	if ( 1 === count( $eco_brand_taxes ) ) {
		$eco_tax_query[] = array( 'taxonomy' => $eco_brand_taxes[0], 'field' => 'slug', 'terms' => $eco_brand_sel );
	} else {
		$eco_brand_clause = array( 'relation' => 'OR' );
		foreach ( $eco_brand_taxes as $eco_tax ) {
			$eco_brand_clause[] = array( 'taxonomy' => $eco_tax, 'field' => 'slug', 'terms' => $eco_brand_sel );
		}
		$eco_tax_query[] = $eco_brand_clause;
	}
}
if ( $eco_tag_sel && taxonomy_exists( 'product_tag' ) ) {
	$eco_tax_query[] = array( 'taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => $eco_tag_sel );
}
$eco_meta_query = array();
if ( null !== $eco_min_price || null !== $eco_max_price ) {
	$eco_price_clause = array( 'key' => '_price', 'type' => 'NUMERIC' );
	if ( null !== $eco_min_price && null !== $eco_max_price ) {
		$eco_price_clause['value']   = array( $eco_min_price, $eco_max_price );
		$eco_price_clause['compare'] = 'BETWEEN';
	} elseif ( null !== $eco_min_price ) {
		$eco_price_clause['value']   = $eco_min_price;
		$eco_price_clause['compare'] = '>=';
	} else {
		$eco_price_clause['value']   = $eco_max_price;
		$eco_price_clause['compare'] = '<=';
	}
	$eco_meta_query[] = $eco_price_clause;
}
if ( $eco_in_stock ) {
	$eco_meta_query[] = array( 'key' => '_stock_status', 'value' => 'instock' );
}
if ( $eco_rating ) {
	$eco_meta_query[] = array( 'key' => '_wc_average_rating', 'value' => $eco_rating, 'type' => 'DECIMAL(3,2)', 'compare' => '>=' );
}
$eco_args = array(
	'post_type'           => 'product',
	'post_status'         => 'publish',
	'posts_per_page'      => $eco_per_page,
	'paged'               => $eco_paged,
	'ignore_sticky_posts' => true,
	's'                   => $eco_search_q,
	'tax_query'           => $eco_tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery -- catalog archive.
	'meta_query'          => $eco_meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery -- catalog archive.
);
if ( $eco_on_sale && function_exists( 'wc_get_product_ids_on_sale' ) ) {
	$eco_sale_ids      = wc_get_product_ids_on_sale();
	$eco_args['post__in'] = $eco_sale_ids ? $eco_sale_ids : array( 0 );
}
/* Keep WooCommerce sorting semantics (price/popularity/rating meta keys). */
if ( function_exists( 'WC' ) && WC()->query ) {
	$eco_ordering        = WC()->query->get_catalog_ordering_args( $eco_orderby );
	$eco_args['orderby'] = $eco_ordering['orderby'];
	$eco_args['order']   = $eco_ordering['order'];
	if ( ! empty( $eco_ordering['meta_key'] ) ) {
		$eco_args['meta_key'] = $eco_ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery -- Woo ordering.
	}
} else {
	$eco_args['orderby'] = 'menu_order title';
	$eco_args['order']   = 'ASC';
}
$eco_query = new WP_Query( $eco_args );
$eco_total = (int) $eco_query->found_posts;
$eco_per   = max( 1, (int) $eco_args['posts_per_page'] );
$eco_from  = $eco_total ? ( ( $eco_paged - 1 ) * $eco_per ) + 1 : 0;
$eco_to    = min( $eco_total, $eco_paged * $eco_per );

/* ---- Heading, breadcrumb, chips ---------------------------------------- */
if ( $eco_is_search && $eco_search_q ) {
	$eco_heading = sprintf( __( 'Results for “%s”', 'eco-fashion' ), $eco_search_q );
} elseif ( $eco_active_cat ) {
	$eco_heading = $eco_active_cat->name;
} elseif ( $eco_ctx_term ) {
	$eco_heading = $eco_ctx_term->name;
} else {
	$eco_heading = $eco_on_sale ? __( 'Sale', 'eco-fashion' ) : __( 'Shop', 'eco-fashion' );
}
$eco_ctx_desc = $eco_active_cat ? $eco_active_cat->description : ( $eco_ctx_term ? $eco_ctx_term->description : '' );
$eco_parent  = ( $eco_active_cat && $eco_active_cat->parent ) ? get_term( $eco_active_cat->parent, 'product_cat' ) : null;
if ( $eco_parent && is_wp_error( $eco_parent ) ) {
	$eco_parent = null;
}
$eco_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '';
/* Catalog price bounds drive the dual range slider (v1.17.9): the
   slider spans the real cheapest–dearest product, not fixed bands. */
$eco_price_lo = 0.0;
$eco_price_hi = 0.0;
global $wpdb;
$eco_bounds = $wpdb->get_row( "SELECT MIN(CAST(pm.meta_value AS DECIMAL(12,2))) AS lo, MAX(CAST(pm.meta_value AS DECIMAL(12,2))) AS hi FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_price' AND pm.meta_value <> '' AND p.post_type = 'product' AND p.post_status = 'publish'" ); // phpcs:ignore WordPress.DB -- catalog bounds.
if ( $eco_bounds && null !== $eco_bounds->lo && null !== $eco_bounds->hi ) {
	$eco_price_lo = floor( (float) $eco_bounds->lo );
	$eco_price_hi = ceil( (float) $eco_bounds->hi );
}
if ( $eco_price_hi <= $eco_price_lo ) {
	$eco_price_hi = $eco_price_lo + 100;
}
$eco_price_step = ( $eco_price_hi - $eco_price_lo ) >= 1000 ? 10 : 1;
$eco_slider_min = null !== $eco_min_price ? max( $eco_price_lo, min( $eco_price_hi, $eco_min_price ) ) : $eco_price_lo;
$eco_slider_max = null !== $eco_max_price ? max( $eco_price_lo, min( $eco_price_hi, $eco_max_price ) ) : $eco_price_hi;

/* Chips: top-level normally; children of a top category; siblings of a child. */
$eco_chip_parent = 0;
if ( $eco_active_cat ) {
	$eco_kids        = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $eco_active_cat->term_id, 'fields' => 'ids' ) );
	$eco_chip_parent = ( $eco_kids && ! is_wp_error( $eco_kids ) ) ? $eco_active_cat->term_id : (int) $eco_active_cat->parent;
}
$eco_chips = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $eco_chip_parent, 'number' => 30 ) );
if ( ! $eco_chips || is_wp_error( $eco_chips ) ) {
	$eco_chips = array();
}

/* Active-filter chips (category included only when set via GET narrowing). */
$eco_active_chips = array();
if ( $eco_cat_slug && $eco_active_cat ) {
	$eco_active_chips[] = array( 'label' => $eco_active_cat->name, 'href' => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'product_cat' => null ) ) ) );
}
if ( null !== $eco_min_price || null !== $eco_max_price ) {
	$eco_price_label = ( null !== $eco_min_price ? $eco_symbol . number_format_i18n( $eco_min_price ) : '' )
		. ( null !== $eco_min_price && null !== $eco_max_price ? ' – ' : '' )
		. ( null !== $eco_max_price ? $eco_symbol . number_format_i18n( $eco_max_price ) : '+' );
	$eco_active_chips[] = array( 'label' => $eco_price_label, 'href' => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'min_price' => null, 'max_price' => null ) ) ) );
}
if ( $eco_on_sale ) {
	$eco_active_chips[] = array( 'label' => __( 'On sale', 'eco-fashion' ), 'href' => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'on_sale' => null ) ) ) );
}
if ( $eco_in_stock ) {
	$eco_active_chips[] = array( 'label' => __( 'In stock only', 'eco-fashion' ), 'href' => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'stock' => null ) ) ) );
}
foreach ( $eco_attr_sel as $eco_tax => $eco_vals ) {
	foreach ( $eco_vals as $eco_val ) {
		$eco_term = get_term_by( 'slug', $eco_val, $eco_tax );
		$eco_rest = array_values( array_diff( $eco_vals, array( $eco_val ) ) );
		$eco_active_chips[] = array(
			'label' => $eco_term ? $eco_term->name : $eco_val,
			'href'  => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'filter_' . str_replace( 'pa_', '', $eco_tax ) => $eco_rest ? implode( ',', $eco_rest ) : null ) ) ),
		);
	}
}
if ( ! $eco_brand_from_ctx ) {
	foreach ( $eco_brand_sel as $eco_val ) {
		$eco_rest           = array_values( array_diff( $eco_brand_sel, array( $eco_val ) ) );
		$eco_active_chips[] = array(
			'label' => isset( $eco_brand_terms[ $eco_val ] ) ? $eco_brand_terms[ $eco_val ]['name'] : $eco_val,
			'href'  => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'brand' => $eco_rest ? implode( ',', $eco_rest ) : null ) ) ),
		);
	}
}
if ( ! $eco_tag_from_ctx ) {
	foreach ( $eco_tag_sel as $eco_val ) {
		$eco_rest           = array_values( array_diff( $eco_tag_sel, array( $eco_val ) ) );
		$eco_active_chips[] = array(
			'label' => isset( $eco_tag_terms[ $eco_val ] ) ? $eco_tag_terms[ $eco_val ]['name'] : $eco_val,
			'href'  => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'tag' => $eco_rest ? implode( ',', $eco_rest ) : null ) ) ),
		);
	}
}
if ( $eco_search_q ) {
	$eco_active_chips[] = array( 'label' => '“' . $eco_search_q . '”', 'href' => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'q' => null ) ) ) );
}
if ( $eco_rating ) {
	$eco_active_chips[] = array( 'label' => sprintf( __( '%s stars & up', 'eco-fashion' ), $eco_rating ), 'href' => eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'rating' => null ) ) ) );
}
/* Clear-all keeps archive context (term page) until the visitor narrows
   with GET filters, after which clearing returns to the plain shop. */
$eco_has_get_filters = (bool) ( $eco_cat_slug || null !== $eco_min_price || null !== $eco_max_price || $eco_on_sale || $eco_in_stock || $eco_search_q || $eco_rating
	|| ( $eco_brand_sel && ! $eco_brand_from_ctx ) || ( $eco_tag_sel && ! $eco_tag_from_ctx ) );
$eco_clear_url       = $eco_shop_url;
if ( $eco_ctx_term && ! $eco_has_get_filters ) {
	$eco_term_link = get_term_link( $eco_ctx_term );
	if ( $eco_term_link && ! is_wp_error( $eco_term_link ) ) {
		$eco_clear_url = $eco_term_link;
	}
}
$eco_sort_opts = function_exists( 'wc_get_catalog_orderby_options' ) ? wc_get_catalog_orderby_options() : array(
	'menu_order' => __( 'Recommended', 'eco-fashion' ),
	'popularity' => __( 'Most popular', 'eco-fashion' ),
	'rating'     => __( 'Average rating', 'eco-fashion' ),
	'date'       => __( 'Latest', 'eco-fashion' ),
	'price'      => __( 'Price: low to high', 'eco-fashion' ),
	'price-desc' => __( 'Price: high to low', 'eco-fashion' ),
);
if ( isset( $eco_sort_opts['menu_order'] ) ) {
	$eco_sort_opts['menu_order'] = __( 'Recommended', 'eco-fashion' );
}
if ( ! isset( $eco_sort_opts[ $eco_orderby ] ) ) {
	$eco_orderby = 'menu_order';
}
?>
<div class="eco-shop" data-eco-shop>
	<?php if ( function_exists( 'wc_print_notices' ) ) { wc_print_notices(); } ?>

	<div class="eco-shop__head">
		<nav class="eco-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eco-fashion' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eco-fashion' ); ?></a>
			<span aria-hidden="true">/</span>
			<?php if ( $eco_active_cat || $eco_ctx_term || $eco_is_search ) : ?>
				<a href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Shop', 'eco-fashion' ); ?></a>
				<?php if ( $eco_parent ) : ?>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'product_cat' => $eco_parent->slug ) ) ) ); ?>"><?php echo esc_html( $eco_parent->name ); ?></a>
				<?php endif; ?>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php echo esc_html( $eco_is_search ? __( 'Search', 'eco-fashion' ) : $eco_heading ); ?></span>
			<?php else : ?>
				<span aria-current="page"><?php esc_html_e( 'Shop', 'eco-fashion' ); ?></span>
			<?php endif; ?>
		</nav>
		<div class="eco-shop__title">
			<h1><?php echo esc_html( $eco_heading ); ?></h1>
			<p role="status"><?php echo esc_html( sprintf( _n( '%s product', '%s products', $eco_total, 'eco-fashion' ), number_format_i18n( $eco_total ) ) ); ?></p>
		</div>
	</div>

	<?php if ( $eco_ctx_desc ) : ?>
		<div class="eco-shop__desc"><?php echo wp_kses_post( wpautop( $eco_ctx_desc ) ); ?></div>
	<?php endif; ?>

	<?php if ( $eco_chips ) : ?>
		<div class="eco-chip-rail" data-eco-chip-rail>
			<button type="button" class="eco-chip-rail__btn" data-eco-chip-prev aria-label="<?php esc_attr_e( 'Scroll categories back', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'chev-left', 18 ); // phpcs:ignore ?></button>
			<nav class="eco-chips eco-shop__chips" aria-label="<?php esc_attr_e( 'Categories', 'eco-fashion' ); ?>" data-eco-chips>
				<a class="eco-chip<?php echo $eco_active_cat ? '' : ' is-on'; ?>" href="<?php echo esc_url( eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'product_cat' => null ) ) ) ); ?>"><?php esc_html_e( 'All', 'eco-fashion' ); ?></a>
				<?php foreach ( $eco_chips as $eco_chip ) : ?>
					<?php if ( 'uncategorized' === $eco_chip->slug ) { continue; } ?>
					<a class="eco-chip<?php echo ( $eco_active_cat && $eco_active_cat->term_id === $eco_chip->term_id ) ? ' is-on' : ''; ?>" href="<?php echo esc_url( eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'product_cat' => $eco_chip->slug ) ) ) ); ?>"><?php echo esc_html( $eco_chip->name ); ?> <small><?php echo esc_html( number_format_i18n( $eco_chip->count ) ); ?></small></a>
				<?php endforeach; ?>
			</nav>
			<button type="button" class="eco-chip-rail__btn" data-eco-chip-next aria-label="<?php esc_attr_e( 'Scroll categories forward', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'chev', 18 ); // phpcs:ignore ?></button>
		</div>
	<?php endif; ?>

	<div class="eco-shop__layout">
		<?php /* No-JS: the mobile drawer can never open, so show the
		         sidebar inline instead of hiding filters entirely. */ ?>
		<noscript><style>@media(max-width:1023.98px){.eco-shop__sidebar{position:static;transform:none;visibility:visible;width:auto;box-shadow:none}.eco-shop__scrim,.eco-shop__filters-btn{display:none!important}}</style></noscript>
		<div class="eco-shop__scrim" data-eco-filter-close hidden></div>
		<aside class="eco-shop__sidebar" id="eco-shop-filters" aria-label="<?php esc_attr_e( 'Filters', 'eco-fashion' ); ?>">
			<div class="eco-shop__sidebar-head">
				<strong><?php esc_html_e( 'Filters', 'eco-fashion' ); ?><?php if ( $eco_active_chips ) : ?> <span class="eco-shop__filters-count"><?php echo esc_html( count( $eco_active_chips ) ); ?></span><?php endif; ?></strong>
				<button type="button" class="eco-icon-btn eco-shop__sidebar-close" data-eco-filter-close aria-label="<?php esc_attr_e( 'Close filters', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'x' ); // phpcs:ignore ?></button>
			</div>
			<form class="eco-shop__filter-form" method="get" action="<?php echo esc_url( $eco_shop_url ); ?>" data-eco-filter-form>
				<?php if ( $eco_active_cat ) : ?><input type="hidden" name="product_cat" value="<?php echo esc_attr( $eco_active_cat->slug ); ?>"><?php endif; ?>
				<?php if ( 'menu_order' !== $eco_orderby ) : ?><input type="hidden" name="orderby" value="<?php echo esc_attr( $eco_orderby ); ?>"><?php endif; ?>
				<?php if ( $eco_rating ) : ?><input type="hidden" name="rating" value="<?php echo esc_attr( $eco_rating ); ?>"><?php endif; ?>


				<details class="eco-shop__group" open>
					<summary><?php esc_html_e( 'Category', 'eco-fashion' ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
					<?php if ( $eco_cat_total > 6 ) : ?>
					<label class="eco-shop__facet-search">
						<?php echo eco_fashion_icon( 'search', 15 ); // phpcs:ignore ?>
						<input type="search" data-eco-facet-search="category" placeholder="<?php esc_attr_e( 'Search categories', 'eco-fashion' ); ?>" aria-label="<?php esc_attr_e( 'Search categories', 'eco-fashion' ); ?>" autocomplete="off">
					</label>
					<?php endif; ?>
					<div data-eco-facet-list="category">
					<a data-eco-facet-item="all categories" class="eco-shop-tree__link eco-shop-tree__link--all<?php echo $eco_active_cat ? '' : ' is-on'; ?>" href="<?php echo esc_url( eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'product_cat' => null ) ) ) ); ?>"><span><?php esc_html_e( 'All categories', 'eco-fashion' ); ?></span></a>
					<?php eco_arc_cat_tree( 0, $eco_active_cat ? $eco_active_cat->term_id : 0, $eco_shop_url, array_merge( $eco_params, array( 'product_cat' => null ) ) ); ?>
					</div>
				</details>

				<details class="eco-shop__group" open>
					<summary><?php esc_html_e( 'Search in results', 'eco-fashion' ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
					<label class="eco-shop__search-in">
						<?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?>
						<input type="search" name="q" value="<?php echo esc_attr( $eco_search_q ); ?>" placeholder="<?php esc_attr_e( 'Search products', 'eco-fashion' ); ?>" aria-label="<?php esc_attr_e( 'Search in results', 'eco-fashion' ); ?>">
					</label>
				</details>

				<?php foreach ( $eco_attr_taxes as $eco_tax => $eco_terms ) : ?>
					<details class="eco-shop__group" open>
						<summary><?php echo esc_html( wc_attribute_label( $eco_tax ) ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
						<?php if ( count( $eco_terms ) > 6 ) : ?>
						<label class="eco-shop__facet-search">
							<?php echo eco_fashion_icon( 'search', 15 ); // phpcs:ignore ?>
							<input type="search" data-eco-facet-search="attr-<?php echo esc_attr( $eco_tax ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Search %s', 'eco-fashion' ), strtolower( wc_attribute_label( $eco_tax ) ) ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Search %s', 'eco-fashion' ), strtolower( wc_attribute_label( $eco_tax ) ) ) ); ?>" autocomplete="off">
						</label>
						<?php endif; ?>
						<div class="eco-shop__attr" data-eco-facet-list="attr-<?php echo esc_attr( $eco_tax ); ?>">
							<?php foreach ( $eco_terms as $eco_term ) : ?>
								<label data-eco-facet-item="<?php echo esc_attr( strtolower( $eco_term->name ) ); ?>">
									<input type="checkbox" name="filter_<?php echo esc_attr( str_replace( 'pa_', '', $eco_tax ) ); ?>[]" value="<?php echo esc_attr( $eco_term->slug ); ?>" <?php checked( isset( $eco_attr_sel[ $eco_tax ] ) && in_array( $eco_term->slug, $eco_attr_sel[ $eco_tax ], true ) ); ?> data-eco-attr-filter>
									<span><?php echo esc_html( $eco_term->name ); ?> <small>(<?php echo esc_html( number_format_i18n( $eco_term->count ) ); ?>)</small></span>
								</label>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endforeach; ?>

				<?php if ( $eco_brand_terms ) : ?>
				<details class="eco-shop__group" open>
					<summary><?php esc_html_e( 'Brand', 'eco-fashion' ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
					<?php if ( count( $eco_brand_terms ) > 6 ) : ?>
					<label class="eco-shop__facet-search">
						<?php echo eco_fashion_icon( 'search', 15 ); // phpcs:ignore ?>
						<input type="search" data-eco-facet-search="brand" placeholder="<?php esc_attr_e( 'Search brand', 'eco-fashion' ); ?>" aria-label="<?php esc_attr_e( 'Search brand', 'eco-fashion' ); ?>" autocomplete="off">
					</label>
					<?php endif; ?>
					<ul class="eco-shop__facet-list" data-eco-facet-list="brand">
						<?php foreach ( $eco_brand_terms as $eco_slug => $eco_brand ) : ?>
						<li data-eco-facet-item="<?php echo esc_attr( strtolower( $eco_brand['name'] ) ); ?>">
							<label>
								<input type="checkbox" name="brand[]" value="<?php echo esc_attr( $eco_slug ); ?>" <?php checked( in_array( $eco_slug, $eco_brand_sel, true ) ); ?> data-eco-attr-filter>
								<span><?php echo esc_html( $eco_brand['name'] ); ?></span>
								<small>(<?php echo esc_html( number_format_i18n( $eco_brand['count'] ) ); ?>)</small>
							</label>
						</li>
						<?php endforeach; ?>
					</ul>
				</details>
				<?php endif; ?>

				<details class="eco-shop__group" open>
					<summary><?php esc_html_e( 'Price', 'eco-fashion' ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
					<div class="eco-price-range" data-eco-price-range data-lo="<?php echo esc_attr( $eco_price_lo ); ?>" data-hi="<?php echo esc_attr( $eco_price_hi ); ?>">
						<div class="eco-price-range__track"><span class="eco-price-range__fill" data-eco-range-fill></span></div>
						<input type="range" class="eco-price-range__input" data-eco-range-min min="<?php echo esc_attr( $eco_price_lo ); ?>" max="<?php echo esc_attr( $eco_price_hi ); ?>" step="<?php echo esc_attr( $eco_price_step ); ?>" value="<?php echo esc_attr( $eco_slider_min ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'eco-fashion' ); ?>">
						<input type="range" class="eco-price-range__input" data-eco-range-max min="<?php echo esc_attr( $eco_price_lo ); ?>" max="<?php echo esc_attr( $eco_price_hi ); ?>" step="<?php echo esc_attr( $eco_price_step ); ?>" value="<?php echo esc_attr( $eco_slider_max ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'eco-fashion' ); ?>">
					</div>
					<div class="eco-shop__price">
						<label><span class="screen-reader-text"><?php esc_html_e( 'Minimum price', 'eco-fashion' ); ?></span>
							<input type="number" name="min_price" data-eco-price-min min="<?php echo esc_attr( $eco_price_lo ); ?>" max="<?php echo esc_attr( $eco_price_hi ); ?>" step="1" inputmode="numeric" placeholder="<?php echo esc_attr( sprintf( __( 'Min %s', 'eco-fashion' ), $eco_symbol . number_format_i18n( $eco_price_lo ) ) ); ?>" value="<?php echo null !== $eco_min_price ? esc_attr( $eco_min_price ) : ''; ?>">
						</label>
						<span aria-hidden="true">–</span>
						<label><span class="screen-reader-text"><?php esc_html_e( 'Maximum price', 'eco-fashion' ); ?></span>
							<input type="number" name="max_price" data-eco-price-max min="<?php echo esc_attr( $eco_price_lo ); ?>" max="<?php echo esc_attr( $eco_price_hi ); ?>" step="1" inputmode="numeric" placeholder="<?php echo esc_attr( sprintf( __( 'Max %s', 'eco-fashion' ), $eco_symbol . number_format_i18n( $eco_price_hi ) ) ); ?>" value="<?php echo null !== $eco_max_price ? esc_attr( $eco_max_price ) : ''; ?>">
						</label>
					</div>
				</details>

				<?php if ( get_theme_mod( 'eco_shop_rating_filter', true ) ) : ?>
				<details class="eco-shop__group" open>
					<summary><?php esc_html_e( 'Rating', 'eco-fashion' ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
					<div class="eco-shop__bands eco-shop__rating">
						<a class="<?php echo $eco_rating ? '' : 'is-on'; ?>" href="<?php echo esc_url( eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'rating' => null ) ) ) ); ?>"><?php esc_html_e( 'Any rating', 'eco-fashion' ); ?></a>
						<?php foreach ( array( 4, 3 ) as $eco_r ) : ?>
							<a class="<?php echo $eco_rating === $eco_r ? 'is-on' : ''; ?>" href="<?php echo esc_url( eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'rating' => $eco_r ) ) ) ); ?>"><?php echo eco_fashion_icon( 'star', 13, 2, 'eco-ic--fill' ); // phpcs:ignore ?> <?php echo esc_html( sprintf( __( '%s & up', 'eco-fashion' ), $eco_r ) ); ?></a>
						<?php endforeach; ?>
					</div>
				</details>
				<?php endif; ?>

				<?php if ( $eco_tag_terms ) : ?>
				<details class="eco-shop__group"<?php echo $eco_tag_sel ? ' open' : ''; ?>>
					<summary><?php esc_html_e( 'Tags', 'eco-fashion' ); ?><?php echo eco_fashion_icon( 'chev-down', 16, 0, 'eco-filter-chev' ); // phpcs:ignore ?></summary>
					<?php if ( count( $eco_tag_terms ) > 6 ) : ?>
					<label class="eco-shop__facet-search">
						<?php echo eco_fashion_icon( 'search', 15 ); // phpcs:ignore ?>
						<input type="search" data-eco-facet-search="tag" placeholder="<?php esc_attr_e( 'Search tags', 'eco-fashion' ); ?>" aria-label="<?php esc_attr_e( 'Search tags', 'eco-fashion' ); ?>" autocomplete="off">
					</label>
					<?php endif; ?>
					<div class="eco-shop__tag-chips" data-eco-facet-list="tag">
						<?php foreach ( $eco_tag_terms as $eco_slug => $eco_tag ) : ?>
						<label class="eco-tag-chip" data-eco-facet-item="<?php echo esc_attr( strtolower( $eco_tag['name'] ) ); ?>">
								<input type="checkbox" name="tag[]" value="<?php echo esc_attr( $eco_slug ); ?>" <?php checked( in_array( $eco_slug, $eco_tag_sel, true ) ); ?> data-eco-attr-filter>
								<span><?php echo esc_html( $eco_tag['name'] ); ?> <small><?php echo esc_html( number_format_i18n( $eco_tag['count'] ) ); ?></small></span>
							</label>
						<?php endforeach; ?>
					</div>
				</details>
				<?php endif; ?>

				<div class="eco-shop__group eco-shop__group--toggles">
					<label class="eco-switch-row">
						<span><?php esc_html_e( 'On sale', 'eco-fashion' ); ?></span>
						<input type="checkbox" name="on_sale" value="1" <?php checked( $eco_on_sale ); ?>>
						<span class="eco-switch" aria-hidden="true"></span>
					</label>
					<label class="eco-switch-row">
						<span><?php esc_html_e( 'In stock only', 'eco-fashion' ); ?></span>
						<input type="checkbox" name="stock" value="instock" <?php checked( $eco_in_stock ); ?>>
						<span class="eco-switch" aria-hidden="true"></span>
					</label>
				</div>

				<div class="eco-shop__filter-actions">
					<button type="submit" class="eco-btn eco-shop__apply"><?php esc_html_e( 'Apply filters', 'eco-fashion' ); ?></button>
					<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( $eco_clear_url ); ?>"><?php esc_html_e( 'Clear all', 'eco-fashion' ); ?></a>
				</div>
			</form>
		</aside>

		<section class="eco-shop__main">
			<div class="eco-shop__toolbar">
				<button type="button" class="eco-shop__filters-btn" data-eco-filter-open aria-expanded="false" aria-controls="eco-shop-filters">
					<?php echo eco_fashion_icon( 'sliders', 15 ); // phpcs:ignore ?>
					<?php esc_html_e( 'Filters', 'eco-fashion' ); ?>
					<?php if ( $eco_active_chips ) : ?><span class="eco-shop__filters-count"><?php echo esc_html( count( $eco_active_chips ) ); ?></span><?php endif; ?>
				</button>
				<form class="eco-shop__sort" method="get" action="<?php echo esc_url( $eco_shop_url ); ?>">
					<?php foreach ( $eco_params as $eco_key => $eco_value ) : ?>
						<?php if ( null !== $eco_value && 'orderby' !== $eco_key && 'per_page' !== $eco_key ) : ?><input type="hidden" name="<?php echo esc_attr( $eco_key ); ?>" value="<?php echo esc_attr( $eco_value ); ?>"><?php endif; ?>
					<?php endforeach; ?>
					<label for="eco-shop-per-page" class="screen-reader-text"><?php esc_html_e( 'Products per page', 'eco-fashion' ); ?></label>
					<select id="eco-shop-per-page" class="eco-shop__per-page" name="per_page" data-eco-sort aria-label="<?php esc_attr_e( 'Products per page', 'eco-fashion' ); ?>">
						<?php foreach ( array_unique( array_merge( array( 12, 24, 48 ), array( $eco_per_page ) ) ) as $eco_pp ) : ?>
							<option value="<?php echo esc_attr( $eco_pp ); ?>" <?php selected( $eco_per_page, $eco_pp ); ?>><?php echo esc_html( sprintf( __( '%s / page', 'eco-fashion' ), $eco_pp ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<label for="eco-shop-sort" class="screen-reader-text"><?php esc_html_e( 'Sort products', 'eco-fashion' ); ?></label>
					<select id="eco-shop-sort" name="orderby" data-eco-sort>
						<?php foreach ( $eco_sort_opts as $eco_value => $eco_label ) : ?>
							<option value="<?php echo esc_attr( $eco_value ); ?>" <?php selected( $eco_orderby, $eco_value ); ?>><?php echo esc_html( $eco_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<noscript><button type="submit" class="eco-shop__sort-btn"><?php esc_html_e( 'Sort', 'eco-fashion' ); ?></button></noscript>
				</form>
				<span class="eco-shop__view" role="group" aria-label="<?php esc_attr_e( 'View', 'eco-fashion' ); ?>">
					<button type="button" data-eco-view="grid" class="is-on" aria-label="<?php esc_attr_e( 'Grid view', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'grid' ); // phpcs:ignore ?></button>
					<button type="button" data-eco-view="list" aria-label="<?php esc_attr_e( 'List view', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'list' ); // phpcs:ignore ?></button>
				</span>
			</div>

			<?php if ( $eco_active_chips ) : ?>
				<div class="eco-shop__active" aria-label="<?php esc_attr_e( 'Active filters', 'eco-fashion' ); ?>">
					<span class="eco-shop__active-label"><?php echo esc_html( sprintf( _n( '%s active filter:', '%s active filters:', count( $eco_active_chips ), 'eco-fashion' ), number_format_i18n( count( $eco_active_chips ) ) ) ); ?></span>
					<?php foreach ( $eco_active_chips as $eco_chip ) : ?>
						<a class="eco-filter-chip" href="<?php echo esc_url( $eco_chip['href'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Remove filter %s', 'eco-fashion' ), $eco_chip['label'] ) ); ?>"><?php echo esc_html( $eco_chip['label'] ); ?> <?php echo eco_fashion_icon( 'x', 14 ); // phpcs:ignore ?></a>
					<?php endforeach; ?>
					<a class="eco-shop__clear" href="<?php echo esc_url( $eco_clear_url ); ?>"><?php esc_html_e( 'Clear all', 'eco-fashion' ); ?></a>
				</div>
			<?php endif; ?>

			<?php if ( $eco_query->have_posts() ) : ?>
				<div class="eco-shop-grid">
					<?php
					while ( $eco_query->have_posts() ) :
						$eco_query->the_post();
						$GLOBALS['product'] = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
						get_template_part( 'template-parts/product-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
				<p class="eco-shop__showing" role="status">
					<?php echo esc_html( sprintf( __( 'Showing %1$s–%2$s of %3$s products', 'eco-fashion' ), number_format_i18n( $eco_from ), number_format_i18n( $eco_to ), number_format_i18n( $eco_total ) ) ); ?>
				</p>
				<?php
				if ( $eco_query->max_num_pages > $eco_paged ) {
					$eco_more_url = eco_arc_url( $eco_shop_url, array_merge( $eco_params, array( 'paged' => $eco_paged + 1 ) ) );
					echo '<div class="eco-load-more"><button type="button" class="eco-btn eco-btn--outline" data-eco-load-more="' . esc_url( $eco_more_url ) . '">' . esc_html__( 'Load more products', 'eco-fashion' ) . '</button></div>';
				}
				if ( $eco_query->max_num_pages > 1 ) {
					$eco_page_base = eco_arc_url( $eco_shop_url, $eco_params );
					echo '<nav class="eco-pagination" aria-label="' . esc_attr__( 'Products', 'eco-fashion' ) . '">';
					echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP pagination + static SVG icons.
						'base'      => add_query_arg( 'paged', '%#%', $eco_page_base ),
						'format'    => '',
						'current'   => $eco_paged,
						'total'     => (int) $eco_query->max_num_pages,
						'mid_size'  => 1,
						'prev_text' => eco_fashion_icon( 'chev-left', 16 ),
						'next_text' => eco_fashion_icon( 'chev', 16 ),
					) );
					echo '</nav>';
				}
				?>
			<?php else : ?>
				<div class="eco-empty">
					<p class="eco-empty__icon" aria-hidden="true"><?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?></p>
					<h2><?php esc_html_e( 'No products match these filters', 'eco-fashion' ); ?></h2>
					<p><?php esc_html_e( 'Try a wider price range, or clear the filters to see everything.', 'eco-fashion' ); ?></p>
					<div class="eco-empty__actions">
						<a class="eco-btn" href="<?php echo esc_url( $eco_clear_url ); ?>"><?php esc_html_e( 'Clear filters', 'eco-fashion' ); ?></a>
						<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Shop all products', 'eco-fashion' ); ?></a>
					</div>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
