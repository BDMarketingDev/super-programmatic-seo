<?php
/**
 * SPS Master API Client (FREE)
 *
 * Client layer + registration/consent UI for the central Master Server.
 * The site session token is stored in the `sps_site_token` option.
 *
 * @package Super_Programmatic_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SPS_MASTER_API_URL' ) ) {
	define( 'SPS_MASTER_API_URL', 'https://api.superprogrammaticseo.com' );
}

/**
 * Current site URL sent to the Master Server.
 *
 * @return string
 */
function sps_master_site_url() {
	return untrailingslashit( home_url() );
}

/**
 * Plugin version sent to the Master Server.
 *
 * @return string
 */
function sps_master_plugin_version() {
	if ( defined( 'SUPER_PROGRAMMATIC_SEO_VERSION' ) ) {
		return SUPER_PROGRAMMATIC_SEO_VERSION;
	}
	return get_bloginfo( 'version' );
}

// Low level request helper for the Master API ($method GET|POST, $with_auth sends the Bearer token).
function sps_master_remote_request( $method, $path, $body = null, $with_auth = false ) {
	$headers = array( 'Content-Type' => 'application/json' );

	if ( $with_auth ) {
		$token = get_option( 'sps_site_token', '' );
		if ( empty( $token ) ) {
			return new WP_Error( 'sps_no_token', __( 'This site is not registered yet.', 'super-programmatic-seo' ) );
		}
		$headers['Authorization'] = 'Bearer ' . $token;
	}

	$args = array(
		'method'  => $method,
		'headers' => $headers,
		'timeout' => 30,
	);
	if ( null !== $body ) {
		$args['body'] = wp_json_encode( $body );
	}

	$url      = SPS_MASTER_API_URL . $path;
	$response = ( 'GET' === $method ) ? wp_remote_get( $url, $args ) : wp_remote_post( $url, $args );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	// A 401 invalid_token means the stored session is no longer valid.
	if ( 401 === $code ) {
		delete_option( 'sps_site_token' );
	}

	if ( $code < 200 || $code >= 300 ) {
		$error = ( is_array( $data ) && isset( $data['error'] ) ) ? $data['error'] : 'http_' . $code;
		return new WP_Error( $error, __( 'Master Server request failed.', 'super-programmatic-seo' ), $data );
	}

	return is_array( $data ) ? $data : array();
}

/**
 * Request an OTP code by email.
 *
 * @param array $args user_email, user_name, marketing_consent, consent_text_version.
 * @return array|WP_Error
 */
function sps_master_request_otp( $args ) {
	$body = array(
		'site_url'             => sps_master_site_url(),
		'user_email'           => isset( $args['user_email'] ) ? sanitize_email( $args['user_email'] ) : '',
		'user_name'            => isset( $args['user_name'] ) ? sanitize_text_field( $args['user_name'] ) : '',
		'plugin_version'       => sps_master_plugin_version(),
		'marketing_consent'    => ! empty( $args['marketing_consent'] ),
		'consent_text_version' => isset( $args['consent_text_version'] ) ? sanitize_text_field( $args['consent_text_version'] ) : 'v1',
	);
	return sps_master_remote_request( 'POST', '/v1/request-otp', $body );
}

/**
 * Verify the OTP and store the site token.
 *
 * @param array $args user_email, otp_code.
 * @return array|WP_Error
 */
function sps_master_verify_otp( $args ) {
	$body = array(
		'site_url'       => sps_master_site_url(),
		'user_email'     => isset( $args['user_email'] ) ? sanitize_email( $args['user_email'] ) : '',
		'otp_code'       => isset( $args['otp_code'] ) ? preg_replace( '/\D/', '', (string) $args['otp_code'] ) : '',
		'plugin_version' => sps_master_plugin_version(),
	);

	$result = sps_master_remote_request( 'POST', '/v1/verify-otp', $body );

	if ( ! is_wp_error( $result ) && ! empty( $result['site_token'] ) ) {
		update_option( 'sps_site_token', sanitize_text_field( $result['site_token'] ) );
	}

	return $result;
}

/**
 * Queue an article generation job.
 *
 * @param array $payload title, company_name, company_details, request_id.
 * @return array|WP_Error Array with job_id.
 */
function sps_master_generate_article( $payload ) {
	$body = array(
		'title'           => isset( $payload['title'] ) ? sanitize_text_field( $payload['title'] ) : '',
		'company_name'    => isset( $payload['company_name'] ) ? sanitize_text_field( $payload['company_name'] ) : '',
		'company_details' => isset( $payload['company_details'] ) ? $payload['company_details'] : array(),
		'request_id'      => isset( $payload['request_id'] ) ? sanitize_text_field( $payload['request_id'] ) : '',
	);
	return sps_master_remote_request( 'POST', '/v1/generate-free-article', $body, true );
}

