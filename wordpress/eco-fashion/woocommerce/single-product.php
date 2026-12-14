<?php
/**
 * Single product (PDP) matching Next ProductPurchase: breadcrumb,
 * 3:4 gallery with thumbs, summary via Woo hooks (eyebrow/stars from
 * inc/woocommerce.php, variation pills + qty stepper enhanced by
 * main.js/parity-home.js), outline Add to bag + black Order now,
 * trust row, accordions, upsell + related rails, reviews, sticky CTA.
 * Section order: description (summary accordions) → upsell
 * ("Complete your look", curated) → related (broader browsing) →
 * reviews. Upsell/related swap via Customizer → Upsell & cross-sell.
 * The Woo add-to-cart form itself is untouched — only hooks around it.
 *
 * NOTE: while the theme root woocommerce.php wrapper exists,
 * WooCommerce routes product pages through it (woocommerce_content)
 * instead of this template; remove/adjust that wrapper to use this PDP.
 *
 * @package Eco_Fashion
 */
defined( 'ABSPATH' ) || exit;

/* Parity assets (before get_header so CSS lands in <head>). */
$eco_parity_css = get_template_directory() . '/assets/css/parity-home.css';
wp_enqueue_style( 'eco-fashion-parity-home', get_template_directory_uri() . '/assets/css/parity-home.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_parity_css ) );
$eco_parity_js = get_template_directory() . '/assets/js/parity-home.js';
wp_enqueue_script( 'eco-fashion-parity-home', get_template_directory_uri() . '/assets/js/parity-home.js', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_parity_js ), true );

/* Summary cleanup: inc/woocommerce.php already prints eyebrow + stars
   (priority 4), so drop Woo's duplicate rating row; SKU/category/tags
   move into the Details accordion below instead of the meta block. */
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

/* Stock line with low-stock state (replaces the inc version at 15). */
remove_action( 'woocommerce_single_product_summary', 'eco_fashion_pdp_stock', 15 );
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product ) {
		return;
	}
	if ( ! $product->is_in_stock() ) {
		echo '<p class="eco-stock eco-stock--out">' . esc_html__( 'Out of stock', 'eco-fashion' ) . '</p>';
		return;
	}
	$qty = $product->get_stock_quantity();
	if ( $product->managing_stock() && null !== $qty && $qty > 0 && $qty <= 5 ) {
		echo '<p class="eco-stock eco-stock--low"><span class="eco-stock__dot"></span>'
			. esc_html( sprintf( _n( 'Only %s left — cash on delivery available', 'Only %s left — cash on delivery available', $qty, 'eco-fashion' ), number_format_i18n( $qty ) ) )
			. '</p>';
		return;
	}
	echo '<p class="eco-stock"><span class="eco-stock__dot"></span>' . esc_html__( 'In stock — cash on delivery available', 'eco-fashion' ) . '</p>';
}, 15 );

/* Black Order now + wishlist heart inside the Woo form, right after
   the outline Add to bag button. eco_order_now is handled by the
   redirect filter in inc/woocommerce.php (add, then checkout).
   parity-home.js removes the duplicate button main.js injects. */
