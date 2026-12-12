<?php
/**
 * Image Providers: Pexels, Unsplash, Pixabay
 *
 * Handles fetching, downloading, and attaching featured images
 * from multiple stock photo APIs with random provider selection
 * and anti-repetition offset.
 *
 * @package Super_Programmatic_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ── Encryption helpers ────────────────────────────────────────────────────

/**
 * Derive a 32-byte AES-256 encryption key from WordPress secret keys.
 * Falls back to a generated, stored salt if WP secrets are not set.
 *
 * @return string 32 raw bytes.
 */
if (!function_exists('sps_get_encryption_key')) {
function sps_get_encryption_key() {
	$base = '';
	foreach ( array( 'SECURE_AUTH_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'AUTH_KEY' ) as $const ) {
		if ( defined( $const ) && constant( $const ) !== 'put your unique phrase here' ) {
			$base .= constant( $const );
		}
	}
	if ( empty( $base ) ) {
		$base = get_option( 'sps_encryption_salt', '' );
		if ( empty( $base ) ) {
			$base = bin2hex( random_bytes( 32 ) );
			update_option( 'sps_encryption_salt', $base, false );
		}
	}
	return substr( hash( 'sha256', $base, true ), 0, 32 );
}
}

/**
 * Encrypt a plaintext API key with AES-256-CBC.
 * Returns a prefixed, base64-encoded string safe for DB storage.
 *
 * Strictly idempotent: an already-encrypted value (prefix `sps_enc::`) is
 * returned unchanged. This prevents double encryption when the WordPress
 * Settings API pipeline invokes the sanitize callback more than once for the
 * same value (e.g. options.php calling update_option(), which re-sanitizes
 * through add_option() on first save).
 *
 * @param string $plaintext The raw API key (or an already-encrypted value).
 * @return string Encrypted value (prefix `sps_enc::`) or empty string.
 */
if (!function_exists('sps_encrypt_api_key')) {
function sps_encrypt_api_key( $plaintext ) {
	if ( empty( $plaintext ) ) return '';
	// Idempotency guard: never re-encrypt a value that is already encrypted.
	if ( strpos( $plaintext, 'sps_enc::' ) === 0 ) return $plaintext;
	$key       = sps_get_encryption_key();
	$iv        = random_bytes( 16 );
	$encrypted = openssl_encrypt( $plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
	if ( $encrypted === false ) return $plaintext;
	return 'sps_enc::' . base64_encode( $iv . $encrypted );
}
}

/**
 * Decrypt a stored API key.
 * Transparently handles legacy plaintext values (no prefix).
 *
 * @param string $ciphertext Stored option value.
 * @return string Plaintext key or empty string on failure.
 */
if (!function_exists('sps_decrypt_api_key')) {
function sps_decrypt_api_key( $ciphertext ) {
	if ( empty( $ciphertext ) ) return '';
	if ( strpos( $ciphertext, 'sps_enc::' ) !== 0 ) {
		return $ciphertext;
	}
	$raw = base64_decode( substr( $ciphertext, 9 ), true );
	if ( $raw === false || strlen( $raw ) <= 16 ) return '';
	$key        = sps_get_encryption_key();
	$iv         = substr( $raw, 0, 16 );
	$cipherdata = substr( $raw, 16 );
	$decrypted  = openssl_decrypt( $cipherdata, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
	return ( $decrypted === false ) ? '' : $decrypted;
}
}

/**
 * Return a masked display string showing only the last 4 characters.
 * Example: `••••••••••••••••ABCD`
 *
 * Expects a decrypted plaintext key. As a defensive guard, a value that still
 * looks like ciphertext (prefix `sps_enc::`) is never masked, so raw
 * ciphertext/Base64 can never leak into the admin preview.
 *
 * @param string $plaintext_key Decrypted API key.
 * @return string Masked string.
 */
if (!function_exists('sps_mask_api_key')) {
function sps_mask_api_key( $plaintext_key ) {
	if ( empty( $plaintext_key ) ) return '';
	// Defensive guard: never display raw ciphertext/Base64 in the masked preview.
	if ( strpos( $plaintext_key, 'sps_enc::' ) === 0 ) return '';
	$len = strlen( $plaintext_key );
	if ( $len <= 4 ) return $plaintext_key;
	return str_repeat( '•', min( 20, $len - 4 ) ) . substr( $plaintext_key, -4 );
}
}

// ── Legacy migration ──────────────────────────────────────────────────────

/**
 * One-time migration: detect and import the Pexels key saved by the PRO plugin
 * (`super_programmatic_seo_pexels_api_key`) or the old FREE option (`sp_pexels_api_key`)
 * into the new encrypted option `sps_pexels_api_key`.
 *
 * Called on the Image Settings page load so it runs in an admin context.
 */
function sps_maybe_migrate_pexels_key() {
	if ( ! empty( get_option( 'sps_pexels_api_key', '' ) ) ) {
		return;
	}
	$sources = array(
		'super_programmatic_seo_pexels_api_key',
		'sp_pexels_api_key',
	);
	foreach ( $sources as $option ) {
		$raw = get_option( $option, '' );
		if ( ! empty( $raw ) ) {
			update_option( 'sps_pexels_api_key', sps_encrypt_api_key( $raw ) );
			$cfg                   = get_option( 'sps_image_settings', array() );
			$cfg['pexels_enabled'] = 1;
			update_option( 'sps_image_settings', $cfg );
			error_log( "SPS Image: Migrated Pexels key from '{$option}' → sps_pexels_api_key (encrypted)." );
			return;
		}
	}
}

/**
 * Main entry point: fetch and attach a featured image for a post.
 *
 * Picks a random enabled provider, applies a random offset to avoid
 * always using the first (most popular) results, downloads the image
 * and sets it as the post's featured image.
 *
 * @param string $keyword  Search keyword derived from post title.
 * @param int    $post_id  WordPress post ID.
 * @return bool  True on success, false on failure.
 */
function sps_fetch_featured_image( $keyword, $post_id ) {
	$settings = get_option( 'sps_image_settings', array() );

	$providers = array(
		'pexels'   => array(
			'enabled' => ! empty( $settings['pexels_enabled'] ),
			'key'     => sps_decrypt_api_key( get_option( 'sps_pexels_api_key', '' ) ),
		),
		'unsplash' => array(
			'enabled' => ! empty( $settings['unsplash_enabled'] ),
			'key'     => sps_decrypt_api_key( get_option( 'sps_unsplash_api_key', '' ) ),
		),
		'pixabay'  => array(
			'enabled' => ! empty( $settings['pixabay_enabled'] ),
			'key'     => sps_decrypt_api_key( get_option( 'sps_pixabay_api_key', '' ) ),
		),
	);

	$active = array();
	foreach ( $providers as $name => $cfg ) {
		if ( $cfg['enabled'] && ! empty( $cfg['key'] ) ) {
			$active[] = $name;
		}
	}

	if ( empty( $active ) ) {
		error_log( 'SPS Image: No image provider enabled or configured.' );
		return false;
	}

	$provider = $active[ array_rand( $active ) ];

	$offset_min = isset( $settings['offset_min'] ) ? (int) $settings['offset_min'] : 3;
	$offset_max = isset( $settings['offset_max'] ) ? (int) $settings['offset_max'] : 8;
	if ( $offset_min > $offset_max ) {
		$offset_min = 3;
		$offset_max = 8;
	}
	$offset = rand( $offset_min, $offset_max );

	$clean_keyword = sps_clean_image_keyword( $keyword );

	switch ( $provider ) {
		case 'pexels':
			$image = sps_fetch_pexels_image( $clean_keyword, $providers['pexels']['key'], $offset );
			break;
		case 'unsplash':
			$image = sps_fetch_unsplash_image( $clean_keyword, $providers['unsplash']['key'], $offset );
			break;
		case 'pixabay':
			$image = sps_fetch_pixabay_image( $clean_keyword, $providers['pixabay']['key'], $offset );
			break;
		default:
			return false;
	}

	if ( empty( $image['url'] ) ) {
		error_log( "SPS Image: Provider {$provider} returned no image for keyword '{$clean_keyword}'." );
		return false;
	}

	$attachment_id = sps_download_and_attach_image(
		$image['url'],
		$post_id,
		sanitize_file_name( $clean_keyword . '-' . $provider . '-' . $post_id . '.jpg' ),
		$image['attribution'] ?? ''
	);

	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		error_log( "SPS Image: Failed to attach image from {$provider}: " . ( is_wp_error( $attachment_id ) ? $attachment_id->get_error_message() : 'unknown error' ) );
		return false;
	}

	set_post_thumbnail( $post_id, $attachment_id );
	update_post_meta( $post_id, '_sps_image_provider', $provider );
	error_log( "SPS Image: ✅ Featured image set for post #{$post_id} via {$provider} (offset {$offset})." );

	return true;
}

/**
 * Fetch an image URL from Pexels.
 *
 * @param string $keyword Search term.
 * @param string $api_key Pexels API key.
 * @param int    $offset  Number of results to skip.
 * @return array{url:string,attribution:string}|array{}
 */
function sps_fetch_pexels_image( $keyword, $api_key, $offset = 3 ) {
	$page     = (int) floor( $offset / 15 ) + 1;
	$per_page = 15;

	$url = add_query_arg(
		array(
			'query'    => urlencode( $keyword ),
			'per_page' => $per_page,
			'page'     => $page,
		),
		'https://api.pexels.com/v1/search'
	);

	$response = wp_remote_get( $url, array(
		'headers' => array( 'Authorization' => $api_key ),
		'timeout' => 15,
	) );

	if ( is_wp_error( $response ) ) {
		return array();
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	$idx  = $offset % $per_page;
	$photo = $body['photos'][ $idx ] ?? $body['photos'][0] ?? null;

	if ( ! $photo ) {
		return array();
	}

	return array(
		'url'         => $photo['src']['large'] ?? $photo['src']['original'],
		'attribution' => 'Photo by ' . ( $photo['photographer'] ?? 'Pexels' ) . ' on Pexels',
	);
}

/**
 * Fetch an image URL from Unsplash.
 *
 * @param string $keyword Search term.
 * @param string $api_key Unsplash Access Key.
 * @param int    $offset  Number of results to skip.
 * @return array{url:string,attribution:string}|array{}
 */
function sps_fetch_unsplash_image( $keyword, $api_key, $offset = 3 ) {
	$per_page = 10;
	$page     = (int) floor( $offset / $per_page ) + 1;

	$url = add_query_arg(
		array(
			'query'       => urlencode( $keyword ),
			'per_page'    => $per_page,
			'page'        => $page,
			'orientation' => 'landscape',
		),
		'https://api.unsplash.com/search/photos'
	);

	$response = wp_remote_get( $url, array(
		'headers' => array( 'Authorization' => 'Client-ID ' . $api_key ),
		'timeout' => 15,
	) );

	if ( is_wp_error( $response ) ) {
		return array();
	}

	$body   = json_decode( wp_remote_retrieve_body( $response ), true );
	$photos = $body['results'] ?? array();
	$idx    = $offset % $per_page;
	$photo  = $photos[ $idx ] ?? $photos[0] ?? null;

	if ( ! $photo ) {
		return array();
	}

	return array(
		'url'         => $photo['urls']['regular'] ?? $photo['urls']['full'],
		'attribution' => 'Photo by ' . ( $photo['user']['name'] ?? 'Unsplash' ) . ' on Unsplash',
	);
}

/**
 * Fetch an image URL from Pixabay.
 *
 * @param string $keyword Search term.
 * @param string $api_key Pixabay API key.
 * @param int    $offset  Number of results to skip.
 * @return array{url:string,attribution:string}|array{}
 */
function sps_fetch_pixabay_image( $keyword, $api_key, $offset = 3 ) {
	$per_page = 10;
	$page     = (int) floor( $offset / $per_page ) + 1;

	$url = add_query_arg(
		array(
			'key'          => $api_key,
			'q'            => urlencode( $keyword ),
			'image_type'   => 'photo',
			'orientation'  => 'horizontal',
			'per_page'     => $per_page,
			'page'         => $page,
			'safesearch'   => 'true',
		),
		'https://pixabay.com/api/'
	);

	$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

	if ( is_wp_error( $response ) ) {
		return array();
	}

	$body   = json_decode( wp_remote_retrieve_body( $response ), true );
	$hits   = $body['hits'] ?? array();
	$idx    = $offset % $per_page;
	$photo  = $hits[ $idx ] ?? $hits[0] ?? null;

	if ( ! $photo ) {
		return array();
	}

	return array(
		'url'         => $photo['webformatURL'] ?? $photo['largeImageURL'],
		'attribution' => 'Photo by ' . ( $photo['user'] ?? 'Pixabay' ) . ' on Pixabay',
	);
}

/**
 * Download an image from a URL and attach it to a post in the WP media library.
 *
 * @param string $image_url   Remote image URL.
 * @param int    $post_id     Parent post ID.
 * @param string $filename    Desired filename.
 * @param string $attribution Alt/caption text.
 * @return int|\WP_Error Attachment ID or WP_Error.
 */
function sps_download_and_attach_image( $image_url, $post_id, $filename, $attribution = '' ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = download_url( $image_url, 30 );

	if ( is_wp_error( $tmp ) ) {
		return $tmp;
	}

	$file_array = array(
		'name'     => $filename,
		'tmp_name' => $tmp,
	);

	$attachment_id = media_handle_sideload( $file_array, $post_id, $attribution );

	if ( is_wp_error( $attachment_id ) ) {
		@unlink( $tmp );
		return $attachment_id;
	}

	return $attachment_id;
}

/**
 * Strip HTML, punctuation, and common stop words from a title for use as image keyword.
 *
 * @param string $title Raw post title.
 * @return string Cleaned keyword string (max 60 chars).
 */
function sps_clean_image_keyword( $title ) {
	$stop_words = array( 'el', 'la', 'los', 'las', 'un', 'una', 'unos', 'unas', 'de', 'del', 'al',
		'en', 'con', 'por', 'para', 'que', 'es', 'son', 'se', 'su', 'sus', 'the', 'a', 'an',
		'of', 'in', 'for', 'to', 'and', 'or', 'is', 'are', 'your', 'how', 'best', 'guide' );

	$keyword = wp_strip_all_tags( $title );
	$keyword = strtolower( $keyword );
	$keyword = preg_replace( '/[^\w\s]/u', ' ', $keyword );
	$words   = array_filter( explode( ' ', $keyword ), function ( $w ) use ( $stop_words ) {
		return strlen( $w ) > 2 && ! in_array( $w, $stop_words, true );
	} );

	$keyword = implode( ' ', array_slice( $words, 0, 5 ) );

	return substr( $keyword, 0, 60 );
}

/**
 * AJAX: Test connection for a given image provider.
 * Returns JSON with status and sample image URL.
 */
function sps_ajax_test_image_provider() {
	error_log( 'SPS: Test Image Provider AJAX called' );
	error_log( 'SPS: POST data: ' . print_r( $_POST, true ) );
	
	// Check nonce
	$nonce_check = check_ajax_referer( 'sps_test_image_provider', 'nonce', false );
	if ( ! $nonce_check ) {
		error_log( 'SPS: Nonce validation FAILED' );
		wp_send_json_error( array( 'message' => '❌ Security check failed. Please refresh the page.' ) );
	}
	error_log( 'SPS: Nonce validation passed' );

	if ( ! current_user_can( 'manage_options' ) ) {
		error_log( 'SPS: User lacks manage_options capability' );
		wp_send_json_error( array( 'message' => 'Insufficient permissions.' ), 403 );
	}

	$provider = sanitize_text_field( $_POST['provider'] ?? '' );
	$api_key  = sanitize_text_field( $_POST['api_key'] ?? '' );
	
	error_log( 'SPS: Provider: ' . $provider );
	error_log( 'SPS: API key from POST: ' . ( empty( $api_key ) ? 'empty' : 'provided (' . strlen( $api_key ) . ' chars)' ) );

	if ( empty( $provider ) ) {
		error_log( 'SPS: Provider is empty' );
		wp_send_json_error( array( 'message' => 'Provider is required.' ) );
	}

	// If no key was sent from the browser, decrypt and use the stored key.
	if ( empty( $api_key ) ) {
		$stored_map = array(
			'pexels'   => 'sps_pexels_api_key',
			'unsplash' => 'sps_unsplash_api_key',
			'pixabay'  => 'sps_pixabay_api_key',
		);
		if ( isset( $stored_map[ $provider ] ) ) {
			$encrypted = get_option( $stored_map[ $provider ], '' );
			error_log( 'SPS: Encrypted key from DB: ' . ( empty( $encrypted ) ? 'empty' : substr( $encrypted, 0, 20 ) . '...' ) );
			$api_key = sps_decrypt_api_key( $encrypted );
			error_log( 'SPS: Decrypted key: ' . ( empty( $api_key ) ? 'empty' : 'success (' . strlen( $api_key ) . ' chars)' ) );
		}
	}

	if ( empty( $api_key ) ) {
		error_log( 'SPS: No API key available after decryption' );
		wp_send_json_error( array( 'message' => '⚠️ No API key found. Enter a key and try again.' ) );
	}

	error_log( 'SPS: Calling fetch function for provider: ' . $provider );
	
	switch ( $provider ) {
		case 'pexels':
			$result = sps_fetch_pexels_image( 'bicycle', $api_key, 0 );
			break;
		case 'unsplash':
			$result = sps_fetch_unsplash_image( 'bicycle', $api_key, 0 );
			break;
		case 'pixabay':
			$result = sps_fetch_pixabay_image( 'bicycle', $api_key, 0 );
			break;
		default:
			error_log( 'SPS: Unknown provider: ' . $provider );
			wp_send_json_error( array( 'message' => 'Unknown provider.' ) );
			return;
	}

	error_log( 'SPS: API result: ' . print_r( $result, true ) );

	if ( ! empty( $result['url'] ) ) {
		error_log( 'SPS: Test successful for ' . $provider );
		wp_send_json_success( array(
			'message'   => '✅ Connection successful!',
			'thumbnail' => $result['url'],
		) );
	} else {
		error_log( 'SPS: Test failed for ' . $provider . ' - no URL in result' );
		wp_send_json_error( array( 'message' => '❌ Invalid API key or no results returned.' ) );
	}
	
	wp_die(); // Required to terminate AJAX request properly
}

// Register AJAX hooks globally - must be outside any conditionals
add_action( 'wp_ajax_sps_test_image_provider', 'sps_ajax_test_image_provider' );
add_action( 'wp_ajax_nopriv_sps_test_image_provider', 'sps_ajax_test_image_provider' );
