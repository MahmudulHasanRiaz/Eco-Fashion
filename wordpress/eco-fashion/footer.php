<?php
/** Footer: brand/contact/social + link columns + balanced 3-part bottom; mobile bottom nav 5 icon+label. @package Eco_Fashion */
defined( 'ABSPATH' ) || exit;
$eco_social = array( 'eco_facebook' => 'Facebook', 'eco_instagram' => 'Instagram', 'eco_tiktok' => 'TikTok', 'eco_youtube' => 'YouTube', 'eco_whatsapp' => 'WhatsApp' );
$eco_shop   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_acct   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$eco_cats   = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 6 ) ) : array();
?>
</main>
<footer class="eco-footer">
	<div class="eco-container eco-footer__grid">
		<div class="eco-footer__brand">
			<?php
			$eco_footer_desc = eco_fashion_mod( 'eco_footer_desc' );
			if ( ! $eco_footer_desc ) {
				$eco_footer_desc = get_bloginfo( 'description' );
			}
			$eco_address     = eco_fashion_address();
			$eco_social_on   = array_filter( array_keys( $eco_social ), function ( $eco_k ) { return (bool) eco_fashion_social_url( $eco_k ); } );
			$eco_has_contact = $eco_address || eco_fashion_mod( 'eco_phone' ) || eco_fashion_mod( 'eco_email' ) || eco_fashion_mod( 'eco_hours' );
			?>
			<a class="eco-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo eco_fashion_brand_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></a>
			<?php if ( $eco_footer_desc ) : ?><p class="eco-footer__desc"><?php echo esc_html( $eco_footer_desc ); ?></p><?php endif; ?>
			<?php if ( $eco_social_on ) : ?>
				<div class="eco-social">
					<?php foreach ( $eco_social as $eco_key => $eco_label ) : ?>
						<?php if ( eco_fashion_social_url( $eco_key ) ) : ?>
							<a href="<?php echo esc_url( eco_fashion_social_url( $eco_key ) ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $eco_label ); ?>"><?php echo eco_fashion_social_icon( strtolower( $eco_label ) ); // phpcs:ignore ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $eco_has_contact ) : ?>
				<address class="eco-footer__address-box">
					<ul class="eco-footer__contact">
						<?php if ( $eco_address ) : ?><li class="is-wide"><?php echo eco_fashion_icon( 'pin' ); // phpcs:ignore ?><span><?php echo nl2br( esc_html( $eco_address ) ); ?></span></li><?php endif; ?>
						<?php if ( eco_fashion_mod( 'eco_phone' ) ) : ?><li><a href="tel:<?php echo esc_attr( preg_replace( '/[^+0-9]/', '', eco_fashion_mod( 'eco_phone' ) ) ); ?>"><?php echo eco_fashion_icon( 'phone' ); // phpcs:ignore ?><span><?php echo esc_html( eco_fashion_mod( 'eco_phone' ) ); ?></span></a></li><?php endif; ?>
						<?php if ( eco_fashion_wa_digits() ) : ?><li><a href="<?php echo esc_url( 'https://wa.me/' . eco_fashion_wa_digits() ); ?>" target="_blank" rel="noopener"><?php echo eco_fashion_icon( 'message' ); // phpcs:ignore ?><span><?php esc_html_e( 'Chat on WhatsApp', 'eco-fashion' ); ?></span></a></li><?php endif; ?>
						<?php if ( eco_fashion_mod( 'eco_email' ) ) : ?><li><a href="mailto:<?php echo esc_attr( eco_fashion_mod( 'eco_email' ) ); ?>"><?php echo eco_fashion_icon( 'mail' ); // phpcs:ignore ?><span><?php echo esc_html( eco_fashion_mod( 'eco_email' ) ); ?></span></a></li><?php endif; ?>
						<?php if ( eco_fashion_mod( 'eco_hours' ) ) : ?><li><?php echo eco_fashion_icon( 'clock' ); // phpcs:ignore ?><span><?php echo esc_html( eco_fashion_mod( 'eco_hours' ) ); ?></span></li><?php endif; ?>
					</ul>
				</address>
			<?php endif; ?>
			<?php if ( eco_fashion_mod( 'eco_trust_delivery' ) || eco_fashion_mod( 'eco_trust_exchange' ) ) : ?>
				<ul class="eco-footer__trust">
					<?php if ( eco_fashion_free_threshold() > 0 ) : ?>
						<li><?php echo eco_fashion_icon( 'truck' ); // phpcs:ignore ?><?php echo esc_html( sprintf( __( 'Free delivery over %s', 'eco-fashion' ), eco_fashion_plain_price( wc_price( eco_fashion_free_threshold() ) ) ) ); ?></li>
					<?php elseif ( eco_fashion_mod( 'eco_trust_delivery' ) ) : ?>
						<li><?php echo eco_fashion_icon( 'truck' ); // phpcs:ignore ?><?php echo esc_html( eco_fashion_mod( 'eco_trust_delivery' ) ); ?></li>
					<?php endif; ?>
					<?php if ( eco_fashion_mod( 'eco_trust_exchange' ) ) : ?>
						<li><?php echo eco_fashion_icon( 'return' ); // phpcs:ignore ?><?php echo esc_html( eco_fashion_mod( 'eco_trust_exchange' ) ); ?></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
		</div>
		<nav class="eco-footer__col eco-footer__col--shop" aria-label="<?php esc_attr_e( 'Shop', 'eco-fashion' ); ?>">
			<h3><?php esc_html_e( 'Shop', 'eco-fashion' ); ?></h3>
			<ul>
				<?php if ( $eco_cats && ! is_wp_error( $eco_cats ) ) : foreach ( array_slice( $eco_cats, 0, 3 ) as $eco_cat ) : ?>
					<li><a href="<?php echo esc_url( get_term_link( $eco_cat ) ); ?>"><?php echo esc_html( $eco_cat->name ); ?></a></li>
				<?php endforeach; endif; ?>
				<li><a href="<?php echo esc_url( $eco_shop ); ?>"><?php esc_html_e( 'Shop all', 'eco-fashion' ); ?></a></li>
				<li><a href="<?php echo esc_url( eco_fashion_categories_url() ); ?>"><?php esc_html_e( 'Categories', 'eco-fashion' ); ?></a></li>
				<li><a class="eco-footer__sale" href="<?php echo esc_url( add_query_arg( 'on_sale', '1', $eco_shop ) ); ?>"><?php esc_html_e( 'Sale', 'eco-fashion' ); ?></a></li>
			</ul>
		</nav>
		<nav class="eco-footer__col eco-footer__col--help" aria-label="<?php esc_attr_e( 'Help', 'eco-fashion' ); ?>">
			<h3><?php esc_html_e( 'Help', 'eco-fashion' ); ?></h3>
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false ) ); ?>
			<?php else : ?>
				<ul>
					<li><a href="<?php echo esc_url( eco_fashion_track_url() ); ?>"><?php esc_html_e( 'Track order', 'eco-fashion' ); ?></a></li>
					<?php if ( eco_fashion_page_url( 'contact' ) ) : ?><li><a href="<?php echo esc_url( eco_fashion_page_url( 'contact' ) ); ?>"><?php esc_html_e( 'Contact us', 'eco-fashion' ); ?></a></li><?php endif; ?>
					<li><a href="<?php echo esc_url( $eco_acct ); ?>"><?php esc_html_e( 'My account', 'eco-fashion' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>"><?php esc_html_e( 'Wishlist', 'eco-fashion' ); ?></a></li>
					<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?><li><a href="<?php echo esc_url( wc_get_page_permalink( 'cart' ) ); ?>"><?php esc_html_e( 'My bag', 'eco-fashion' ); ?></a></li><?php endif; ?>
				</ul>
			<?php endif; ?>
		</nav>
		<nav class="eco-footer__col eco-footer__col--policies" aria-label="<?php esc_attr_e( 'Policies', 'eco-fashion' ); ?>">
			<h3><?php esc_html_e( 'Policies', 'eco-fashion' ); ?></h3>
			<ul>
				<?php
				$eco_pol = array(
					'privacy-policy'      => __( 'Privacy policy', 'eco-fashion' ),
					'terms'               => __( 'Terms and conditions', 'eco-fashion' ),
					'terms-conditions'    => __( 'Terms and conditions', 'eco-fashion' ),
					'shipping'            => __( 'Shipping and delivery', 'eco-fashion' ),
					'shipping-and-delivery' => __( 'Shipping and delivery', 'eco-fashion' ),
					'returns-and-refunds' => __( 'Returns, exchange and refunds', 'eco-fashion' ),
					'refund-policy'       => __( 'Returns, exchange and refunds', 'eco-fashion' ),
					'payment'             => __( 'Payment and cash on delivery', 'eco-fashion' ),
				);
				$eco_seen         = array();
				$eco_policy_items = array();
				foreach ( $eco_pol as $eco_slug => $eco_label ) {
					$eco_pg = get_page_by_path( $eco_slug );
					if ( $eco_pg && ! isset( $eco_seen[ $eco_label ] ) ) { $eco_seen[ $eco_label ] = 1; $eco_policy_items[] = '<li><a href="' . esc_url( get_permalink( $eco_pg ) ) . '">' . esc_html( $eco_label ) . '</a></li>'; }
				}
				if ( function_exists( 'wc_privacy_policy_page_id' ) && wc_privacy_policy_page_id() && ! isset( $eco_seen[ __( 'Privacy policy', 'eco-fashion' ) ] ) ) {
					$eco_policy_items[] = '<li><a href="' . esc_url( get_permalink( wc_privacy_policy_page_id() ) ) . '">' . esc_html__( 'Privacy policy', 'eco-fashion' ) . '</a></li>';
				}
				echo implode( '', $eco_policy_items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each item escaped above.
				/* Odd count: mobile 2-column row-wise grid gets a small muted
				   "The end" in the empty cell; hidden on desktop (finishing.css). */
				if ( 1 === count( $eco_policy_items ) % 2 ) {
					echo '<li class="eco-footer__policy-empty" aria-hidden="true">' . esc_html__( 'The end', 'eco-fashion' ) . '</li>';
				}
				?>
			</ul>
		</nav>
	</div>
	<div class="eco-container eco-footer__bottom">
		<span class="eco-footer__copy">© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( eco_fashion_brand_name() ); ?>, <?php esc_html_e( 'all rights reserved', 'eco-fashion' ); ?></span>
		<?php if ( eco_fashion_mod( 'eco_pay_with', 'COD' ) ) : ?>
			<span class="eco-footer__pay"><?php esc_html_e( 'Pay with', 'eco-fashion' ); ?> <?php echo esc_html( eco_fashion_mod( 'eco_pay_with', 'COD' ) ); ?></span>
		<?php else : ?><span></span><?php endif; ?>
		<span class="eco-footer__built"><a href="https://ecomate.bd"><?php esc_html_e( 'Built with EcoMate', 'eco-fashion' ); ?></a></span>
	</div>
</footer>
<nav class="eco-bottom-nav" aria-label="<?php esc_attr_e( 'Primary mobile', 'eco-fashion' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo eco_fashion_icon( 'home' ); // phpcs:ignore ?><span><?php esc_html_e( 'Home', 'eco-fashion' ); ?></span></a>
	<a href="<?php echo esc_url( eco_fashion_categories_url() ); ?>"><?php echo eco_fashion_icon( 'grid' ); // phpcs:ignore ?><span><?php esc_html_e( 'Categories', 'eco-fashion' ); ?></span></a>
	<a href="<?php echo esc_url( $eco_shop ); ?>"><?php echo eco_fashion_icon( 'shop' ); // phpcs:ignore ?><span><?php esc_html_e( 'Shop', 'eco-fashion' ); ?></span></a>
	<button type="button" data-eco-cart aria-label="<?php esc_attr_e( 'Bag', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'bag' ); // phpcs:ignore ?><span><?php esc_html_e( 'Bag', 'eco-fashion' ); ?></span><span class="eco-bottom-nav__badge<?php echo ( function_exists( 'WC' ) && WC()->cart && WC()->cart->get_cart_contents_count() ) ? '' : ' is-empty'; ?>"><?php echo esc_html( function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span></button>
	<a href="<?php echo esc_url( $eco_acct ); ?>"><?php echo eco_fashion_icon( 'user' ); // phpcs:ignore ?><span><?php esc_html_e( 'Account', 'eco-fashion' ); ?></span></a>
</nav>
<?php wp_footer(); ?>
</body>
</html>
