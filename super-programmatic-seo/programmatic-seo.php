<?php
/**
 * Plugin Name: Super Programmatic SEO
 * Plugin URI: https://wordpress.org/plugins/super-programmatic-seo/
 * Description: AI-powered content generation for SEO campaigns. Create optimized articles at scale using ChatGPT and Pexels APIs.
 * Version: 1.0.56
 * Requires at least: 5.0
 * Tested up to: 7.0
 * Requires PHP: 7.4
 * Author: Delfin Azul
 * Author URI: https://superprogrammaticseo.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: super-programmatic-seo
 * Domain Path: /languages
 * Network: false
 *
 * @package Super_Programmatic_SEO
 */

// Ensure WordPress environment is loaded
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SUPER_PROGRAMMATIC_SEO_DIR', plugin_dir_path(__FILE__));
define('SUPER_PROGRAMMATIC_SEO_URL', plugin_dir_url(__FILE__));
define('SUPER_PROGRAMMATIC_SEO_VERSION', '1.0.56');
define('SUPER_PROGRAMMATIC_SEO_IS_PRO', false); // FREE version identifier

// Free plan monthly article allowance (single source of truth for copy + limits).
if (!defined('SPS_FREE_MONTHLY_ARTICLES')) {
    define('SPS_FREE_MONTHLY_ARTICLES', 20);
}

// ============================================================
// PHP 8.3 DEFENSIVE FILTERS - PREVENT NULL TO WP CORE
// Uses PHP_INT_MIN for maximum priority (runs before everything)
// ============================================================

/**
 * Early initialization of null protection filters
 * Must run at plugins_loaded to catch all content
 */
add_action('plugins_loaded', function() {
    
    // Protect the_content - PHP_INT_MIN ensures this runs FIRST
    add_filter('the_content', function ($content) {
        return $content === null ? '' : (string) $content;
    }, PHP_INT_MIN);
    
    // Protect the_title
    add_filter('the_title', function ($title) {
        return $title === null ? '' : (string) $title;
    }, PHP_INT_MIN);
    
    // Protect the_excerpt  
    add_filter('the_excerpt', function ($excerpt) {
        return $excerpt === null ? '' : (string) $excerpt;
    }, PHP_INT_MIN);
    
    // Protect content_save_pre (when saving posts)
    add_filter('content_save_pre', function ($content) {
        return $content === null ? '' : (string) $content;
    }, PHP_INT_MIN);
    
    // Protect title_save_pre
    add_filter('title_save_pre', function ($title) {
        return $title === null ? '' : (string) $title;
    }, PHP_INT_MIN);
    
    // Protect excerpt_save_pre
    add_filter('excerpt_save_pre', function ($excerpt) {
        return $excerpt === null ? '' : (string) $excerpt;
    }, PHP_INT_MIN);
    
    // Protect wp_insert_post_data
    add_filter('wp_insert_post_data', function ($data) {
        $fields = ['post_content', 'post_title', 'post_excerpt', 'post_name', 'post_status'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $data[$field] = '';
            }
        }
        return $data;
    }, PHP_INT_MIN);
    
    // Protect sanitize_title
    add_filter('sanitize_title', function ($title) {
        return $title === null ? '' : $title;
    }, PHP_INT_MIN);
    
    // Protect get_the_excerpt
    add_filter('get_the_excerpt', function ($excerpt) {
        return $excerpt === null ? '' : $excerpt;
    }, PHP_INT_MIN);
    
}, 0); // Priority 0 on plugins_loaded

/**
 * Additional protection for post meta operations
 */
add_filter('update_post_metadata', function($check, $object_id, $meta_key, $meta_value) {
    return $check;
}, PHP_INT_MIN, 4);

/**
 * Protect option values that might be null
 */
add_filter('pre_update_option', function($value, $option, $old_value) {
    if ($value === null) {
        return $old_value !== null ? $old_value : '';
    }
    return $value;
}, PHP_INT_MIN, 3);

/**
 * Check if PRO addon is active
 * PRO addon defines SPS_PRO_VERSION constant
 * @return bool True if PRO addon is active
 */
function sps_has_pro_addon() {
    return defined('SPS_PRO_VERSION');
}

// Load dependencies with safety checks
$required_files = [
    'includes/api/deepseek.php',
    'includes/easy-article.php',
    'includes/master-api-client.php',
    'includes/admin-registration-ui.php',
    'includes/company-details.php',
    'includes/campaigns.php',
    'includes/campaigns-edit.php',
    'includes/data/company-template.php',
    'includes/internal-linking.php',
    'includes/image-providers.php',  // Image API providers (Pexels, Pixabay, Unsplash)
    'includes/image-settings.php',   // Image API settings page (modern 3-provider version)
    'sps-master-connector.php',
    'includes/remote-notices.php',   // Remote configuration notices system
];

foreach ($required_files as $file) {
    $file_path = SUPER_PROGRAMMATIC_SEO_DIR . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        error_log("Super Programmatic SEO: Missing required file - " . $file);
        add_action('admin_notices', function() use ($file) {
            echo '<div class="notice notice-error is-dismissible"><p>Super Programmatic SEO: Missing required file - ' . esc_html($file) . '</p></div>';
        });
    }
}