/**
 * Poll a generation job.
 *
 * @param string $job_id Job id.
 * @return array|WP_Error
 */
function sps_master_get_job( $job_id ) {
	return sps_master_remote_request( 'GET', '/v1/articles/' . rawurlencode( sanitize_text_field( $job_id ) ), null, true );
}

/**
 * Read the current quota.
 *
 * @return array|WP_Error
 */
function sps_master_check_quota() {
	return sps_master_remote_request( 'POST', '/v1/check-quota', array(), true );
}

// Enqueue a job on the Master Server and poll it (bounded) until it completes.
function sps_master_generate_content( $title, $company_name, $company_products = '', $company_slogan = '' ) {
	$details = array();
	if ( ! empty( $company_products ) ) {
		$details['products'] = substr( (string) $company_products, 0, 500 );
	}
	if ( ! empty( $company_slogan ) ) {
		$details['slogan'] = substr( (string) $company_slogan, 0, 300 );
	}

	$job = sps_master_generate_article( array(
		'title'           => substr( (string) $title, 0, 200 ),
		'company_name'    => substr( (string) $company_name, 0, 100 ),
		'company_details' => $details,
		'request_id'      => wp_generate_uuid4(),
	) );

	if ( is_wp_error( $job ) ) {
		return $job;
	}

	$job_id = isset( $job['job_id'] ) ? $job['job_id'] : '';
	if ( empty( $job_id ) ) {
		return new WP_Error( 'sps_master_error', __( 'The Master Server did not return a job id.', 'super-programmatic-seo' ) );
	}

	// Poll the job (bounded) until it completes.
	for ( $attempt = 0; $attempt < 20; $attempt++ ) {
		sleep( 3 );
		$status = sps_master_get_job( $job_id );
		if ( is_wp_error( $status ) ) {
			return $status;
		}
		$state = isset( $status['status'] ) ? $status['status'] : '';
		if ( 'completed' === $state ) {
			return isset( $status['content'] ) ? (string) $status['content'] : '';
		}
		if ( 'failed' === $state ) {
			$message = isset( $status['error_message'] ) ? $status['error_message'] : __( 'The generation job failed.', 'super-programmatic-seo' );
			return new WP_Error( 'sps_master_failed', $message );
		}
	}

	return new WP_Error( 'sps_master_timeout', __( 'Timed out waiting for the Master Server.', 'super-programmatic-seo' ) );
}

// Generate an Easy Article via the Master Server (local Groq fallback).
// Keeps the original contract: array( success, post_id|message ). $auto_publish defaults to draft.
function super_programmatic_seo_generate_easy_article( $title, $auto_publish = false ) {
	$company_details  = get_option( 'super_programmatic_seo_company_details', array() );
	$company_name     = isset( $company_details['name'] ) ? $company_details['name'] : get_bloginfo( 'name' );
	$company_products = isset( $company_details['products'] ) ? $company_details['products'] : '';
	$company_slogan   = isset( $company_details['slogan'] ) ? $company_details['slogan'] : '';

	$site_token = get_option( 'sps_site_token', '' );

	if ( ! empty( $site_token ) ) {
		// Master Server flow (async: enqueue + poll).
		$content = sps_master_generate_content( $title, $company_name, $company_products, $company_slogan );
	} else {
		// Local Groq fallback for sites not yet registered with the Master Server.
		if ( empty( get_option( 'groq_api_key' ) ) ) {
			return array(
				'success' => false,
				'message' => __( 'Groq API key is not configured. Please configure it in API Settings.', 'super-programmatic-seo' ),
			);
		}
		require_once SUPER_PROGRAMMATIC_SEO_DIR . 'includes/api/deepseek.php';
		$prompt  = super_programmatic_seo_get_easy_article_prompt( $title, $company_name, $company_products, $company_slogan );
		$content = PSEO_Google_Gemini_API::generate_article_with_ai( $prompt );
	}

	if ( is_wp_error( $content ) ) {
		return array(
			'success' => false,
			'message' => __( 'Failed to generate content: ', 'super-programmatic-seo' ) . $content->get_error_message(),
		);
	}

	if ( empty( $content ) ) {
		return array(
			'success' => false,
			'message' => __( 'No content was generated.', 'super-programmatic-seo' ),
		);
	}

	// Sanitize ALL HTML returned by the API before storing it.
	$content = wp_kses_post( $content );

	$post_id = wp_insert_post( array(
		'post_title'   => $title,
		'post_status'  => $auto_publish ? 'publish' : 'draft',
		'post_content' => $content,
		'post_author'  => get_current_user_id(),
	) );

	if ( is_wp_error( $post_id ) ) {
		return array( 'success' => false, 'message' => $post_id->get_error_message() );
	}

	if ( function_exists( 'sps_fetch_featured_image' ) ) {
		sps_fetch_featured_image( $title, $post_id );
	}

	update_post_meta( $post_id, '_super_programmatic_seo_generated', true );
	update_post_meta( $post_id, '_super_programmatic_seo_generated_date', current_time( 'mysql' ) );

	return array( 'success' => true, 'post_id' => $post_id );
}

