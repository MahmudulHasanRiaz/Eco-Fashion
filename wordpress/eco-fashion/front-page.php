<?php
/**
 * Homepage matching Next Eco Fashion: animated hero slideshow, trust
 * pills, category rail, featured carousel, Eid promo, reviews slider.
 * Every claim is config/data-gated — empty means hidden.
 *
 * @package Eco_Fashion
 */
defined( 'ABSPATH' ) || exit;

/* Parity assets (before get_header so CSS lands in <head>). */
$eco_parity_css = get_template_directory() . '/assets/css/parity-home.css';
wp_enqueue_style( 'eco-fashion-parity-home', get_template_directory_uri() . '/assets/css/parity-home.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_parity_css ) );
$eco_parity_js = get_template_directory() . '/assets/js/parity-home.js';
wp_enqueue_script( 'eco-fashion-parity-home', get_template_directory_uri() . '/assets/js/parity-home.js', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_parity_js ), true );

$eco_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_cats     = taxonomy_exists( 'product_cat' )
	? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 12 ) )
	: array();
if ( is_wp_error( $eco_cats ) ) {
	$eco_cats = array();
}
$eco_cats = array_values( array_filter( $eco_cats, function ( $cat ) { return 'uncategorized' !== $cat->slug; } ) );

/* Eid collection: real tag/category when it exists, shop otherwise. */
$eco_eid_term = null;
foreach ( array( 'product_tag', 'product_cat' ) as $eco_tax ) {
	if ( taxonomy_exists( $eco_tax ) ) {
		$eco_term = get_term_by( 'slug', 'eid', $eco_tax );
		if ( $eco_term && ! is_wp_error( $eco_term ) && $eco_term->count > 0 ) {
			$eco_eid_term = $eco_term;
			break;
		}
	}
}
$eco_eid_url = $eco_eid_term ? get_term_link( $eco_eid_term ) : $eco_shop_url;
if ( is_wp_error( $eco_eid_url ) ) {
	$eco_eid_url = $eco_shop_url;
}

/* Hero slides: slide 1 from Customizer, slide 2 from real catalogue
   data (Eid collection, else first category) — never invented copy
   beyond the existing Eid promo line. */
$eco_hero_url = eco_fashion_mod( 'eco_hero_url' );
if ( ! $eco_hero_url ) {
	$eco_hero_url = $eco_shop_url;
}
$eco_slides   = array(
	array(
		'title' => eco_fashion_mod( 'eco_hero_title', __( 'Wear it your way', 'eco-fashion' ) ),
		'sub'   => eco_fashion_mod( 'eco_hero_subtitle', __( 'New season styles for women, men and kids — cash on delivery all over Bangladesh.', 'eco-fashion' ) ),
		'cta'   => eco_fashion_mod( 'eco_hero_cta', __( 'Shop now', 'eco-fashion' ) ),
		'url'   => $eco_hero_url,
		'image' => eco_fashion_mod( 'eco_hero_image' ),
	),
);
if ( $eco_eid_term ) {
	$eco_slides[] = array(
		'title' => __( 'Eid collection', 'eco-fashion' ),
		'sub'   => __( 'Festive pieces for the whole family.', 'eco-fashion' ),
		'cta'   => __( 'Explore', 'eco-fashion' ),
		'url'   => $eco_eid_url,
		'image' => '',
	);
} elseif ( $eco_cats ) {
	$eco_first_cat = $eco_cats[0];
	$eco_thumb_id  = (int) get_term_meta( $eco_first_cat->term_id, 'thumbnail_id', true );
	$eco_slides[]  = array(
		'title' => $eco_first_cat->name,
		'sub'   => sprintf( _n( '%s product to explore.', '%s products to explore.', $eco_first_cat->count, 'eco-fashion' ), number_format_i18n( $eco_first_cat->count ) ),
		'cta'   => sprintf( __( 'Shop %s', 'eco-fashion' ), $eco_first_cat->name ),
		'url'   => get_term_link( $eco_first_cat ),
		'image' => $eco_thumb_id ? (string) wp_get_attachment_image_url( $eco_thumb_id, 'large' ) : '',
	);
}