// Load translations after WordPress is initialized
add_action('init', 'super_programmatic_seo_load_textdomain');
function super_programmatic_seo_load_textdomain() {
    $locale = get_locale();
    
    // Try to load the specific locale first
    $loaded = load_plugin_textdomain('super-programmatic-seo', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    
    // If not loaded and locale is es_MX, try loading es_ES as fallback
    if (!$loaded && $locale === 'es_MX') {
        // Copy es_ES to es_MX if it doesn't exist
        $languages_dir = dirname(plugin_basename(__FILE__)) . '/languages/';
        $es_es_file = WP_PLUGIN_DIR . '/' . $languages_dir . 'super-programmatic-seo-es_ES.po';
        $es_mx_file = WP_PLUGIN_DIR . '/' . $languages_dir . 'super-programmatic-seo-es_MX.po';
        
        if (file_exists($es_es_file) && !file_exists($es_mx_file)) {
            // Create es_MX version by copying es_ES
            copy($es_es_file, $es_mx_file);
            
            // Also copy the .mo file if it exists
            $es_es_mo = str_replace('.po', '.mo', $es_es_file);
            $es_mx_mo = str_replace('.po', '.mo', $es_mx_file);
            if (file_exists($es_es_mo)) {
                copy($es_es_mo, $es_mx_mo);
            }
        }
        
        // Try loading again with es_MX
        load_plugin_textdomain('super-programmatic-seo', false, $languages_dir);
    }
}

// Register admin menus - FREE ALWAYS registers the main menu
add_action('admin_menu', 'super_programmatic_seo_register_admin_menus', 10);
function super_programmatic_seo_register_admin_menus() {
    // SVG icon handling
    $icon_path = SUPER_PROGRAMMATIC_SEO_DIR . 'assets/images/Super-Programmatic-SEO-logo-icon.svg';
    if (file_exists($icon_path)) {
        $icon_data = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($icon_path));
    } else {
        $icon_data = 'dashicons-admin-plugins';
    }

    // Main menu - FREE ALWAYS registers this
    add_menu_page(
        __('Super Programmatic SEO', 'super-programmatic-seo'),
        __('Super Programmatic SEO', 'super-programmatic-seo'),
        'manage_options',
        'super-programmatic-seo',
        'super_programmatic_seo_render_dashboard',
        $icon_data,
        6
    );

    // Dashboard submenu - replaces the auto-generated duplicate
    add_submenu_page(
        'super-programmatic-seo',
        __('Dashboard', 'super-programmatic-seo'),
        __('Dashboard', 'super-programmatic-seo'),
        'manage_options',
        'super-programmatic-seo',
        'super_programmatic_seo_render_dashboard'
    );

    // FREE VERSION MENUS
    add_submenu_page(
        'super-programmatic-seo',
        __('Easy Article', 'super-programmatic-seo'),
        __('Easy Article', 'super-programmatic-seo'),
        'publish_posts',
        'super-programmatic-seo-easy-article',
        'super_programmatic_seo_render_easy_article_page'
    );

    // API Settings - Show Groq settings for FREE
    add_submenu_page(
        'super-programmatic-seo',
        __('API Settings', 'super-programmatic-seo'),
        __('API Settings', 'super-programmatic-seo'),
        'manage_options',
        'super-programmatic-seo-api-settings',
        'super_programmatic_seo_render_deepseek_info_page'
    );

    add_submenu_page(
        'super-programmatic-seo',
        __('Company Details', 'super-programmatic-seo'),
        __('Company Details', 'super-programmatic-seo'),
        'manage_options',
        'super-programmatic-seo-company-details',
        'super_programmatic_seo_render_company_page'
    );

    // Campaigns (FREE version - limited)
    add_submenu_page(
        'super-programmatic-seo',
        __('Free Campaign', 'super-programmatic-seo'),
        __('Free Campaign', 'super-programmatic-seo'),
        'manage_options',
        'super-programmatic-seo-campaigns',
        'super_programmatic_seo_render_campaigns_page'
    );

    // Upgrade to PRO - Only show if PRO is NOT active
    if (!sps_has_pro_addon()) {
        add_submenu_page(
            'super-programmatic-seo',
            __('Upgrade to PRO', 'super-programmatic-seo'),
            __('🚀 Upgrade to PRO', 'super-programmatic-seo'),
            'manage_options',
            'super-programmatic-seo-upgrade',
            'super_programmatic_seo_render_upgrade_page'
        );
    }
    
    // Hook for PRO addon to add its submenus
    do_action('sps_after_free_menus_registered');

}

/**
 * Check if this is PRO version
 * @return bool True for PRO version, false for FREE version
 */
if (!function_exists('super_programmatic_seo_is_pro_version')) {
    function super_programmatic_seo_is_pro_version() {
        // Return the PRO version constant (FREE version = false)
        return defined('SUPER_PROGRAMMATIC_SEO_IS_PRO') ? SUPER_PROGRAMMATIC_SEO_IS_PRO : false;
    }
}

