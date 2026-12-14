<?php
/**
 * Product card: image king, hover zoom + second-image crossfade,
 * badges (sale / new / out of stock), wishlist heart, pebble quick-add.
 * Mirrors Next ProductCard. Quick-add + wishlist storage live in
 * main.js (data-eco-quick-add / data-eco-wishlist); parity-home.js
 * only syncs the heart's aria state.
 *
 * @package Eco_Fashion
 */
defined( 'ABSPATH' ) || exit;
global $product;
if ( ! $product ) {
	return;
}

/* Parity assets: front-page/PDP enqueue before the header; on shop and
   archive pages this late enqueue prints in the footer instead. */
if ( ! wp_style_is( 'eco-fashion-parity-home', 'enqueued' ) && ! wp_style_is( 'eco-fashion-parity-home', 'done' ) ) {
	$eco_parity_css = get_template_directory() . '/assets/css/parity-home.css';
	wp_enqueue_style( 'eco-fashion-parity-home', get_template_directory_uri() . '/assets/css/parity-home.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_parity_css ) );
}
if ( ! wp_script_is( 'eco-fashion-parity-home', 'enqueued' ) && ! wp_script_is( 'eco-fashion-parity-home', 'done' ) ) {
	$eco_parity_js = get_template_directory() . '/assets/js/parity-home.js';
	wp_enqueue_script( 'eco-fashion-parity-home', get_template_directory_uri() . '/assets/js/parity-home.js', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_parity_js ), true );
}

$eco_id       = $product->get_id();
$eco_name     = $product->get_name();
/* Only simple products can cart-add directly. Grouped/external/custom
   types previously got a quick-add pebble the AJAX handler always
   rejected ("add হয় না"); they link to the PDP instead, variable
   products open the quick-add sheet. */
