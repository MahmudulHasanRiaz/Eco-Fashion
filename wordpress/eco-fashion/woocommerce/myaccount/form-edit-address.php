<?php
/**
 * Edit address subpage — Woo fields, hooks and nonce unchanged,
 * presented as a compact card form.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$page_title = ( 'billing' === $load_address ) ? esc_html__( 'Billing address', 'woocommerce' ) : esc_html__( 'Shipping address', 'woocommerce' );

do_action( 'woocommerce_before_edit_account_address_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
?>

<?php if ( ! $load_address ) : ?>
	<?php wc_get_template( 'myaccount/my-address.php' ); ?>
<?php else : ?>
	<form method="post" class="eco-acct-form eco-acct-form--card">

		<h2 class="eco-acct-title"><?php echo esc_html( apply_filters( 'woocommerce_my_account_edit_address_title', $page_title, $load_address ) ); // phpcs:ignore ?></h2>

		<?php do_action( "woocommerce_before_edit_address_form_{$load_address}" ); // phpcs:ignore ?>

		<div class="woocommerce-address-fields">
			<?php do_action( 'woocommerce_before_edit_address_form_fields' ); // phpcs:ignore ?>

			<div class="woocommerce-address-fields__field-wrapper">
				<?php
				foreach ( $address as $key => $field ) {
					woocommerce_form_field( $key, $field, wc_get_post_data_by_key( $key, $field['value'] ) );
				}
				?>
			</div>

			<?php do_action( 'woocommerce_after_edit_address_form_fields' ); // phpcs:ignore ?>

			<p>
				<button type="submit" class="button eco-btn eco-btn--black eco-btn--block" name="save_address" value="<?php esc_attr_e( 'Save address', 'woocommerce' ); ?>"><?php esc_html_e( 'Save address', 'woocommerce' ); ?></button>
				<?php wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
				<input type="hidden" name="action" value="edit_address" />
			</p>
		</div>

		<?php do_action( "woocommerce_after_edit_address_form_{$load_address}" ); // phpcs:ignore ?>
	</form>
<?php endif; ?>

<?php do_action( 'woocommerce_after_edit_account_address_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