// Render the main dashboard page
function super_programmatic_seo_render_dashboard() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }

    // Check full configuration status
    $config_status = super_programmatic_seo_check_configuration_status();

    // Distinguish the active AI access mode so the Dashboard never renders
    // conflicting onboarding cards (registration card vs. Groq setup warning).
    $has_groq      = ! empty( get_option( 'groq_api_key', '' ) );
    $has_token     = function_exists( 'sps_has_site_token' ) ? sps_has_site_token() : ! empty( get_option( 'sps_site_token', '' ) );
    $has_ai_access = function_exists( 'sps_has_ai_access' ) ? sps_has_ai_access() : ( $has_groq || $has_token );
    $free_monthly  = defined( 'SPS_FREE_MONTHLY_ARTICLES' ) ? (int) SPS_FREE_MONTHLY_ARTICLES : 20;
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Super Programmatic SEO Dashboard', 'super-programmatic-seo'); ?></h1>
        
        <?php if ( function_exists( 'sps_render_registration_card' ) ) { sps_render_registration_card(); } ?>
        
        <?php if ( $has_ai_access ) : ?>
        <h2>🔧 <?php esc_html_e('Configuration Status', 'super-programmatic-seo'); ?></h2>
        <?php if(!$config_status['all_complete']): ?>
            <div class="notice notice-warning">
                <h3>⚠️ <?php esc_html_e('Configuration Required', 'super-programmatic-seo'); ?></h3>
                <p><?php esc_html_e('Please complete the following setup steps to start generating articles:', 'super-programmatic-seo'); ?></p>
                
                <ul style="margin-left: 20px;">
                    <?php if ( $has_token && ! $has_groq ) : ?>
                    <li>✅ <strong><?php printf( esc_html__( 'Free Plan Active (%d free articles/month)', 'super-programmatic-seo' ), $free_monthly ); ?></strong></li>
                    <?php else: ?>
                    <li>✅ <strong><?php esc_html_e('Groq API Key', 'super-programmatic-seo'); ?></strong> - <?php esc_html_e('Configured', 'super-programmatic-seo'); ?></li>
                    <?php endif; ?>
                    
                    <?php if(!$config_status['company_name']): ?>
                    <li>
                        ❌ <strong><?php esc_html_e('Company Name', 'super-programmatic-seo'); ?></strong> - 
                        <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-company-details'); ?>">
                            <?php esc_html_e('Add Company Details', 'super-programmatic-seo'); ?>
                        </a>
                    </li>
                    <?php else: ?>
                    <li>✅ <strong><?php esc_html_e('Company Name', 'super-programmatic-seo'); ?></strong> - <?php esc_html_e('Configured', 'super-programmatic-seo'); ?></li>
                    <?php endif; ?>
                    
                    <?php if(!$config_status['company_products']): ?>
                    <li>
                        ❌ <strong><?php esc_html_e('Products/Services Description', 'super-programmatic-seo'); ?></strong> - 
                        <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-company-details'); ?>">
                            <?php esc_html_e('Add Company Details', 'super-programmatic-seo'); ?>
                        </a>
                    </li>
                    <?php else: ?>
                    <li>✅ <strong><?php esc_html_e('Products/Services Description', 'super-programmatic-seo'); ?></strong> - <?php esc_html_e('Configured', 'super-programmatic-seo'); ?></li>
                    <?php endif; ?>
                </ul>
                
            </div>
        <?php else: ?>
            <div class="notice notice-success">
                <h3>✅ <?php esc_html_e('Configuration Complete', 'super-programmatic-seo'); ?></h3>
                <?php if ( $has_token && ! $has_groq ) : ?>
                <p><strong><?php printf( esc_html__( 'Free Plan Active (%d free articles/month)', 'super-programmatic-seo' ), $free_monthly ); ?></strong></p>
                <?php endif; ?>
                <p><?php echo esc_html( super_programmatic_seo_get_access_status_message() ); ?></p>
                
                <p>
                    <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-easy-article'); ?>" class="button button-primary">
                        <?php esc_html_e('Generate Your First Article', 'super-programmatic-seo'); ?>
                    </a>
                </p>
            </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <h2><?php esc_html_e('Quick Actions', 'super-programmatic-seo'); ?></h2>
        <p>
            <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-easy-article'); ?>" class="button button-primary">
                <?php esc_html_e('Generate Easy Article', 'super-programmatic-seo'); ?>
            </a>
        </p>
        
        <h2>🎉 <?php esc_html_e('FREE Version Features', 'super-programmatic-seo'); ?></h2>
        <ul>
            <li><?php printf( esc_html__( '%d articles per month on the hosted free tier', 'super-programmatic-seo' ), (int) SPS_FREE_MONTHLY_ARTICLES ); ?></li>
            <li><?php esc_html_e('Easy Article Generator', 'super-programmatic-seo'); ?></li>
            <li><?php esc_html_e('Basic SEO optimization', 'super-programmatic-seo'); ?></li>
            <li><?php esc_html_e('Company details configuration', 'super-programmatic-seo'); ?></li>
            <li><?php esc_html_e('Powered by Groq AI - Fast, Free & Reliable', 'super-programmatic-seo'); ?></li>
        </ul>
        
        <?php
        // Debug section (only for administrators)
        if (current_user_can('manage_options') && (defined('WP_DEBUG') && WP_DEBUG)) {
            echo '<div class="super-programmatic-seo-card">';
            echo '<h2>' . esc_html__('Debug Information', 'super-programmatic-seo') . '</h2>';
            
            $config_status = super_programmatic_seo_check_configuration_status();
            $debug_info = super_programmatic_seo_debug_api_status();
            
            echo '<h3>' . esc_html__('Configuration Status', 'super-programmatic-seo') . '</h3>';
            echo '<pre style="background: #f0f0f0; padding: 10px; overflow: auto;">';
            echo esc_html(print_r($config_status, true));
            echo '</pre>';
            
            echo '<h3>' . esc_html__('API Debug Info', 'super-programmatic-seo') . '</h3>';
            echo '<pre style="background: #f0f0f0; padding: 10px; overflow: auto;">';
            echo esc_html(print_r($debug_info, true));
            echo '</pre>';
            
            echo '</div>';
        }
        ?>
    </div>
    <?php
}

