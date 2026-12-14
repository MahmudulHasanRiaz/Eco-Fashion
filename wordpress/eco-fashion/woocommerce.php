<?php
/** WooCommerce wrapper: PDP uses the custom single-product template;
 * every product archive (shop/category/tag/brand/attribute, plus a
 * standalone product-collection page forced here by
 * eco_fashion_archive_template) renders archive-product with the
 * advanced filter sidebar. archive-product.php is required directly —
 * woocommerce_content() would render a block shop page's own content
 * and bypass the sidebar (v1.14.2). @package Eco_Fashion */
defined( 'ABSPATH' ) || exit;
if ( function_exists( 'is_product' ) && is_product() ) {
	require get_template_directory() . '/woocommerce/single-product.php';
	return;
}
get_header();
?>
<div class="eco-container eco-section eco-woo">
<?php require get_template_directory() . '/woocommerce/archive-product.php'; ?>
</div>
<?php get_footer(); ?>