// AJAX: request an OTP code.
add_action( 'wp_ajax_sps_request_otp', 'sps_master_ajax_request_otp' );
function sps_master_ajax_request_otp() {
	check_ajax_referer( 'sps_master_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'super-programmatic-seo' ) ), 403 );
	}
	$result = sps_master_request_otp( array(
		'user_email'           => isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '',
		'user_name'            => isset( $_POST['user_name'] ) ? sanitize_text_field( wp_unslash( $_POST['user_name'] ) ) : '',
		'marketing_consent'    => isset( $_POST['marketing_consent'] ) && 'true' === $_POST['marketing_consent'],
		'consent_text_version' => 'v1',
	) );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => esc_html( $result->get_error_code() ) ), 400 );
	}
	wp_send_json_success( array(
		'message'            => isset( $result['message'] ) ? sanitize_text_field( $result['message'] ) : '',
		'expires_in_seconds' => isset( $result['expires_in_seconds'] ) ? intval( $result['expires_in_seconds'] ) : 0,
	) );
}

// AJAX: verify the OTP code.
add_action( 'wp_ajax_sps_verify_otp', 'sps_master_ajax_verify_otp' );
function sps_master_ajax_verify_otp() {
	check_ajax_referer( 'sps_master_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'super-programmatic-seo' ) ), 403 );
	}
	$result = sps_master_verify_otp( array(
		'user_email' => isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '',
		'otp_code'   => isset( $_POST['otp_code'] ) ? sanitize_text_field( wp_unslash( $_POST['otp_code'] ) ) : '',
	) );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => esc_html( $result->get_error_code() ) ), 400 );
	}
	$quota = ( isset( $result['quota'] ) && is_array( $result['quota'] ) ) ? $result['quota'] : array();
	wp_send_json_success( array( 'quota' => array(
		'used'      => isset( $quota['used'] ) ? intval( $quota['used'] ) : 0,
		'limit'     => isset( $quota['limit'] ) ? intval( $quota['limit'] ) : 0,
		'resets_at' => isset( $quota['resets_at'] ) ? sanitize_text_field( $quota['resets_at'] ) : '',
	) ) );
}

// AJAX: queue an article generation job.
add_action( 'wp_ajax_sps_generate_article', 'sps_master_ajax_generate_article' );
function sps_master_ajax_generate_article() {
	check_ajax_referer( 'sps_master_nonce', 'nonce' );
	if ( ! current_user_can( 'publish_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'super-programmatic-seo' ) ), 403 );
	}
	$details_raw = isset( $_POST['company_details'] ) ? wp_unslash( $_POST['company_details'] ) : '';
	$result      = sps_master_generate_article( array(
		'title'           => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
		'company_name'    => isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '',
		'company_details' => $details_raw ? json_decode( $details_raw, true ) : array(),
		'request_id'      => wp_generate_uuid4(),
	) );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => esc_html( $result->get_error_code() ) ), 400 );
	}
	wp_send_json_success( array(
		'job_id' => isset( $result['job_id'] ) ? sanitize_text_field( $result['job_id'] ) : '',
		'status' => isset( $result['status'] ) ? sanitize_text_field( $result['status'] ) : '',
	) );
}

// AJAX: poll a generation job.
add_action( 'wp_ajax_sps_get_job', 'sps_master_ajax_get_job' );
function sps_master_ajax_get_job() {
	check_ajax_referer( 'sps_master_nonce', 'nonce' );
	if ( ! current_user_can( 'publish_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'super-programmatic-seo' ) ), 403 );
	}
	$job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';
	$result = sps_master_get_job( $job_id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => esc_html( $result->get_error_code() ) ), 400 );
	}
	$status = isset( $result['status'] ) ? sanitize_text_field( $result['status'] ) : '';
	$data   = array(
		'status'        => $status,
		'error_message' => isset( $result['error_message'] ) ? sanitize_text_field( $result['error_message'] ) : '',
	);
	if ( 'completed' === $status && isset( $result['content'] ) ) {
		$data['content'] = wp_kses_post( $result['content'] );
	}
	wp_send_json_success( $data );
}