/**
 * Render Groq API Settings page for FREE version
 */
function super_programmatic_seo_render_deepseek_info_page() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }
    
    $groq_api_key = get_option('groq_api_key', '');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('API Settings', 'super-programmatic-seo'); ?></h1>
        
        <?php if ( function_exists( 'sps_render_registration_card' ) ) { sps_render_registration_card(); } ?>
        
        <!-- Info Banner -->
        <div class="notice notice-info" style="border-left-color: #00a0d2; padding: 15px;">
            <p style="margin: 0; font-size: 14px;">
                <strong>ℹ️ <?php esc_html_e('AI Service: Groq - Fast, Free & Reliable AI', 'super-programmatic-seo'); ?></strong><br>
                <?php esc_html_e('✅ Completely free, ultra-fast AI models with no billing verification required!', 'super-programmatic-seo'); ?>
            </p>
        </div>

        <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
        <div class="notice notice-warning">
            <p><strong><?php esc_html_e('Debug Info:', 'super-programmatic-seo'); ?></strong></p>
            <p>Groq Key: <?php echo empty($groq_api_key) ? '<strong>EMPTY</strong>' : 'SET (' . strlen($groq_api_key) . ' chars)'; ?></p>
        </div>
        <?php endif; ?>

        <h2>🔧 <?php esc_html_e('AI Service Configuration', 'super-programmatic-seo'); ?></h2>
        
        <form method="post" action="options.php">
            <?php settings_fields('seo_articles_settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="groq_api_key"><?php esc_html_e('Groq API Key', 'super-programmatic-seo'); ?></label>
                    </th>
                    <td>
                        <input type="password" 
                               id="groq_api_key" 
                               name="groq_api_key" 
                               value="<?php 
if (!empty($groq_api_key) && strlen($groq_api_key) > 12) {
    echo esc_attr(substr($groq_api_key, 0, 8) . '...' . substr($groq_api_key, -4));
} else {
    echo esc_attr($groq_api_key);
}
?>" 
                               class="regular-text"
                               placeholder="gsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" />
                        <p class="description">
                            <?php esc_html_e('Get your free API key at:', 'super-programmatic-seo'); ?> 
                            <a href="https://console.groq.com/keys" target="_blank">console.groq.com/keys</a>
                            <br><strong>✅ <?php esc_html_e('Completely free - No credit card required!', 'super-programmatic-seo'); ?></strong>
                        </p>
                    </td>
                </tr>
            </table>
            
            <p class="submit" style="display: block !important; visibility: visible !important; margin-top: 20px !important; padding: 10px 0 !important; border-top: 1px solid #ddd !important;">
                <?php submit_button(__('Save API Key', 'super-programmatic-seo'), 'primary', 'submit', false); ?>
            </p>
        </form>
        
        <!-- Force button visibility with CSS -->
        <style>
            form[action="options.php"] .submit {
                display: block !important;
                visibility: visible !important;
                opacity: 1 !important;
                margin-top: 20px !important;
                padding: 10px 0 !important;
                border-top: 1px solid #ddd !important;
            }
            form[action="options.php"] .submit input[type="submit"] {
                display: inline-block !important;
                visibility: visible !important;
                opacity: 1 !important;
                margin-right: 10px !important;
                background: #0073aa !important;
                color: white !important;
                border: 1px solid #0073aa !important;
                padding: 8px 16px !important;
                font-size: 14px !important;
                line-height: 1.5 !important;
                text-decoration: none !important;
                cursor: pointer !important;
                border-radius: 3px !important;
                height: auto !important;
            }
            form[action="options.php"] .submit input[type="submit"]:hover {
                background: #005a87 !important;
                border-color: #005a87 !important;
            }
        </style>

        <!-- Setup Guide -->
        <div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-left: 4px solid #00a0d2; border-radius: 4px;">
            <h3 style="margin-top: 0;">⚡ <?php esc_html_e('Quick Setup Guide', 'super-programmatic-seo'); ?></h3>
            
            <h4>🚀 <?php esc_html_e('Groq Setup (Free & Fast)', 'super-programmatic-seo'); ?></h4>
            <ol style="line-height: 1.8;">
                <li>
                    <strong><?php esc_html_e('Get your free API key at:', 'super-programmatic-seo'); ?></strong> 
                    <a href="https://console.groq.com/keys" target="_blank">console.groq.com/keys</a>
                </li>
                <li><?php esc_html_e('Create account and generate API key - completely free', 'super-programmatic-seo'); ?></li>
                <li><?php esc_html_e('Copy the API key and paste it above', 'super-programmatic-seo'); ?></li>
                <li><strong>✅ <?php esc_html_e('Perfect for FREE Users:', 'super-programmatic-seo'); ?></strong> <?php esc_html_e('Completely free, ultra-fast AI models with no billing verification required!', 'super-programmatic-seo'); ?></li>
            </ol>
        </div>

        <!-- Why Groq Section -->
        <div style="margin-top: 20px; padding: 20px; background: white; border: 1px solid #ddd; border-radius: 8px;">
            <h3 style="margin-top: 0;">🚀 <?php esc_html_e('Why Groq?', 'super-programmatic-seo'); ?></h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <div style="padding: 15px; background: #d4edda; border-radius: 4px;">
                    <strong>✅ <?php esc_html_e('Completely Free', 'super-programmatic-seo'); ?></strong>
                    <p style="margin: 5px 0 0 0; font-size: 13px;">
                        <?php esc_html_e('No credit card required, no billing verification needed', 'super-programmatic-seo'); ?>
                    </p>
                </div>
                <div style="padding: 15px; background: #cce5ff; border-radius: 4px;">
                    <strong>⚡ <?php esc_html_e('Ultra-Fast', 'super-programmatic-seo'); ?></strong>
                    <p style="margin: 5px 0 0 0; font-size: 13px;">
                        <?php esc_html_e('Lightning-fast AI responses for better user experience', 'super-programmatic-seo'); ?>
                    </p>
                </div>
                <div style="padding: 15px; background: #fff3cd; border-radius: 4px;">
                    <strong>🎯 <?php esc_html_e('High Quality', 'super-programmatic-seo'); ?></strong>
                    <p style="margin: 5px 0 0 0; font-size: 13px;">
                        <?php esc_html_e('Professional-grade AI models for excellent content generation', 'super-programmatic-seo'); ?>
                    </p>
                </div>
                <div style="padding: 15px; background: #e7f3ff; border-radius: 4px;">
                    <strong>🔧 <?php esc_html_e('Easy Setup', 'super-programmatic-seo'); ?></strong>
                    <p style="margin: 5px 0 0 0; font-size: 13px;">
                        <?php esc_html_e('Simple API key setup - no complex configuration required', 'super-programmatic-seo'); ?>
                    </p>
                </div>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 4px;">
                <p style="margin: 0; font-size: 14px;">
                    <strong>💡 <?php esc_html_e('Perfect for FREE Users', 'super-programmatic-seo'); ?></strong><br>
                    <?php esc_html_e('Groq is the ideal choice for the FREE version of Super Programmatic SEO. It provides everything you need: speed, quality, and simplicity - all completely free!', 'super-programmatic-seo'); ?>
                </p>
            </div>
        </div>
    </div>
    <?php
}

