<?php
/**
 * Search results — parity with Next storefront /search:
 * count, product grid, popular/trending suggestions when empty.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_arc_css = get_template_directory() . '/assets/css/parity-archive.css';
$eco_arc_js  = get_template_directory() . '/assets/js/parity-archive.js';
wp_enqueue_style( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/css/parity-archive.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_arc_css ) );
wp_enqueue_script( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/js/parity-archive.js', array(), eco_fashion_asset_ver( $eco_arc_js ), true );

/* Product search = product archive: delegate to archive-product.php so
   results carry the same advanced filter sidebar (brand/tag/attributes/
   price/sort/per-page) as the shop. An empty product search keeps the
   suggestion surface below. (v1.14.2) */
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public GET search.
$eco_pt_req  = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
$eco_has_q   = isset( $_GET['s'] ) && '' !== trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) );
$eco_has_fx  = isset( $_GET['brand'] ) || isset( $_GET['tag'] ) || isset( $_GET['product_cat'] ) || isset( $_GET['min_price'] ) || isset( $_GET['max_price'] );
// phpcs:enable WordPress.Security.NonceVerification.Recommended
if ( 'product' === $eco_pt_req && ( $eco_has_q || $eco_has_fx ) && function_exists( 'wc_get_page_permalink' ) ) {
	get_header();
	echo '<div class="eco-container eco-section eco-woo">';
	require get_template_directory() . '/woocommerce/archive-product.php';
	echo '</div>';
	get_footer();
	return;
}

get_header();

global $wp_query;
$eco_q       = get_search_query();
$eco_total   = (int) $wp_query->found_posts;
$eco_shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$eco_cats    = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 10 ) ) : array();
if ( ! $eco_cats || is_wp_error( $eco_cats ) ) {
	$eco_cats = array();
}

/** Suggestion rail: latest products, card grid. */
if ( ! function_exists( 'eco_arc_trending' ) ) {
	function eco_arc_trending( $heading ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		$eco_trend = new WP_Query( array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => 8,
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'no_found_rows'       => true,
		) );
		if ( ! $eco_trend->have_posts() ) {
			return;
		}
		echo '<section class="eco-suggest-section"><h2>' . esc_html( $heading ) . '</h2><div class="eco-shop-grid">';
		while ( $eco_trend->have_posts() ) {
			$eco_trend->the_post();
			$GLOBALS['product'] = wc_get_product( get_the_ID() );
			get_template_part( 'template-parts/product-card' );
		}
		wp_reset_postdata();
		echo '</div></section>';
	}
}

