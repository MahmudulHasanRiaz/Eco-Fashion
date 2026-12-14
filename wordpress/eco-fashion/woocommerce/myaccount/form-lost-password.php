<?php
/**
 * Lost password — Next /forgot-password parity card. Woo field name,
 * hooks and nonce unchanged (template v9.2.0 structure).
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_lost_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
?>
<div class="eco-auth">
	<h2 class="eco-acct-title"><?php esc_html_e( 'Forgot password', 'eco-fashion' ); ?></h2>
	<form method="post" class="woocommerce-ResetPassword lost_reset_password eco-acct-form">
		<p class="eco-auth__note"><?php echo apply_filters( 'woocommerce_lost_password_message', esc_html__( 'Lost your password? Please enter your username or email address. You will receive a link to create a new password via email.', 'woocommerce' ) ); // phpcs:ignore ?></p>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="user_login"><?php esc_html_e( 'Username or email', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
			<input class="woocommerce-Input woocommerce-Input--text input-text" type="text" name="user_login" id="user_login" autocomplete="username" required />
		</p>
		<?php do_action( 'woocommerce_lostpassword_form' ); // phpcs:ignore ?>
		<p class="woocommerce-form-row form-row">
			<input type="hidden" name="wc_reset_password" value="true" />
			<button type="submit" class="woocommerce-Button button eco-btn eco-btn--black eco-btn--block" value="<?php esc_attr_e( 'Reset password', 'woocommerce' ); ?>"><?php esc_html_e( 'Reset password', 'woocommerce' ); ?></button>
		</p>
		<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
	</form>
	<a class="eco-auth__back" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Back to sign in', 'eco-fashion' ); ?></a>
</div>
<?php
do_action( 'woocommerce_after_lost_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