// Register plugin settings
add_action('admin_init', 'super_programmatic_seo_register_settings');
function super_programmatic_seo_register_settings() {
    // Register Groq API key setting
    register_setting('seo_articles_settings', 'groq_api_key', array(
        'sanitize_callback' => 'super_programmatic_seo_validate_groq_key',
        'default' => ''
    ));
    
    // Register Company Details setting
    register_setting('super_programmatic_seo_company_settings', 'super_programmatic_seo_company_details');

    // Image API settings are registered in includes/image-settings.php via sps_register_image_settings()
}

/**
 * Validate Groq API key on save
 */
function super_programmatic_seo_validate_groq_key($api_key) {
    // Simply sanitize and return - no validation needed
    // Groq validation can be added in the future if needed
    $api_key = sanitize_text_field($api_key);
    
    if (!empty($api_key)) {
        add_settings_error(
            'groq_api_key',
            'groq_api_key_saved',
            '✅ Groq API Key saved successfully!',
            'updated'
        );
    }
    
    return $api_key;
}

// ============================================================
// WELCOME POPUP ON FIRST ACTIVATION
// ============================================================

register_activation_hook(__FILE__, function() {
    set_transient('sps_free_welcome_popup', true, 120);
});

add_action('admin_notices', 'sps_free_show_welcome_popup');
function sps_free_show_welcome_popup() {
    if (!get_transient('sps_free_welcome_popup')) {
        return;
    }
    delete_transient('sps_free_welcome_popup');
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div id="sps-welcome-overlay" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.65);z-index:99999;display:flex;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:8px;max-width:560px;width:90%;padding:36px 40px;position:relative;box-shadow:0 8px 40px rgba(0,0,0,.35);text-align:center;">
            <button onclick="document.getElementById('sps-welcome-overlay').remove();" style="position:absolute;top:12px;right:16px;background:none;border:none;font-size:22px;cursor:pointer;color:#666;" aria-label="<?php esc_attr_e('Close', 'super-programmatic-seo'); ?>">&#x2715;</button>
            <div style="font-size:48px;margin-bottom:12px;">🚀</div>
            <h2 style="margin:0 0 10px;"><?php esc_html_e('Welcome to Super Programmatic SEO!', 'super-programmatic-seo'); ?></h2>
            <p style="color:#555;margin:0 0 20px;font-size:15px;"><?php esc_html_e('You\'re all set to start generating AI-powered SEO articles at scale. Watch the quick setup video to get started in minutes.', 'super-programmatic-seo'); ?></p>
            <a href="https://superprogrammaticseo.ai/super-programmatic-seo-video-quick-setup-guide/" target="_blank" rel="noopener noreferrer"
               style="display:inline-block;background:#0073aa;color:#fff;text-decoration:none;padding:12px 28px;border-radius:4px;font-size:15px;font-weight:600;margin-bottom:14px;">
                &#9654; <?php esc_html_e('Watch the Quick Setup Guide', 'super-programmatic-seo'); ?>
            </a>
            <p style="margin:0;">
                <a href="<?php echo esc_url(admin_url('admin.php?page=super-programmatic-seo')); ?>" style="color:#0073aa;font-size:14px;" onclick="document.getElementById('sps-welcome-overlay').remove();">
                    <?php esc_html_e('Skip and go to Dashboard', 'super-programmatic-seo'); ?>
                </a>
            </p>
        </div>
    </div>
    <?php
}

