<?php
/**
 * Categories page (slug: categories) — Next /categories parity:
 * heading + intro, Shop all / New in / Sale quick chips, category
 * cards with image, count and subcategory chips.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

get_header();

$eco_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_cats     = taxonomy_exists( 'product_cat' )
	? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0 ) )
	: array();
if ( ! $eco_cats || is_wp_error( $eco_cats ) ) {
	$eco_cats = array();
}
$eco_cats = array_values( array_filter( $eco_cats, function ( $cat ) { return 'uncategorized' !== $cat->slug; } ) );
?>
<div class="eco-container eco-section">
	<div class="eco-cats-head">
		<h1><?php esc_html_e( 'Categories', 'eco-fashion' ); ?></h1>
		<p><?php esc_html_e( 'Browse every category and subcategory in the store.', 'eco-fashion' ); ?></p>
	</div>
	<nav class="eco-cats-quick" aria-label="<?php esc_attr_e( 'Quick links', 'eco-fashion' ); ?>">
		<a class="eco-chip is-on" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Shop all', 'eco-fashion' ); ?></a>
		<a class="eco-chip" href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $eco_shop_url ) ); ?>"><?php esc_html_e( 'New in', 'eco-fashion' ); ?></a>
		<a class="eco-chip" href="<?php echo esc_url( add_query_arg( 'on_sale', '1', $eco_shop_url ) ); ?>"><?php esc_html_e( 'Sale', 'eco-fashion' ); ?></a>
	</nav>

	<?php if ( $eco_cats ) : ?>
		<h2 class="eco-cats-all"><?php esc_html_e( 'All categories', 'eco-fashion' ); ?></h2>
		<div class="eco-cats-grid eco-cats-grid--<?php echo esc_attr( min( 4, count( $eco_cats ) ) ); ?>">
			<?php foreach ( $eco_cats as $eco_cat ) : ?>
				<?php
				$eco_thumb = (int) get_term_meta( $eco_cat->term_id, 'thumbnail_id', true );
				$eco_kids  = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $eco_cat->term_id ) );
				if ( ! $eco_kids || is_wp_error( $eco_kids ) ) {
					$eco_kids = array();
				}
				?>
				<div>
					<a class="eco-cat-card" href="<?php echo esc_url( get_term_link( $eco_cat ) ); ?>">
						<span class="eco-cat-card__media">
							<?php if ( $eco_thumb ) : ?>
								<?php echo wp_get_attachment_image( $eco_thumb, 'medium_large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore ?>
							<?php else : ?>
								<span class="eco-cat-card__leaf" aria-hidden="true"><?php echo eco_fashion_leaf(); // phpcs:ignore ?></span>
							<?php endif; ?>
							<span class="eco-cat-card__label">
								<strong><?php echo esc_html( $eco_cat->name ); ?></strong>
								<small><?php echo esc_html( sprintf( _n( '%s product', '%s products', $eco_cat->count, 'eco-fashion' ), number_format_i18n( $eco_cat->count ) ) ); ?></small>
							</span>
							<?php echo eco_fashion_icon( 'chev', 15 ); // phpcs:ignore ?>
						</span>
					</a>
					<?php if ( $eco_kids ) : ?>
						<div class="eco-cat-card__subs">
							<?php foreach ( $eco_kids as $eco_kid ) : ?>
								<a href="<?php echo esc_url( get_term_link( $eco_kid ) ); ?>"><?php echo esc_html( $eco_kid->name ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="eco-empty">
			<h2><?php esc_html_e( 'No categories yet', 'eco-fashion' ); ?></h2>
			<p><?php esc_html_e( 'Categories will appear here once the catalogue is ready.', 'eco-fashion' ); ?></p>
			<a class="eco-btn" href="<?php echo esc_url( $eco_shop_url ); ?>"><?php esc_html_e( 'Shop all', 'eco-fashion' ); ?></a>
		</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
