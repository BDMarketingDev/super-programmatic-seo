<?php
/**
 * Campaign Edit Page for Super Programmatic SEO FREE
 * 
 * Renders the add/edit campaign form (without template selection)
 *
 * @package Super_Programmatic_SEO
 * @author  Defin Azul Dev Team
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Handle campaign form submission (called early via admin_init)
 */
add_action('admin_init', 'super_programmatic_seo_handle_campaign_form_submission', 1);
function super_programmatic_seo_handle_campaign_form_submission() {
    // Only process if form was submitted
    // Check for both possible button names (submit_button can generate different names)
    $form_submitted = isset($_POST['save_campaign']) || isset($_POST['submit']);
    $nonce_present = isset($_POST['super_programmatic_seo_campaign_nonce']);
    
    if (!$form_submitted || !$nonce_present) {
        return;
    }
    
    // Verify nonce early to prevent any processing if invalid
    if (!check_admin_referer('super_programmatic_seo_save_campaign', 'super_programmatic_seo_campaign_nonce')) {
        wp_die(__('Security check failed. Please try again.', 'super-programmatic-seo'));
    }
    
    // Verify user permissions
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }
    
    // Get and sanitize form data
    $campaign_id = isset($_POST['campaign_id']) ? intval($_POST['campaign_id']) : 0;
    $name = isset($_POST['campaign_name']) ? sanitize_text_field($_POST['campaign_name']) : '';
    $keywords = isset($_POST['keywords']) ? sanitize_textarea_field($_POST['keywords']) : '';
    
    // Debug logging
    error_log('SPS FREE Campaigns: Form submission received - Campaign ID: ' . $campaign_id . ', Name: ' . substr($name, 0, 50) . ', Keywords length: ' . strlen($keywords));
    
    // Validate and filter keywords
    $keywords_array = explode("\n", $keywords);
    $keywords_array = array_filter(array_map('trim', $keywords_array));
    $keywords_count = count($keywords_array);
    
    // Store error messages in transient for display after redirect
    $redirect_url = admin_url('admin.php?page=super-programmatic-seo-campaigns');
    
    if (empty(trim($name))) {
        set_transient('super_programmatic_seo_campaign_error', __('Campaign name is required.', 'super-programmatic-seo'), 30);
        error_log('SPS FREE Campaigns: Validation failed - Campaign name is empty');
        if (ob_get_level()) ob_end_clean();
        wp_safe_redirect($redirect_url);
        exit;
    }
    
    if ($keywords_count === 0) {
        set_transient('super_programmatic_seo_campaign_error', __('Please enter at least one keyword or article title.', 'super-programmatic-seo'), 30);
        error_log('SPS FREE Campaigns: Validation failed - No keywords provided');
        if (ob_get_level()) ob_end_clean();
        wp_safe_redirect($redirect_url);
        exit;
    }
    
    // Validate keywords count (max 100)
    if ($keywords_count > 100) {
        set_transient('super_programmatic_seo_campaign_error', __('Maximum 100 keywords allowed.', 'super-programmatic-seo'), 30);
        error_log('SPS FREE Campaigns: Validation failed - Too many keywords (' . $keywords_count . ')');
        if (ob_get_level()) ob_end_clean();
        wp_safe_redirect($redirect_url);
        exit;
    }
    
    // Reconstruct keywords string from filtered array (in case of extra whitespace)
    $keywords = implode("\n", $keywords_array);
    
    // FREE VERSION: Only allow one campaign at a time
    // Check if there's already an existing campaign (not completed or failed)
    $existing_campaigns = super_programmatic_seo_get_all_campaigns();
    $has_active_campaign = false;
    
    foreach ($existing_campaigns as $existing) {
        // Skip the current campaign if editing
        if ($campaign_id && isset($existing['id']) && $existing['id'] == $campaign_id) {
            continue;
        }
        
        // Check if campaign is active (not completed or failed)
        $existing_status = $existing['status'] ?? 'draft';
        if ($existing_status !== 'completed' && $existing_status !== 'failed') {
            $has_active_campaign = true;
            break;
        }
    }
    
    // If creating a new campaign and there's already an active one, block it
    if (!$campaign_id && $has_active_campaign) {
        set_transient('super_programmatic_seo_campaign_error', __('You can only have one campaign at a time in the FREE version. Please complete or delete your current campaign before creating a new one.', 'super-programmatic-seo'), 30);
        error_log('SPS FREE Campaigns: Blocked new campaign creation - Active campaign exists');
        if (ob_get_level()) ob_end_clean();
        wp_safe_redirect($redirect_url);
        exit;
    }
    
    // Determine status: if new campaign, start as 'running', if editing, keep current status
    if ($campaign_id) {
        // Editing existing campaign - preserve current status
        $existing_campaign = super_programmatic_seo_get_campaign($campaign_id);
        $status = $existing_campaign['status'] ?? 'draft';
    } else {
        // New campaign - start as 'running'
        $status = 'running';
    }
    
    $result = super_programmatic_seo_save_campaign($campaign_id, $name, $keywords, $status);
    
    // Prepare redirect URL
    $redirect_url = admin_url('admin.php?page=super-programmatic-seo-campaigns');
    
    if ($result['success']) {
        set_transient('super_programmatic_seo_campaign_success', __('Campaign saved successfully!', 'super-programmatic-seo'), 30);
        error_log('SPS FREE Campaigns: Campaign saved successfully, redirecting to: ' . $redirect_url);
    } else {
        $error_msg = $result['message'] ?? __('Error saving campaign.', 'super-programmatic-seo');
        set_transient('super_programmatic_seo_campaign_error', $error_msg, 30);
        error_log('SPS FREE Campaigns: Campaign save failed - ' . $error_msg);
    }
    
    // Ensure no output before redirect
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Perform redirect
    wp_safe_redirect($redirect_url);
    exit;
}