// ============================================================
// END: WELCOME POPUP
// ============================================================

// Enqueue admin styles
add_action('admin_enqueue_scripts', 'super_programmatic_seo_admin_styles', 999);
function super_programmatic_seo_admin_styles($hook) {
    if (strpos($hook, 'super-programmatic-seo') !== false) {
        $admin_css_path = SUPER_PROGRAMMATIC_SEO_DIR . 'assets/css/admin.css';
        if (file_exists($admin_css_path)) {
            wp_enqueue_style(
                'super-programmatic-seo-admin',
                SUPER_PROGRAMMATIC_SEO_URL . 'assets/css/admin.css',
                array(),
                SUPER_PROGRAMMATIC_SEO_VERSION
            );
        }
    }
}

// Plugin loaded hook
if (!function_exists('super_programmatic_seo_plugin_loaded')) {
    function super_programmatic_seo_plugin_loaded() {
        do_action('super_programmatic_seo_plugin_loaded');
    }
    add_action('plugins_loaded', 'super_programmatic_seo_plugin_loaded');
}

// ✅ VERIFICATION FUNCTIONS
/**
 * Human-readable status message based on the active AI access mode.
 *
 * @return string Localised status message.
 */
function super_programmatic_seo_get_access_status_message() {
    $monthly   = defined('SPS_FREE_MONTHLY_ARTICLES') ? (int) SPS_FREE_MONTHLY_ARTICLES : 20;
    $has_groq  = !empty(get_option('groq_api_key', ''));
    $has_token = !empty(get_option('sps_site_token', ''));

    if ($has_token && !$has_groq) {
        return sprintf(
            /* translators: %d: number of free articles per month. */
            __('Free plan active: up to %d articles/month generated on our servers. No API key needed.', 'super-programmatic-seo'),
            $monthly
        );
    }

    if ($has_groq) {
        return __('Using your own Groq API key (BYOK).', 'super-programmatic-seo');
    }

    return sprintf(
        /* translators: %d: number of free articles per month. */
        __('Setup needed: verify your email to get %d free articles/month, or add your own API key in API Settings.', 'super-programmatic-seo'),
        $monthly
    );
}

/**
 * Check if plugin configuration is complete
 * @return array Configuration status
 */
function super_programmatic_seo_check_configuration_status() {
    $status = [
        'api_key' => false,
        'company_name' => false,
        'company_products' => false,
        'all_complete' => false
    ];
    
    // Check AI access: BYOK Groq key OR hosted free tier (Master Server token).
    $status['api_key'] = function_exists('sps_has_ai_access') ? sps_has_ai_access() : !empty(get_option('groq_api_key', ''));
    
    // Check Company Details (Name + Products)
    $company_details = get_option('super_programmatic_seo_company_details', []);
    $status['company_name'] = !empty($company_details['name']);
    $status['company_products'] = !empty($company_details['products']);
    
    // Check if all are complete (requires API key + Company Name + Products)
    $status['all_complete'] = $status['api_key'] && $status['company_name'] && $status['company_products'];
    
    // Debug logging
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('Super Programmatic SEO Debug - Groq API Key Status: ' . ($status['api_key'] ? 'SET' : 'EMPTY'));
        error_log('Super Programmatic SEO Debug - Company Details: ' . print_r($company_details, true));
        error_log('Super Programmatic SEO Debug - Company Name Status: ' . ($status['company_name'] ? 'TRUE' : 'FALSE'));
        error_log('Super Programmatic SEO Debug - Company Products Status: ' . ($status['company_products'] ? 'TRUE' : 'FALSE'));
        error_log('Super Programmatic SEO Debug - All Complete: ' . ($status['all_complete'] ? 'TRUE' : 'FALSE'));
    }
    
    return $status;
}

/**
 * Debug function to check API key status
 * @return array Debug information
 */
function super_programmatic_seo_debug_api_status() {
    $debug_info = [
        'api_settings_raw' => get_option('super_programmatic_seo_api_settings', []),
        'api_settings_type' => gettype(get_option('super_programmatic_seo_api_settings')),
        'chatgpt_key_exists' => false,
        'chatgpt_key_value' => '',
        'chatgpt_key_length' => 0,
        'all_options_containing_api' => [],
        'all_options_containing_chatgpt' => [],
        'all_options_containing_openai' => []
    ];
    
    $api_settings = get_option('super_programmatic_seo_api_settings', []);
    if (is_array($api_settings) && isset($api_settings['chatgpt_api_key'])) {
        $debug_info['chatgpt_key_exists'] = true;
        $debug_info['chatgpt_key_value'] = $api_settings['chatgpt_api_key'];
        $debug_info['chatgpt_key_length'] = strlen($api_settings['chatgpt_api_key']);
    }
    
    // Check all options for API-related keys
    global $wpdb;
    $all_options = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE '%api%' OR option_name LIKE '%chatgpt%' OR option_name LIKE '%openai%'");
    
    foreach ($all_options as $option) {
        if (strpos($option->option_name, 'api') !== false) {
            $debug_info['all_options_containing_api'][] = $option->option_name;
        }
        if (strpos($option->option_name, 'chatgpt') !== false) {
            $debug_info['all_options_containing_chatgpt'][] = $option->option_name;
        }
        if (strpos($option->option_name, 'openai') !== false) {
            $debug_info['all_options_containing_openai'][] = $option->option_name;
        }
    }
    
    return $debug_info;
}

