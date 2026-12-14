<?php
/**
 * Blog index / fallback listing — card grid.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_arc_css = get_template_directory() . '/assets/css/parity-archive.css';
$eco_arc_js  = get_template_directory() . '/assets/js/parity-archive.js';
wp_enqueue_style( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/css/parity-archive.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_arc_css ) );
wp_enqueue_script( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/js/parity-archive.js', array(), eco_fashion_asset_ver( $eco_arc_js ), true );

/** Blog card (shared shape across archive / index / single related). */
if ( ! function_exists( 'eco_arc_post_card' ) ) {
	function eco_arc_post_card() {
		$eco_cats = get_the_category();
		?>
		<article <?php post_class( 'eco-post-card' ); ?> data-reveal>
			<a class="eco-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
				<?php else : ?>
					<span class="eco-post-card__placeholder"><?php echo eco_fashion_leaf(); // phpcs:ignore ?></span>
				<?php endif; ?>
			</a>
			<div class="eco-post-card__body">
				<p class="eco-post-card__meta">
					<?php if ( $eco_cats ) : ?><a class="eco-post-card__cat" href="<?php echo esc_url( get_category_link( $eco_cats[0] ) ); ?>"><?php echo esc_html( $eco_cats[0]->name ); ?></a><span aria-hidden="true">·</span><?php endif; ?>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				</p>
				<h2 class="eco-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<div class="eco-post-card__excerpt"><?php the_excerpt(); ?></div>
				<a class="eco-post-card__more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'eco-fashion' ); ?> <?php echo eco_fashion_icon( 'arrow-right', 16 ); // phpcs:ignore ?></a>
			</div>
		</article>
		<?php
	}
}

get_header();
global $wp_query;
$eco_posts_page = (int) get_option( 'page_for_posts' );
$eco_blog_title = $eco_posts_page ? get_the_title( $eco_posts_page ) : __( 'Latest stories', 'eco-fashion' );
?>
<div class="eco-container eco-section eco-blog">
	<nav class="eco-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eco-fashion' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eco-fashion' ); ?></a>
		<span aria-hidden="true">/</span><span aria-current="page"><?php echo esc_html( $eco_blog_title ); ?></span>
	</nav>
	<div class="eco-shop__head eco-shop__head--search">
		<h1><?php echo esc_html( $eco_blog_title ); ?></h1>
		<p role="status"><?php echo esc_html( sprintf( _n( '%s article', '%s articles', (int) $wp_query->found_posts, 'eco-fashion' ), number_format_i18n( (int) $wp_query->found_posts ) ) ); ?></p>
	</div>

	<?php if ( have_posts() ) : ?>
		<div class="eco-post-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				eco_arc_post_card();
			endwhile;
			?>
		</div>
		<nav class="eco-pagination" aria-label="<?php esc_attr_e( 'Articles', 'eco-fashion' ); ?>">
			<?php echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP pagination + static SVG icons.
				 array( 'mid_size' => 1, 'prev_text' => eco_fashion_icon( 'chev-left', 16 ), 'next_text' => eco_fashion_icon( 'chev', 16 ) ) ); ?>
		</nav>
	<?php else : ?>
		<div class="eco-empty">
			<h2><?php esc_html_e( 'Nothing here yet', 'eco-fashion' ); ?></h2>
			<p><?php esc_html_e( 'No articles yet — browse the shop instead.', 'eco-fashion' ); ?></p>
			<div class="eco-empty__actions">
				<a class="eco-btn" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Shop all products', 'eco-fashion' ); ?></a>
				<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go home', 'eco-fashion' ); ?></a>
			</div>
		</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