/**
 * Render campaign edit page
 */
function super_programmatic_seo_render_campaigns_edit_page($campaign_id = 0) {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }
    
    $campaign = $campaign_id ? super_programmatic_seo_get_campaign($campaign_id) : null;
    
    // Display success/error messages from transient
    $success_message = get_transient('super_programmatic_seo_campaign_success');
    $error_message = get_transient('super_programmatic_seo_campaign_error');
    
    if ($success_message) {
        delete_transient('super_programmatic_seo_campaign_success');
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($success_message) . '</p></div>';
    }
    
    if ($error_message) {
        delete_transient('super_programmatic_seo_campaign_error');
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($error_message) . '</p></div>';
    }
    
    $name = $campaign ? $campaign['name'] : '';
    $keywords = $campaign ? $campaign['keywords'] : '';
    
    // Get monthly usage
    $monthly_usage = super_programmatic_seo_get_monthly_usage();
    $monthly_limit = 20;
    $remaining = $monthly_limit - $monthly_usage;
    
    // FREE VERSION: Check if there's already an active campaign (for new campaigns only)
    $has_active_campaign = false;
    if (!$campaign_id) {
        $existing_campaigns = super_programmatic_seo_get_all_campaigns();
        foreach ($existing_campaigns as $existing) {
            $existing_status = $existing['status'] ?? 'draft';
            if ($existing_status !== 'completed' && $existing_status !== 'failed') {
                $has_active_campaign = true;
                break;
            }
        }
    }
    ?>
    <div class="wrap">
        <h1><?php echo $campaign_id ? esc_html__('Edit Campaign', 'super-programmatic-seo') : esc_html__('Add New Campaign', 'super-programmatic-seo'); ?></h1>
        
        <div class="notice notice-info">
            <p>
                <strong><?php esc_html_e('Monthly Usage:', 'super-programmatic-seo'); ?></strong>
                <span style="color: <?php echo $monthly_usage >= $monthly_limit ? '#d63638' : '#00a32a'; ?>; font-weight: bold;">
                    <?php echo esc_html($monthly_usage); ?>/<?php echo esc_html($monthly_limit); ?>
                </span>
                <?php if ($remaining > 0): ?>
                    <span style="color: #666;">(<?php echo esc_html($remaining); ?> <?php esc_html_e('remaining', 'super-programmatic-seo'); ?>)</span>
                <?php endif; ?>
            </p>
            <p>
                <?php esc_html_e('Campaigns will generate articles automatically, 1 every 30 minutes, using the same logic as Easy Article.', 'super-programmatic-seo'); ?>
            </p>
        </div>
        
        <?php if ($has_active_campaign): ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php esc_html_e('Active Campaign Exists!', 'super-programmatic-seo'); ?></strong>
                    <?php esc_html_e('In the FREE version, you can only have one campaign at a time. Please complete or delete your current campaign before creating a new one.', 'super-programmatic-seo'); ?>
                </p>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-campaigns'); ?>" class="button button-primary">
                        <?php esc_html_e('View Current Campaign', 'super-programmatic-seo'); ?>
                    </a>
                </p>
            </div>
        <?php endif; ?>
        
        <?php if ($monthly_usage >= $monthly_limit): ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php esc_html_e('Monthly limit reached!', 'super-programmatic-seo'); ?></strong>
                    <?php esc_html_e('You cannot create new campaigns until next month or upgrade to PRO.', 'super-programmatic-seo'); ?>
                </p>
            </div>
        <?php endif; ?>
        
        <form method="post" action="" id="super-programmatic-seo-campaign-form">
            <?php wp_nonce_field('super_programmatic_seo_save_campaign', 'super_programmatic_seo_campaign_nonce'); ?>
            <input type="hidden" name="campaign_id" value="<?php echo esc_attr($campaign_id); ?>" />
            <input type="hidden" name="page" value="super-programmatic-seo-campaigns" />
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="campaign_name"><?php esc_html_e('Campaign Name', 'super-programmatic-seo'); ?> *</label>
                    </th>
                    <td>
                        <input type="text" name="campaign_name" id="campaign_name" class="regular-text" value="<?php echo esc_attr($name); ?>" required />
                        <p class="description"><?php esc_html_e('Enter a descriptive name for this campaign.', 'super-programmatic-seo'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="keywords"><?php esc_html_e('Keywords / Article Titles', 'super-programmatic-seo'); ?> *</label>
                    </th>
                    <td>
                        <textarea name="keywords" id="keywords" rows="15" class="large-text" required><?php echo esc_textarea($keywords); ?></textarea>
                        <p class="description">
                            <?php esc_html_e('Enter one keyword or article title per line (maximum 100). Each keyword will become an article headline.', 'super-programmatic-seo'); ?>
                            <br>
                            <strong><?php esc_html_e('Example:', 'super-programmatic-seo'); ?></strong>
                            <br>
                            <code>Best WordPress SEO Plugins</code><br>
                            <code>How to Optimize Images for SEO</code><br>
                            <code>WordPress Speed Optimization Guide</code>
                        </p>
                        <p id="keyword-count" style="margin-top: 10px; font-weight: bold; color: #666;">
                            <?php
                            if (!empty($keywords)) {
                                $keywords_array = explode("\n", $keywords);
                                $keywords_array = array_filter(array_map('trim', $keywords_array));
                                $count = count($keywords_array);
                                echo esc_html($count) . ' ' . esc_html__('Keywords / Article Titles entered', 'super-programmatic-seo');
                            } else {
                                echo '0 ' . esc_html__('Keywords / Article Titles entered', 'super-programmatic-seo');
                            }
                            ?>
                        </p>
                    </td>
                </tr>
            </table>
            
            <div class="notice notice-info" style="margin: 20px 0;">
                <p>
                    <?php esc_html_e('Campaigns generate 1 article every 30 minutes automatically. Articles use the same generation logic as Easy Article.', 'super-programmatic-seo'); ?>
                </p>
            </div>
            
            <p class="submit" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                <?php if (!$campaign_id && ($has_active_campaign || $monthly_usage >= $monthly_limit)): ?>
                    <input type="submit" name="save_campaign" class="button button-primary" value="<?php esc_attr_e('Start campaign', 'super-programmatic-seo'); ?>" disabled style="font-size: 14px; padding: 8px 16px; height: auto; opacity: 0.5; cursor: not-allowed;">
                <?php else: ?>
                    <input type="submit" name="save_campaign" id="save_campaign" class="button button-primary" value="<?php esc_attr_e('Start campaign', 'super-programmatic-seo'); ?>" style="font-size: 14px; padding: 8px 16px; height: auto; min-width: 120px;">
                <?php endif; ?>
                <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-campaigns'); ?>" class="button" style="margin-left: 10px;">
                    <?php esc_html_e('Cancel', 'super-programmatic-seo'); ?>
                </a>
            </p>
        </form>
    </div>
    
    <style>
    .wrap .submit {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        margin-top: 20px !important;
        padding-top: 20px !important;
        border-top: 1px solid #ddd !important;
        clear: both;
    }
    .wrap .submit input[type="submit"] {
        display: inline-block !important;
        visibility: visible !important;
        opacity: 1 !important;
        font-size: 14px !important;
        padding: 8px 16px !important;
        height: auto !important;
        min-width: 120px !important;
        background: #0073aa !important;
        color: white !important;
        border: 1px solid #0073aa !important;
        cursor: pointer !important;
    }
    .wrap .submit input[type="submit"]:hover {
        background: #005a87 !important;
        border-color: #005a87 !important;
    }
    .wrap .submit .button {
        display: inline-block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Update keyword count
        $('#keywords').on('input', function() {
            var keywords = $(this).val().split('\n');
            keywords = keywords.filter(function(k) {
                return k.trim().length > 0;
            });
            var count = keywords.length;
            $('#keyword-count').text(count + ' <?php echo esc_js(__('Keywords / Article Titles entered', 'super-programmatic-seo')); ?>');
            
            if (count > 100) {
                $('#keyword-count').css('color', '#d63638').text(count + ' <?php echo esc_js(__('Keywords / Article Titles entered (Maximum 100 allowed)', 'super-programmatic-seo')); ?>');
            } else {
                $('#keyword-count').css('color', '#666');
            }
        });
    });
    </script>
    <?php
}

