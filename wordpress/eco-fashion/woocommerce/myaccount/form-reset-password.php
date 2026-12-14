<?php
/**
 * Reset password — Next /reset-password parity card. Woo field names,
 * hidden key/login, hooks and nonce unchanged (template v9.2.0).
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
?>
<div class="eco-auth">
	<h2 class="eco-acct-title"><?php esc_html_e( 'Choose a new password', 'eco-fashion' ); ?></h2>
	<form method="post" class="woocommerce-ResetPassword lost_reset_password eco-acct-form">
		<p class="eco-auth__note"><?php echo apply_filters( 'woocommerce_reset_password_message', esc_html__( 'Enter a new password below.', 'woocommerce' ) ); // phpcs:ignore ?></p>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="password_1"><?php esc_html_e( 'New password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
			<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password_1" id="password_1" autocomplete="new-password" required />
		</p>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="password_2"><?php esc_html_e( 'Re-enter new password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
			<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password_2" id="password_2" autocomplete="new-password" required />
		</p>
		<input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>" />
		<input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>" />
		<?php do_action( 'woocommerce_resetpassword_form' ); // phpcs:ignore ?>
		<p class="woocommerce-form-row form-row">
			<button type="submit" class="woocommerce-Button button eco-btn eco-btn--black eco-btn--block" value="<?php esc_attr_e( 'Save', 'woocommerce' ); ?>"><?php esc_html_e( 'Save', 'woocommerce' ); ?></button>
		</p>
		<?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
	</form>
</div>
<?php
do_action( 'woocommerce_after_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