/** Popular-category chips (shared by empty-query and no-results states). */
if ( ! function_exists( 'eco_arc_cat_chips' ) ) {
	function eco_arc_cat_chips( $cats, $heading ) {
		if ( ! $cats ) {
			return;
		}
		echo '<section class="eco-suggest-section"><h2>' . esc_html( $heading ) . '</h2>';
		echo '<nav class="eco-chips" aria-label="' . esc_attr__( 'Popular categories', 'eco-fashion' ) . '">';
		foreach ( $cats as $eco_cat ) {
			if ( 'uncategorized' === $eco_cat->slug ) {
				continue;
			}
			echo '<a class="eco-chip" href="' . esc_url( get_term_link( $eco_cat ) ) . '">' . esc_html( $eco_cat->name ) . ' <small>' . esc_html( number_format_i18n( $eco_cat->count ) ) . '</small></a>';
		}
		echo '</nav></section>';
	}
}
?>
<div class="eco-container eco-section eco-search-page">
	<nav class="eco-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eco-fashion' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eco-fashion' ); ?></a>
		<span aria-hidden="true">/</span><span aria-current="page"><?php esc_html_e( 'Search', 'eco-fashion' ); ?></span>
	</nav>

	<div class="eco-shop__head eco-shop__head--search">
		<h1><?php echo $eco_q ? esc_html( sprintf( __( 'Results for “%s”', 'eco-fashion' ), $eco_q ) ) : esc_html__( 'Search', 'eco-fashion' ); ?></h1>
		<?php if ( $eco_q ) : ?>
			<p role="status"><?php echo esc_html( sprintf( _n( '%s result', '%s results', $eco_total, 'eco-fashion' ), number_format_i18n( $eco_total ) ) ); ?></p>
		<?php endif; ?>
	</div>

	<form class="eco-search-big" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?>
		<label class="screen-reader-text" for="eco-search-input"><?php esc_html_e( 'Search products', 'eco-fashion' ); ?></label>
		<input id="eco-search-input" type="search" name="s" value="<?php echo esc_attr( $eco_q ); ?>" placeholder="<?php esc_attr_e( 'Search by name, brand or SKU', 'eco-fashion' ); ?>" autocomplete="off">
		<input type="hidden" name="post_type" value="product">
		<?php if ( $eco_q ) : ?><a class="eco-search-big__clear" href="<?php echo esc_url( add_query_arg( array( 's' => '', 'post_type' => 'product' ), home_url( '/' ) ) ); ?>" aria-label="<?php esc_attr_e( 'Clear search', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'x', 16 ); // phpcs:ignore ?></a><?php endif; ?>
		<button type="submit" class="eco-btn eco-search-big__btn"><?php esc_html_e( 'Search', 'eco-fashion' ); ?></button>
	</form>

	<?php if ( $eco_q && have_posts() ) : ?>
		<div class="eco-shop__toolbar eco-search-page__toolbar">
			<p class="eco-search-page__count"><?php echo esc_html( sprintf( _n( '%s result', '%s results', $eco_total, 'eco-fashion' ), number_format_i18n( $eco_total ) ) ); ?></p>
			<form class="eco-shop__sort" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="s" value="<?php echo esc_attr( $eco_q ); ?>">
				<input type="hidden" name="post_type" value="product">
				<label for="eco-search-sort" class="screen-reader-text"><?php esc_html_e( 'Sort results', 'eco-fashion' ); ?></label>
				<select id="eco-search-sort" name="orderby" data-eco-sort>
					<option value="" <?php selected( $eco_orderby, '' ); ?>><?php esc_html_e( 'Recommended', 'eco-fashion' ); ?></option>
					<option value="date" <?php selected( $eco_orderby, 'date' ); ?>><?php esc_html_e( 'Latest', 'eco-fashion' ); ?></option>
					<option value="title" <?php selected( $eco_orderby, 'title' ); ?>><?php esc_html_e( 'Name A–Z', 'eco-fashion' ); ?></option>
				</select>
				<noscript><button type="submit" class="eco-shop__sort-btn"><?php esc_html_e( 'Sort', 'eco-fashion' ); ?></button></noscript>
			</form>
		</div>

		<div class="eco-shop-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				if ( 'product' === get_post_type() && function_exists( 'wc_get_product' ) ) {
					$GLOBALS['product'] = wc_get_product( get_the_ID() );
					get_template_part( 'template-parts/product-card' );
				} else {
					?>
					<article class="eco-post-card" data-reveal>
						<?php if ( has_post_thumbnail() ) : ?><a class="eco-post-card__media" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></a><?php endif; ?>
						<div class="eco-post-card__body">
							<p class="eco-post-card__meta"><?php echo esc_html( get_the_date() ); ?></p>
							<h2 class="eco-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<div class="eco-post-card__excerpt"><?php the_excerpt(); ?></div>
						</div>
					</article>
					<?php
				}
			endwhile;
			?>
		</div>
		<nav class="eco-pagination" aria-label="<?php esc_attr_e( 'Search results', 'eco-fashion' ); ?>">
			<?php echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP pagination + static SVG icons.
				 array( 'mid_size' => 1, 'prev_text' => eco_fashion_icon( 'chev-left', 16 ), 'next_text' => eco_fashion_icon( 'chev', 16 ) ) ); ?>
		</nav>

	<?php elseif ( $eco_q ) : ?>
		<div class="eco-empty">
			<p class="eco-empty__icon" aria-hidden="true"><?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?></p>
			<h2><?php echo esc_html( sprintf( __( 'Nothing found for “%s”', 'eco-fashion' ), $eco_q ) ); ?></h2>
			<p><?php esc_html_e( 'Check the spelling, or try a shorter, more general word.', 'eco-fashion' ); ?></p>
			<div class="eco-empty__actions">
				<a class="eco-btn" href="<?php echo esc_url( $eco_shop ); ?>"><?php esc_html_e( 'Shop all products', 'eco-fashion' ); ?></a>
				<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( add_query_arg( array( 's' => '', 'post_type' => 'product' ), home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Clear search', 'eco-fashion' ); ?></a>
			</div>
		</div>
		<?php eco_arc_cat_chips( $eco_cats, __( 'Try instead', 'eco-fashion' ) ); ?>
		<?php eco_arc_trending( __( 'Trending now', 'eco-fashion' ) ); ?>

	<?php else : ?>
		<?php eco_arc_cat_chips( $eco_cats, __( 'Popular searches', 'eco-fashion' ) ); ?>
		<?php eco_arc_trending( __( 'Trending now', 'eco-fashion' ) ); ?>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
