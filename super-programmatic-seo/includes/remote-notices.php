<?php
/**
 * Remote Configuration Notices System
 * 
 * @package Super_Programmatic_SEO
 */

if (!defined('ABSPATH')) {
    exit;
}

// 1. Display the dynamic remote notice in the admin panel
add_action('admin_notices', 'sps_dynamic_remote_notice');

function sps_dynamic_remote_notice() {
    // Only show to administrators
    if (!current_user_can('manage_options')) {
        return;
    }

    // Developer hook: Clear cache manually if WP_DEBUG is on and ?clear_sps_notice=1 is in URL
    if (defined('WP_DEBUG') && WP_DEBUG && isset($_GET['clear_sps_notice'])) {
        delete_transient('sps_remote_notice_cache_v2');
    }

    // URL of your JSON file on GreenGeeks
    $remote_url = 'https://superprogrammaticseo.com/sps-remote-notice.json';

    // Use cache (Transient) for 12 hours to avoid saturating your GreenGeeks server
    $notice_data = get_transient('sps_remote_notice_cache_v2');

    if (false === $notice_data) {
        $response = wp_remote_get($remote_url, array('timeout' => 10));
        
        if (is_wp_error($response)) {
            return; // If there is a connection error, do not show anything
        }
        
        $body = wp_remote_retrieve_body($response);
        $notice_data = json_decode($body, true);
        
        // Save the response for 12 hours
        if ($notice_data && is_array($notice_data)) {
            set_transient('sps_remote_notice_cache_v2', $notice_data, 12 * HOUR_IN_SECONDS);
        }
    }

    // If the JSON says "false" or is empty, abort
    if (empty($notice_data['show_notice']) || $notice_data['show_notice'] !== true) {
        return;
    }

    // Verify target_version: only show if it is "free" or "all"
    $target_version = isset($notice_data['target_version']) ? $notice_data['target_version'] : 'free';
    if (!in_array($target_version, ['free', 'all'])) {
        return;
    }

    $notice_id = sanitize_key($notice_data['id']);
    $user_id = get_current_user_id();

    // Check if the user has already clicked the "X" for this specific ID
    if (get_user_meta($user_id, 'sps_ignore_notice_' . $notice_id, true)) {
        return;
    }

    // Render the invasive notice using the WordPress standard (is-dismissible)
    echo '<div class="notice notice-info is-dismissible" id="sps-dynamic-notice" data-notice-id="' . esc_attr($notice_id) . '">';
    echo '<p>' . wp_kses_post($notice_data['message']) . '</p>';
    echo '</div>';
    
    // Script to make the "X" button work and save the preference in the database
    ?>
    <script>
    jQuery(document).ready(function($) {
        $(document).on('click', '#sps-dynamic-notice .notice-dismiss', function() {
            var noticeId = $('#sps-dynamic-notice').data('notice-id');
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'sps_dismiss_remote_notice',
                    notice_id: noticeId,
                    security: '<?php echo wp_create_nonce("sps_dismiss_notice_nonce"); ?>'
                }
            });
        });
    });
    </script>
    <?php
}

// 2. Handle the event when the user closes (discards) the notice
add_action('wp_ajax_sps_dismiss_remote_notice', 'sps_dismiss_remote_notice_handler');
function sps_dismiss_remote_notice_handler() {
    // Verify security nonce
    if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'sps_dismiss_notice_nonce')) {
        wp_die('Security check failed');
    }

    if (isset($_POST['notice_id'])) {
        $notice_id = sanitize_key($_POST['notice_id']);
        $user_id = get_current_user_id();
        // Save in the database that this user no longer wants to see this notice
        update_user_meta($user_id, 'sps_ignore_notice_' . $notice_id, true);
    }
    wp_die();
}