// Registration / marketing-consent block (shown while sps_site_token is missing).
add_action( 'admin_notices', 'sps_master_render_registration_block' );
function sps_master_render_registration_block() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! empty( get_option( 'sps_site_token', '' ) ) ) {
		return;
	}

	$privacy = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
	if ( empty( $privacy ) ) {
		$privacy = 'https://superprogrammaticseo.com/privacy';
	}
	$terms = 'https://superprogrammaticseo.com/terms';
	$user  = wp_get_current_user();
	?>
	<div class="notice notice-info" id="sps-master-register">
		<h3><?php esc_html_e( 'Activate your free plan', 'super-programmatic-seo' ); ?></h3>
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
				<?php
				printf(
					/* translators: %1$s: privacy policy link, %2$s: terms link. */
					esc_html__( 'I agree to receive marketing emails and accept the %1$s and the %2$s.', 'super-programmatic-seo' ),
					'<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'super-programmatic-seo' ) . '</a>',
					'<a href="' . esc_url( $terms ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms &amp; Conditions', 'super-programmatic-seo' ) . '</a>'
				);
				?>
			</label>
		</p>
		<p>
			<button type="button" class="button button-primary" id="sps-master-request"><?php esc_html_e( 'Send code', 'super-programmatic-seo' ); ?></button>
			<button type="button" class="button button-primary" id="sps-master-verify" style="display:none;"><?php esc_html_e( 'Verify', 'super-programmatic-seo' ); ?></button>
			<span id="sps-master-message" style="margin-left:10px; font-weight:600;"></span>
		</p>
	</div>
	<?php
}

// Inline JS for the registration block (no new files).
add_action( 'admin_footer', 'sps_master_print_inline_js' );
function sps_master_print_inline_js() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$config = array(
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'sps_master_nonce' ),
		'sending'   => __( 'Sending...', 'super-programmatic-seo' ),
		'sent'      => __( 'Code sent. Check your email.', 'super-programmatic-seo' ),
		'verifying' => __( 'Verifying...', 'super-programmatic-seo' ),
		'error'     => __( 'Something went wrong. Please try again.', 'super-programmatic-seo' ),
	);
	?>
	<script>
	var SPS_MASTER = <?php echo wp_json_encode( $config ); ?>;
	(function () {
		var box = document.getElementById('sps-master-register');
		if (!box) { return; }
		var msg = document.getElementById('sps-master-message');
		var reqBtn = document.getElementById('sps-master-request');
		var verBtn = document.getElementById('sps-master-verify');
		function post(action, data, cb) {
			var body = new URLSearchParams();
			body.append('action', action);
			body.append('nonce', SPS_MASTER.nonce);
			for (var k in data) { body.append(k, data[k]); }
			fetch(SPS_MASTER.ajax, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(cb);
		}
		function showError(res) {
			msg.textContent = (res && res.data && res.data.message) ? res.data.message : SPS_MASTER.error;
		}
		if (reqBtn) {
			reqBtn.addEventListener('click', function () {
				msg.textContent = SPS_MASTER.sending;
				post('sps_request_otp', {
					user_name: document.getElementById('sps-master-name').value,
					user_email: document.getElementById('sps-master-email').value,
					marketing_consent: document.getElementById('sps-master-consent').checked ? 'true' : 'false'
				}, function (res) {
					if (res && res.success) {
						document.getElementById('sps-master-otp-wrap').style.display = 'block';
						verBtn.style.display = 'inline-block';
						reqBtn.style.display = 'none';
						msg.textContent = (res.data && res.data.message) ? res.data.message : SPS_MASTER.sent;
					} else {
						showError(res);
					}
				});
			});
		}
		if (verBtn) {
			verBtn.addEventListener('click', function () {
				msg.textContent = SPS_MASTER.verifying;
				post('sps_verify_otp', {
					user_email: document.getElementById('sps-master-email').value,
					otp_code: document.getElementById('sps-master-otp').value
				}, function (res) {
					if (res && res.success) {
						window.location.reload();
					} else {
						showError(res);
					}
				});
			});
		}
	})();
	</script>
	<?php
}
