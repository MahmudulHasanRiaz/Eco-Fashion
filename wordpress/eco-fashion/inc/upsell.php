<?php
/**
 * Upsell / cross-sell / related recommendations.
 *
 * Placements: PDP upsell ("Complete your look"), PDP related, bag
 * drawer cross-sell, cart page cross-sell. Every placement is
 * Customizer-configurable (Appearance → Customize → Upsell &
 * cross-sell): enable, heading, count, data source, PDP position,
 * card style/layout, wishlist/rating visibility, bag/stock hiding.
 *
 * Data truth: native Woo links first (upsell_ids / cross_sell_ids),
 * then same-category (never "Uncategorized") / same-tag, then
 * best-selling, then latest in-stock catalogue products — when the
 * source setting allows fallback. A section hides only when the
 * catalogue truly has nothing eligible to show.
 * Duplicates, the current product and (by default) products already
 * in the bag are always excluded.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/**
 * Single source of truth for recommendation defaults.
 * Customizer registration and runtime getters both read this, so a
 * default can never drift between the setting and the render.
 *
 * @return array<string,mixed>
 */
function eco_rec_defaults() {
	return array(
		'eco_rec_pdp_upsell_enable'   => true,
		'eco_rec_pdp_upsell_heading'  => __( 'Complete your look', 'eco-fashion' ),
		'eco_rec_pdp_upsell_count'    => 8,
		'eco_rec_pdp_related_enable'  => true,
		'eco_rec_pdp_related_heading' => __( 'You may also like', 'eco-fashion' ),
		'eco_rec_pdp_related_count'   => 8,
		'eco_rec_pdp_position'        => 'before_related',
		'eco_rec_drawer_enable'       => true,
		'eco_rec_drawer_heading'      => __( 'Complete your bag', 'eco-fashion' ),
		'eco_rec_drawer_count'        => 6,
		'eco_rec_cart_enable'         => true,
		'eco_rec_cart_heading'        => __( 'Complete your bag', 'eco-fashion' ),
		'eco_rec_cart_count'          => 8,
		'eco_rec_source'              => 'native_fallback',
		'eco_rec_card_style'          => 'standard',
		'eco_rec_layout'              => 'rail_grid',
		'eco_rec_show_wishlist'       => true,
		'eco_rec_show_rating'         => true,
		'eco_rec_hide_in_bag'         => true,
		'eco_rec_hide_out_of_stock'   => true,
	);
}

/**
 * Raw theme-mod value with the shared default.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function eco_rec_mod( $key ) {
	$defaults = eco_rec_defaults();
	return get_theme_mod( $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Boolean setting (Customizer checkboxes save as bool/int/string).
 *
 * @param string $key Setting key.
 * @return bool
 */
function eco_rec_bool( $key ) {
	$value = eco_rec_mod( $key );
	return true === $value || 1 === $value || '1' === $value;
}

/**
 * Whitelisted select setting; unknown values fall back to default.
 *
 * @param string   $key     Setting key.
 * @param string[] $allowed Allowed values.
 * @return string
 */
function eco_rec_choice( $key, $allowed ) {
	$value = eco_rec_mod( $key );
	if ( is_string( $value ) && in_array( $value, $allowed, true ) ) {
		return $value;
	}
	$defaults = eco_rec_defaults();
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : $allowed[0];
}

/**
 * Placement keys: pdp_upsell, pdp_related, drawer, cart.
 *
 * @param string $placement Placement key.
 * @return bool
 */
function eco_rec_enabled( $placement ) {
	return eco_rec_bool( 'eco_rec_' . $placement . '_enable' );
}

/**
 * Heading for a placement; empty string means "no heading row".
 *
 * @param string $placement Placement key.
 * @return string
 */
