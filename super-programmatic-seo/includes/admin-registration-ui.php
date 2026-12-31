<?php
/**
 * SPS Registration UI (FREE).
 *
 * Renders the localised email-verification registration card inside the plugin
 * screens and enqueues its external JavaScript. All element IDs, AJAX action
 * names and the nonce action string stay identical to the backend handlers
 * defined in includes/master-api-client.php.
 *
 * @package Super_Programmatic_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SPS_PRIVACY_URL' ) ) {
	define( 'SPS_PRIVACY_URL', 'https://superprogrammaticseo.com/privacy-policy/' );
}

/**
 * Whether this site holds a verified Freemium session token.
 *
 * The token is written to `sps_site_token` only after a successful OTP
 * verification (see `sps_master_verify_otp()` in master-api-client.php), so a
 * non-empty value means the site is registered on the hosted free tier.
 *
 * @return bool True when the site is registered.
 */
function sps_has_site_token() {
	return ! empty( get_option( 'sps_site_token', '' ) );
}

/**
 * Whether the current site already has AI access.
 *
 * The FREE plugin supports a single BYOK AI provider (Groq, key `groq_api_key`)
 * and the hosted free tier (Master Server session in `sps_site_token`).
 *
 * @return bool True when the site can generate without registering.
 */
function sps_has_ai_access() {
	if ( ! empty( get_option( 'groq_api_key', '' ) ) ) {
		return true;
	}
	return sps_has_site_token();
}

/**
 * Render the registration card. Outputs at most once per request.
 *
 * @return void
 */
function sps_render_registration_card() {
	static $rendered = false;

	if ( $rendered ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( sps_has_ai_access() ) {
		return;
	}

	$rendered = true;

	$user    = wp_get_current_user();
	$terms   = 'https://superprogrammaticseo.com/terms-and-conditions/';
	$privacy = defined( 'SPS_PRIVACY_URL' ) ? SPS_PRIVACY_URL : 'https://superprogrammaticseo.com/privacy-policy/';
	$monthly = defined( 'SPS_FREE_MONTHLY_ARTICLES' ) ? (int) SPS_FREE_MONTHLY_ARTICLES : 20;
	$api_url = admin_url( 'admin.php?page=super-programmatic-seo-api-settings' );
	?>
	<div class="card" id="sps-master-register" style="max-width:720px;">
		<h2><?php esc_html_e( 'Activate your free plan', 'super-programmatic-seo' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: %d: number of free articles per month. */
				esc_html__( 'Verify your email to get %d free articles per month generated on our servers. No API key needed.', 'super-programmatic-seo' ),
				$monthly
			);
			?>
		</p>
		<p>
			<label><?php esc_html_e( 'Name', 'super-programmatic-seo' ); ?><br>
				<input type="text" id="sps-master-name" class="regular-text" value="<?php echo esc_attr( $user->display_name ); ?>">
			</label>
		</p>
		<p>
			<label><?php esc_html_e( 'Email', 'super-programmatic-seo' ); ?><br>
				<input type="email" id="sps-master-email" class="regular-text" value="<?php echo esc_attr( $user->user_email ); ?>">
			</label>
		</p>
		<p id="sps-master-otp-wrap" style="display:none;">
			<label><?php esc_html_e( 'Verification code', 'super-programmatic-seo' ); ?><br>
				<input type="text" id="sps-master-otp" class="regular-text" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
			</label>
		</p>
		<p>
			<label>
				<input type="checkbox" id="sps-master-consent" value="1">
				<?php esc_html_e( 'I agree to receive marketing emails and product updates.', 'super-programmatic-seo' ); ?>
			</label>
			<br>
			<span class="description"><?php esc_html_e( 'Optional. Leaving this unchecked does not affect your registration or your free plan.', 'super-programmatic-seo' ); ?></span>
		</p>
		<p>
			<button type="button" class="button button-primary" id="sps-master-request"><?php esc_html_e( 'Send code', 'super-programmatic-seo' ); ?></button>
			<button type="button" class="button button-primary" id="sps-master-verify" style="display:none;"><?php esc_html_e( 'Verify', 'super-programmatic-seo' ); ?></button>
			<span id="sps-master-message" style="margin-left:10px; font-weight:600;"></span>
		</p>
		<p class="description">
			<?php
			printf(
				/* translators: %1$s: terms link, %2$s: privacy policy link. */
				esc_html__( 'By registering, your name, email and site URL are sent to Super Programmatic SEO to create your free account. You agree to our %1$s and our %2$s.', 'super-programmatic-seo' ),
				'<a href="' . esc_url( $terms ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms &amp; Conditions', 'super-programmatic-seo' ) . '</a>',
				'<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'super-programmatic-seo' ) . '</a>'
			);
			?>
		</p>
		<p class="description">
			<a href="<?php echo esc_url( $api_url ); ?>"><?php esc_html_e( 'Already have a Groq API key? Add it in API Settings instead.', 'super-programmatic-seo' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * Enqueue the registration script on the plugin screens only.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 * @return void
 */
function sps_maybe_enqueue_registration_assets( $hook_suffix ) {
	$targets = array(
		'toplevel_page_super-programmatic-seo',
		'super-programmatic-seo_page_super-programmatic-seo-easy-article',
		'super-programmatic-seo_page_super-programmatic-seo-api-settings',
		'super-programmatic-seo_page_super-programmatic-seo-campaigns',
	);

	if ( ! in_array( $hook_suffix, $targets, true ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( sps_has_ai_access() ) {
		return;
	}

	wp_enqueue_script(
		'sps-registration',
		SUPER_PROGRAMMATIC_SEO_URL . 'assets/js/sps-registration.js',
		array(),
		SUPER_PROGRAMMATIC_SEO_VERSION,
		true
	);

	wp_localize_script(
		'sps-registration',
		'SPS_MASTER',
		array(
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'nonce'     => wp_create_nonce( 'sps_master_nonce' ),
			'sending'   => __( 'Sending...', 'super-programmatic-seo' ),
			'sent'      => __( 'Code sent. Check your email.', 'super-programmatic-seo' ),
			'verifying' => __( 'Verifying...', 'super-programmatic-seo' ),
			'error'     => __( 'Something went wrong. Please try again.', 'super-programmatic-seo' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'sps_maybe_enqueue_registration_assets' );
