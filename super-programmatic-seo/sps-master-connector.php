<?php
/**
 * SPS Master Server Connector
 *
 * Notifies the Master Server when a post is saved/published.
 * Uses HMAC-SHA256 to authenticate requests.
 *
 * @package SuperProgrammaticSEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SPS_MASTER_URL' ) ) {
	define( 'SPS_MASTER_URL', '' ); // Set via ngrok tunnel URL (e.g. https://xxxx.ngrok.io)
}

if ( ! defined( 'SPS_MASTER_SECRET' ) ) {
	define( 'SPS_MASTER_SECRET', 'efe7ae6c64e5c67d384c3b751fb4c92b927fe832d77bb7fcd3455a14035d5707' );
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

	$signature = hash_hmac( 'sha256', $payload, SPS_MASTER_SECRET );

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