/**
 * Check for legacy option names and migrate if needed
 */
function super_programmatic_seo_check_legacy_options() {
    // Check for old option names
    $legacy_options = [
        'sp_seo_api_settings',
        'sp_openai_api_key',
        'sp_pexels_api_key'
    ];
    
    $migrated = false;
    
    foreach ($legacy_options as $legacy_option) {
        $legacy_value = get_option($legacy_option);
        if ($legacy_value !== false) {
            // Found legacy option, try to migrate
            if ($legacy_option === 'sp_seo_api_settings' && is_array($legacy_value)) {
                // Migrate old API settings
                $new_settings = get_option('super_programmatic_seo_api_settings', []);
                if (!empty($legacy_value['chatgpt_api_key']) && empty($new_settings['chatgpt_api_key'])) {
                    $new_settings['chatgpt_api_key'] = $legacy_value['chatgpt_api_key'];
                    update_option('super_programmatic_seo_api_settings', $new_settings);
                    $migrated = true;
                    
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log('Super Programmatic SEO: Migrated ChatGPT API key from legacy option');
                    }
                }
            } elseif ($legacy_option === 'sp_openai_api_key' && is_string($legacy_value)) {
                // Migrate old OpenAI API key
                $new_settings = get_option('super_programmatic_seo_api_settings', []);
                if (!empty($legacy_value) && empty($new_settings['chatgpt_api_key'])) {
                    $new_settings['chatgpt_api_key'] = $legacy_value;
                    update_option('super_programmatic_seo_api_settings', $new_settings);
                    $migrated = true;
                    
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log('Super Programmatic SEO: Migrated OpenAI API key from legacy option');
                    }
                }
            }
        }
    }
    
    return $migrated;
}

/**
 * Get configuration links for missing settings
 * @return array Links to configuration pages
 */
function super_programmatic_seo_get_configuration_links() {
    return [
        'api_settings' => admin_url('admin.php?page=super-programmatic-seo-api-settings'),
        'company_details' => admin_url('admin.php?page=super-programmatic-seo-company-details')
    ];
}

/**
 * Render configuration status widget
 * @param bool $show_title Whether to show the title
 */
function super_programmatic_seo_render_configuration_widget($show_title = true) {
    $config = super_programmatic_seo_check_configuration_status();
    $links = super_programmatic_seo_get_configuration_links();
    
    if ($config['all_complete']) {
        echo '<div class="super-programmatic-seo-config-widget complete">';
        echo '<h3>' . ($show_title ? '✅ Configuration Complete' : '') . '</h3>';
        echo '<p>' . esc_html( super_programmatic_seo_get_access_status_message() ) . '</p>';
        echo '<p class="description">All required settings configured</p>';
        echo '</div>';
        return;
    }
    
    echo '<div class="super-programmatic-seo-config-widget incomplete">';
    echo '<h3>' . ($show_title ? '🚀 First Steps' : '') . '</h3>';
    echo '<p>Configure the following to start generating articles:</p>';
    echo '<ul class="super-programmatic-seo-config-checklist">';
    
    if (!$config['api_key']) {
        echo '<li class="missing">❌ <strong>Groq API Key</strong> - <a href="' . esc_url($links['api_settings']) . '">Configure here</a></li>';
    } else {
        echo '<li class="complete">✅ Groq API Key configured</li>';
    }
    
    if (!$config['company_name']) {
        echo '<li class="missing">❌ <strong>Company Name</strong> - <a href="' . esc_url($links['company_details']) . '">Configure here</a></li>';
    } else {
        echo '<li class="complete">✅ Company Name configured</li>';
    }
    
    if (!$config['company_products']) {
        echo '<li class="missing">❌ <strong>Products/Services Description</strong> - <a href="' . esc_url($links['company_details']) . '">Configure here</a></li>';
    } else {
        echo '<li class="complete">✅ Products/Services configured</li>';
    }
    
    echo '</ul>';
    echo '<p class="description">💡 Get your free Groq API key at <a href="https://console.groq.com/keys" target="_blank">console.groq.com/keys</a></p>';
    echo '</div>';
}

/**
 * Render the Upgrade to PRO page
 */
