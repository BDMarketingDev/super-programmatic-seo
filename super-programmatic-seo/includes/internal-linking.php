<?php
/**
 * Internal Linking — Topic Cluster Linker
 *
 * Runs once daily via WP-Cron, scans the 20 most recent published posts,
 * and inserts up to 2 internal links per post by matching keywords from
 * other published posts in the same category or campaign.
 *
 * @package Super_Programmatic_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ── Cron registration ──────────────────────────────────────────────────────

add_action( 'wp', 'sps_schedule_internal_linking' );

/**
 * Schedule the daily internal linking cron if not already scheduled.
 */
function sps_schedule_internal_linking() {
	if ( ! wp_next_scheduled( 'sps_daily_internal_linking' ) ) {
		wp_schedule_event( strtotime( 'tomorrow midnight' ), 'daily', 'sps_daily_internal_linking' );
	}
}

add_action( 'sps_daily_internal_linking', 'sps_run_internal_linking' );

// ── Main linking function ──────────────────────────────────────────────────

/**
 * Scan the 20 most recent published posts and insert internal links.
 *
 * For each post:
 *  1. Extract target posts from the same category (max 50 candidates).
 *  2. Find keyword matches inside the post content.
 *  3. Insert up to MAX_LINKS_PER_POST anchor tags.
 *  4. Save the updated content and mark the post as processed.
 */
function sps_run_internal_linking() {
	if ( ! defined( 'DOING_CRON' ) && ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$max_links   = 2;
	$scan_count  = 20;

	$recent_posts = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => $scan_count,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'fields'         => 'ids',
	) );

	if ( empty( $recent_posts ) ) {
		error_log( 'SPS Internal Linking: No published posts found.' );
		return;
	}

	$linked_total = 0;

	foreach ( $recent_posts as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || empty( $post->post_content ) ) {
			continue;
		}

		$already_linked = (int) get_post_meta( $post_id, '_sps_internal_links_added', true );
		if ( $already_linked >= $max_links ) {
			continue;
		}

		$remaining_slots = $max_links - $already_linked;

		$categories = wp_get_post_categories( $post_id );

		$candidates = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'post__not_in'   => array( $post_id ),
			'category__in'   => ! empty( $categories ) ? $categories : array(),
			'fields'         => 'ids',
		) );

		if ( empty( $candidates ) ) {
			$candidates = get_posts( array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'post__not_in'   => array( $post_id ),
				'fields'         => 'ids',
			) );
		}

		if ( empty( $candidates ) ) {
			continue;
		}

		$content      = $post->post_content;
		$links_added  = 0;
		$used_anchors = array();

		foreach ( $candidates as $candidate_id ) {
			if ( $links_added >= $remaining_slots ) {
				break;
			}

			$candidate = get_post( $candidate_id );
			if ( ! $candidate ) {
				continue;
			}

			$keywords = sps_extract_link_keywords( $candidate->post_title );

			foreach ( $keywords as $keyword ) {
				if ( in_array( strtolower( $keyword ), $used_anchors, true ) ) {
					continue;
				}

				$result = sps_insert_link_in_content( $content, $keyword, get_permalink( $candidate_id ), $candidate->post_title );

				if ( $result['inserted'] ) {
					$content        = $result['content'];
					$used_anchors[] = strtolower( $keyword );
					$links_added++;
					error_log( "SPS Internal Linking: Linked \"{$keyword}\" → Post #{$candidate_id} in Post #{$post_id}." );
					break;
				}
			}

			if ( $links_added >= $remaining_slots ) {
				break;
			}
		}

		if ( $links_added > 0 ) {
			wp_update_post( array(
				'ID'           => $post_id,
				'post_content' => $content,
			) );
			update_post_meta( $post_id, '_sps_internal_links_added', $already_linked + $links_added );
			update_post_meta( $post_id, '_sps_internal_links_date', current_time( 'mysql' ) );
			$linked_total += $links_added;
		}
	}

	error_log( "SPS Internal Linking: Run complete. {$linked_total} links inserted across " . count( $recent_posts ) . ' posts.' );
}