function eco_rec_heading( $placement ) {
	$value = eco_rec_mod( 'eco_rec_' . $placement . '_heading' );
	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * Product count for a placement, clamped 1–12.
 *
 * @param string $placement Placement key.
 * @return int
 */
function eco_rec_count( $placement ) {
	return max( 1, min( 12, absint( eco_rec_mod( 'eco_rec_' . $placement . '_count' ) ) ) );
}

/** Data source: native_fallback | native | category. */
function eco_rec_source() {
	return eco_rec_choice( 'eco_rec_source', array( 'native_fallback', 'native', 'category' ) );
}

/** Card style: standard | compact | minimal. */
function eco_rec_card_style() {
	return eco_rec_choice( 'eco_rec_card_style', array( 'standard', 'compact', 'minimal' ) );
}

/** Layout: rail_grid | rail | grid. */
function eco_rec_layout() {
	return eco_rec_choice( 'eco_rec_layout', array( 'rail_grid', 'rail', 'grid' ) );
}

/**
 * Product IDs already in the bag (parent IDs for variations).
 *
 * @return int[]
 */
function eco_rec_bag_ids() {
	$ids = array();
	if ( function_exists( 'WC' ) && WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['product_id'] ) ) {
				$ids[] = (int) $item['product_id'];
			}
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Whether a product may appear in a recommendation rail.
 *
 * @param WC_Product|null $product Product.
 * @param int[]           $exclude IDs that must never appear.
 * @param int[]           $seen    IDs already collected (dedupe).
 * @return bool
 */
function eco_rec_is_eligible( $product, $exclude, $seen ) {
	if ( ! $product || ! $product->is_visible() || $product->is_type( 'variation' ) ) {
		return false;
	}
	$id = $product->get_id();
	if ( in_array( $id, $exclude, true ) || in_array( $id, $seen, true ) ) {
		return false;
	}
	if ( eco_rec_bool( 'eco_rec_hide_out_of_stock' ) && ! $product->is_in_stock() ) {
		return false;
	}
	return true;
}

/**
 * Collect eligible products from candidate IDs, in candidate order.
 *
 * @param int[]       $candidate_ids Candidate product IDs.
 * @param int         $limit         Max products to collect.
 * @param int[]       $exclude       IDs that must never appear.
 * @param WC_Product[] $collected    Products collected so far (by ref).
 * @param int[]       $seen          Collected IDs (by ref, dedupe).
 */
function eco_rec_collect( $candidate_ids, $limit, $exclude, &$collected, &$seen ) {
	foreach ( (array) $candidate_ids as $candidate_id ) {
		if ( count( $collected ) >= $limit ) {
			return;
		}
		$candidate_id = (int) $candidate_id;
		if ( ! $candidate_id || in_array( $candidate_id, $seen, true ) ) {
			continue;
		}
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $candidate_id ) : null;
		if ( eco_rec_is_eligible( $product, $exclude, $seen ) ) {
			$collected[] = $product;
			$seen[]      = $candidate_id;
		}
	}
}

/**
 * Category/tag fallback: newest visible products sharing a category
 * with any seed product, then newest sharing a tag. Real catalogue
 * products only — when nothing matches, nothing is shown.
 *
 * @param int[]        $seed_ids  Products to match against.
 * @param int          $limit     Max products to collect.
 * @param int[]        $exclude   IDs that must never appear.
 * @param WC_Product[] $collected Products collected so far (by ref).
 * @param int[]        $seen      Collected IDs (by ref, dedupe).
 */
function eco_rec_fallback( $seed_ids, $limit, $exclude, &$collected, &$seen ) {
	if ( ! function_exists( 'wc_get_products' ) || count( $collected ) >= $limit ) {
		return;
	}
	$taxonomies = array( 'product_cat' => 'category', 'product_tag' => 'tag' );
	foreach ( $taxonomies as $taxonomy => $query_key ) {
		if ( count( $collected ) >= $limit ) {
			return;
		}
		$slugs = array();
		foreach ( (array) $seed_ids as $seed_id ) {
			$terms = get_the_terms( (int) $seed_id, $taxonomy );
			if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( 'uncategorized' !== $term->slug ) {
						$slugs[] = $term->slug;
					}
				}
			}
		}
		$slugs = array_values( array_unique( $slugs ) );
		if ( ! $slugs ) {
			continue;
		}
		// Over-fetch so stock/bag/duplicate filtering still fills the rail.
		$fetch = min( 48, max( $limit * 4, $limit + 8 ) );
		$ids   = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => $fetch,
				'exclude' => array_values( array_unique( array_merge( $exclude, $seen ) ) ),
				'orderby' => 'date',
				'order'   => 'DESC',
				'return'  => 'ids',
				$query_key => $slugs,
			)
		);
		eco_rec_collect( $ids, $limit, $exclude, $collected, $seen );
	}
	// No links and no usable category/tag (e.g. Uncategorized-only
	// catalogue): best-selling, then latest, so the section shows
	// whenever the shop has anything eligible at all.
	eco_rec_catalogue_fallback( $limit, $exclude, $collected, $seen );
}

