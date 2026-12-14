<?php
/**
 * Single article — typography, share, author, prev/next, related.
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
?>
<div class="eco-container eco-section">
	<?php
	while ( have_posts() ) :
		the_post();
		$eco_cats    = get_the_category();
		$eco_words   = str_word_count( wp_strip_all_tags( get_the_content() ) );
		$eco_minutes = max( 1, (int) ceil( $eco_words / 200 ) );
		$eco_url     = get_permalink();
		$eco_share   = array(
			'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $eco_url ),
			'X'        => 'https://twitter.com/intent/tweet?url=' . rawurlencode( $eco_url ) . '&text=' . rawurlencode( get_the_title() ),
			'WhatsApp' => 'https://wa.me/?text=' . rawurlencode( get_the_title() . ' ' . $eco_url ),
		);
		?>
		<article <?php post_class( 'eco-article' ); ?>>
			<nav class="eco-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eco-fashion' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eco-fashion' ); ?></a>
				<?php if ( $eco_cats ) : ?>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( get_category_link( $eco_cats[0] ) ); ?>"><?php echo esc_html( $eco_cats[0]->name ); ?></a>
				<?php endif; ?>
			</nav>

			<header class="eco-article__head">
				<?php if ( $eco_cats ) : ?>
					<p class="eco-article__cats">
						<?php foreach ( $eco_cats as $eco_cat ) : ?>
							<a class="eco-filter-chip" href="<?php echo esc_url( get_category_link( $eco_cat ) ); ?>"><?php echo esc_html( $eco_cat->name ); ?></a>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="eco-article__standfirst"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<div class="eco-article__meta">
					<?php echo get_avatar( get_the_author_meta( 'ID' ), 36, '', '', array( 'class' => 'eco-article__avatar' ) ); ?>
					<span class="eco-article__byline">
						<strong><?php the_author(); ?></strong>
						<small>
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							<span aria-hidden="true">·</span>
							<?php echo esc_html( sprintf( _n( '%s min read', '%s min read', $eco_minutes, 'eco-fashion' ), number_format_i18n( $eco_minutes ) ) ); ?>
						</small>
					</span>
					<span class="eco-article__share">
						<?php foreach ( $eco_share as $eco_label => $eco_href ) : ?>
							<a href="<?php echo esc_url( $eco_href ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( __( 'Share on %s', 'eco-fashion' ), $eco_label ) ); ?>"><?php echo esc_html( mb_substr( $eco_label, 0, 1 ) ); ?></a>
						<?php endforeach; ?>
						<button type="button" data-eco-copy="<?php echo esc_url( $eco_url ); ?>" aria-label="<?php esc_attr_e( 'Copy link', 'eco-fashion' ); ?>">⧉</button>
					</span>
				</div>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="eco-article__hero">
					<?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?>
					<?php if ( get_the_post_thumbnail_caption() ) : ?><figcaption><?php echo esc_html( get_the_post_thumbnail_caption() ); ?></figcaption><?php endif; ?>
				</figure>
			<?php endif; ?>

			<div class="eco-prose eco-article__body">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="eco-pagination" aria-label="' . esc_attr__( 'Article pages', 'eco-fashion' ) . '">', 'after' => '</nav>' ) );
				?>
			</div>

			<?php if ( get_the_tags() ) : ?>
				<p class="eco-article__tags">
					<?php foreach ( get_the_tags() as $eco_tag ) : ?>
						<a class="eco-filter-chip" href="<?php echo esc_url( get_tag_link( $eco_tag ) ); ?>">#<?php echo esc_html( $eco_tag->name ); ?></a>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>

			<?php if ( get_the_author_meta( 'description' ) ) : ?>
				<aside class="eco-author">
					<?php echo get_avatar( get_the_author_meta( 'ID' ), 56, '', '', array( 'class' => 'eco-author__avatar' ) ); ?>
					<div>
						<p class="eco-author__label"><?php esc_html_e( 'Written by', 'eco-fashion' ); ?></p>
						<strong><?php the_author(); ?></strong>
						<p><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
					</div>
				</aside>
			<?php endif; ?>

			<nav class="eco-article__nav" aria-label="<?php esc_attr_e( 'More articles', 'eco-fashion' ); ?>">
				<?php $eco_prev = get_previous_post(); $eco_next = get_next_post(); ?>
				<?php if ( $eco_prev ) : ?>
					<a class="eco-article__nav-link" href="<?php echo esc_url( get_permalink( $eco_prev ) ); ?>"><small><?php echo eco_fashion_icon( 'arrow-left', 16 ); // phpcs:ignore ?> <?php esc_html_e( 'Previous', 'eco-fashion' ); ?></small><strong><?php echo esc_html( get_the_title( $eco_prev ) ); ?></strong></a>
				<?php else : ?><span></span><?php endif; ?>
				<?php if ( $eco_next ) : ?>
					<a class="eco-article__nav-link eco-article__nav-link--next" href="<?php echo esc_url( get_permalink( $eco_next ) ); ?>"><small><?php esc_html_e( 'Next', 'eco-fashion' ); ?> <?php echo eco_fashion_icon( 'arrow-right', 16 ); // phpcs:ignore ?></small><strong><?php echo esc_html( get_the_title( $eco_next ) ); ?></strong></a>
				<?php endif; ?>
			</nav>

			<?php
			$eco_related = new WP_Query( array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 3,
				'post__not_in'        => array( get_the_ID() ),
				'category__in'        => $eco_cats ? wp_list_pluck( $eco_cats, 'term_id' ) : array(),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			) );
			if ( $eco_related->have_posts() ) :
				?>
				<section class="eco-related">
					<h2><?php esc_html_e( 'Related articles', 'eco-fashion' ); ?></h2>
					<div class="eco-post-grid">
						<?php
						while ( $eco_related->have_posts() ) :
							$eco_related->the_post();
							eco_arc_post_card();
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( comments_open() || get_comments_number() ) : ?>
				<section class="eco-article__comments"><?php comments_template(); ?></section>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</div>
<?php get_footer(); ?>