$eco_single   = $product->is_type( 'simple' );
$eco_variable = $product->is_type( 'variable' );
$eco_in_stock = $product->is_in_stock();
$eco_sale_pct = 0;
if ( $product->is_on_sale() && (float) $product->get_regular_price() > 0 ) {
	$eco_sale_pct = (int) round( ( 1 - (float) $product->get_price() / (float) $product->get_regular_price() ) * 100 );
}
$eco_is_new = false; // Next card has no New badge — sale % + out-of-stock only.
$eco_gallery = $product->get_gallery_image_ids();
$eco_alt_id  = $eco_gallery ? (int) $eco_gallery[0] : 0;
$eco_cats    = get_the_terms( $eco_id, 'product_cat' );
$eco_cat     = '';
if ( $eco_cats && ! is_wp_error( $eco_cats ) ) {
	foreach ( $eco_cats as $eco_term ) {
		if ( 'uncategorized' !== $eco_term->slug ) {
			$eco_cat = $eco_term->name;
			break;
		}
	}
}
?>
<article <?php wc_product_class( 'eco-card' . ( $eco_in_stock ? '' : ' is-out' ), $product ); ?>>
	<div class="eco-card__media">
		<a href="<?php echo esc_url( $product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( $eco_name ); ?>">
			<?php echo wp_kses_post( $product->get_image( 'eco-fashion-card', array( 'class' => 'eco-card__img', 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>
			<?php if ( $eco_alt_id ) : ?>
				<?php echo wp_get_attachment_image( $eco_alt_id, 'eco-fashion-card', false, array( 'class' => 'eco-card__img--alt', 'alt' => '', 'aria-hidden' => 'true', 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped image tag. ?>
			<?php endif; ?>
		</a>
		<?php if ( ! $eco_in_stock ) : ?>
			<span class="eco-card__badges">
				<span class="eco-badge eco-badge--out"><?php esc_html_e( 'Out of stock', 'eco-fashion' ); ?></span>
			</span>
		<?php endif; ?>
		<button type="button" class="eco-heart" data-eco-wishlist="<?php echo esc_attr( $eco_id ); ?>" aria-pressed="false"
			data-label-add="<?php echo esc_attr( sprintf( __( 'Save %s to wishlist', 'eco-fashion' ), $eco_name ) ); ?>"
			data-label-remove="<?php echo esc_attr( sprintf( __( 'Remove %s from wishlist', 'eco-fashion' ), $eco_name ) ); ?>"
			aria-label="<?php echo esc_attr( sprintf( __( 'Save %s to wishlist', 'eco-fashion' ), $eco_name ) ); ?>"><?php echo eco_fashion_icon( 'heart', 16, 1.6 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
		<?php if ( get_theme_mod( 'eco_shop_quick_view', true ) ) : ?>
			<button type="button" class="eco-qv-btn" data-eco-quick-view="<?php echo esc_attr( $eco_id ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Quick view %s', 'eco-fashion' ), $eco_name ) ); ?>"><?php echo eco_fashion_icon( 'eye', 16, 1.6 ); // phpcs:ignore ?></button>
		<?php endif; ?>
		<?php if ( $eco_in_stock ) : ?>
			<?php if ( $eco_single ) : ?>
				<a class="eco-pebble" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" data-eco-quick-add="<?php echo esc_attr( $eco_id ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Add %s to bag', 'eco-fashion' ), $eco_name ) ); ?>"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg><?php echo eco_fashion_icon( 'plus', 10, 1.8 ); // phpcs:ignore ?></span></a>
			<?php elseif ( $eco_variable ) : ?>
				<a class="eco-pebble" href="<?php echo esc_url( $product->get_permalink() ); ?>" data-eco-sheet="<?php echo esc_attr( $eco_id ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Quick add %s', 'eco-fashion' ), $eco_name ) ); ?>" title="<?php esc_attr_e( 'Quick add', 'eco-fashion' ); ?>"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg><?php echo eco_fashion_icon( 'plus', 10, 1.8 ); // phpcs:ignore ?></span></a>
			<?php else : ?>
				<a class="eco-pebble" href="<?php echo esc_url( $product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Choose options for %s', 'eco-fashion' ), $eco_name ) ); ?>"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg><?php echo eco_fashion_icon( 'plus', 10, 1.8 ); // phpcs:ignore ?></span></a>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<div class="eco-card__body">
		<h3 class="eco-card__title"><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $eco_name ); ?></a></h3>
		<?php
		$eco_brand = '';
		foreach ( array( 'pa_brand', 'product_brand' ) as $eco_tax ) {
			if ( taxonomy_exists( $eco_tax ) ) {
				$eco_terms = get_the_terms( $eco_id, $eco_tax );
				if ( $eco_terms && ! is_wp_error( $eco_terms ) ) { $eco_brand = $eco_terms[0]->name; break; }
			}
		}
		$eco_sizes = '';
		foreach ( array( 'pa_size', 'pa_sizes' ) as $eco_tax ) {
			if ( taxonomy_exists( $eco_tax ) ) {
				$eco_terms = get_the_terms( $eco_id, $eco_tax );
				if ( $eco_terms && ! is_wp_error( $eco_terms ) ) {
					$eco_names = wp_list_pluck( $eco_terms, 'name' );
					$eco_sizes = count( $eco_names ) > 1 ? $eco_names[0] . '–' . end( $eco_names ) : $eco_names[0];
					break;
				}
			}
		}
		$eco_meta_bits = array_filter( array( $eco_brand, $eco_sizes ? sprintf( __( 'Sizes %s', 'eco-fashion' ), $eco_sizes ) : '' ) );
		?>
		<?php if ( $eco_meta_bits || $eco_cat ) : ?><p class="eco-card__meta"><?php if ( $eco_meta_bits ) : ?><span class="eco-card__brand"><?php echo esc_html( implode( ' · ', $eco_meta_bits ) ); ?></span><?php elseif ( $eco_cat ) : ?><span class="eco-card__brand"><?php echo esc_html( $eco_cat ); ?></span><?php endif; ?></p><?php endif; ?>
		<div class="eco-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?><?php if ( $eco_sale_pct > 0 && $eco_in_stock ) : ?><span class="eco-card__off">-<?php echo esc_html( $eco_sale_pct ); ?>%</span><?php endif; ?></div>
		<?php if ( $product->get_review_count() > 0 && $product->get_average_rating() > 0 ) : ?>
			<div class="eco-card__rating"><?php echo eco_fashion_icon( 'star', 11, 2, 'eco-ic--fill eco-star' ); // phpcs:ignore ?> <?php echo esc_html( number_format_i18n( $product->get_average_rating(), 1 ) ); ?> (<?php echo esc_html( $product->get_review_count() ); ?>)<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'average rating from %s reviews', 'eco-fashion' ), $product->get_review_count() ) ); ?></span></div>
		<?php endif; ?>
	</div>
</article>
