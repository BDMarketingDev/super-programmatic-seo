<?php
/**
 * Campaigns Management for Super Programmatic SEO FREE
 * @package Super_Programmatic_SEO
 * @author  Defin Azul Dev Team
 */

if (!defined('ABSPATH')) {
    exit;
}

// Include Easy Article functions
require_once SUPER_PROGRAMMATIC_SEO_DIR . 'includes/easy-article.php';

/**
 * Render the campaigns page
 */
function super_programmatic_seo_render_campaigns_page() {
    // Check capabilities
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }
    
    // Handle actions
    $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
    $campaign_id = isset($_GET['campaign_id']) ? intval($_GET['campaign_id']) : 0;
    
    if ($action === 'edit' || $action === 'add') {
        // campaigns-edit.php is now loaded early in programmatic-seo.php
        // so the admin_init hook registers in time for form processing
        super_programmatic_seo_render_campaigns_edit_page($campaign_id);
        return;
    }
    
    if ($action === 'delete' && $campaign_id && check_admin_referer('delete_campaign_' . $campaign_id)) {
        super_programmatic_seo_delete_campaign($campaign_id);
        wp_redirect(admin_url('admin.php?page=super-programmatic-seo-campaigns'));
        exit;
    }
    
    // Get all campaigns
    $campaigns = super_programmatic_seo_get_all_campaigns();
    
    // Get monthly usage
    $monthly_usage = super_programmatic_seo_get_monthly_usage();
    $monthly_limit = 20;
    $remaining = $monthly_limit - $monthly_usage;
    
    // Display success/error messages from transient
    $success_message = get_transient('super_programmatic_seo_campaign_success');
    $error_message = get_transient('super_programmatic_seo_campaign_error');
    
    if ($success_message) {
        delete_transient('super_programmatic_seo_campaign_success');
    }
    
    if ($error_message) {
        delete_transient('super_programmatic_seo_campaign_error');
    }
    
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Campaigns', 'super-programmatic-seo'); ?></h1>
        
        <?php if ( function_exists( 'sps_render_registration_card' ) ) { sps_render_registration_card(); } ?>
        
        <?php if ($success_message): ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html($success_message); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="notice notice-error is-dismissible">
                <p><?php echo esc_html($error_message); ?></p>
            </div>
        <?php endif; ?>
        
        <div class="notice notice-info" style="margin: 20px 0;">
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
                <?php esc_html_e('Campaigns generate articles automatically, 1 every 30 minutes, up to your monthly limit of 20 articles.', 'super-programmatic-seo'); ?>
                <br>
                <strong><?php esc_html_e('FREE Version:', 'super-programmatic-seo'); ?></strong>
                <?php esc_html_e('You can only have one campaign at a time. Complete or delete your current campaign to create a new one.', 'super-programmatic-seo'); ?>
            </p>
        </div>
        
        <?php if ($monthly_usage >= $monthly_limit): ?>
            <div class="notice notice-warning">
                <p>
                    <strong><?php esc_html_e('Monthly limit reached!', 'super-programmatic-seo'); ?></strong>
                    <?php esc_html_e('You have reached your monthly limit of 20 articles. Upgrade to PRO for 300 articles per month.', 'super-programmatic-seo'); ?>
                    <a href="https://superprogrammaticseo.ai/pricing" target="_blank" class="button button-primary" style="margin-left: 10px;">
                        <?php esc_html_e('Upgrade to PRO', 'super-programmatic-seo'); ?>
                    </a>
                </p>
            </div>
        <?php endif; ?>
        
        <?php
        // FREE VERSION: Check if there's already an active campaign
        $has_active_campaign = false;
        foreach ($campaigns as $camp) {
            $camp_status = $camp['status'] ?? 'draft';
            if ($camp_status !== 'completed' && $camp_status !== 'failed') {
                $has_active_campaign = true;
                break;
            }
        }
        ?>
        
        <div style="margin: 20px 0;">
            <?php if ($has_active_campaign): ?>
                <div class="notice notice-info" style="display: inline-block; margin: 0;">
                    <p style="margin: 0;">
                        <strong><?php esc_html_e('FREE Version Limitation:', 'super-programmatic-seo'); ?></strong>
                        <?php esc_html_e('You can only have one campaign at a time. Complete or delete your current campaign to create a new one.', 'super-programmatic-seo'); ?>
                    </p>
                </div>
            <?php else: ?>
                <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-campaigns&action=add'); ?>" class="button button-primary">
                    <?php esc_html_e('Add New Campaign', 'super-programmatic-seo'); ?>
                </a>
            <?php endif; ?>
        </div>
        
        <?php if (empty($campaigns)): ?>
            <div class="notice notice-info">
                <p><?php esc_html_e('No campaigns found. Create your first campaign to start generating articles automatically.', 'super-programmatic-seo'); ?></p>
            </div>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Campaign Name', 'super-programmatic-seo'); ?></th>
                        <th><?php esc_html_e('Articles', 'super-programmatic-seo'); ?></th>
                        <th><?php esc_html_e('Progress', 'super-programmatic-seo'); ?></th>
                        <th><?php esc_html_e('Status', 'super-programmatic-seo'); ?></th>
                        <th><?php esc_html_e('Actions', 'super-programmatic-seo'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($campaigns as $campaign): ?>
                        <?php
                        $keywords_array = explode("\n", $campaign['keywords']);
                        $keywords_array = array_filter(array_map('trim', $keywords_array));
                        $total_keywords = count($keywords_array);
                        $generated = intval($campaign['generated_count'] ?? 0);
                        $percentage = $total_keywords > 0 ? round(($generated / $total_keywords) * 100) : 0;
                        $status = $campaign['status'] ?? 'draft';
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($campaign['name']); ?></strong>
                            </td>
                            <td>
                                <?php echo esc_html($total_keywords); ?> <?php esc_html_e('articles', 'super-programmatic-seo'); ?>
                            </td>
                            <td>
                                <div class="sps-campaign-progress-wrapper" data-campaign-id="<?php echo esc_attr($campaign['id']); ?>" data-status="<?php echo esc_attr($status); ?>" style="display: flex; flex-direction: column; gap: 8px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div style="width: 100px; height: 20px; background: #f0f0f0; border-radius: 10px; overflow: hidden;">
                                            <div class="sps-progress-bar-fill" style="width: <?php echo esc_attr($percentage); ?>%; height: 100%; background: <?php echo $percentage == 100 ? '#00a32a' : '#2271b1'; ?>; transition: width 0.3s;"></div>
                                        </div>
                                        <span>
                                            <strong><?php echo esc_html($generated); ?>/<?php echo esc_html($total_keywords); ?></strong>
                                            <span style="color: #666;">(<?php echo esc_html($percentage); ?>%)</span>
                                        </span>
                                    </div>
                                    <?php if ($status === 'running'): ?>
                                        <div class="sps-typing-text" style="color: #00a32a; font-family: monospace; font-size: 13px; min-height: 20px; margin-top: 4px; word-wrap: break-word; overflow-wrap: break-word; max-width: 100%;">
                                            <?php
                                            if ($generated < $total_keywords) {
                                                $next_keyword = $keywords_array[$generated] ?? '';
                                                $typing_text = sprintf(__('Generating article: %s...', 'super-programmatic-seo'), esc_html($next_keyword));
                                                echo '<span class="typing-content">' . esc_html($typing_text) . '</span>';
                                            } else {
                                                echo '<span class="typing-content">' . esc_html__('Campaign completed!', 'super-programmatic-seo') . '</span>';
                                            }
                                            ?>
                                        </div>
                                        <?php
                                        // Calculate next article time - show timer if campaign has pending articles
                                        if ($generated < $total_keywords):
                                            // Get last article time, or use current time if not set (for new campaigns)
                                            $last_article_time = $campaign['last_article_time'] ?? null;
                                            
                                            if ($last_article_time) {
                                                $last_timestamp = strtotime($last_article_time);
                                                $next_article_timestamp = $last_timestamp + (30 * 60); // 30 minutes in seconds
                                            } else {
                                                // If no last_article_time, use created_at or current time as base
                                                $base_time = $campaign['created_at'] ?? current_time('mysql');
                                                $base_timestamp = strtotime($base_time);
                                                $next_article_timestamp = $base_timestamp + (30 * 60);
                                            }
                                            
                                            $current_timestamp = current_time('timestamp');
                                            $time_remaining = max(0, $next_article_timestamp - $current_timestamp);
                                            
                                            // Format initial time display
                                            $hours = floor($time_remaining / 3600);
                                            $minutes = floor(($time_remaining % 3600) / 60);
                                            $seconds = $time_remaining % 60;
                                            $initial_time = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
                                        ?>
                                        <div class="sps-next-article-timer" 
                                             data-campaign-id="<?php echo esc_attr($campaign['id']); ?>"
                                             data-next-time="<?php echo esc_attr($next_article_timestamp); ?>"
                                             style="margin-top: 8px;">
                                            <div style="color: #666; font-size: 12px; margin-bottom: 4px;">
                                                <?php esc_html_e('Next article will start in:', 'super-programmatic-seo'); ?>
                                            </div>
                                            <div style="color: #2271b1; font-size: 16px; font-weight: bold; font-family: 'Courier New', monospace; letter-spacing: 1px;">
                                                <span class="timer-countdown"><?php echo esc_html($initial_time); ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    <?php elseif ($status === 'completed'): ?>
                                        <div style="color: #2271b1; font-size: 13px; margin-top: 4px;">
                                            <?php esc_html_e('✓ All articles generated', 'super-programmatic-seo'); ?>
                                        </div>
                                    <?php elseif ($status === 'paused'): ?>
                                        <div style="color: #d63638; font-size: 13px; margin-top: 4px;">
                                            <?php esc_html_e('⏸ Campaign paused', 'super-programmatic-seo'); ?>
                                        </div>
                                    <?php elseif ($status === 'failed'): ?>
                                        <div style="color: #d63638; font-size: 13px; margin-top: 4px;">
                                            <?php esc_html_e('❌ Campaign failed', 'super-programmatic-seo'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $status_labels = [
                                    'draft' => __('Draft', 'super-programmatic-seo'),
                                    'queued' => __('Queued', 'super-programmatic-seo'),
                                    'running' => __('Running', 'super-programmatic-seo'),
                                    'paused' => __('Paused', 'super-programmatic-seo'),
                                    'completed' => __('Completed', 'super-programmatic-seo'),
                                    'failed' => __('Failed', 'super-programmatic-seo')
                                ];
                                $status_colors = [
                                    'draft' => '#666',
                                    'queued' => '#f0b849',
                                    'running' => '#00a32a',
                                    'paused' => '#d63638',
                                    'completed' => '#2271b1',
                                    'failed' => '#d63638'
                                ];
                                
                                $label = $status_labels[$status] ?? $status;
                                $color = $status_colors[$status] ?? '#666';
                                ?>
                                <span style="color: <?php echo esc_attr($color); ?>; font-weight: bold;">
                                    <?php echo esc_html($label); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-campaigns&action=edit&campaign_id=' . $campaign['id']); ?>" class="button button-small">
                                    <?php esc_html_e('Edit', 'super-programmatic-seo'); ?>
                                </a>
                                <?php if ($status === 'draft' || $status === 'paused'): ?>
                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=super-programmatic-seo-campaigns&action=start&campaign_id=' . $campaign['id']), 'start_campaign_' . $campaign['id']); ?>" class="button button-small button-primary">
                                        <?php esc_html_e('Start', 'super-programmatic-seo'); ?>
                                    </a>
                                <?php elseif ($status === 'queued'): ?>
                                    <span class="button button-small" style="opacity: 0.6; cursor: not-allowed;">
                                        <?php esc_html_e('In Queue', 'super-programmatic-seo'); ?>
                                    </span>
                                <?php elseif ($status === 'running'): ?>
                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=super-programmatic-seo-campaigns&action=pause&campaign_id=' . $campaign['id']), 'pause_campaign_' . $campaign['id']); ?>" class="button button-small">
                                        <?php esc_html_e('Pause', 'super-programmatic-seo'); ?>
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=super-programmatic-seo-campaigns&action=delete&campaign_id=' . $campaign['id']), 'delete_campaign_' . $campaign['id']); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this campaign?', 'super-programmatic-seo'); ?>');">
                                    <?php esc_html_e('Delete', 'super-programmatic-seo'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    
    <style>
    /* Ensure Progress column allows text wrapping */
    .wp-list-table td:nth-child(3) {
        min-width: 300px;
        max-width: 500px;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .sps-typing-text {
        position: relative;
        display: block;
        width: 100%;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .sps-typing-text .typing-content {
        display: inline-block;
        animation: typing 3s steps(50, end), blink-caret 0.75s step-end infinite;
        border-right: 2px solid #00a32a;
        word-wrap: break-word;
        overflow-wrap: break-word;
        max-width: 100%;
        white-space: normal;
    }
    
    @keyframes typing {
        from { 
            width: 0; 
        }
        to { 
            width: 100%; 
        }
    }
    
    @keyframes blink-caret {
        from, to { 
            border-color: transparent; 
        }
        50% { 
            border-color: #00a32a; 
        }
    }
    
    /* Remove animation when not running */
    .sps-campaign-progress-wrapper[data-status]:not([data-status="running"]) .sps-typing-text .typing-content {
        animation: none;
        border-right: none;
        width: auto;
        white-space: normal;
    }
    
    /* Ensure progress wrapper allows wrapping */
    .sps-campaign-progress-wrapper {
        max-width: 100%;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    /* Timer styles */
    .sps-next-article-timer {
        padding: 8px 12px;
        background: #f0f6fc;
        border-left: 3px solid #2271b1;
        border-radius: 3px;
        margin-top: 8px;
    }
    
    .sps-next-article-timer .timer-countdown {
        color: #2271b1;
        font-family: 'Courier New', monospace;
        font-size: 16px;
        font-weight: bold;
        letter-spacing: 1px;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Initialize typing animation for running campaigns
        function initTypingAnimation() {
            $('.sps-campaign-progress-wrapper[data-status="running"] .sps-typing-text .typing-content').each(function() {
                var $content = $(this);
                var text = $content.text();
                
                // Reset animation
                $content.css({
                    'width': '0',
                    'animation': 'none'
                });
                
                // Trigger animation
                setTimeout(function() {
                    $content.css({
                        'width': 'auto',
                        'animation': 'typing 3s steps(50, end), blink-caret 0.75s step-end infinite'
                    });
                }, 100);
            });
        }
        
        // Update countdown timer
        function updateCountdownTimer() {
            $('.sps-next-article-timer').each(function() {
                var $timer = $(this);
                var nextTimestamp = parseInt($timer.data('next-time'));
                var currentTimestamp = Math.floor(Date.now() / 1000);
                var timeRemaining = Math.max(0, nextTimestamp - currentTimestamp);
                
                if (timeRemaining <= 0) {
                    $timer.html('<div style="color: #00a32a; font-size: 12px; font-weight: bold;"><?php echo esc_js(__('Generating next article...', 'super-programmatic-seo')); ?></div>');
                    // Reload page after 5 seconds to show updated progress
                    setTimeout(function() {
                        location.reload();
                    }, 5000);
                    return;
                }
                
                // Format time as HH:MM:SS
                var hours = Math.floor(timeRemaining / 3600);
                var minutes = Math.floor((timeRemaining % 3600) / 60);
                var seconds = timeRemaining % 60;
                
                var timeString = 
                    String(hours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0');
                
                $timer.find('.timer-countdown').text(timeString);
            });
        }
        
        // Update progress every 30 seconds for running campaigns
        function updateCampaignProgress() {
            $('.sps-campaign-progress-wrapper[data-status="running"]').each(function() {
                var $wrapper = $(this);
                var campaignId = $wrapper.data('campaign-id');
                
                // Reload progress via AJAX if needed (for future implementation)
                // For now, just refresh the animation
                initTypingAnimation();
            });
        }
        
        // Initialize on page load
        initTypingAnimation();
        updateCountdownTimer();
        
        // Update timer every second
        setInterval(updateCountdownTimer, 1000);
        
        // Update progress every 30 seconds
        setInterval(updateCampaignProgress, 30000);
    });
    </script>
    <?php
}

/**
 * Get all campaigns
 */
function super_programmatic_seo_get_all_campaigns() {
    $campaigns = get_option('super_programmatic_seo_campaigns', []);
    if (!is_array($campaigns)) {
        return [];
    }
    return $campaigns;
}

/**
 * Get campaign by ID
 */
function super_programmatic_seo_get_campaign($campaign_id) {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    foreach ($campaigns as $campaign) {
        if (isset($campaign['id']) && $campaign['id'] == $campaign_id) {
            return $campaign;
        }
    }
    return null;
}

/**
 * Save campaign
 */
function super_programmatic_seo_save_campaign($campaign_id, $name, $keywords, $status = 'draft') {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    
    // Validate inputs
    if (empty(trim($name))) {
        return ['success' => false, 'message' => __('Campaign name is required.', 'super-programmatic-seo')];
    }
    
    // Validate keywords (max 100)
    $keywords_array = explode("\n", $keywords);
    $keywords_array = array_filter(array_map('trim', $keywords_array));
    $keywords_count = count($keywords_array);
    
    if ($keywords_count === 0) {
        return ['success' => false, 'message' => __('Please enter at least one keyword or article title.', 'super-programmatic-seo')];
    }
    
    if ($keywords_count > 100) {
        return ['success' => false, 'message' => __('Maximum 100 keywords allowed.', 'super-programmatic-seo')];
    }
    
    // Reconstruct keywords string from filtered array
    $keywords = implode("\n", $keywords_array);
    
    if ($campaign_id) {
        // Update existing
        $campaign_found = false;
        foreach ($campaigns as &$campaign) {
            if (isset($campaign['id']) && $campaign['id'] == $campaign_id) {
                $old_keywords = $campaign['keywords'] ?? '';
                $old_status = $campaign['status'] ?? 'draft';
                $campaign['name'] = sanitize_text_field($name);
                $campaign['keywords'] = sanitize_textarea_field($keywords);
                $campaign['status'] = sanitize_text_field($status);
                $campaign['updated_at'] = current_time('mysql');
                
                // If keywords changed and campaign was completed, reset to running if not all articles are done
                if ($old_keywords !== $keywords && $old_status === 'completed') {
                    $keywords_array = explode("\n", $keywords);
                    $keywords_array = array_filter(array_map('trim', $keywords_array));
                    $total = count($keywords_array);
                    $generated = intval($campaign['generated_count'] ?? 0);
                    
                    // If more keywords added or not all generated, change status back to running
                    if ($generated < $total) {
                        $campaign['status'] = 'running';
                        error_log('SPS FREE Campaigns: Campaign ' . $campaign_id . ' status changed from completed to running (new keywords added: ' . $generated . '/' . $total . ')');
                    }
                }
                
                $campaign_found = true;
                break;
            }
        }
        
        if ($campaign_found) {
            update_option('super_programmatic_seo_campaigns', $campaigns);
            error_log('SPS FREE Campaigns: Campaign ' . $campaign_id . ' updated successfully');
            return ['success' => true, 'campaign_id' => $campaign_id];
        } else {
            error_log('SPS FREE Campaigns: ERROR - Campaign ' . $campaign_id . ' not found for update');
            return ['success' => false, 'message' => __('Campaign not found.', 'super-programmatic-seo')];
        }
    } else {
        // Create new - generate unique ID
        // Use microtime to ensure uniqueness even if created in same second
        $new_id = (int)(microtime(true) * 1000000); // Microseconds timestamp
        
        // Ensure ID is unique (in case of collision)
        $existing_ids = array_column($campaigns, 'id');
        while (in_array($new_id, $existing_ids)) {
            $new_id++;
        }
        
        $new_campaign = [
            'id' => $new_id,
            'name' => sanitize_text_field($name),
            'keywords' => sanitize_textarea_field($keywords),
            'status' => sanitize_text_field($status),
            'generated_count' => 0,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ];
        
        // Set last_article_time if starting immediately (status = 'running')
        if ($status === 'running') {
            $new_campaign['last_article_time'] = current_time('mysql');
        }
        
        $campaigns[] = $new_campaign;
        update_option('super_programmatic_seo_campaigns', $campaigns);
        
        // Verify the campaign was saved by retrieving it
        $saved_campaigns = get_option('super_programmatic_seo_campaigns', []);
        $campaign_found = false;
        foreach ($saved_campaigns as $saved_campaign) {
            if (isset($saved_campaign['id']) && $saved_campaign['id'] == $new_id) {
                $campaign_found = true;
                break;
            }
        }
        
        if ($campaign_found) {
            return ['success' => true, 'campaign_id' => $new_id];
        } else {
            return ['success' => false, 'message' => __('Failed to save campaign to database.', 'super-programmatic-seo')];
        }
    }
    
    return ['success' => false, 'message' => __('Error saving campaign.', 'super-programmatic-seo')];
}

/**
 * Delete campaign
 */
function super_programmatic_seo_delete_campaign($campaign_id) {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    $campaigns = array_filter($campaigns, function($campaign) use ($campaign_id) {
        return !(isset($campaign['id']) && $campaign['id'] == $campaign_id);
    });
    update_option('super_programmatic_seo_campaigns', array_values($campaigns));
}

/**
 * Update campaign status
 */
function super_programmatic_seo_update_campaign_status($campaign_id, $status) {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    foreach ($campaigns as &$campaign) {
        if (isset($campaign['id']) && $campaign['id'] == $campaign_id) {
            $campaign['status'] = sanitize_text_field($status);
            $campaign['updated_at'] = current_time('mysql');
            update_option('super_programmatic_seo_campaigns', $campaigns);
            return true;
        }
    }
    return false;
}

/**
 * Get running campaign
 */
function super_programmatic_seo_get_running_campaign() {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    foreach ($campaigns as $campaign) {
        if (isset($campaign['status']) && $campaign['status'] === 'running') {
            return $campaign;
        }
    }
    return null;
}

/**
 * Get next queued campaign (first one in queue order)
 */
function super_programmatic_seo_get_next_queued_campaign() {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    $queued_campaigns = [];
    
    // Get all queued campaigns
    foreach ($campaigns as $campaign) {
        if (isset($campaign['status']) && $campaign['status'] === 'queued') {
            $queued_campaigns[] = $campaign;
        }
    }
    
    if (empty($queued_campaigns)) {
        return null;
    }
    
    // Sort by creation date (oldest first) to maintain queue order
    usort($queued_campaigns, function($a, $b) {
        $date_a = isset($a['created_at']) ? strtotime($a['created_at']) : (isset($a['id']) ? $a['id'] : 0);
        $date_b = isset($b['created_at']) ? strtotime($b['created_at']) : (isset($b['id']) ? $b['id'] : 0);
        return $date_a - $date_b;
    });
    
    // Return the first queued campaign
    return $queued_campaigns[0];
}

/**
 * Get next keyword from campaign
 */
function super_programmatic_seo_get_next_campaign_keyword($campaign_id) {
    $campaign = super_programmatic_seo_get_campaign($campaign_id);
    if (!$campaign) {
        return null;
    }
    
    // Explode, clean, filter empty, and re-index to ensure proper 0-based array
    $keywords_array = explode("\n", $campaign['keywords']);
    $keywords_array = array_map('trim', $keywords_array);
    $keywords_array = array_filter($keywords_array); // Remove empty values
    $keywords_array = array_values($keywords_array); // Re-index to ensure 0-based sequential array
    
    $generated = intval($campaign['generated_count'] ?? 0);
    $total = count($keywords_array);
    
    // Debug logging
    error_log('SPS FREE Campaigns: Get next keyword for campaign ' . $campaign_id . ' - Generated: ' . $generated . ' | Total: ' . $total);
    
    if ($generated >= $total || $total === 0) {
        error_log('SPS FREE Campaigns: Campaign ' . $campaign_id . ' has no more keywords (generated: ' . $generated . '/' . $total . ')');
        return null; // All keywords processed
    }
    
    // Verify index exists before returning
    if (!isset($keywords_array[$generated])) {
        error_log('SPS FREE Campaigns: ERROR - Index ' . $generated . ' does not exist in keywords array (total: ' . $total . ') for campaign ' . $campaign_id);
        return null;
    }
    
    return $keywords_array[$generated];
}

/**
 * Increment campaign generated count
 */
function super_programmatic_seo_increment_campaign_generated($campaign_id) {
    $campaigns = super_programmatic_seo_get_all_campaigns();
    $updated = false;
    foreach ($campaigns as &$campaign) {
        if (isset($campaign['id']) && $campaign['id'] == $campaign_id) {
            $current_count = intval($campaign['generated_count'] ?? 0);
            $campaign['generated_count'] = $current_count + 1;
            $campaign['updated_at'] = current_time('mysql');
            $campaign['last_article_time'] = current_time('mysql'); // Store last article generation time
            $updated = true;
            error_log('SPS FREE Campaigns: Incremented count for campaign ' . $campaign_id . ' from ' . $current_count . ' to ' . $campaign['generated_count']);
            break;
        }
    }
    
    if ($updated) {
        update_option('super_programmatic_seo_campaigns', $campaigns);
        
        // Clear WordPress object cache to ensure fresh data on next read
        wp_cache_delete('super_programmatic_seo_campaigns', 'options');
        
        return true;
    }
    
    error_log('SPS FREE Campaigns: ERROR - Could not find campaign ' . $campaign_id . ' to increment count');
    return false;
}

/**
 * Generate article from campaign
 */
function super_programmatic_seo_generate_article_from_campaign($campaign_id, $keyword) {
    // Check monthly limit
    $monthly_usage = super_programmatic_seo_get_monthly_usage();
    $monthly_limit = 20;
    
    if ($monthly_usage >= $monthly_limit) {
        return [
            'success' => false,
            'message' => __('Monthly limit of 20 articles reached.', 'super-programmatic-seo')
        ];
    }
    
    // Check configuration
    $config_status = super_programmatic_seo_check_configuration_status();
    if (!$config_status['all_complete']) {
        return [
            'success' => false,
            'message' => __('Plugin configuration incomplete. Please configure API key and company details.', 'super-programmatic-seo')
        ];
    }
    
    // Generate article using Easy Article function (saved as draft)
    $result = super_programmatic_seo_generate_easy_article($keyword, false);
    
    if ($result['success']) {
        // Increment monthly usage
        super_programmatic_seo_increment_monthly_usage();
        
        // Increment campaign count
        super_programmatic_seo_increment_campaign_generated($campaign_id);
        
        // Note: Completion check is handled in the cron handler (super_programmatic_seo_process_campaigns_handler)
        // This prevents race conditions and ensures single point of control for status changes
        error_log('SPS FREE Campaigns: Article generated successfully for campaign ' . $campaign_id);
    }
    
    return $result;
}

// Handle campaign actions
add_action('admin_init', 'super_programmatic_seo_handle_campaign_actions');
function super_programmatic_seo_handle_campaign_actions() {
    if (!isset($_GET['page']) || $_GET['page'] !== 'super-programmatic-seo-campaigns') {
        return;
    }
    
    $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
    $campaign_id = isset($_GET['campaign_id']) ? intval($_GET['campaign_id']) : 0;
    
    if ($action === 'start' && $campaign_id && check_admin_referer('start_campaign_' . $campaign_id)) {
        // FREE VERSION: Check if there's already a running campaign
        $running = super_programmatic_seo_get_running_campaign();
        if ($running && $running['id'] != $campaign_id) {
            set_transient('super_programmatic_seo_campaign_error', __('You can only have one campaign running at a time in the FREE version.', 'super-programmatic-seo'), 30);
            wp_redirect(admin_url('admin.php?page=super-programmatic-seo-campaigns'));
            exit;
        }
        
        // Set last_article_time when starting campaign (for timer calculation)
        $campaigns = super_programmatic_seo_get_all_campaigns();
        foreach ($campaigns as &$campaign) {
            if (isset($campaign['id']) && $campaign['id'] == $campaign_id) {
                // Only set if not already set (first time starting)
                if (empty($campaign['last_article_time'])) {
                    $campaign['last_article_time'] = current_time('mysql');
                }
                $campaign['status'] = 'running';
                $campaign['updated_at'] = current_time('mysql');
                update_option('super_programmatic_seo_campaigns', $campaigns);
                break;
            }
        }
        
        wp_redirect(admin_url('admin.php?page=super-programmatic-seo-campaigns'));
        exit;
    }
    
    if ($action === 'pause' && $campaign_id && check_admin_referer('pause_campaign_' . $campaign_id)) {
        super_programmatic_seo_update_campaign_status($campaign_id, 'paused');
        wp_redirect(admin_url('admin.php?page=super-programmatic-seo-campaigns'));
        exit;
    }
}

// Add cron interval for 30 minutes
add_filter('cron_schedules', 'super_programmatic_seo_add_cron_interval');
function super_programmatic_seo_add_cron_interval($schedules) {
    $schedules['every_30_minutes'] = [
        'interval' => 1800, // 30 minutes in seconds
        'display' => __('Every 30 Minutes', 'super-programmatic-seo')
    ];
    return $schedules;
}

// Schedule campaign processing cron
add_action('init', 'super_programmatic_seo_schedule_campaign_cron');
function super_programmatic_seo_schedule_campaign_cron() {
    if (!wp_next_scheduled('super_programmatic_seo_process_campaigns_cron')) {
        wp_schedule_event(time(), 'every_30_minutes', 'super_programmatic_seo_process_campaigns_cron');
    }
}

// Process campaigns cron handler
add_action('super_programmatic_seo_process_campaigns_cron', 'super_programmatic_seo_process_campaigns_handler');
function super_programmatic_seo_process_campaigns_handler() {
    // Check monthly limit
    $monthly_usage = super_programmatic_seo_get_monthly_usage();
    $monthly_limit = 20;
    
    if ($monthly_usage >= $monthly_limit) {
        error_log('SPS FREE Campaigns: Monthly limit reached (20 articles)');
        return;
    }
    
    // Get running campaign
    $campaign = super_programmatic_seo_get_running_campaign();
    if (!$campaign) {
        return; // No running campaign
    }
    
    // Get next keyword
    $keyword = super_programmatic_seo_get_next_campaign_keyword($campaign['id']);
    if (!$keyword) {
        // Verify completion before marking as completed
        $campaign_verify = super_programmatic_seo_get_campaign($campaign['id']);
        if ($campaign_verify) {
            $keywords_array = explode("\n", $campaign_verify['keywords']);
            $keywords_array = array_map('trim', $keywords_array);
            $keywords_array = array_filter($keywords_array);
            $keywords_array = array_values($keywords_array);
            $total = count($keywords_array);
            $generated = intval($campaign_verify['generated_count'] ?? 0);
            
            error_log('SPS FREE Campaigns: Verifying completion for campaign ' . $campaign['id'] . ' - Generated: ' . $generated . ' | Total: ' . $total);
            
            if ($generated >= $total && $total > 0) {
                super_programmatic_seo_update_campaign_status($campaign['id'], 'completed');
                error_log('SPS FREE Campaigns: Campaign ' . $campaign['id'] . ' verified as completed (' . $generated . '/' . $total . ' articles)');
            } else {
                error_log('SPS FREE Campaigns: WARNING - Campaign ' . $campaign['id'] . ' has no next keyword but not all articles generated! Generated: ' . $generated . '/' . $total . ' - Keeping status as running');
                // Don't mark as completed, keep running status
            }
        }
        return;
    }
    
    error_log('SPS FREE Campaigns: Processing keyword "' . $keyword . '" for campaign ' . $campaign['id']);
    
    // Generate article
    $result = super_programmatic_seo_generate_article_from_campaign($campaign['id'], $keyword);
    
    if ($result['success']) {
        error_log('SPS FREE Campaigns: Article generated successfully for keyword "' . $keyword . '"');
    } else {
        $error_message = $result['message'] ?? 'Unknown error';
        error_log('SPS FREE Campaigns: Error generating article: ' . $error_message);
        
        // Mark campaign as failed if error is critical
        if (strpos($error_message, 'not configured') !== false || strpos($error_message, 'limit') !== false) {
            super_programmatic_seo_update_campaign_status($campaign['id'], 'failed');
        }
    }
}

// Register campaign settings
add_action('admin_init', 'super_programmatic_seo_register_campaign_settings');
function super_programmatic_seo_register_campaign_settings() {
    register_setting(
        'super_programmatic_seo_campaign_settings',
        'super_programmatic_seo_campaigns',
        array(
            'sanitize_callback' => 'super_programmatic_seo_sanitize_campaigns'
        )
    );
}

/**
 * Sanitize campaign data
 */
function super_programmatic_seo_sanitize_campaigns($input) {
    if (is_array($input)) {
        foreach ($input as &$campaign) {
            $campaign['name'] = sanitize_text_field($campaign['name'] ?? '');
            $campaign['keywords'] = sanitize_textarea_field($campaign['keywords'] ?? '');
            $campaign['status'] = sanitize_text_field($campaign['status'] ?? 'draft');
        }
    }
    return $input;
}
