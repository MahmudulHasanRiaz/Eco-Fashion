<?php
/**
 * Account Preferences subpage — Next parity: appearance (light/dark,
 * applies instantly) + notification toggles saved to user meta.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

$eco_prefs = get_user_meta( get_current_user_id(), 'eco_preferences', true );
$eco_prefs = is_array( $eco_prefs ) ? $eco_prefs : array( 'order_updates' => 1, 'offers' => 0, 'back_in_stock' => 0 );
$eco_rows  = array(
	'order_updates' => array( __( 'Order updates', 'eco-fashion' ), __( 'Confirmation, dispatch and delivery messages for your orders.', 'eco-fashion' ) ),
	'offers'        => array( __( 'Offers', 'eco-fashion' ), __( 'Sale and new-collection announcements.', 'eco-fashion' ) ),
	'back_in_stock' => array( __( 'Back in stock', 'eco-fashion' ), __( 'Tell me when a saved item is available again.', 'eco-fashion' ) ),
);
?>
<h2 class="eco-acct-title"><?php esc_html_e( 'Preferences', 'eco-fashion' ); ?></h2>

<div class="eco-pref-row">
	<div>
		<strong><?php esc_html_e( 'Appearance', 'eco-fashion' ); ?></strong>
		<small><?php esc_html_e( 'Light or dark theme on this device.', 'eco-fashion' ); ?></small>
	</div>
	<span class="eco-appearance" role="group" aria-label="<?php esc_attr_e( 'Appearance', 'eco-fashion' ); ?>">
		<button type="button" data-eco-theme="light"><?php esc_html_e( 'Light', 'eco-fashion' ); ?></button>
		<button type="button" data-eco-theme="dark"><?php esc_html_e( 'Dark', 'eco-fashion' ); ?></button>
	</span>
</div>

<form method="post" action="">
	<?php wp_nonce_field( 'eco_preferences', 'eco_preferences_nonce' ); ?>
	<?php foreach ( $eco_rows as $eco_key => $eco_row ) : ?>
		<label class="eco-pref-row eco-switch-row">
			<span>
				<strong><?php echo esc_html( $eco_row[0] ); ?></strong>
				<small><?php echo esc_html( $eco_row[1] ); ?></small>
			</span>
			<input type="checkbox" name="eco_pref_<?php echo esc_attr( $eco_key ); ?>" value="1" <?php checked( ! empty( $eco_prefs[ $eco_key ] ) ); ?>>
			<span class="eco-switch" aria-hidden="true"></span>
		</label>
	<?php endforeach; ?>
	<p><button type="submit" class="eco-btn eco-btn--black"><?php esc_html_e( 'Save preferences', 'eco-fashion' ); ?></button></p>
</form>