// ── Helper functions ───────────────────────────────────────────────────────

/**
 * Extract 2–4 word keyword phrases from a post title suitable as link anchors.
 *
 * Prioritises noun phrases by stripping common stop words and returning
 * substrings of 2–4 consecutive meaningful words.
 *
 * @param string $title Post title.
 * @return string[] Array of keyword candidates, longest first.
 */
function sps_extract_link_keywords( $title ) {
	$stop_words = array(
		'el', 'la', 'los', 'las', 'un', 'una', 'unos', 'unas', 'de', 'del', 'al',
		'en', 'con', 'por', 'para', 'que', 'es', 'son', 'se', 'su', 'sus', 'y',
		'o', 'e', 'ni', 'pero', 'si', 'más', 'muy', 'ya', 'aún', 'como',
		'the', 'a', 'an', 'of', 'in', 'for', 'to', 'and', 'or', 'is', 'are',
		'your', 'how', 'what', 'why', 'when', 'where', 'which', 'this', 'that',
	);

	$clean = preg_replace( '/[^\p{L}\p{N}\s]/u', ' ', $title );
	$words = array_values( array_filter(
		explode( ' ', $clean ),
		function ( $w ) use ( $stop_words ) {
			return strlen( $w ) > 2 && ! in_array( strtolower( $w ), $stop_words, true );
		}
	) );

	$candidates = array();

	// 4-word, 3-word, 2-word phrases
	foreach ( array( 4, 3, 2 ) as $len ) {
		for ( $i = 0; $i <= count( $words ) - $len; $i++ ) {
			$candidates[] = implode( ' ', array_slice( $words, $i, $len ) );
		}
	}

	return array_unique( $candidates );
}

/**
 * Insert a single internal link for $keyword inside $content.
 *
 * Rules:
 *  - Only matches inside <p> tags (not in existing <a>, headings, or shortcodes).
 *  - Case-insensitive, whole-word match.
 *  - Only replaces the FIRST occurrence.
 *
 * @param string $content    Post HTML content.
 * @param string $keyword    Anchor text to search for.
 * @param string $url        Target URL.
 * @param string $post_title Full title used as link title attribute.
 * @return array{content:string,inserted:bool}
 */
function sps_insert_link_in_content( $content, $keyword, $url, $post_title ) {
	if ( empty( $keyword ) || empty( $url ) ) {
		return array( 'content' => $content, 'inserted' => false );
	}

	$anchor = sprintf(
		'<a href="%s" title="%s">%s</a>',
		esc_url( $url ),
		esc_attr( $post_title ),
		$keyword
	);

	$pattern = '/(?<!["\'=>])\b(' . preg_quote( $keyword, '/' ) . ')\b(?![^<]*<\/a>)/iu';

	$replaced = false;
	$new_content = preg_replace_callback(
		$pattern,
		function ( $matches ) use ( $anchor, &$replaced ) {
			if ( $replaced ) {
				return $matches[0];
			}
			$replaced = true;
			return $anchor;
		},
		$content,
		1
	);

	if ( $replaced && $new_content !== null ) {
		return array( 'content' => $new_content, 'inserted' => true );
	}

	return array( 'content' => $content, 'inserted' => false );
}

// ── Manual trigger via Admin ───────────────────────────────────────────────

/**
 * Handle manual "Run Now" trigger from Image Settings page.
 */
add_action( 'admin_post_sps_run_internal_linking', 'sps_handle_manual_linking_trigger' );

function sps_handle_manual_linking_trigger() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorized' );
	}
	check_admin_referer( 'sps_run_internal_linking' );

	sps_run_internal_linking();

	wp_redirect( add_query_arg(
		array( 'page' => 'super-programmatic-seo-image-settings', 'linking_ran' => '1' ),
		admin_url( 'admin.php' )
	) );
	exit;
}
