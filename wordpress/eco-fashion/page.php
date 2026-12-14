<?php
/**
 * Page — WooCommerce pages (cart/checkout/account shortcodes) keep the
 * eco-woo shell; policy/info pages get article typography; a contact
 * page additionally gets config-sourced contact cards (absent = hidden).
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_arc_css = get_template_directory() . '/assets/css/parity-archive.css';
$eco_arc_js  = get_template_directory() . '/assets/js/parity-archive.js';
wp_enqueue_style( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/css/parity-archive.css', array( 'eco-fashion' ), eco_fashion_asset_ver( $eco_arc_css ) );
wp_enqueue_script( 'eco-fashion-parity-archive', get_template_directory_uri() . '/assets/js/parity-archive.js', array(), eco_fashion_asset_ver( $eco_arc_js ), true );

get_header();
?>
<?php
while ( have_posts() ) :
	the_post();
	$eco_content = get_the_content();
	$eco_is_woo  = ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() )
		|| has_shortcode( $eco_content, 'woocommerce_cart' )
		|| has_shortcode( $eco_content, 'woocommerce_checkout' )
		|| has_shortcode( $eco_content, 'woocommerce_my_account' )
		|| has_shortcode( $eco_content, 'woocommerce_order_tracking' );
	$eco_slug      = get_post_field( 'post_name', get_the_ID() );
	$eco_is_contact = in_array( $eco_slug, array( 'contact', 'contact-us' ), true );
	$eco_is_legal   = in_array( $eco_slug, array( 'terms-and-conditions', 'privacy-policy', 'terms', 'terms-conditions' ), true );
	?>
	<?php if ( $eco_is_woo ) : ?>
		<div class="eco-container eco-section eco-woo">
			<?php
			// Cart / checkout / order-received: compact 3-step indicator
			// in the title's place (thank-you hero keeps its own h1).
			$eco_step = 0;
			if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
				$eco_step = 3;
			} elseif ( function_exists( 'is_checkout' ) && is_checkout() ) {
				$eco_step = 2;
			} elseif ( function_exists( 'is_cart' ) && is_cart() ) {
				$eco_step = 1;
			}
			?>
			<?php if ( $eco_step ) : ?>
				<?php if ( 3 !== $eco_step ) : ?><h1 class="screen-reader-text"><?php the_title(); ?></h1><?php endif; ?>
				<?php eco_fashion_checkout_steps( $eco_step ); ?>
			<?php // Logged-out account: auth card has its own title; page h1 would duplicate it. ?>
			<?php elseif ( ! ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) ) : ?>
				<h1><?php the_title(); ?></h1>
			<?php endif; ?>
			<?php the_content(); ?>
		</div>
	<?php else : ?>
		<div class="eco-container eco-section eco-page-wrap<?php echo $eco_is_legal ? ' eco-legal' : ''; ?>">
			<nav class="eco-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'eco-fashion' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'eco-fashion' ); ?></a>
				<span aria-hidden="true">/</span><span aria-current="page"><?php the_title(); ?></span>
			</nav>
			<h1 class="eco-page-wrap__title"><?php the_title(); ?></h1>
			<p class="eco-page-wrap__updated">
				<?php echo esc_html( sprintf( __( 'Last updated %s', 'eco-fashion' ), get_the_modified_date() ) ); ?>
			</p>

			<?php if ( $eco_is_contact ) : ?>
				<?php
				$eco_phone   = eco_fashion_mod( 'eco_phone' );
				$eco_email   = eco_fashion_mod( 'eco_email' );
				$eco_address = eco_fashion_address();
				$eco_hours   = eco_fashion_mod( 'eco_hours' );
				if ( ! $eco_address ) {
					// Fall back to the WooCommerce store address (Settings > General); empty parts stay hidden.
					$eco_parts = array_filter( array(
						get_option( 'woocommerce_store_address' ),
						get_option( 'woocommerce_store_address_2' ),
						get_option( 'woocommerce_store_city' ),
						get_option( 'woocommerce_store_postcode' ),
					) );
					$eco_country = get_option( 'woocommerce_default_country' );
					if ( $eco_parts && $eco_country && function_exists( 'WC' ) && WC()->countries ) {
						$eco_cc = explode( ':', $eco_country )[0];
						if ( isset( WC()->countries->countries[ $eco_cc ] ) ) {
							$eco_parts[] = WC()->countries->countries[ $eco_cc ];
						}
					}
					$eco_address = $eco_parts ? implode( ",\n", $eco_parts ) : '';
				}
				$eco_digits  = $eco_phone ? preg_replace( '/\D+/', '', $eco_phone ) : '';
				$eco_cards   = array();
				if ( $eco_digits ) {
					$eco_cards[] = array( 'label' => __( 'WhatsApp', 'eco-fashion' ), 'body' => $eco_phone, 'href' => 'https://wa.me/' . $eco_digits, 'external' => true, 'icon' => 'phone' );
				}
				if ( $eco_phone ) {
					$eco_cards[] = array( 'label' => __( 'Call us', 'eco-fashion' ), 'body' => $eco_phone, 'href' => 'tel:' . preg_replace( '/[^+0-9]/', '', $eco_phone ), 'external' => false, 'icon' => 'phone' );
				}
				if ( $eco_email ) {
					$eco_cards[] = array( 'label' => __( 'Email us', 'eco-fashion' ), 'body' => $eco_email, 'href' => 'mailto:' . $eco_email, 'external' => false, 'icon' => 'mail' );
				}
				if ( $eco_address ) {
					$eco_cards[] = array( 'label' => __( 'Visit us', 'eco-fashion' ), 'body' => $eco_address, 'href' => '', 'external' => false, 'icon' => 'pin' );
				}
				if ( $eco_hours ) {
					$eco_cards[] = array( 'label' => __( 'Opening hours', 'eco-fashion' ), 'body' => $eco_hours, 'href' => '', 'external' => false, 'icon' => 'clock' );
				}
				?>
				<?php if ( $eco_cards ) : ?>
					<div class="eco-contact-cards">
						<?php foreach ( $eco_cards as $eco_card ) : ?>
							<?php if ( $eco_card['href'] ) : ?>
							<a class="eco-contact-card" href="<?php echo esc_url( $eco_card['href'] ); ?>"<?php echo $eco_card['external'] ? ' target="_blank" rel="noopener"' : ''; ?>>
							<?php else : ?>
							<div class="eco-contact-card">
							<?php endif; ?>
								<span class="eco-contact-card__icon"><?php echo eco_fashion_icon( $eco_card['icon'] ); // phpcs:ignore ?></span>
								<strong><?php echo esc_html( $eco_card['label'] ); ?></strong>
								<small><?php echo nl2br( esc_html( $eco_card['body'] ) ); ?></small>
							<?php echo $eco_card['href'] ? '</a>' : '</div>'; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="eco-contact-quick">
					<a href="<?php echo esc_url( eco_fashion_track_url() ); ?>"><?php esc_html_e( 'Looking for your parcel?', 'eco-fashion' ); ?> <?php esc_html_e( 'Track your order', 'eco-fashion' ); ?></a>
					<?php $eco_ret = eco_fashion_page_url( 'returns-and-refunds' ); if ( $eco_ret ) : ?>
						<a href="<?php echo esc_url( $eco_ret ); ?>"><?php esc_html_e( 'Exchange & returns', 'eco-fashion' ); ?></a>
					<?php endif; ?>
				</div>
				<?php
				// phpcs:disable WordPress.Security.NonceVerification.Recommended -- status flag only.
				$eco_contact_state = isset( $_GET['eco_contact'] ) ? sanitize_key( wp_unslash( $_GET['eco_contact'] ) ) : '';
				// phpcs:enable
				if ( 'sent' === $eco_contact_state ) {
					echo '<p class="eco-track__error" style="border-color:#16a34a" role="status">' . esc_html__( 'Message sent. We will reply soon.', 'eco-fashion' ) . '</p>';
				} elseif ( $eco_contact_state ) {
					echo '<p class="eco-track__error" role="alert">' . esc_html__( 'Please fill in every field, or reach us on WhatsApp.', 'eco-fashion' ) . '</p>';
				}
				?>
				<h2><?php esc_html_e( 'Send a message', 'eco-fashion' ); ?></h2>
				<form class="eco-contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="eco_fashion_contact">
					<?php wp_nonce_field( 'eco_contact', 'eco_contact_nonce' ); ?>
					<label><?php esc_html_e( 'Your name', 'eco-fashion' ); ?><input type="text" name="eco_contact_name" autocomplete="name" required></label>
					<label><?php esc_html_e( 'Mobile or email', 'eco-fashion' ); ?><input type="text" name="eco_contact_from" autocomplete="tel" required></label>
					<label><?php esc_html_e( 'Message', 'eco-fashion' ); ?><textarea name="eco_contact_message" rows="5" placeholder="<?php esc_attr_e( 'Include your order number if you have one.', 'eco-fashion' ); ?>" required></textarea></label>
					<button type="submit" class="eco-btn eco-btn--black"><?php esc_html_e( 'Send message', 'eco-fashion' ); ?></button>
				</form>
			<?php endif; ?>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="eco-article__hero"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?></figure>
			<?php endif; ?>

			<div class="eco-prose eco-page-wrap__body">
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="eco-pagination" aria-label="' . esc_attr__( 'Page sections', 'eco-fashion' ) . '">', 'after' => '</nav>' ) );
				?>
			</div>

			<?php
			/* More policies: only pages that actually exist, never this one. */
			$eco_policies = array(
				'privacy-policy'    => __( 'Privacy policy', 'eco-fashion' ),
				'terms-and-conditions' => __( 'Terms & conditions', 'eco-fashion' ),
				'terms'             => __( 'Terms & conditions', 'eco-fashion' ),
				'terms-conditions'  => __( 'Terms & conditions', 'eco-fashion' ),
				'shipping'          => __( 'Shipping & delivery', 'eco-fashion' ),
				'delivery'          => __( 'Shipping & delivery', 'eco-fashion' ),
				'returns'           => __( 'Exchange & returns', 'eco-fashion' ),
				'refund-policy'     => __( 'Exchange & returns', 'eco-fashion' ),
				'returns-and-refunds' => __( 'Exchange & returns', 'eco-fashion' ),
			);
			$eco_more = array();
			foreach ( $eco_policies as $eco_pslug => $eco_plabel ) {
				if ( $eco_pslug === $eco_slug || isset( $eco_more[ $eco_plabel ] ) ) {
					continue;
				}
				$eco_pg = get_page_by_path( $eco_pslug );
				if ( $eco_pg ) {
					$eco_more[ $eco_plabel ] = get_permalink( $eco_pg );
				}
			}
			$eco_contact_page = get_page_by_path( 'contact' );
			if ( ! $eco_contact_page ) {
				$eco_contact_page = get_page_by_path( 'contact-us' );
			}
			?>
			<?php if ( $eco_more || ( $eco_contact_page && ! $eco_is_contact ) ) : ?>
				<nav class="eco-more-policies" aria-label="<?php esc_attr_e( 'More policies', 'eco-fashion' ); ?>">
					<p><strong><?php esc_html_e( 'More policies', 'eco-fashion' ); ?></strong></p>
					<div class="eco-more-policies__links">
						<?php foreach ( $eco_more as $eco_plabel => $eco_phref ) : ?>
							<a href="<?php echo esc_url( $eco_phref ); ?>"><?php echo esc_html( $eco_plabel ); ?></a>
						<?php endforeach; ?>
					</div>
					<?php if ( $eco_contact_page && ! $eco_is_contact ) : ?>
						<p class="eco-more-policies__q">
							<?php esc_html_e( 'Questions?', 'eco-fashion' ); ?>
							<a href="<?php echo esc_url( get_permalink( $eco_contact_page ) ); ?>"><?php esc_html_e( 'Contact us', 'eco-fashion' ); ?></a>
						</p>
					<?php endif; ?>
				</nav>
			<?php endif; ?>

			<?php if ( comments_open() || get_comments_number() ) : ?>
				<section class="eco-article__comments"><?php comments_template(); ?></section>
			<?php endif; ?>
		</div>
	<?php endif; ?>
<?php endwhile; ?>
<?php get_footer(); ?>
