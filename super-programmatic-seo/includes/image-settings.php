<?php
/**
 * Image API Settings — Admin UI
 *
 * Renders the "Image APIs" settings page with provider cards for
 * Pexels, Unsplash and Pixabay, enable/disable toggles, Test Connection
 * buttons (AJAX), and random offset configuration.
 *
 * @package Super_Programmatic_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register image-related settings with WordPress.
 * Hooked to admin_init from programmatic-seo.php.
 */
function sps_register_image_settings() {

	register_setting( 'sps_image_settings_group', 'sps_pexels_api_key', array(
		'sanitize_callback' => function( $val ) {
			error_log( 'SPS SAVE: Recibida key Pexels (' . strlen($val) . ' caracteres)' );
			$val = sanitize_text_field( $val );
			if ( empty( $val ) ) {
				error_log( 'SPS SAVE: Pexels key vacía, manteniendo existente' );
				return get_option( 'sps_pexels_api_key', '' );
			}
			$encrypted = sps_encrypt_api_key( $val );
			error_log( 'SPS SAVE: Pexels key encriptada: ' . ( empty( $encrypted ) ? 'FALLÓ' : substr( $encrypted, 0, 30 ) . '...' ) );
			return $encrypted;
		},
		'default' => '',
	) );
	register_setting( 'sps_image_settings_group', 'sps_unsplash_api_key', array(
		'sanitize_callback' => function( $val ) {
			error_log( 'SPS SAVE: Recibida key Unsplash (' . strlen($val) . ' caracteres)' );
			$val = sanitize_text_field( $val );
			if ( empty( $val ) ) {
				error_log( 'SPS SAVE: Unsplash key vacía, manteniendo existente' );
				return get_option( 'sps_unsplash_api_key', '' );
			}
			$encrypted = sps_encrypt_api_key( $val );
			error_log( 'SPS SAVE: Unsplash key encriptada: ' . ( empty( $encrypted ) ? 'FALLÓ' : substr( $encrypted, 0, 30 ) . '...' ) );
			return $encrypted;
		},
		'default' => '',
	) );
	register_setting( 'sps_image_settings_group', 'sps_pixabay_api_key', array(
		'sanitize_callback' => function( $val ) {
			error_log( 'SPS SAVE: Recibida key Pixabay (' . strlen($val) . ' caracteres)' );
			$val = sanitize_text_field( $val );
			if ( empty( $val ) ) {
				error_log( 'SPS SAVE: Pixabay key vacía, manteniendo existente' );
				return get_option( 'sps_pixabay_api_key', '' );
			}
			$encrypted = sps_encrypt_api_key( $val );
			error_log( 'SPS SAVE: Pixabay key encriptada: ' . ( empty( $encrypted ) ? 'FALLÓ' : substr( $encrypted, 0, 30 ) . '...' ) );
			return $encrypted;
		},
		'default' => '',
	) );
	register_setting( 'sps_image_settings_group', 'sps_image_settings', array( 'sanitize_callback' => 'sps_sanitize_image_settings', 'default' => array() ) );
}
add_action( 'admin_init', 'sps_register_image_settings' );

/**
 * Sanitize the sps_image_settings array.
 *
 * @param mixed $input Raw POST input.
 * @return array Sanitized settings array.
 */
function sps_sanitize_image_settings( $input ) {
	error_log( 'SPS SAVE: Datos de configuración recibidos: ' . print_r( $input, true ) );
	if ( ! is_array( $input ) ) {
		error_log( 'SPS SAVE: Input no es array, retornando vacío' );
		return array();
	}
	$sanitized = array(
		'pexels_enabled'   => ! empty( $input['pexels_enabled'] )   ? 1 : 0,
		'unsplash_enabled' => ! empty( $input['unsplash_enabled'] ) ? 1 : 0,
		'pixabay_enabled'  => ! empty( $input['pixabay_enabled'] )  ? 1 : 0,
		'offset_min'       => max( 0, min( 20, (int) ( $input['offset_min'] ?? 3 ) ) ),
		'offset_max'       => max( 1, min( 50, (int) ( $input['offset_max'] ?? 8 ) ) ),
	);
	error_log( 'SPS SAVE: Configuración sanitizada: ' . print_r( $sanitized, true ) );
	return $sanitized;
}