/**
 * Final catalogue fallback: best-selling products first, then the
 * latest products, so a rail still shows real products when the
 * seed has no links and no usable category/tag (e.g. everything is
 * "Uncategorized"). Eligibility (visible, stock setting, bag and
 * duplicate exclusions) is still enforced by eco_rec_collect().
 *
 * @param int          $limit     Max products to collect.
 * @param int[]        $exclude   IDs that must never appear.
 * @param WC_Product[] $collected Products collected so far (by ref).
 * @param int[]        $seen      Collected IDs (by ref, dedupe).
 */
function eco_rec_catalogue_fallback( $limit, $exclude, &$collected, &$seen ) {
	if ( ! function_exists( 'wc_get_products' ) || count( $collected ) >= $limit ) {
		return;
	}
	$fetch = min( 48, max( $limit * 4, $limit + 8 ) );
	foreach ( array( 'popularity', 'date' ) as $orderby ) {
		if ( count( $collected ) >= $limit ) {
			return;
		}
		$args = array(
			'status'  => 'publish',
			'limit'   => $fetch,
			'exclude' => array_values( array_unique( array_merge( $exclude, $seen ) ) ),
			'orderby' => $orderby,
			'order'   => 'DESC',
			'return'  => 'ids',
		);
		if ( eco_rec_bool( 'eco_rec_hide_out_of_stock' ) ) {
			$args['stock_status'] = 'instock';
		}
		eco_rec_collect( wc_get_products( $args ), $limit, $exclude, $collected, $seen );
	}
}

/**
 * Exclusions shared by PDP placements: the product itself, plus bag
 * items when "hide products already in the bag" is on.
 *
 * @param int $product_id Current product ID.
 * @return int[]
 */
function eco_rec_pdp_exclude( $product_id ) {
	$exclude = array( (int) $product_id );
	if ( eco_rec_bool( 'eco_rec_hide_in_bag' ) ) {
		$exclude = array_merge( $exclude, eco_rec_bag_ids() );
	}
	return array_values( array_unique( $exclude ) );
}

/**
 * PDP upsell products: native upsell_ids, then native cross_sell_ids,
 * then category/tag fallback (source setting permitting).
 *
 * @param WC_Product $product Current product.
 * @return WC_Product[]
 */
function eco_rec_pdp_upsell_products( $product ) {
	$limit     = eco_rec_count( 'pdp_upsell' );
	$exclude   = eco_rec_pdp_exclude( $product->get_id() );
	$collected = array();
	$seen      = array();
	$source    = eco_rec_source();
	if ( 'category' !== $source ) {
		eco_rec_collect( $product->get_upsell_ids(), $limit, $exclude, $collected, $seen );
		eco_rec_collect( $product->get_cross_sell_ids(), $limit, $exclude, $collected, $seen );
	}
	if ( 'native' !== $source ) {
		eco_rec_fallback( array( $product->get_id() ), $limit, $exclude, $collected, $seen );
	}
	return $collected;
}

/**
 * PDP related products: Woo's related query (shared category/tag),
 * minus anything already shown in the upsell rail so the two
 * sections never repeat a product.
 *
 * @param WC_Product $product     Current product.
 * @param int[]      $shown_ids   IDs already shown above/below.
 * @return WC_Product[]
 */
