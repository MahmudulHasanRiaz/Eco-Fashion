<?php
/** Header: 52px mobile / 56px desktop, SVG icons, mobile search row, designed drawer. @package Eco_Fashion */
defined( 'ABSPATH' ) || exit;
$eco_shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$eco_acct  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$eco_count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
$eco_cats  = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'number' => 20 ) ) : array();
if ( $eco_cats && ! is_wp_error( $eco_cats ) ) { $eco_cats = array_values( array_filter( $eco_cats, function ( $eco_c ) { return 'uncategorized' !== $eco_c->slug; } ) ); }
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>try{var t=localStorage.getItem('eco-theme');if(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)t='dark';if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="eco-skip" href="#primary"><?php esc_html_e( 'Skip to content', 'eco-fashion' ); ?></a>
<?php if ( eco_fashion_mod( 'eco_announce_text' ) ) : ?>
	<div class="eco-announce">
		<?php if ( eco_fashion_mod( 'eco_announce_url' ) && ! eco_fashion_mod( 'eco_announce_label' ) ) : ?>
			<a href="<?php echo esc_url( eco_fashion_mod( 'eco_announce_url' ) ); ?>"><?php echo esc_html( eco_fashion_mod( 'eco_announce_text' ) ); ?></a>
		<?php else : ?>
			<span><?php echo esc_html( eco_fashion_mod( 'eco_announce_text' ) ); ?></span>
			<?php if ( eco_fashion_mod( 'eco_announce_url' ) && eco_fashion_mod( 'eco_announce_label' ) ) : ?>
				<a href="<?php echo esc_url( eco_fashion_mod( 'eco_announce_url' ) ); ?>"><?php echo esc_html( eco_fashion_mod( 'eco_announce_label' ) ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
	</div>
<?php endif; ?>
<header class="eco-header">
	<div class="eco-container eco-header__row">
		<button class="eco-icon-btn eco-only-mobile" type="button" data-eco-menu aria-expanded="false" aria-controls="eco-mobile-menu" aria-label="<?php esc_attr_e( 'Menu', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'menu' ); // phpcs:ignore ?></button>
		<a class="eco-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo eco_fashion_brand_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></a>
		<nav class="eco-nav eco-only-desktop" aria-label="<?php esc_attr_e( 'Primary', 'eco-fashion' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false ) );
			} else {
				echo '<ul>';
				if ( $eco_cats && ! is_wp_error( $eco_cats ) ) {
					foreach ( $eco_cats as $eco_nc ) {
						if ( 'uncategorized' === $eco_nc->slug ) { continue; }
						echo '<li><a href="' . esc_url( get_term_link( $eco_nc ) ) . '">' . esc_html( $eco_nc->name ) . '</a></li>';
					}
				}
				/* No invented category links: real categories only,
				   else just Shop all + Sale below. */
				echo '<li><a href="' . esc_url( $eco_shop ) . '">' . esc_html__( 'Shop all', 'eco-fashion' ) . '</a></li>';
				echo '<li><a class="eco-nav__sale" href="' . esc_url( add_query_arg( 'onsale', '1', $eco_shop ) ) . '">' . esc_html__( 'Sale', 'eco-fashion' ) . '</a></li></ul>';
			}
			?>
		</nav>
		<div class="eco-header__actions">
			<?php $eco_popular = array(); if ( $eco_cats && ! is_wp_error( $eco_cats ) ) { foreach ( array_slice( $eco_cats, 0, 6 ) as $eco_pc ) { $eco_popular[] = array( 'name' => $eco_pc->name, 'url' => get_term_link( $eco_pc ) ); } } ?>
			<form class="eco-search eco-only-desktop" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-eco-popular="<?php echo esc_attr( wp_json_encode( $eco_popular ) ); ?>">
				<?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?>
				<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search products', 'eco-fashion' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" aria-label="<?php esc_attr_e( 'Search products', 'eco-fashion' ); ?>">
				<input type="hidden" name="post_type" value="product">
			</form>
			<button class="eco-icon-btn eco-only-mobile" type="button" data-eco-search aria-label="<?php esc_attr_e( 'Search', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?></button>
			<a class="eco-icon-btn eco-header__m-wish" href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" aria-label="<?php esc_attr_e( 'Wishlist', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'heart' ); // phpcs:ignore ?></a>
			<button class="eco-icon-btn eco-header__m-dark" type="button" data-eco-theme-toggle aria-label="<?php esc_attr_e( 'Toggle dark mode', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'moon', 18, 0, 'eco-ic--moon' ) . eco_fashion_icon( 'sun', 18, 0, 'eco-ic--sun' ); // phpcs:ignore ?></button>
			<a class="eco-icon-btn eco-header__m-acct" href="<?php echo esc_url( $eco_acct ); ?>" aria-label="<?php esc_attr_e( 'Account', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'user' ); // phpcs:ignore ?></a>
			<a class="eco-icon-btn eco-only-desktop-flex" href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" aria-label="<?php esc_attr_e( 'Wishlist', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'heart' ); // phpcs:ignore ?></a>
			<button class="eco-icon-btn eco-only-desktop-flex" type="button" data-eco-theme-toggle aria-label="<?php esc_attr_e( 'Toggle dark mode', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'moon', 18, 0, 'eco-ic--moon' ) . eco_fashion_icon( 'sun', 18, 0, 'eco-ic--sun' ); // phpcs:ignore ?></button>
			<a class="eco-icon-btn eco-only-desktop-flex" href="<?php echo esc_url( $eco_acct ); ?>" aria-label="<?php esc_attr_e( 'Account', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'user' ); // phpcs:ignore ?></a>
			<button class="eco-icon-btn eco-bag" type="button" data-eco-cart aria-label="<?php esc_attr_e( 'Bag', 'eco-fashion' ); ?>">
				<?php echo eco_fashion_icon( 'bag' ); // phpcs:ignore ?><span class="eco-bag-count<?php echo $eco_count ? '' : ' is-empty'; ?>"><?php echo esc_html( $eco_count ); ?></span>
			</button>
		</div>
	</div>
	<form class="eco-search-row" id="eco-search-row" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-eco-popular="<?php echo esc_attr( wp_json_encode( $eco_popular ) ); ?>" hidden>
		<div class="eco-container"><div class="eco-search-row__inner">
			<?php echo eco_fashion_icon( 'search' ); // phpcs:ignore ?>
			<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search products', 'eco-fashion' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" aria-label="<?php esc_attr_e( 'Search products', 'eco-fashion' ); ?>">
			<input type="hidden" name="post_type" value="product">
		</div></div>
	</form>
</header>
<div class="eco-scrim" id="eco-scrim" hidden></div>
<aside class="eco-drawer-menu" id="eco-mobile-menu" hidden aria-label="<?php esc_attr_e( 'Menu', 'eco-fashion' ); ?>">
	<div class="eco-drawer-menu__head">
		<span class="eco-drawer-menu__title"><?php esc_html_e( 'Menu', 'eco-fashion' ); ?></span>
		<button class="eco-icon-btn" type="button" data-eco-menu-close aria-label="<?php esc_attr_e( 'Close', 'eco-fashion' ); ?>"><?php echo eco_fashion_icon( 'x' ); // phpcs:ignore ?></button>
	</div>
	<nav class="eco-drawer-menu__nav">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo eco_fashion_icon( 'home' ); // phpcs:ignore ?><?php esc_html_e( 'Home', 'eco-fashion' ); ?></a>
		<a href="<?php echo esc_url( $eco_shop ); ?>"><?php echo eco_fashion_icon( 'shop' ); // phpcs:ignore ?><?php esc_html_e( 'Shop all', 'eco-fashion' ); ?></a>
		<a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', $eco_shop ) ); ?>"><?php echo eco_fashion_icon( 'sparkles' ); // phpcs:ignore ?><?php esc_html_e( 'New in', 'eco-fashion' ); ?></a>
		<a href="<?php echo esc_url( add_query_arg( 'on_sale', '1', $eco_shop ) ); ?>"><?php echo eco_fashion_icon( 'tag' ); // phpcs:ignore ?><?php esc_html_e( 'Sale', 'eco-fashion' ); ?></a>
		<?php if ( $eco_cats && ! is_wp_error( $eco_cats ) ) : ?>
			<p class="eco-drawer-menu__label"><?php esc_html_e( 'Categories', 'eco-fashion' ); ?></p>
			<?php foreach ( $eco_cats as $eco_cat ) : ?>
				<?php $eco_kids = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => $eco_cat->term_id ) ); if ( $eco_kids && ! is_wp_error( $eco_kids ) ) { $eco_kids = array_values( array_filter( $eco_kids, function ( $eco_k ) { return 'uncategorized' !== $eco_k->slug; } ) ); } ?>
				<?php if ( $eco_kids && ! is_wp_error( $eco_kids ) ) : ?>
					<details class="eco-drawer-cat">
						<summary><?php echo esc_html( $eco_cat->name ); ?><?php echo eco_fashion_icon( 'plus', 15 ); // phpcs:ignore ?></summary>
						<a href="<?php echo esc_url( get_term_link( $eco_cat ) ); ?>"><?php esc_html_e( 'All', 'eco-fashion' ); ?> <?php echo esc_html( $eco_cat->name ); ?></a>
						<?php foreach ( $eco_kids as $eco_kid ) : ?>
							<a href="<?php echo esc_url( get_term_link( $eco_kid ) ); ?>"><?php echo esc_html( $eco_kid->name ); ?></a>
						<?php endforeach; ?>
					</details>
				<?php else : ?>
					<a href="<?php echo esc_url( get_term_link( $eco_cat ) ); ?>"><?php echo esc_html( $eco_cat->name ); ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php if ( has_nav_menu( 'primary' ) ) : ?>
			<div class="eco-drawer-menu__extra"><?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false ) ); ?></div>
		<?php endif; ?>
		<a href="<?php echo esc_url( eco_fashion_track_url() ); ?>"><?php echo eco_fashion_icon( 'package-search' ); // phpcs:ignore ?><?php esc_html_e( 'Track order', 'eco-fashion' ); ?></a>
		<a href="<?php echo esc_url( $eco_acct ); ?>"><?php echo eco_fashion_icon( 'user' ); // phpcs:ignore ?><?php esc_html_e( 'My account', 'eco-fashion' ); ?></a>
		<a href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>"><?php echo eco_fashion_icon( 'heart' ); // phpcs:ignore ?><?php esc_html_e( 'Wishlist', 'eco-fashion' ); ?></a>
		<?php if ( eco_fashion_page_url( 'contact' ) ) : ?>
			<a href="<?php echo esc_url( eco_fashion_page_url( 'contact' ) ); ?>"><?php echo eco_fashion_icon( 'headset' ); // phpcs:ignore ?><?php esc_html_e( 'Contact us', 'eco-fashion' ); ?></a>
		<?php endif; ?>
		<?php if ( eco_fashion_wa_digits() ) : ?>
			<a href="<?php echo esc_url( 'https://wa.me/' . eco_fashion_wa_digits() ); ?>" target="_blank" rel="noopener"><?php echo eco_fashion_icon( 'message' ); // phpcs:ignore ?><?php esc_html_e( 'Chat on WhatsApp', 'eco-fashion' ); ?></a>
		<?php endif; ?>
		<?php if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) : ?>
			<a href="<?php echo esc_url( admin_url() ); ?>"><?php echo eco_fashion_icon( 'dashboard' ); // phpcs:ignore ?><?php esc_html_e( 'Admin dashboard', 'eco-fashion' ); ?></a>
		<?php endif; ?>
		<?php if ( eco_fashion_mod( 'eco_phone' ) ) : ?>
			<a href="tel:<?php echo esc_attr( eco_fashion_mod( 'eco_phone' ) ); ?>"><?php echo eco_fashion_icon( 'phone' ); // phpcs:ignore ?><?php esc_html_e( 'Contact', 'eco-fashion' ); ?> · <?php echo esc_html( eco_fashion_mod( 'eco_phone' ) ); ?></a>
		<?php endif; ?>
	</nav>
	<div class="eco-drawer-menu__foot">
		<div class="eco-theme-toggle" role="group" aria-label="<?php esc_attr_e( 'Appearance', 'eco-fashion' ); ?>">
			<button type="button" data-eco-theme="light"><?php echo eco_fashion_icon( 'sun', 14 ); // phpcs:ignore ?><?php esc_html_e( 'Light', 'eco-fashion' ); ?></button>
			<button type="button" data-eco-theme="dark"><?php echo eco_fashion_icon( 'moon', 14 ); // phpcs:ignore ?><?php esc_html_e( 'Dark', 'eco-fashion' ); ?></button>
		</div>
	</div>
</aside>
<main id="primary" class="eco-main">