/**
 * Render the Image APIs admin settings page.
 */
function sps_render_image_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'super-programmatic-seo' ) );
	}

	// One-time migration: pull legacy Pexels key from PRO / FREE option into new encrypted option.
	sps_maybe_migrate_pexels_key();

	// Decrypt stored keys — only used for mask display, never echoed raw.
	$pexels_key   = sps_decrypt_api_key( get_option( 'sps_pexels_api_key', '' ) );
	$unsplash_key = sps_decrypt_api_key( get_option( 'sps_unsplash_api_key', '' ) );
	$pixabay_key  = sps_decrypt_api_key( get_option( 'sps_pixabay_api_key', '' ) );
	$settings     = get_option( 'sps_image_settings', array(
		'pexels_enabled'   => 0,
		'unsplash_enabled' => 0,
		'pixabay_enabled'  => 0,
		'offset_min'       => 3,
		'offset_max'       => 8,
	) );

	$nonce = wp_create_nonce( 'sps_test_image_provider' );

	$providers = array(
		'pexels' => array(
			'label'       => 'Pexels',
			'color'       => '#05a081',
			'logo'        => '📷',
			'description' => 'High-quality free stock photos. No attribution required for most uses.',
			'docs_url'    => 'https://www.pexels.com/api/',
			'key'         => $pexels_key,
			'enabled_key' => 'pexels_enabled',
			'option_name' => 'sps_pexels_api_key',
			'placeholder' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
		),
		'unsplash' => array(
			'label'       => 'Unsplash',
			'color'       => '#111111',
			'logo'        => '🌄',
			'description' => 'Artistic, urban-style photos. Ideal for lifestyle and creative niches.',
			'docs_url'    => 'https://unsplash.com/developers',
			'key'         => $unsplash_key,
			'enabled_key' => 'unsplash_enabled',
			'option_name' => 'sps_unsplash_api_key',
			'placeholder' => 'Access Key from apps.unsplash.com',
		),
		'pixabay' => array(
			'label'       => 'Pixabay',
			'color'       => '#1da0f2',
			'logo'        => '🖼️',
			'description' => 'Wide variety of technical & component photos. Great for product niches.',
			'docs_url'    => 'https://pixabay.com/api/docs/',
			'key'         => $pixabay_key,
			'enabled_key' => 'pixabay_enabled',
			'option_name' => 'sps_pixabay_api_key',
			'placeholder' => 'xxxxxxxx-xxxxxxxxxxxxxxxxxxxxxxxxxxxx',
		),
	);
	?>
	<div class="wrap sps-image-settings">
		<h1 style="display:flex;align-items:center;gap:10px;">
			🖼️ <?php esc_html_e( 'API Images', 'super-programmatic-seo' ); ?>
			<span style="
				font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
				background:linear-gradient(135deg,#764ba2,#667eea);color:#fff;
				padding:3px 10px;border-radius:20px;vertical-align:middle;
			">PRO</span>
		</h1>
		<p class="description" style="font-size:14px;margin-bottom:16px;">
			<?php esc_html_e( 'Enable one or more stock photo providers. The plugin will pick a random active provider for each generated article and apply a random offset to avoid repetitive images.', 'super-programmatic-seo' ); ?>
		</p>
		<div style="
			display:flex;align-items:center;gap:10px;
			background:#f0f6ff;border:1px solid #b3d4ff;border-radius:8px;
			padding:12px 18px;margin-bottom:24px;font-size:13px;color:#1a5276;
		">
			🔒 <?php esc_html_e( 'API Keys are AES-256 encrypted before storage. Only masked values (last 4 characters) are displayed.', 'super-programmatic-seo' ); ?>
		</div>

		<?php settings_errors( 'sps_image_settings_group' ); ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'sps_image_settings_group' ); ?>

			<!-- Provider Cards -->
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:30px;">
				<?php foreach ( $providers as $slug => $p ) :
					$is_enabled   = ! empty( $settings[ $p['enabled_key'] ] );
					$masked_key = sps_mask_api_key( $p['key'] );
					?>
				<div class="sps-provider-card" style="
					background:#fff;
					border:1px solid #ddd;
					border-radius:10px;
					padding:24px;
					box-shadow:0 2px 8px rgba(0,0,0,.06);
					position:relative;
					border-top:4px solid <?php echo esc_attr( $p['color'] ); ?>;
				">
					<!-- Header -->
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
						<h3 style="margin:0;font-size:18px;display:flex;align-items:center;gap:8px;">
							<?php echo $p['logo']; ?> <?php echo esc_html( $p['label'] ); ?>
						</h3>
						<!-- Status badge -->
						<span id="status-<?php echo esc_attr( $slug ); ?>" style="
							font-size:12px;font-weight:600;padding:3px 10px;border-radius:20px;
							background:<?php echo $is_enabled ? '#d4edda' : '#f8d7da'; ?>;
							color:<?php echo $is_enabled ? '#155724' : '#721c24'; ?>;
						">
							<?php echo $is_enabled ? '● Active' : '○ Inactive'; ?>
						</span>
					</div>

					<p style="color:#666;font-size:13px;margin:0 0 16px 0;"><?php echo esc_html( $p['description'] ); ?></p>

					<!-- Enable toggle -->
					<label style="display:flex;align-items:center;gap:10px;margin-bottom:16px;cursor:pointer;">
						<input type="checkbox"
							name="sps_image_settings[<?php echo esc_attr( $p['enabled_key'] ); ?>]"
							value="1"
							<?php checked( $is_enabled ); ?>
							style="width:18px;height:18px;"
						>
						<span style="font-weight:600;"><?php esc_html_e( 'Enable this provider', 'super-programmatic-seo' ); ?></span>
					</label>

					<!-- API Key field -->
					<div style="margin-bottom:14px;">
						<label style="display:block;font-weight:600;font-size:13px;margin-bottom:5px;">
							<?php esc_html_e( 'API Key', 'super-programmatic-seo' ); ?>
						</label>
						<?php if ( ! empty( $masked_key ) ) : ?>
						<div style="
							display:flex;align-items:center;gap:8px;
							background:#f8f9fa;border:1px solid #dee2e6;border-radius:6px;
							padding:8px 12px;margin-bottom:8px;
						">
							<span>🔒</span>
							<code style="background:none;font-size:13px;font-family:monospace;color:#212529;letter-spacing:.05em;"><?php echo esc_html( $masked_key ); ?></code>
							<span style="margin-left:auto;font-size:11px;color:#6c757d;white-space:nowrap;"><?php esc_html_e( 'Encrypted in DB', 'super-programmatic-seo' ); ?></span>
						</div>
						<?php endif; ?>
						<input
							type="password"
							id="key-<?php echo esc_attr( $slug ); ?>"
							name="<?php echo esc_attr( $p['option_name'] ); ?>"
							value=""
							placeholder="<?php echo esc_attr( ! empty( $masked_key ) ? __( 'Leave blank to keep current — or paste new key', 'super-programmatic-seo' ) : $p['placeholder'] ); ?>"
							class="regular-text"
							style="width:100%;font-family:monospace;"
							autocomplete="new-password"
						>
					</div>

					<!-- Test Connection button -->
					<div style="display:flex;align-items:center;gap:10px;">
						<button
							type="button"
							class="button button-secondary sps-test-btn"
							data-provider="<?php echo esc_attr( $slug ); ?>"
							data-nonce="<?php echo esc_attr( $nonce ); ?>"
							style="font-size:13px;"
						>
							🔌 <?php esc_html_e( 'Test Connection', 'super-programmatic-seo' ); ?>
						</button>
						<span id="test-result-<?php echo esc_attr( $slug ); ?>" style="font-size:13px;"></span>
					</div>

					<!-- Docs link -->
					<p style="margin:12px 0 0;font-size:12px;">
						<a href="<?php echo esc_url( $p['docs_url'] ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'Get API Key →', 'super-programmatic-seo' ); ?>
						</a>
					</p>
				</div>
				<?php endforeach; ?>
			</div>

			<!-- Anti-Repetition Offset -->
			<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:24px;margin-bottom:24px;max-width:600px;">
				<h3 style="margin:0 0 8px 0;">🎲 <?php esc_html_e( 'Anti-Repetition Offset', 'super-programmatic-seo' ); ?></h3>
				<p style="color:#666;font-size:13px;margin:0 0 16px 0;">
					<?php esc_html_e( 'Skip the first N results in each API search to avoid always using the same popular images. A random value between Min and Max is picked per post.', 'super-programmatic-seo' ); ?>
				</p>
				<div style="display:flex;gap:30px;align-items:flex-end;">
					<div>
						<label style="display:block;font-weight:600;font-size:13px;margin-bottom:5px;">
							<?php esc_html_e( 'Min Offset', 'super-programmatic-seo' ); ?>
						</label>
						<input
							type="number"
							name="sps_image_settings[offset_min]"
							value="<?php echo esc_attr( $settings['offset_min'] ?? 3 ); ?>"
							min="0" max="20"
							style="width:80px;"
						>
					</div>
					<div>
						<label style="display:block;font-weight:600;font-size:13px;margin-bottom:5px;">
							<?php esc_html_e( 'Max Offset', 'super-programmatic-seo' ); ?>
						</label>
						<input
							type="number"
							name="sps_image_settings[offset_max]"
							value="<?php echo esc_attr( $settings['offset_max'] ?? 8 ); ?>"
							min="1" max="50"
							style="width:80px;"
						>
					</div>
				</div>
			</div>

			<p class="submit" id="sps-image-save-container" style="display:block !important;visibility:visible !important;opacity:1 !important;position:relative !important;z-index:99999 !important;margin-top:20px;padding-top:16px;border-top:1px solid #ddd;">
				<?php
				submit_button(
					__( '💾 Save Image Settings', 'super-programmatic-seo' ),
					'primary large',
					'sps-force-save-button',
					false,
					array(
						'id'    => 'sps-force-save-button',
						'style' => 'display:inline-block !important;visibility:visible !important;opacity:1 !important;position:relative !important;z-index:99999 !important;pointer-events:auto !important;',
					)
				);
				?>
			</p>
		</form>
	</div>

	<script>
	(function() {
		console.log('SPS: Image settings JavaScript loaded');
		console.log('SPS: ajaxurl =', typeof ajaxurl !== 'undefined' ? ajaxurl : 'UNDEFINED');
		
		document.querySelectorAll('.sps-test-btn').forEach(function(btn) {
			btn.addEventListener('click', function() {
				var provider = this.dataset.provider;
				var nonce    = this.dataset.nonce;
				var keyInput = document.getElementById('key-' + provider);
				var resultEl = document.getElementById('test-result-' + provider);
				var apiKey   = keyInput ? keyInput.value.trim() : '';
				
				console.log('SPS: Test button clicked for provider:', provider);
				console.log('SPS: Nonce:', nonce);
				console.log('SPS: API key provided:', apiKey ? 'yes (' + apiKey.length + ' chars)' : 'no (will use stored)');

				// Check if ajaxurl is defined
				if (typeof ajaxurl === 'undefined') {
					console.error('SPS: ajaxurl is not defined!');
					resultEl.textContent = '❌ ajaxurl not defined. Check WordPress admin context.';
					resultEl.style.color = '#721c24';
					return;
				}

				btn.disabled     = true;
				btn.textContent  = '⏳ Testing…';
				resultEl.textContent = '';

				var formData = new FormData();
				formData.append('action',   'sps_test_image_provider');
				formData.append('nonce',    nonce);
				formData.append('provider', provider);
				formData.append('api_key',  apiKey);

				console.log('SPS: Sending AJAX request to:', ajaxurl);

				fetch(ajaxurl, { method: 'POST', body: formData })
					.then(function(r) { 
						console.log('SPS: Response status:', r.status);
						console.log('SPS: Response headers:', r.headers);
						return r.json(); 
					})
					.then(function(data) {
						console.log('SPS: Response data:', data);
						if (data.success) {
							resultEl.textContent = data.data.message;
							resultEl.style.color = '#155724';
						} else {
							resultEl.textContent = data.data.message || '❌ Failed';
							resultEl.style.color = '#721c24';
						}
					})
					.catch(function(error) {
						console.error('SPS: AJAX request failed:', error);
						resultEl.textContent = '❌ Request failed. Check console for details.';
						resultEl.style.color = '#721c24';
					})
					.finally(function() {
						btn.disabled    = false;
						btn.textContent = '🔌 Test Connection';
					});
			});
		});
	})();
	</script>
	<?php
}