function eco_rec_pdp_related_products( $product, $shown_ids ) {
	$limit     = eco_rec_count( 'pdp_related' );
	$exclude   = array_values( array_unique( array_merge( eco_rec_pdp_exclude( $product->get_id() ), (array) $shown_ids ) ) );
	$collected = array();
	$seen      = array();
	if ( function_exists( 'wc_get_related_products' ) ) {
		// Over-fetch: exclusions (bag/upsell/stock) filter after the query.
		$ids = wc_get_related_products( $product->get_id(), min( 48, max( $limit * 4, $limit + 8 ) ), $exclude );
		eco_rec_collect( $ids, $limit, $exclude, $collected, $seen );
	}
	if ( 'native' !== eco_rec_source() ) {
		// Related query is empty for Uncategorized/untagged products;
		// same fallback chain as upsell fills the rail.
		eco_rec_fallback( array( $product->get_id() ), $limit, $exclude, $collected, $seen );
	}
	return $collected;
}

/**
 * Bag cross-sell products (drawer + cart page): native cross_sell_ids
 * of bag items first, then their upsell_ids, then products from the
 * bag items' categories/tags. Bag items themselves never appear.
 *
 * @param string $placement drawer|cart.
 * @return WC_Product[]
 */
function eco_rec_bag_cross_sell_products( $placement ) {
	$bag_ids = eco_rec_bag_ids();
	if ( ! $bag_ids ) {
		return array(); // Empty bag: no claim, no rail.
	}
	$limit     = eco_rec_count( $placement );
	$exclude   = $bag_ids;
	$collected = array();
	$seen      = array();
	$source    = eco_rec_source();
	if ( 'category' !== $source && function_exists( 'wc_get_product' ) ) {
		$cross_ids  = array();
		$upsell_ids = array();
		foreach ( $bag_ids as $bag_id ) {
			$bag_product = wc_get_product( $bag_id );
			if ( $bag_product ) {
				$cross_ids  = array_merge( $cross_ids, $bag_product->get_cross_sell_ids() );
				$upsell_ids = array_merge( $upsell_ids, $bag_product->get_upsell_ids() );
			}
		}
		eco_rec_collect( $cross_ids, $limit, $exclude, $collected, $seen );
		eco_rec_collect( $upsell_ids, $limit, $exclude, $collected, $seen );
	}
	if ( 'native' !== $source ) {
		eco_rec_fallback( $bag_ids, $limit, $exclude, $collected, $seen );
	}
	return $collected;
}

/**
 * One recommendation card. Same visual language as the shop card
 * (3:4 cover image, clamp title, price + discount badge, wishlist
 * heart) with an explicit action: Add to bag (simple, existing AJAX
 * quick-add) or Choose options (variable → product page).
 *
 * @param WC_Product $product Product.
 * @param bool       $in_drawer Compact drawer context (no alt image).
 * @return string
 */
