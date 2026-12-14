<?php
/**
 * 404 — search, popular categories, latest products.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_arc_css = get_template_directory() . '/assets/css/parity-archive.css';
$eco_arc_js  = get_template_directory() . '/assets/js/parity-archive.js';
wp_enqueue_style( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/css/parity-archive.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_arc_css ) );
wp_enqueue_script( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/js/parity-archive.js', array(), eco_fashion_asset_ver( $eco_arc_js ), true );

get_header();
$eco_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_cats = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 10 ) ) : array();
if ( ! $eco_cats || is_wp_error( $eco_cats ) ) {
	$eco_cats = array();
}
?>
<div class="eco-container eco-section eco-404">
	<p class="eco-404__code" aria-hidden="true">404</p>
	<h1><?php esc_html_e( 'Page not found', 'eco-fashion' ); ?></h1>
	<p class="eco-404__text"><?php esc_html_e( 'The page you are looking for may have moved, or the link is no longer valid.', 'eco-fashion' ); ?></p>

	<form class="eco-search-big eco-404__search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?>
		<label class="screen-reader-text" for="eco-404-search"><?php esc_html_e( 'Search products', 'eco-fashion' ); ?></label>
		<input id="eco-404-search" type="search" name="s" placeholder="<?php esc_attr_e( 'Search by name, brand or SKU', 'eco-fashion' ); ?>" autocomplete="off">
		<input type="hidden" name="post_type" value="product">
		<button type="submit" class="eco-btn eco-search-big__btn"><?php esc_html_e( 'Search', 'eco-fashion' ); ?></button>
	</form>

	<div class="eco-empty__actions eco-404__actions">
		<a class="eco-btn" href="<?php echo esc_url( $eco_shop ); ?>"><?php esc_html_e( 'Shop all products', 'eco-fashion' ); ?></a>
		<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go home', 'eco-fashion' ); ?></a>
	</div>

	<?php if ( $eco_cats ) : ?>
		<section class="eco-suggest-section">
			<h2><?php esc_html_e( 'Popular categories', 'eco-fashion' ); ?></h2>
			<nav class="eco-chips" aria-label="<?php esc_attr_e( 'Popular categories', 'eco-fashion' ); ?>">
				<?php foreach ( $eco_cats as $eco_cat ) : ?>
					<?php if ( 'uncategorized' === $eco_cat->slug ) { continue; } ?>
					<a class="eco-chip" href="<?php echo esc_url( get_term_link( $eco_cat ) ); ?>"><?php echo esc_html( $eco_cat->name ); ?> <small><?php echo esc_html( number_format_i18n( $eco_cat->count ) ); ?></small></a>
				<?php endforeach; ?>
			</nav>
		</section>
	<?php endif; ?>

	<?php
	if ( function_exists( 'wc_get_product' ) ) {
		$eco_latest = new WP_Query( array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => 8,
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'no_found_rows'       => true,
		) );
		if ( $eco_latest->have_posts() ) {
			echo '<section class="eco-suggest-section"><h2>' . esc_html__( 'Latest products', 'eco-fashion' ) . '</h2><div class="eco-shop-grid">';
			while ( $eco_latest->have_posts() ) {
				$eco_latest->the_post();
				$GLOBALS['product'] = wc_get_product( get_the_ID() );
				get_template_part( 'template-parts/product-card' );
			}
			wp_reset_postdata();
			echo '</div></section>';
		}
	}
	?>
</div>
<?php get_footer(); ?>