add_action( 'woocommerce_after_add_to_cart_button', function () {
	global $product;
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	echo '<button type="submit" name="eco_order_now" value="1" class="eco-order-now" data-eco-order-now>' . eco_fashion_icon( 'zap', 16 )
		. esc_html__( 'Order now', 'eco-fashion' ) . '</button>'; // phpcs:ignore
	echo '<button type="button" class="eco-pdp-wish" data-eco-wishlist="' . esc_attr( $product->get_id() ) . '" aria-pressed="false"'
		. ' data-label-add="' . esc_attr( sprintf( __( 'Save %s to wishlist', 'eco-fashion' ), $product->get_name() ) ) . '"'
		. ' data-label-remove="' . esc_attr( sprintf( __( 'Remove %s from wishlist', 'eco-fashion' ), $product->get_name() ) ) . '"'
		. ' aria-label="' . esc_attr( sprintf( __( 'Save %s to wishlist', 'eco-fashion' ), $product->get_name() ) ) . '">'
		. eco_fashion_icon( 'heart' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
} );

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
<div class="eco-container eco-section eco-woo eco-pdp">
	<?php
	while ( have_posts() ) :
		the_post();
		global $product;
		if ( ! $product ) {
			continue;
		}
		$eco_id        = $product->get_id();
		$eco_in_stock  = $product->is_in_stock();
		$eco_buyable   = $product->is_purchasable() && $eco_in_stock;
		$eco_sale_pct  = 0;
		if ( $product->is_on_sale() && (float) $product->get_regular_price() > 0 ) {
			$eco_sale_pct = (int) round( ( 1 - (float) $product->get_price() / (float) $product->get_regular_price() ) * 100 );
		}
		$eco_image_ids = array_values( array_unique( array_filter( array_merge(
			array( (int) $product->get_image_id() ),
			array_map( 'intval', $product->get_gallery_image_ids() )
		) ) ) );
		?>
		<?php if ( function_exists( 'woocommerce_breadcrumb' ) ) : ?>
			<?php woocommerce_breadcrumb( array( 'delimiter' => ' <span aria-hidden="true">/</span> ', 'wrap_before' => '<nav class="woocommerce-breadcrumb"><span class="eco-crumb-inner">', 'wrap_after' => '</span></nav>' ) ); ?>
		<?php endif; ?>
		<?php do_action( 'woocommerce_before_single_product' ); // Notices. ?>

		<?php if ( post_password_required() ) : ?>
			<?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core form. ?>
		<?php else : ?>
		<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'eco-pdp__grid', $product ); ?>>
			<div class="eco-pdp-gallery-wrap">
				<div class="eco-pdp-gallery" data-eco-gallery>
					<?php if ( $eco_image_ids ) : ?>
						<?php
						$eco_main_id  = $eco_image_ids[0];
						$eco_main_alt = get_post_meta( $eco_main_id, '_wp_attachment_image_alt', true );
						?>
						<img class="eco-pdp-gallery__img" data-eco-gallery-img
							src="<?php echo esc_url( wp_get_attachment_image_url( $eco_main_id, 'eco-fashion-pdp' ) ); ?>"
							data-zoom="<?php echo esc_url( wp_get_attachment_image_url( $eco_main_id, 'full' ) ? wp_get_attachment_image_url( $eco_main_id, 'full' ) : wp_get_attachment_image_url( $eco_main_id, 'large' ) ); ?>"
							<?php $eco_srcset = wp_get_attachment_image_srcset( $eco_main_id, 'eco-fashion-pdp' ); ?>
							<?php if ( $eco_srcset ) : ?>srcset="<?php echo esc_attr( $eco_srcset ); ?>" sizes="(max-width: 1023px) 100vw, 42rem"<?php endif; ?>
							alt="<?php echo esc_attr( $eco_main_alt ? $eco_main_alt : $product->get_name() ); ?>"
							fetchpriority="high" decoding="async">
					<?php else : ?>
						<div class="eco-pdp-gallery__placeholder"><?php echo eco_fashion_placeholder_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static leaf SVG. ?></div>
					<?php endif; ?>
					<?php if ( $eco_sale_pct > 0 || ! $eco_in_stock ) : ?>
						<span class="eco-card__badges">
							<?php if ( ! $eco_in_stock ) : ?>
								<span class="eco-badge eco-badge--out"><?php esc_html_e( 'Out of stock', 'eco-fashion' ); ?></span>
							<?php else : ?>
								<span class="eco-badge">-<?php echo esc_html( $eco_sale_pct ); ?>%</span>
							<?php endif; ?>
						</span>
					<?php endif; ?>
					<?php if ( count( $eco_image_ids ) > 1 ) : ?>
						<span class="eco-pdp-gallery__count" data-eco-gallery-count>1/<?php echo esc_html( count( $eco_image_ids ) ); ?></span>
						<button type="button" class="eco-pdp-gallery__nav eco-pdp-gallery__nav--prev" data-eco-gallery-prev aria-label="<?php esc_attr_e( 'Previous image', 'eco-fashion' ); ?>" disabled><?php echo eco_fashion_icon( 'chev-left', 20 ); // phpcs:ignore ?></button>
						<button type="button" class="eco-pdp-gallery__nav eco-pdp-gallery__nav--next" data-eco-gallery-next aria-label="<?php esc_attr_e( 'Next image', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'chev', 20 ); // phpcs:ignore ?></button>
					<?php endif; ?>
				</div>
				<?php if ( count( $eco_image_ids ) > 1 ) : ?>
					<div class="eco-pdp-thumbs" role="group" aria-label="<?php esc_attr_e( 'Choose image', 'eco-fashion' ); ?>">
						<?php foreach ( $eco_image_ids as $eco_i => $eco_img_id ) : ?>
							<?php $eco_alt = get_post_meta( $eco_img_id, '_wp_attachment_image_alt', true ); ?>
							<a class="eco-pdp-thumb<?php echo 0 === $eco_i ? ' is-on' : ''; ?>"
								href="<?php echo esc_url( wp_get_attachment_image_url( $eco_img_id, 'eco-fashion-pdp' ) ); ?>"
								data-eco-thumb
								data-full="<?php echo esc_url( wp_get_attachment_image_url( $eco_img_id, 'eco-fashion-pdp' ) ); ?>"
								data-zoom="<?php echo esc_url( wp_get_attachment_image_url( $eco_img_id, 'full' ) ? wp_get_attachment_image_url( $eco_img_id, 'full' ) : wp_get_attachment_image_url( $eco_img_id, 'large' ) ); ?>"
								data-srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $eco_img_id, 'eco-fashion-pdp' ) ); ?>"
								data-alt="<?php echo esc_attr( $eco_alt ? $eco_alt : $product->get_name() ); ?>"
								aria-pressed="<?php echo 0 === $eco_i ? 'true' : 'false'; ?>"
								aria-label="<?php echo esc_attr( sprintf( __( 'Image %s', 'eco-fashion' ), $eco_i + 1 ) ); ?>">
								<?php echo wp_get_attachment_image( $eco_img_id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core-escaped image tag. ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="summary entry-summary">
				<?php
				/* Sale % chip appended to the price row only (Next parity). */
				$eco_price_chip = function ( $html, $prod ) {
					if ( $prod && $prod->is_on_sale() && (float) $prod->get_regular_price() > 0 ) {
						$pct = (int) round( ( 1 - (float) $prod->get_price() / (float) $prod->get_regular_price() ) * 100 );
						if ( $pct > 0 && $pct < 100 ) {
							$html .= ' <span class="eco-price-off">-' . esc_html( $pct ) . '%</span>';
						}
					}
					return $html;
				};
				add_filter( 'woocommerce_get_price_html', $eco_price_chip, 10, 2 );
				do_action( 'woocommerce_single_product_summary' );
				remove_filter( 'woocommerce_get_price_html', $eco_price_chip, 10 );
				?>
				<div class="eco-accordions eco-accordions--details">
					<?php if ( $product->get_description() ) : ?>
						<details open>
							<summary><?php esc_html_e( 'Description', 'eco-fashion' ); ?></summary>
							<div><?php echo wp_kses_post( wpautop( $product->get_description() ) ); ?></div>
						</details>
					<?php endif; ?>
					<details>
						<summary><?php esc_html_e( 'Details', 'eco-fashion' ); ?></summary>
						<div>
							<dl class="eco-pdp-details">
								<?php if ( $product->get_sku() ) : ?>
									<div><dt><?php esc_html_e( 'SKU', 'eco-fashion' ); ?></dt><dd><?php echo esc_html( $product->get_sku() ); ?></dd></div>
								<?php endif; ?>
								<?php $eco_cat_list = wc_get_product_category_list( $eco_id, ', ' ); ?>
								<?php if ( $eco_cat_list ) : ?>
									<div><dt><?php esc_html_e( 'Category', 'eco-fashion' ); ?></dt><dd><?php echo wp_kses_post( $eco_cat_list ); ?></dd></div>
								<?php endif; ?>
								<?php $eco_tag_list = wc_get_product_tag_list( $eco_id, ', ' ); ?>
								<?php if ( $eco_tag_list ) : ?>
									<div><dt><?php esc_html_e( 'Tags', 'eco-fashion' ); ?></dt><dd><?php echo wp_kses_post( $eco_tag_list ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $product->has_weight() ) : ?>
									<div><dt><?php esc_html_e( 'Weight', 'eco-fashion' ); ?></dt><dd><?php echo esc_html( wc_format_weight( $product->get_weight() ) ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $product->has_dimensions() ) : ?>
									<div><dt><?php esc_html_e( 'Dimensions', 'eco-fashion' ); ?></dt><dd><?php echo esc_html( wc_format_dimensions( $product->get_dimensions( false ) ) ); ?></dd></div>
								<?php endif; ?>
							</dl>
						</div>
					</details>
					<?php
					$eco_size_chart = get_post_meta( $eco_id, '_eco_size_chart', true );
					if ( ! $eco_size_chart ) {
						$eco_sc_page = get_page_by_path( 'size-chart' );
						if ( $eco_sc_page && 'publish' === $eco_sc_page->post_status ) {
							$eco_size_chart = $eco_sc_page->post_content;
						}
					}
					if ( $eco_size_chart ) :
						?>
						<details>
							<summary><?php esc_html_e( 'Size chart', 'eco-fashion' ); ?></summary>
							<div><?php echo wp_kses_post( wpautop( $eco_size_chart ) ); ?></div>
						</details>
					<?php endif; ?>
					<details>
						<summary><?php esc_html_e( 'Delivery & returns', 'eco-fashion' ); ?></summary>
						<div>
							<?php if ( eco_fashion_mod( 'eco_trust_delivery' ) ) : ?><p><?php echo esc_html( eco_fashion_mod( 'eco_trust_delivery' ) ); ?></p><?php endif; ?>
							<?php if ( eco_fashion_mod( 'eco_trust_exchange' ) ) : ?><p><?php echo esc_html( eco_fashion_mod( 'eco_trust_exchange' ) ); ?></p><?php endif; ?>
							<?php $eco_ship_page = get_page_by_path( 'shipping-and-delivery' ); ?>
							<?php if ( $eco_ship_page ) : ?><p><a href="<?php echo esc_url( get_permalink( $eco_ship_page ) ); ?>"><?php esc_html_e( 'Shipping policy', 'eco-fashion' ); ?></a></p><?php endif; ?>
							<?php $eco_ret_page = get_page_by_path( 'returns-and-refunds' ); ?>
							<?php if ( $eco_ret_page ) : ?><p><a href="<?php echo esc_url( get_permalink( $eco_ret_page ) ); ?>"><?php esc_html_e( 'Returns & refunds', 'eco-fashion' ); ?></a></p><?php endif; ?>
						</div>
					</details>
			</div>
		</div>
		</div><!-- .eco-pdp__grid: upsell/related/reviews are full-width below it -->

		<?php echo eco_rec_pdp_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in inc/upsell.php. ?>

		<?php
		$eco_review_count = $product->get_review_count();
		if ( $eco_review_count > 0 || comments_open( $eco_id ) ) :
			$eco_reviews = get_comments( array(
				'post_id' => $eco_id,
				'status'  => 'approve',
				'type'    => 'review',
				'number'  => 6,
			) );
			?>
			<section class="eco-pdp-reviews eco-reveal" id="reviews">
				<h2>
					<?php esc_html_e( 'Reviews', 'eco-fashion' ); ?>
					<?php if ( $eco_review_count > 0 ) : ?>
					· <span aria-hidden="true"><?php echo esc_html( number_format_i18n( $product->get_average_rating(), 1 ) ); ?> <?php echo eco_fashion_icon( 'star', 11, 2, 'eco-ic--fill' ); // phpcs:ignore ?></span>
					<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'rated %s out of 5', 'eco-fashion' ), number_format_i18n( $product->get_average_rating(), 1 ) ) ); ?></span>
					(<?php echo esc_html( $eco_review_count ); ?>)
					<?php endif; ?>
				</h2>
				<?php if ( 0 === $eco_review_count ) : ?>
					<div class="eco-pdp-reviews__empty">
						<div class="eco-stars eco-pdp-reviews__empty-stars" aria-hidden="true"><?php echo eco_fashion_stars( 0, 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></div>
						<p><?php esc_html_e( 'No reviews yet. Be the first to share how it fits and feels.', 'eco-fashion' ); ?></p>
					</div>
				<?php endif; ?>
				<?php if ( $eco_reviews ) : ?>
				<div class="eco-pdp-reviews__grid">
					<?php foreach ( $eco_reviews as $eco_review ) : ?>
						<?php
						$eco_rating = (int) get_comment_meta( $eco_review->comment_ID, 'rating', true );
						$eco_rating = $eco_rating > 0 ? min( 5, $eco_rating ) : 5;
						?>
						<article class="eco-pdp-review">
							<div class="eco-stars" aria-hidden="true"><?php echo eco_fashion_stars( $eco_rating, 13 ); // phpcs:ignore ?></div>
							<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Rated %s out of 5 stars', 'eco-fashion' ), $eco_rating ) ); ?></span>
							<p><?php echo esc_html( wp_trim_words( $eco_review->comment_content, 60 ) ); ?></p>
							<footer><?php echo esc_html( $eco_review->comment_author ); ?></footer>
						</article>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
				<?php if ( comments_open( $eco_id ) ) : ?>
					<div class="eco-pdp-review-form">
						<?php
						comment_form(
							array(
								'title_reply'          => __( 'Write a review', 'eco-fashion' ),
								'label_submit'         => __( 'Submit review', 'eco-fashion' ),
								'comment_notes_before' => '<p>' . esc_html__( 'Reviews appear after moderation.', 'eco-fashion' ) . '</p>',
								'comment_field'        => '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Review', 'eco-fashion' ) . '</label><textarea id="comment" name="comment" rows="4" placeholder="' . esc_attr__( 'How was the fit and quality?', 'eco-fashion' ) . '" required></textarea></p>',
							),
							$eco_id
						);
						?>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>


		<div class="eco-pdp-sticky" data-eco-pdp-sticky aria-hidden="true"
			data-currency-symbol="<?php echo esc_attr( get_woocommerce_currency_symbol() ); ?>"
			data-decimals="<?php echo esc_attr( wc_get_price_decimals() ); ?>"
			data-decimal-sep="<?php echo esc_attr( wc_get_price_decimal_separator() ); ?>"
			data-thousand-sep="<?php echo esc_attr( wc_get_price_thousand_separator() ); ?>"
			data-currency-pos="<?php echo esc_attr( get_option( 'woocommerce_currency_pos', 'left' ) ); ?>">
			<div class="eco-pdp-sticky__row">
				<p class="eco-pdp-sticky__meta">
					<span class="eco-pdp-sticky__name" data-eco-sticky-name><?php echo esc_html( $product->get_name() ); ?></span>
					<span class="eco-pdp-sticky__price" data-eco-sticky-price><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				</p>
				<button type="button" class="eco-btn eco-btn--outline" data-eco-sticky-add <?php disabled( ! $eco_buyable ); ?>>
					<?php if ( $eco_buyable ) { echo eco_fashion_icon( 'bag', 15 ); } // phpcs:ignore ?><?php echo esc_html( $eco_buyable ? __( 'Add to bag', 'eco-fashion' ) : __( 'Out of stock', 'eco-fashion' ) ); ?>
				</button>
				<button type="button" class="eco-btn eco-btn--black" data-eco-sticky-order <?php disabled( ! $eco_buyable ); ?>>
					<?php if ( $eco_buyable ) { echo eco_fashion_icon( 'zap', 15 ); } // phpcs:ignore ?><?php echo esc_html( $eco_buyable ? __( 'Order now', 'eco-fashion' ) : __( 'Out of stock', 'eco-fashion' ) ); ?>
				</button>
			</div>
		</div>
		<?php endif; // Password protected. ?>
		<?php
	endwhile;
	?>
</div>
<?php get_footer(); ?>