/* Trust pills: text + matching icon, empty text hides the item. */
$eco_trust = array_filter(
	array(
		array( eco_fashion_mod( 'eco_trust_cod', __( 'Cash on delivery', 'eco-fashion' ) ), 'cash', eco_fashion_mod( 'eco_trust_cod_sub', __( 'Pay at your door', 'eco-fashion' ) ) ),
		array( eco_fashion_mod( 'eco_trust_delivery' ), 'truck', eco_fashion_free_threshold() > 0 ? sprintf( __( 'Free over %s', 'eco-fashion' ), eco_fashion_plain_price( wc_price( eco_fashion_free_threshold() ) ) ) : eco_fashion_mod( 'eco_trust_delivery_sub' ) ),
		array( eco_fashion_mod( 'eco_trust_exchange' ), 'return', eco_fashion_mod( 'eco_trust_exchange_sub' ) ),
		array( eco_fashion_mod( 'eco_trust_inspect' ), 'shield', eco_fashion_mod( 'eco_trust_inspect_sub' ) ),
		array( eco_fashion_mod( 'eco_trust_support' ), 'phone', '' ),
	),
	function ( $item ) { return '' !== $item[0]; }
);
$eco_trust = array_slice( array_values( $eco_trust ), 0, 4 );

$eco_featured = array();
if ( function_exists( 'wc_get_products' ) ) {
	$eco_featured = wc_get_products( array( 'status' => 'publish', 'featured' => true, 'limit' => 16 ) );
	if ( ! $eco_featured ) {
		$eco_featured = wc_get_products( array( 'status' => 'publish', 'limit' => 16 ) );
	}
}

/* Next home: max two product sections, deduped — Featured rail, then
   New in grid (else Best sellers rail). Small catalogues show fewer. */
$eco_seen_ids = array();
$eco_take = function ( $items ) use ( &$eco_seen_ids ) {
	$picked = array();
	foreach ( (array) $items as $item ) {
		if ( ! in_array( $item->get_id(), $eco_seen_ids, true ) && count( $picked ) < 8 ) {
			$picked[] = $item;
			$eco_seen_ids[] = $item->get_id();
		}
	}
	return $picked;
};
$eco_featured = $eco_take( $eco_featured );
$eco_second = array();
$eco_second_title = '';
$eco_second_layout = 'grid';
$eco_second_url = $eco_shop_url;
if ( function_exists( 'wc_get_products' ) ) {
	$eco_second = $eco_take( wc_get_products( array( 'status' => 'publish', 'limit' => 16, 'orderby' => 'date', 'order' => 'DESC' ) ) );
	$eco_second_title = __( 'New in', 'eco-fashion' );
	$eco_second_url = add_query_arg( 'orderby', 'date', $eco_shop_url );
	if ( ! $eco_second ) {
		$eco_second = $eco_take( wc_get_products( array( 'status' => 'publish', 'limit' => 16, 'orderby' => 'popularity' ) ) );
		$eco_second_title = __( 'Best sellers', 'eco-fashion' );
		$eco_second_layout = 'rail';
		$eco_second_url = add_query_arg( 'orderby', 'popularity', $eco_shop_url );
	}
}
$eco_has_products = (bool) $eco_featured || ( function_exists( 'wc_get_products' ) && (bool) wc_get_products( array( 'status' => 'publish', 'limit' => 1 ) ) );

$eco_reviews = get_theme_mod( 'eco_home_reviews', true )
	? get_comments( array( 'status' => 'approve', 'type' => 'review', 'number' => 12 ) )
	: array();
/* Real reviews only — no demo fallback; section hides when empty. */
get_header();
?>
<script>
/* Gate reveal-on-scroll before sections paint. Fail-safe (v1.8.1):
   this 1.2s fallback is NEVER cleared by parity-home.js; it reveals
   whatever is in view even if the main reveal init stalls/errors.
   Below-fold sections are revealed by IO/scroll sweep + CSS failsafe. */
document.documentElement.classList.add('eco-js');
window.__ecoRevealFallback = setTimeout(function () {
	document.querySelectorAll('.eco-reveal:not(.is-in)').forEach(function (el) {
		var r = el.getBoundingClientRect();
		if (r.bottom > 0 && r.top < window.innerHeight * 1.12) el.classList.add('is-in');
	});
}, 1200);
</script>

