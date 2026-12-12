<?php
/**
 * SPS Master Server Connector
 *
 * Notifies the Master Server when a post is saved/published.
 * Uses HMAC-SHA256 to authenticate requests. The shared secret is read
 * from the WordPress option `sps_master_secret`; nothing is hardcoded.
 *
 * @package SuperProgrammaticSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SPS_MASTER_URL' ) ) {
	define( 'SPS_MASTER_URL', 'https://api.superprogrammaticseo.com' );
}

add_action( 'save_post', 'sps_notify_master_server', 10, 3 );

/**
 * Fires after a post is saved and notifies the Master Server.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @param bool    $update  Whether this is an existing post being updated.
 */
function sps_notify_master_server( $post_id, $post, $update ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( 'publish' !== $post->post_status ) {
		return;
	}

	// The shared secret must be configured; never hardcode it.
	$secret = get_option( 'sps_master_secret', '' );
	if ( empty( $secret ) ) {
		return;
	}

	if ( empty( SPS_MASTER_URL ) ) {
		return;
	}

	$post_url = get_permalink( $post_id );

	if ( ! $post_url ) {
		return;
	}

	$payload = wp_json_encode(
		array(
			'post_id'   => $post_id,
			'post_url'  => $post_url,
			'post_type' => $post->post_type,
			'post_title' => $post->post_title,
			'timestamp' => time(),
		)
	);

	$signature = hash_hmac( 'sha256', $payload, $secret );

	wp_remote_post(
		trailingslashit( SPS_MASTER_URL ) . 'api/notify',
		array(
			'headers' => array(
				'Content-Type'    => 'application/json',
				'X-SPS-Signature' => $signature,
			),
			'body'    => $payload,
			'timeout' => 10,
			'blocking' => false,
		)
	);
}
