<?php
/**
 * Login / register — tabbed card. All Woo field names, hooks, nonces and
 * actions unchanged. The active panel is decided server-side (default
 * login, ?auth=register, or a register POST) and the inactive panel is
 * rendered with the hidden attribute, so first paint already shows only
 * the right form — no flash of the other panel while footer JS loads.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'eco-parity-account', get_template_directory_uri() . '/assets/css/parity-account.css', array( 'eco-fashion' ), eco_fashion_asset_ver( get_template_directory() . '/assets/css/parity-account.css' ) ); // phpcs:ignore
wp_enqueue_script( 'eco-parity-account', get_template_directory_uri() . '/assets/js/parity-account.js', array(), eco_fashion_asset_ver( get_template_directory() . '/assets/js/parity-account.js' ), true ); // phpcs:ignore

do_action( 'woocommerce_before_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

$eco_registration = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing -- read-only tab choice, no state change.
$eco_auth_tab = ( $eco_registration && ( isset( $_POST['register'] ) || ( isset( $_GET['auth'] ) && 'register' === sanitize_key( wp_unslash( $_GET['auth'] ) ) ) ) ) ? 'register' : 'login';
// phpcs:enable
?>

<div class="eco-auth<?php echo $eco_registration ? ' eco-auth--tabs' : ''; ?>" data-eco-auth>
	<?php if ( $eco_registration ) : ?>
		<div class="eco-auth__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Sign in or create account', 'eco-fashion' ); ?>">
			<button type="button" role="tab" id="eco-tab-login" class="<?php echo 'login' === $eco_auth_tab ? 'is-on' : ''; ?>" aria-controls="eco-panel-login" aria-selected="<?php echo 'login' === $eco_auth_tab ? 'true' : 'false'; ?>" data-eco-auth-tab="login"><?php esc_html_e( 'Login', 'woocommerce' ); ?></button>
			<button type="button" role="tab" id="eco-tab-register" class="<?php echo 'register' === $eco_auth_tab ? 'is-on' : ''; ?>" aria-controls="eco-panel-register" aria-selected="<?php echo 'register' === $eco_auth_tab ? 'true' : 'false'; ?>" data-eco-auth-tab="register"><?php esc_html_e( 'Register', 'woocommerce' ); ?></button>
		</div>
	<?php endif; ?>

	<div class="eco-auth__panel" id="eco-panel-login" role="tabpanel" aria-labelledby="eco-tab-login" data-eco-auth-panel="login"<?php echo 'login' === $eco_auth_tab ? '' : ' hidden'; ?>>
		<h2 class="eco-acct-title"><?php esc_html_e( 'Welcome back', 'eco-fashion' ); ?></h2>
		<p class="eco-auth__sub"><?php esc_html_e( 'Sign in to track orders and check out faster.', 'eco-fashion' ); ?></p>

		<form class="woocommerce-form woocommerce-form-login login eco-acct-form" method="post">

			<?php do_action( 'woocommerce_login_form_start' ); // phpcs:ignore ?>

			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="username"><?php esc_html_e( 'Username or email address', 'woocommerce' ); ?></label>
				<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" inputmode="email" required aria-required="true" placeholder="you@example.com" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>" />
			</p>
			<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
				<label for="password"><?php esc_html_e( 'Password', 'woocommerce' ); ?></label>
				<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password" id="password" autocomplete="current-password" required aria-required="true" placeholder="••••••••" />
			</p>

			<?php do_action( 'woocommerce_login_form' ); // phpcs:ignore ?>

			<p class="form-row eco-auth__row">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
					<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php esc_html_e( 'Remember me', 'woocommerce' ); ?></span>
				</label>
				<a class="eco-auth__lost" href="<?php echo esc_url( function_exists( 'wc_get_endpoint_url' ) ? wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) ) : wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'woocommerce' ); ?></a>
			</p>
			<p class="form-row">
				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
				<button type="submit" class="woocommerce-button button woocommerce-form-login__submit eco-btn eco-btn--black eco-btn--block" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php esc_html_e( 'Log in', 'woocommerce' ); ?></button>
			</p>

			<?php do_action( 'woocommerce_login_form_end' ); // phpcs:ignore ?>
			<?php if ( has_action( 'eco_fashion_auth_social' ) ) : ?>
				<p class="eco-auth__divider"><?php esc_html_e( 'or', 'eco-fashion' ); ?></p>
				<div class="eco-auth__social"><?php do_action( 'eco_fashion_auth_social' ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<?php if ( $eco_registration ) : ?>
				<p class="eco-auth__switch"><?php esc_html_e( 'New here?', 'eco-fashion' ); ?> <button type="button" data-eco-auth-goto="register"><?php esc_html_e( 'Create account', 'eco-fashion' ); ?></button></p>
			<?php endif; ?>

		</form>
	</div>

	<?php if ( $eco_registration ) : ?>
		<div class="eco-auth__panel" id="eco-panel-register" role="tabpanel" aria-labelledby="eco-tab-register" data-eco-auth-panel="register"<?php echo 'register' === $eco_auth_tab ? '' : ' hidden'; ?>>
			<h2 class="eco-acct-title"><?php esc_html_e( 'Create account', 'eco-fashion' ); ?></h2>
			<p class="eco-auth__sub"><?php esc_html_e( 'Faster checkout, order tracking and wishlist in one place.', 'eco-fashion' ); ?></p>

			<form method="post" class="woocommerce-form woocommerce-form-register register eco-acct-form" <?php do_action( 'woocommerce_register_form_tag' ); // phpcs:ignore ?>>

				<?php do_action( 'woocommerce_register_form_start' ); // phpcs:ignore ?>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_username"><?php esc_html_e( 'Username', 'woocommerce' ); ?></label>
						<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" required aria-required="true" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>" />
					</p>
				<?php endif; ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="reg_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?></label>
					<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" inputmode="email" required aria-required="true" placeholder="you@example.com" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>" />
				</p>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_password"><?php esc_html_e( 'Password', 'woocommerce' ); ?></label>
						<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" placeholder="••••••••" />
					</p>
				<?php else : ?>
					<p class="eco-auth__note"><?php esc_html_e( 'A link to set a new password will be sent to your email address.', 'woocommerce' ); ?></p>
				<?php endif; ?>

				<?php do_action( 'woocommerce_register_form' ); // phpcs:ignore ?>

				<p class="woocommerce-form-row form-row">
					<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
					<button type="submit" class="woocommerce-Button woocommerce-button button woocommerce-form-register__submit eco-btn eco-btn--black eco-btn--block" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>"><?php esc_html_e( 'Register', 'woocommerce' ); ?></button>
				</p>

				<?php do_action( 'woocommerce_register_form_end' ); // phpcs:ignore ?>
				<p class="eco-auth__switch"><?php esc_html_e( 'Already have an account?', 'eco-fashion' ); ?> <button type="button" data-eco-auth-goto="login"><?php esc_html_e( 'Sign in', 'eco-fashion' ); ?></button></p>

			</form>
		</div>
	<?php endif; ?>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound ?>