function eco_rec_card_html( $product, $in_drawer = false ) {
	$style    = eco_rec_card_style();
	$id       = $product->get_id();
	$name     = $product->get_name();
	$in_stock = $product->is_in_stock();
	$variable = $product->is_type( 'variable' );
	$simple   = $product->is_type( 'simple' );
	// Discount % only where it is exact (simple products); a variable
	// range would make a single % misleading.
	$sale_pct = 0;
	if ( ! $variable && $product->is_on_sale() && (float) $product->get_regular_price() > 0 ) {
		$sale_pct = (int) round( ( 1 - (float) $product->get_price() / (float) $product->get_regular_price() ) * 100 );
	}
	$html  = '<article class="eco-card eco-rec-card eco-rec-card--' . esc_attr( $style ) . ( $in_stock ? '' : ' is-out' ) . '">';
	$html .= '<div class="eco-card__media">';
	$html .= '<a href="' . esc_url( $product->get_permalink() ) . '" aria-label="' . esc_attr( $name ) . '">'
		. ( $product->get_image_id() ? $product->get_image( 'eco-fashion-card', array( 'class' => 'eco-card__img', 'loading' => 'lazy', 'decoding' => 'async' ) ) : eco_fashion_placeholder_html() );
	if ( 'standard' === $style && ! $in_drawer ) {
		$gallery = $product->get_gallery_image_ids();
		if ( $gallery ) {
			$html .= wp_get_attachment_image( (int) $gallery[0], 'eco-fashion-card', false, array( 'class' => 'eco-card__img--alt', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async' ) );
		}
	}
	$html .= '</a>';
	if ( ! $in_stock ) {
		$html .= '<span class="eco-card__badges"><span class="eco-badge eco-badge--out">' . esc_html__( 'Out of stock', 'eco-fashion' ) . '</span></span>';
	} elseif ( $sale_pct > 0 && $sale_pct < 100 ) {
		$html .= '<span class="eco-card__badges"><span class="eco-badge">-' . esc_html( $sale_pct ) . '%</span></span>';
	}
	if ( 'minimal' !== $style && eco_rec_bool( 'eco_rec_show_wishlist' ) ) {
		$html .= '<button type="button" class="eco-heart" data-eco-wishlist="' . esc_attr( $id ) . '" aria-pressed="false"'
			. ' data-label-add="' . esc_attr( sprintf( __( 'Save %s to wishlist', 'eco-fashion' ), $name ) ) . '"'
			. ' data-label-remove="' . esc_attr( sprintf( __( 'Remove %s from wishlist', 'eco-fashion' ), $name ) ) . '"'
			. ' aria-label="' . esc_attr( sprintf( __( 'Save %s to wishlist', 'eco-fashion' ), $name ) ) . '">'
			. eco_fashion_icon( 'heart', 16, 1.6 ) . '</button>';
	}
	if ( 'compact' === $style && $in_stock && ! $in_drawer ) {
		if ( ! $simple || ! $product->is_purchasable() ) {
			$html .= '<a class="eco-pebble" href="' . esc_url( $product->get_permalink() ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose options for %s', 'eco-fashion' ), $name ) ) . '"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg>' . eco_fashion_icon( 'plus', 10, 1.8 ) . '</span></a>';
		} else {
			$html .= '<a class="eco-pebble" href="' . esc_url( $product->add_to_cart_url() ) . '" data-eco-quick-add="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( __( 'Add %s to bag', 'eco-fashion' ), $name ) ) . '"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg>' . eco_fashion_icon( 'plus', 10, 1.8 ) . '</span></a>';
		}
	}
	$html .= '</div>';
	$html .= '<div class="eco-card__body">';
	$html .= '<h3 class="eco-card__title"><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( $name ) . '</a></h3>';
	if ( ! $in_drawer && eco_rec_bool( 'eco_rec_show_rating' ) && $product->get_review_count() > 0 && $product->get_average_rating() > 0 ) {
		$html .= '<div class="eco-card__rating">' . eco_fashion_icon( 'star', 11, 2, 'eco-ic--fill eco-star' ) . ' '
			. esc_html( number_format_i18n( $product->get_average_rating(), 1 ) )
			. ' (' . esc_html( $product->get_review_count() ) . ')</div>';
	}
	$price_html = $product->get_price_html();
	if ( $in_drawer ) {
		// Compact drawer card: price + Add pill on one row.
		$html .= '<div class="eco-rec-drawer__row">';
		if ( $price_html ) {
			$html .= '<div class="eco-card__price">' . wp_kses_post( $price_html ) . '</div>';
		}
		if ( ! $in_stock ) {
			$html .= '<button type="button" class="eco-rec-add eco-rec-add--pill" disabled>' . esc_html__( 'Out of stock', 'eco-fashion' ) . '</button>';
		} elseif ( $variable ) {
			$html .= '<a class="eco-rec-add eco-rec-add--pill eco-rec-choose" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'Options', 'eco-fashion' ) . '</a>';
		} elseif ( $simple && $product->is_purchasable() ) {
			$html .= '<a class="eco-rec-add eco-rec-add--pill" href="' . esc_url( $product->add_to_cart_url() ) . '" data-eco-quick-add="' . esc_attr( $id ) . '"'
				. ' data-label-add-text="' . esc_attr__( 'Add', 'eco-fashion' ) . '"'
				. ' data-label-added-text="' . esc_attr__( 'Added', 'eco-fashion' ) . '"'
				. ' aria-label="' . esc_attr( sprintf( __( 'Add %s to bag', 'eco-fashion' ), $name ) ) . '">'
				. esc_html__( 'Add', 'eco-fashion' ) . '</a>';
		} else {
			$html .= '<a class="eco-rec-add eco-rec-add--pill eco-rec-choose" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'View', 'eco-fashion' ) . '</a>';
		}
		$html .= '</div>';
	} elseif ( $price_html ) {
		$html .= '<div class="eco-card__price">' . wp_kses_post( $price_html ) . '</div>';
	}
	if ( 'standard' === $style && ! $in_drawer ) {
		if ( ! $in_stock ) {
			$html .= '<button type="button" class="eco-rec-add" disabled>' . esc_html__( 'Out of stock', 'eco-fashion' ) . '</button>';
		} elseif ( $variable ) {
			$html .= '<a class="eco-rec-add eco-rec-choose" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'Choose options', 'eco-fashion' ) . '</a>';
		} elseif ( $simple && $product->is_purchasable() ) {
			$html .= '<a class="eco-rec-add" href="' . esc_url( $product->add_to_cart_url() ) . '" data-eco-quick-add="' . esc_attr( $id ) . '"'
				. ' data-label-add-text="' . esc_attr__( 'Add to bag', 'eco-fashion' ) . '"'
				. ' data-label-added-text="' . esc_attr__( 'Added', 'eco-fashion' ) . '"'
				. ' aria-label="' . esc_attr( sprintf( __( 'Add %s to bag', 'eco-fashion' ), $name ) ) . '">'
				. esc_html__( 'Add to bag', 'eco-fashion' ) . '</a>';
		} else {
			$html .= '<a class="eco-rec-add eco-rec-choose" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'View product', 'eco-fashion' ) . '</a>';
		}
	}
	$html .= '</div></article>';
	return $html;
}

/**
 * A recommendation section (heading + rail/grid of cards).
 * Returns empty string when disabled or when there is nothing real
 * to show — the section hides instead of showing filler.
 *
 * @param string       $placement Placement key.
 * @param WC_Product[] $products  Products to show.
 * @return string
 */
function eco_rec_section_html( $placement, $products ) {
	if ( ! $products || ! eco_rec_enabled( $placement ) ) {
		return '';
	}
	$in_drawer = 'drawer' === $placement;
	$layout    = $in_drawer ? 'rail' : eco_rec_layout();
	$heading   = eco_rec_heading( $placement );
	$track_id  = 'eco-rec-' . str_replace( '_', '-', $placement ) . '-track';
	$html      = '<section class="eco-rec eco-rec--' . esc_attr( str_replace( '_', '-', $placement ) )
		. ' eco-rec--layout-' . esc_attr( str_replace( '_', '-', $layout ) )
		. ' eco-rec--count-' . count( $products )
		. ( $in_drawer ? '' : ' eco-carousel-wrap' ) . '" aria-label="' . esc_attr( $heading ? $heading : __( 'Recommended products', 'eco-fashion' ) ) . '">';
	if ( $heading || ( ! $in_drawer && 'grid' !== $layout ) ) {
		$html .= '<div class="eco-section__head eco-rec__head">';
		$html .= $heading ? '<h2>' . esc_html( $heading ) . '</h2>' : '<span></span>';
		if ( ! $in_drawer && 'grid' !== $layout ) {
			$html .= '<span class="eco-rail-btns">'
				. '<button type="button" data-eco-carousel-btn="-1" data-eco-carousel-target="' . esc_attr( $track_id ) . '" aria-label="' . esc_attr__( 'Previous products', 'eco-fashion' ) . '">' . eco_fashion_icon( 'chev-left', 18 ) . '</button>'
				. '<button type="button" data-eco-carousel-btn="1" data-eco-carousel-target="' . esc_attr( $track_id ) . '" aria-label="' . esc_attr__( 'Next products', 'eco-fashion' ) . '">' . eco_fashion_icon( 'chev', 18 ) . '</button>'
				. '</span>';
		}
		$html .= '</div>';
	}
	$html .= '<div class="eco-rail eco-rec__track" id="' . esc_attr( $track_id ) . '"'
		. ( $in_drawer ? '' : ' data-eco-carousel' )
		. ' tabindex="0" role="region" aria-label="' . esc_attr( $heading ? $heading : __( 'Recommended products', 'eco-fashion' ) ) . '">';
	foreach ( $products as $rec_product ) {
		$html .= eco_rec_card_html( $rec_product, $in_drawer );
	}
	$html .= '</div></section>';
	return $html;
}

/**
 * Both PDP sections in the configured order. Default order on the
 * page: description (in the summary grid) → upsell → related →
 * reviews. Upsell sits closest to the buy decision because it is
 * the curated "complete the look" set; related is broader browsing;
 * reviews close the page. Position setting can swap upsell/related.
 *
 * @param WC_Product $product Current product.
 * @return string
 */
function eco_rec_pdp_html( $product ) {
	if ( ! $product ) {
		return '';
	}
	$upsell = eco_rec_enabled( 'pdp_upsell' ) ? eco_rec_pdp_upsell_products( $product ) : array();
	$shown  = array();
	foreach ( $upsell as $upsell_product ) {
		$shown[] = $upsell_product->get_id();
	}
	$related    = eco_rec_enabled( 'pdp_related' ) ? eco_rec_pdp_related_products( $product, $shown ) : array();
	$upsell_html  = eco_rec_section_html( 'pdp_upsell', $upsell );
	$related_html = eco_rec_section_html( 'pdp_related', $related );
	if ( 'after_related' === eco_rec_choice( 'eco_rec_pdp_position', array( 'before_related', 'after_related' ) ) ) {
		return $related_html . $upsell_html;
	}
	return $upsell_html . $related_html;
}

/**
 * Bag drawer cross-sell rail (inside the drawer scroll area).
 * Re-rendered with every bag body refresh, so a product added from
 * the rail disappears from it immediately.
 *
 * @return string
 */
function eco_rec_drawer_html() {
	if ( ! eco_rec_enabled( 'drawer' ) ) {
		return '';
	}
	return eco_rec_section_html( 'drawer', eco_rec_bag_cross_sell_products( 'drawer' ) );
}

/**
 * Cart page cross-sell section (below the cart layout).
 *
 * @return string
 */
function eco_rec_cart_html() {
	// Duplicate guard: classic shortcode template, block-cart
	// render_block append and the_content fallback may all fire on
	// one request — the section renders at most once.
	static $rendered = false;
	if ( $rendered ) {
		return '';
	}
	$rendered = true;
	if ( ! eco_rec_enabled( 'cart' ) ) {
		return '';
	}
	return eco_rec_section_html( 'cart', eco_rec_bag_cross_sell_products( 'cart' ) );
}

/**
 * Block cart page: the live cart page renders the woocommerce/cart
 * block through the_content(), so the classic cart.php override
 * (the section's original call site) never loads. Append the
 * cross-sell section directly after the cart block instead.
 *
 * @param string              $block_content Rendered block HTML.
 * @param array<string,mixed> $block         Parsed block.
 * @return string
 */
function eco_rec_cart_block_append( $block_content, $block ) {
	if ( is_admin() || ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return $block_content;
	}
	if ( ! isset( $block['blockName'] ) || 'woocommerce/cart' !== $block['blockName'] ) {
		return $block_content;
	}
	return $block_content . eco_rec_cart_html();
}
add_filter( 'render_block', 'eco_rec_cart_block_append', 10, 2 );

/**
 * Fallback for cart-page paths without the cart block (classic
 * shortcode content, custom templates): append after the cart
 * page's main-query content. The duplicate guard in
 * eco_rec_cart_html() keeps this from doubling the block append
 * or the classic template's own call.
 *
 * @param string $content Post content HTML.
 * @return string
 */
function eco_rec_cart_content_append( $content ) {
	if ( is_admin() || ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return $content;
	}
	if ( ! is_main_query() || ! in_the_loop() ) {
		return $content;
	}
	if ( function_exists( 'wc_get_page_id' ) && get_the_ID() !== wc_get_page_id( 'cart' ) ) {
		return $content;
	}
	return $content . eco_rec_cart_html();
}
add_filter( 'the_content', 'eco_rec_cart_content_append', 20 );

/**
 * Woo's default upsell/related/cross-sell blocks must not duplicate
 * these sections (cart collaterals cross-sell, single-product
 * summary upsells/related on any template that fires that hook).
 */
function eco_rec_remove_woo_defaults() {
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
}
add_action( 'init', 'eco_rec_remove_woo_defaults' );