<div class="eco-hero-wrap">
	<section class="eco-hero eco-hero--slides" data-eco-hero-slides aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Featured', 'eco-fashion' ); ?>">
		<div class="eco-hero__track" data-eco-hero-track>
			<?php foreach ( $eco_slides as $eco_i => $eco_slide ) : ?>
				<div class="eco-hero__slide<?php echo $eco_slide['image'] ? '' : ( 0 === $eco_i ? ' eco-hero__slide--gradient' : ' eco-hero__slide--alt' ); ?><?php echo 0 === $eco_i ? ' is-active' : ''; ?>"
					role="group" aria-roledescription="slide"
					aria-label="<?php echo esc_attr( sprintf( __( '%1$s of %2$s', 'eco-fashion' ), $eco_i + 1, count( $eco_slides ) ) ); ?>">
					<?php if ( $eco_slide['image'] ) : ?>
						<div class="eco-hero__bg" aria-hidden="true">
							<img src="<?php echo esc_url( $eco_slide['image'] ); ?>" alt="" <?php echo 0 === $eco_i ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
							<span class="eco-hero__scrim"></span>
						</div>
					<?php else : ?>
						<span class="eco-hero__art" aria-hidden="true"></span>
					<?php endif; ?>
					<div class="eco-hero__copy">
						<?php if ( 0 === $eco_i ) : ?>
							<h1 class="eco-hero__title"><?php echo esc_html( $eco_slide['title'] ); ?></h1>
						<?php else : ?>
							<p class="eco-hero__title"><?php echo esc_html( $eco_slide['title'] ); ?></p>
						<?php endif; ?>
						<?php if ( $eco_slide['sub'] ) : ?><p><?php echo esc_html( $eco_slide['sub'] ); ?></p><?php endif; ?>
						<div class="eco-hero__ctas">
							<?php if ( $eco_slide['cta'] && $eco_slide['url'] && ! is_wp_error( $eco_slide['url'] ) ) : ?>
								<a class="eco-btn eco-btn--accent" href="<?php echo esc_url( $eco_slide['url'] ); ?>"><?php echo esc_html( $eco_slide['cta'] ); ?></a>
							<?php endif; ?>
							<?php if ( 0 === $eco_i && $eco_cats ) : ?>
								<a class="eco-btn eco-btn--outline-light" href="#eco-categories"><?php esc_html_e( 'Browse categories', 'eco-fashion' ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( count( $eco_slides ) > 1 ) : ?>
			<div class="eco-hero__dots">
				<?php foreach ( $eco_slides as $eco_i => $eco_slide ) : ?>
					<button type="button" data-eco-hero-dot="<?php echo esc_attr( $eco_i ); ?>"
						class="<?php echo 0 === $eco_i ? 'is-on' : ''; ?>"
						aria-label="<?php echo esc_attr( sprintf( __( 'Slide %s', 'eco-fashion' ), $eco_i + 1 ) ); ?>"
						<?php echo 0 === $eco_i ? 'aria-current="true"' : ''; ?>><span class="eco-hero__dot" aria-hidden="true"></span></button>
				<?php endforeach; ?>
				<button type="button" class="eco-hero__pause" data-eco-hero-pause aria-pressed="false"
					data-label-pause="<?php esc_attr_e( 'Pause slideshow', 'eco-fashion' ); ?>"
					data-label-play="<?php esc_attr_e( 'Play slideshow', 'eco-fashion' ); ?>"
					aria-label="<?php esc_attr_e( 'Pause slideshow', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'pause', 16 ); // phpcs:ignore ?></button>
			</div>
		<?php endif; ?>
	</section>
</div>

<?php if ( eco_fashion_mod( 'eco_promo_text' ) ) : ?>
<div class="eco-container">
	<a class="eco-promo-strip" href="<?php echo esc_url( eco_fashion_mod( 'eco_promo_url' ) ? eco_fashion_mod( 'eco_promo_url' ) : $eco_shop_url ); ?>">
		<strong><?php echo esc_html( eco_fashion_mod( 'eco_promo_text' ) ); ?></strong>
		<?php if ( eco_fashion_mod( 'eco_promo_body' ) ) : ?><span><?php echo esc_html( eco_fashion_mod( 'eco_promo_body' ) ); ?></span><?php endif; ?>
	</a>
</div>
<?php endif; ?>

<?php if ( $eco_trust ) : ?>
<section class="eco-container eco-trust-wrap eco-reveal" aria-label="<?php esc_attr_e( 'Why shop with us', 'eco-fashion' ); ?>">
	<ul class="eco-trust eco-trust--<?php echo esc_attr( min( 4, count( $eco_trust ) ) ); ?>">
		<?php foreach ( $eco_trust as $eco_item ) : ?>
			<li><?php echo eco_fashion_icon( $eco_item[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="eco-trust__text"><strong><?php echo esc_html( $eco_item[0] ); ?></strong><?php if ( ! empty( $eco_item[2] ) ) : ?><span class="eco-trust__sub"><?php echo esc_html( $eco_item[2] ); ?></span><?php endif; ?></span></li>
		<?php endforeach; ?>
	</ul>
</section>
<?php endif; ?>

<?php if ( $eco_cats && get_theme_mod( 'eco_home_categories', true ) ) : ?>
<section class="eco-container eco-section eco-carousel-wrap" id="eco-categories">
	<div class="eco-section__head eco-reveal">
		<h2><?php esc_html_e( 'Shop by category', 'eco-fashion' ); ?></h2>
		<a class="eco-section__view-all" href="<?php echo esc_url( eco_fashion_categories_url() ); ?>"><?php esc_html_e( 'View all', 'eco-fashion' ); ?></a>
	</div>
	<div class="eco-cat-rail eco-reveal<?php echo count( $eco_cats ) <= 2 ? ' eco-cat-rail--few eco-cat-rail--' . count( $eco_cats ) : ''; ?>" id="eco-cat-track" data-eco-carousel tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Categories', 'eco-fashion' ); ?>">
		<?php foreach ( $eco_cats as $eco_ci => $eco_cat ) : ?>
			<?php $eco_thumb = (int) get_term_meta( $eco_cat->term_id, 'thumbnail_id', true ); ?>
			<a class="eco-cat eco-cat--<?php echo esc_attr( $eco_ci % 4 ); ?>" href="<?php echo esc_url( get_term_link( $eco_cat ) ); ?>">
				<?php if ( $eco_thumb ) : ?><?php echo wp_get_attachment_image( $eco_thumb, 'medium', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped image tag. ?><?php endif; ?>
				<span class="eco-cat__label"><strong><?php echo esc_html( $eco_cat->name ); ?></strong><small><?php echo esc_html( sprintf( _n( '%s product', '%s products', $eco_cat->count, 'eco-fashion' ), number_format_i18n( $eco_cat->count ) ) ); ?></small></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $eco_featured && get_theme_mod( 'eco_home_featured', true ) ) : ?>
<section class="eco-section eco-carousel-wrap">
	<div class="eco-container eco-section__head eco-reveal">
		<h2><?php esc_html_e( 'Featured', 'eco-fashion' ); ?></h2>
		<a class="eco-section__view-all" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'View all', 'eco-fashion' ); ?></a>
	</div>
	<div class="eco-rail eco-reveal" id="eco-featured-track" data-eco-carousel tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Featured products', 'eco-fashion' ); ?>">
		<?php
		foreach ( $eco_featured as $eco_product ) {
			$GLOBALS['product'] = $eco_product;
			get_template_part( 'template-parts/product-card' );
		}
		?>
	</div>
</section>
<?php endif; ?>

<?php if ( ! $eco_has_products ) : ?>
<section class="eco-container eco-section">
	<div class="eco-home-empty eco-reveal">
		<h2><?php esc_html_e( 'No products yet', 'eco-fashion' ); ?></h2>
		<p><?php echo esc_html( sprintf( __( '%s is getting ready. Message us and we will tell you when the first collection lands.', 'eco-fashion' ), eco_fashion_brand_name() ) ); ?></p>
		<?php if ( eco_fashion_page_url( 'contact' ) ) : ?><a class="eco-btn" href="<?php echo esc_url( eco_fashion_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact us', 'eco-fashion' ); ?></a><?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $eco_eid_term ) : ?>
<section class="eco-container eco-section">
	<div class="eco-promo eco-reveal">
		<h2><?php esc_html_e( 'Eid collection', 'eco-fashion' ); ?></h2>
		<p>
			<?php esc_html_e( 'Festive pieces for the whole family.', 'eco-fashion' ); ?>
			<?php if ( $eco_eid_term ) : ?>
				<?php echo esc_html( sprintf( _n( '%s piece ready now.', '%s pieces ready now.', $eco_eid_term->count, 'eco-fashion' ), number_format_i18n( $eco_eid_term->count ) ) ); ?>
			<?php endif; ?>
		</p>
		<a class="eco-btn" href="<?php echo esc_url( $eco_eid_url ); ?>"><?php esc_html_e( 'Explore', 'eco-fashion' ); ?></a>
	</div>
</section>
<?php endif; ?>

<?php if ( $eco_second && get_theme_mod( 'eco_home_second', true ) ) : ?>
<section class="eco-section eco-carousel-wrap">
	<div class="eco-container eco-section__head eco-reveal">
		<h2><?php echo esc_html( $eco_second_title ); ?></h2>
		<a class="eco-section__view-all" href="<?php echo esc_url( $eco_second_url ); ?>"><?php esc_html_e( 'View all', 'eco-fashion' ); ?></a>
	</div>
	<?php if ( 'rail' === $eco_second_layout ) : ?>
		<div class="eco-rail eco-reveal" id="eco-second-track" data-eco-carousel tabindex="0" role="region" aria-label="<?php echo esc_attr( $eco_second_title ); ?>">
	<?php else : ?>
		<div class="eco-container"><div class="eco-home-grid eco-reveal">
	<?php endif; ?>
		<?php
		foreach ( $eco_second as $eco_product ) {
			$GLOBALS['product'] = $eco_product;
			get_template_part( 'template-parts/product-card' );
		}
		?>
	<?php echo 'rail' === $eco_second_layout ? '</div>' : '</div></div>'; ?>
</section>
<?php endif; ?>

<?php if ( $eco_reviews ) : ?>
<section class="eco-container eco-section eco-carousel-wrap">
	<div class="eco-section__head eco-reveal">
		<h2><?php esc_html_e( 'Loved by customers', 'eco-fashion' ); ?></h2>
	</div>
	<div class="eco-reviews eco-reveal" id="eco-reviews-track" data-eco-carousel data-eco-reviews tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Customer reviews', 'eco-fashion' ); ?>">
		<?php foreach ( $eco_reviews as $eco_review ) : ?>
			<?php
			$eco_rating = $eco_review->comment_ID ? (int) get_comment_meta( $eco_review->comment_ID, 'rating', true ) : 5;
			$eco_rating = $eco_rating > 0 ? min( 5, $eco_rating ) : 5;
			?>
			<blockquote class="eco-review">
				<div class="eco-stars" aria-hidden="true"><?php echo eco_fashion_stars( $eco_rating, 13 ); // phpcs:ignore ?></div>
				<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Rated %s out of 5 stars', 'eco-fashion' ), $eco_rating ) ); ?></span>
				<p><?php echo esc_html( wp_trim_words( $eco_review->comment_content, 40 ) ); ?></p>
				<?php if ( ! empty( $eco_review->comment_post_ID ) ) : ?>
					<span class="eco-review__product"><?php echo esc_html( get_the_title( $eco_review->comment_post_ID ) ); ?></span>
				<?php endif; ?>
				<footer><?php echo esc_html( $eco_review->comment_author ); ?><?php echo ! empty( $eco_review->eco_place ) ? ' · ' . esc_html( $eco_review->eco_place ) : ''; ?></footer>
			</blockquote>
		<?php endforeach; ?>
	</div>
	<div class="eco-carousel-dots" data-eco-carousel-dots="eco-reviews-track"></div>
</section>
<?php endif; ?>
<?php get_footer(); ?>
