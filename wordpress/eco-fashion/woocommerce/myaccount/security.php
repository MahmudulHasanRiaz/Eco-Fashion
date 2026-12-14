<?php
/**
 * Account Security subpage — Next parity: change password (Woo
 * edit-account), sign out other devices (WP session tokens).
 * Two-factor stays plugin territory and is never faked here.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_user = wp_get_current_user();
?>
<h2 class="eco-acct-title"><?php esc_html_e( 'Security', 'eco-fashion' ); ?></h2>

<div class="eco-pref-row">
	<div>
		<strong><?php esc_html_e( 'Email', 'eco-fashion' ); ?></strong>
		<small><?php echo esc_html( $eco_user->user_email ); ?></small>
	</div>
	<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'Edit profile', 'eco-fashion' ); ?></a>
</div>

<div class="eco-pref-row">
	<div>
		<strong><?php esc_html_e( 'Change password', 'eco-fashion' ); ?></strong>
		<small><?php esc_html_e( 'Use a long password you do not reuse elsewhere.', 'eco-fashion' ); ?></small>
	</div>
	<a class="eco-btn eco-btn--outline" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'Change password', 'eco-fashion' ); ?></a>
</div>

<div class="eco-pref-row">
	<div>
		<strong><?php esc_html_e( 'Sign out other devices', 'eco-fashion' ); ?></strong>
		<small><?php esc_html_e( 'Ends every other signed-in session for this account.', 'eco-fashion' ); ?></small>
	</div>
	<form method="post" action="">
		<?php wp_nonce_field( 'eco_security', 'eco_security_nonce' ); ?>
		<button type="submit" class="eco-btn eco-btn--outline"><?php esc_html_e( 'Sign out other devices', 'eco-fashion' ); ?></button>
	</form>
</div>