function super_programmatic_seo_render_upgrade_page() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Upgrade to PRO', 'super-programmatic-seo'); ?></h1>
        
        <div class="notice notice-info">
            <h3>🚀 <?php esc_html_e('Unlock the Full Power of Super Programmatic SEO', 'super-programmatic-seo'); ?></h3>
            <p><?php esc_html_e('We are still in development. Check our current pricing on the website for the latest features and plans.', 'super-programmatic-seo'); ?></p>
        </div>
        
        <div class="super-programmatic-seo-upgrade-comparison">
            <div class="upgrade-table">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Feature', 'super-programmatic-seo'); ?></th>
                            <th class="free-column"><?php esc_html_e('FREE', 'super-programmatic-seo'); ?></th>
                            <th class="pro-column"><?php esc_html_e('PRO', 'super-programmatic-seo'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong><?php esc_html_e('AI Providers', 'super-programmatic-seo'); ?></strong></td>
                            <td>Groq Only</td>
                            <td>ChatGPT, Claude, DeepSeek, Gemini, Grok, Groq, Hugging Face, CoPilot</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Monthly Articles', 'super-programmatic-seo'); ?></strong></td>
                            <td>20 articles</td>
                            <td>300 articles</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Languages', 'super-programmatic-seo'); ?></strong></td>
                            <td>English only</td>
                            <td>✅ 7 languages (English, Spanish, Italian, French, Portuguese, German, Romanian)</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('SEO Optimization', 'super-programmatic-seo'); ?></strong></td>
                            <td>Basic</td>
                            <td>Advanced + Custom prompts</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('E-E-A-T Optimization', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Advanced (Experience, Expertise, Authoritativeness, Trustworthiness)</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('FAQ Generation', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Automatic FAQ sections</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Content Blocks', 'super-programmatic-seo'); ?></strong></td>
                            <td>Fixed structure</td>
                            <td>✅ 17 customizable blocks</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Image Generation', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ 3 photo libraries: Pexels, Unsplash &amp; Pixabay (random selection, anti-repetition)</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Writing Styles', 'super-programmatic-seo'); ?></strong></td>
                            <td>1 style (default)</td>
                            <td>✅ 13 styles (formal, professional, conversational, ironic, extra funny, hard-hitting, persuasive, descriptive, kids, ultra technical, etc.)</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Author Management', 'super-programmatic-seo'); ?></strong></td>
                            <td>Basic</td>
                            <td>✅ Multiple authors with bios</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Campaign Management', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Batch generation &amp; queue system</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Table of Contents', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Advanced with customization</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Schema Entities', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Structured data markup</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Google Search Console Indexing', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Automatic indexing via GSC API</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Internal Linking', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Automatic internal linking clusters</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Custom Meta Title &amp; Description', 'super-programmatic-seo'); ?></strong></td>
                            <td>❌</td>
                            <td>✅ Custom meta title and meta description per article</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e('Support', 'super-programmatic-seo'); ?></strong></td>
                            <td>Community</td>
                            <td>✅ Priority support</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="upgrade-cta">
                <h3>🎯 <?php esc_html_e('Why 300 Articles Monthly?', 'super-programmatic-seo'); ?></h3>
                <p><?php esc_html_e('Google Search Console recommends submitting only 10 URLs per day for optimal indexing. Our 300-article monthly limit ensures your content gets properly indexed without penalties.', 'super-programmatic-seo'); ?></p>
                
                <div class="upgrade-benefits">
                    <h4>✅ <?php esc_html_e('PRO Benefits', 'super-programmatic-seo'); ?></h4>
                    <ul>
                        <li><?php esc_html_e('Access to multiple AI providers for best results', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('7 languages support (English, Spanish, Italian, French, Portuguese, German, Romanian)', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('SEO-optimized article limits aligned with Google\'s indexing capacity', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Advanced E-E-A-T optimization for better rankings', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Automatic FAQ generation for enhanced SEO', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('17 customizable content blocks for flexible article structure', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Professional image integration with 3 photo libraries: Pexels, Unsplash & Pixabay', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Automatic indexing via Google Search Console API', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Automatic internal linking clusters for better site structure', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Custom meta title and meta description per article', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('13 writing styles (formal, professional, conversational, ironic, extra funny, hard-hitting, persuasive, descriptive, kids, ultra technical, etc.)', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Advanced author management with multiple authors and bios', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Campaign management with queue system for bulk content generation', 'super-programmatic-seo'); ?></li>
                        <li><?php esc_html_e('Priority customer support', 'super-programmatic-seo'); ?></li>
                    </ul>
                </div>
                
                <div class="upgrade-button">
                    <a href="https://superprogrammaticseo.ai/pricing" class="button button-primary button-hero" target="_blank">
                        <?php esc_html_e('Check pricing', 'super-programmatic-seo'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .super-programmatic-seo-upgrade-comparison {
        margin-top: 20px;
    }
    .upgrade-table {
        margin-bottom: 30px;
    }
    .upgrade-table th {
        text-align: center;
        font-weight: bold;
    }
    .free-column {
        background-color: #f0f0f0;
        color: #666;
    }
    .pro-column {
        background-color: #0073aa;
        color: white !important;
    }
    .pro-column td {
        color: white !important;
    }
    .upgrade-cta {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 5px;
        border-left: 4px solid #0073aa;
    }
    .upgrade-benefits ul {
        margin: 15px 0;
    }
    .upgrade-benefits li {
        margin: 8px 0;
    }
    .upgrade-button {
        text-align: center;
        margin-top: 20px;
    }
    .button-hero {
        font-size: 16px;
        padding: 12px 24px;
        height: auto;
    }
    </style>
    <?php
}
?>
