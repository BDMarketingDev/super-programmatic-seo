<?php
/**
 * Easy Article Generator - FREE Version
 *
 * @package Super_Programmatic_SEO
 * @author  Defin Azul Dev Team
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the Easy Article page
 */
function super_programmatic_seo_render_easy_article_page() {
    if (!current_user_can('publish_posts')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }

    // Check configuration status
    $config_status = super_programmatic_seo_check_configuration_status();
    
    // Get monthly usage count
    $monthly_usage = super_programmatic_seo_get_monthly_usage();
    $monthly_limit = 20;
    
    // Handle form submission
    $error_message = '';
    $success_message = '';
    
    if (isset($_POST['generate_easy_article']) && check_admin_referer('super_programmatic_seo_easy_article', '_wpnonce')) {
        if (!$config_status['all_complete']) {
            $error_message = __('Please complete the plugin configuration first. You need to configure your Groq API key and company details.', 'super-programmatic-seo');
        } elseif ($monthly_usage >= $monthly_limit) {
            $error_message = sprintf(__('You have reached your monthly limit of %d articles. Upgrade to PRO for unlimited articles.', 'super-programmatic-seo'), $monthly_limit);
        } else {
            // Generate article
            $title = sanitize_text_field($_POST['article_title']);
            if (empty($title)) {
                $error_message = __('Article title is required.', 'super-programmatic-seo');
            } elseif (strlen($title) > 70) {
                $error_message = __('Article title must be 70 characters or less.', 'super-programmatic-seo');
            } else {
                $result = super_programmatic_seo_generate_easy_article($title);
                if ($result['success']) {
                    $success_message = sprintf(__('Article generated successfully! <a href="%s">View Article</a>', 'super-programmatic-seo'), get_edit_post_link($result['post_id']));
                    super_programmatic_seo_increment_monthly_usage();
                } else {
                    $error_message = $result['message'];
                }
            }
        }
    }

    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Generate Your Article', 'super-programmatic-seo'); ?></h1>
        
        <?php if ($success_message): ?>
            <!-- SUCCESS MESSAGE - Prominent Box -->
            <div style="max-width: 800px; margin: 30px 0; padding: 30px; background: linear-gradient(135deg, #00a32a 0%, #008a20 100%); color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                <div style="text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
                    <h2 style="color: white; margin: 0 0 15px 0; font-size: 28px;"><?php esc_html_e('Article Generated Successfully!', 'super-programmatic-seo'); ?></h2>
                    <p style="font-size: 16px; margin-bottom: 25px; line-height: 1.6;">
                        <?php esc_html_e('Your SEO-optimized article has been created and saved as a draft.', 'super-programmatic-seo'); ?>
                    </p>
                    
                    <div style="background: rgba(255,255,255,0.2); padding: 20px; border-radius: 6px; margin-bottom: 25px;">
                        <h3 style="color: white; margin: 0 0 10px 0; font-size: 18px;"><?php esc_html_e('📋 Next Steps:', 'super-programmatic-seo'); ?></h3>
                        <ol style="text-align: left; display: inline-block; margin: 0; padding-left: 20px; font-size: 15px; line-height: 1.8;">
                            <li><?php esc_html_e('Click the button below to review your article', 'super-programmatic-seo'); ?></li>
                            <li><?php esc_html_e('Edit the content if needed (add images, adjust text, etc.)', 'super-programmatic-seo'); ?></li>
                            <li><?php esc_html_e('Click "Publish" button in WordPress editor to make it live', 'super-programmatic-seo'); ?></li>
                            <li><?php esc_html_e('Share your published article with your audience!', 'super-programmatic-seo'); ?></li>
                        </ol>
                    </div>
                    
                    <?php
                    // Extract post ID from success message
                    preg_match('/post=(\d+)/', $success_message, $matches);
                    $post_id = isset($matches[1]) ? $matches[1] : 0;
                    $edit_link = $post_id ? get_edit_post_link($post_id) : '#';
                    ?>
                    
                    <a href="<?php echo esc_url($edit_link); ?>" class="button" style="background: white; color: #00a32a; border: none; padding: 12px 30px; font-size: 16px; font-weight: bold; text-decoration: none; display: inline-block; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.2); margin-right: 10px;">
                        <?php esc_html_e('📝 Review & Publish Article', 'super-programmatic-seo'); ?>
                    </a>
                    
                    <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-easy-article'); ?>" class="button" style="background: rgba(255,255,255,0.3); color: white; border: 1px solid white; padding: 12px 30px; font-size: 16px; text-decoration: none; display: inline-block; border-radius: 4px;">
                        <?php esc_html_e('✨ Generate Another Article', 'super-programmatic-seo'); ?>
                    </a>
                </div>
            </div>
            
            <!-- Show remaining articles counter after success -->
            <div class="card" style="max-width: 400px; margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
                <p style="margin: 0;">
                    <strong><?php esc_html_e('Articles Remaining This Month:', 'super-programmatic-seo'); ?></strong> 
                    <span style="color: #00a32a; font-weight: bold; font-size: 18px;">
                        <?php 
                        $remaining = $monthly_limit - $monthly_usage;
                        echo esc_html($remaining); 
                        ?>
                    </span>
                </p>
            </div>
            
        <?php else: ?>
            <!-- SHOW FORM ONLY IF NO SUCCESS -->
            <p><?php esc_html_e('Simply enter a topic and we\'ll create a complete SEO-optimized article.', 'super-programmatic-seo'); ?></p>
            
            <!-- Monthly Usage Counter -->
            <div class="card" style="max-width: 400px; margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 4px; background: #f9f9f9;">
                <h3 style="margin-top: 0;"><?php esc_html_e('Monthly Usage', 'super-programmatic-seo'); ?></h3>
                <p style="margin: 10px 0;">
                    <strong><?php esc_html_e('Articles Generated:', 'super-programmatic-seo'); ?></strong> 
                    <span style="color: <?php echo $monthly_usage >= $monthly_limit ? '#d63638' : '#00a32a'; ?>; font-weight: bold;">
                        <?php echo esc_html($monthly_usage); ?>/<?php echo esc_html($monthly_limit); ?>
                    </span>
                </p>
                <?php if ($monthly_usage >= $monthly_limit): ?>
                    <p style="color: #d63638; font-weight: bold; margin: 10px 0;">
                        <?php esc_html_e('Monthly limit reached!', 'super-programmatic-seo'); ?>
                    </p>
                    <p style="margin: 10px 0;">
                        <a href="https://superprogrammaticseo.ai/pricing" class="button button-primary" target="_blank">
                            <?php esc_html_e('Upgrade to PRO for 300 Articles/Month', 'super-programmatic-seo'); ?>
                        </a>
                    </p>
                <?php else: ?>
                    <p style="color: #00a32a; margin: 10px 0;">
                        <?php 
                        $remaining = $monthly_limit - $monthly_usage;
                        printf(
                            esc_html(_n('You have %d article remaining this month.', 'You have %d articles remaining this month.', $remaining, 'super-programmatic-seo')),
                            $remaining
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($error_message): ?>
                <div class="notice notice-error"><p><?php echo esc_html($error_message); ?></p></div>
            <?php endif; ?>

            <?php if (!$config_status['all_complete']): ?>
                <div class="notice notice-warning">
                    <p><strong><?php esc_html_e('⚠️ Configuration Required', 'super-programmatic-seo'); ?></strong></p>
                    <p><?php esc_html_e('Please configure the following before generating articles:', 'super-programmatic-seo'); ?></p>
                    <ul style="margin-left: 20px;">
                        <?php if (!$config_status['api_key']): ?>
                            <li>❌ <strong><?php esc_html_e('Groq API Key', 'super-programmatic-seo'); ?></strong> - <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-api-settings'); ?>"><?php esc_html_e('Configure Now', 'super-programmatic-seo'); ?></a></li>
                        <?php endif; ?>
                        <?php if (!$config_status['company_name'] || !$config_status['company_products']): ?>
                            <li>❌ <strong><?php esc_html_e('Company Details', 'super-programmatic-seo'); ?></strong> - <a href="<?php echo admin_url('admin.php?page=super-programmatic-seo-company-details'); ?>"><?php esc_html_e('Add Details', 'super-programmatic-seo'); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php elseif ($monthly_usage >= $monthly_limit): ?>
                <div class="notice notice-error">
                    <p><strong><?php esc_html_e('Monthly limit reached - Upgrade to PRO', 'super-programmatic-seo'); ?></strong></p>
                </div>
            <?php endif; ?>
            
            <form method="post" action="">
                <?php wp_nonce_field('super_programmatic_seo_easy_article', '_wpnonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="article_title"><?php esc_html_e('Article Topic/Keyword', 'super-programmatic-seo'); ?></label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="article_title" 
                                   name="article_title" 
                                   class="regular-text" 
                                   placeholder="<?php esc_attr_e('Best SEO Practices for WordPress', 'super-programmatic-seo'); ?>"
                                   value="<?php echo esc_attr(isset($_POST['article_title']) ? $_POST['article_title'] : ''); ?>"
                                   maxlength="70"
                                   required>
                            <p class="description">
                                <span id="char-count">0</span>/70 <?php esc_html_e('characters', 'super-programmatic-seo'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <!-- Generating Overlay (hidden by default) -->
                <div id="sps-generating-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 99999; justify-content: center; align-items: center;">
                    <div style="background: white; padding: 40px 60px; border-radius: 12px; text-align: center; box-shadow: 0 10px 40px rgba(0,0,0,0.3); max-width: 500px;">
                        <div class="spinner is-active" style="float: none; margin: 0 auto 20px; width: 40px; height: 40px;"></div>
                        <h2 style="margin: 0 0 15px 0; color: #1e3a5f;">🚀 Generating your SEO article...</h2>
                        <p style="margin: 0 0 10px 0; color: #666; font-size: 16px;">Creating a comprehensive 4,000-6,000 character article optimized for search engines.</p>
                        <p style="margin: 0; color: #999; font-size: 14px;"><em>This usually takes 15-30 seconds. Please wait...</em></p>
                    </div>
                </div>

                <p class="submit">
                    <?php if ($config_status['all_complete'] && $monthly_usage < $monthly_limit): ?>
                        <input type="submit" name="generate_easy_article" id="generate-article-btn" class="button button-primary" value="<?php esc_attr_e('Generate Article', 'super-programmatic-seo'); ?>">
                    <?php elseif ($monthly_usage >= $monthly_limit): ?>
                        <a href="https://superprogrammaticseo.ai/pricing" class="button button-primary" target="_blank">
                            <?php esc_html_e('Upgrade to PRO', 'super-programmatic-seo'); ?>
                        </a>
                    <?php else: ?>
                        <input type="submit" name="generate_easy_article" id="generate-article-btn-disabled" class="button button-secondary" value="<?php esc_attr_e('Complete Configuration First', 'super-programmatic-seo'); ?>" disabled>
                    <?php endif; ?>
                </p>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('article_title');
        const counter = document.getElementById('char-count');
        const form = document.querySelector('form');
        const overlay = document.getElementById('sps-generating-overlay');
        
        if (input && counter) {
            input.addEventListener('input', function() {
                counter.textContent = this.value.length;
            });
        }
        
        // Show generating overlay on form submit
        if (form && overlay) {
            form.addEventListener('submit', function(e) {
                const submitBtn = document.getElementById('generate-article-btn');
                if (submitBtn && !submitBtn.disabled) {
                    overlay.style.display = 'flex';
                }
            });
        }
    });
    </script>
    <?php
}

/**
 * Get monthly usage count
 */
function super_programmatic_seo_get_monthly_usage() {
    $current_month = date('Y-m');
    $usage_data = get_option('super_programmatic_seo_monthly_usage', []);
    
    if (!isset($usage_data[$current_month])) {
        return 0;
    }
    
    return (int) $usage_data[$current_month];
}

/**
 * Increment monthly usage
 */
function super_programmatic_seo_increment_monthly_usage() {
    $current_month = date('Y-m');
    $usage_data = get_option('super_programmatic_seo_monthly_usage', []);
    
    if (!isset($usage_data[$current_month])) {
        $usage_data[$current_month] = 0;
    }
    
    $usage_data[$current_month]++;
    
    // Clean up old months (keep only last 12 months)
    $cutoff_date = date('Y-m', strtotime('-12 months'));
    foreach ($usage_data as $month => $count) {
        if ($month < $cutoff_date) {
            unset($usage_data[$month]);
        }
    }
    
    update_option('super_programmatic_seo_monthly_usage', $usage_data);
}

/**
 * Generate Easy Article with automatic SEO prompt using Groq API
 * 
 * @param string $title Article title/keyword
 * @param bool $auto_publish Whether to publish the article immediately (default: false for drafts)
 * @return array Success status and post ID or error message
 */
function super_programmatic_seo_generate_easy_article($title, $auto_publish = false) {
    // Load Groq API class
    require_once SUPER_PROGRAMMATIC_SEO_DIR . 'includes/api/deepseek.php';
    
    // Check Groq API key configuration
    $api_key_configured = !empty(get_option('groq_api_key'));
    
    if (!$api_key_configured) {
        return [
            'success' => false,
            'message' => __('Groq API key is not configured. Please configure it in API Settings.', 'super-programmatic-seo')
        ];
    }
    
    // Get company details
    $company_details = get_option('super_programmatic_seo_company_details', []);
    $company_name = $company_details['name'] ?? get_bloginfo('name');
    
    try {
        // Create post (draft for Easy Article, publish for Campaigns)
        $post_id = wp_insert_post([
            'post_title' => $title,
            'post_status' => $auto_publish ? 'publish' : 'draft',
            'post_content' => '',
            'post_author' => get_current_user_id(),
        ]);
        
        if (is_wp_error($post_id)) {
            return [
                'success' => false,
                'message' => $post_id->get_error_message()
            ];
        }
        
        // Get company details for prompt
        $company_products = $company_details['products'] ?? '';
        $company_slogan = $company_details['slogan'] ?? '';
        
        // Generate SEO-optimized content using Groq API
        $seo_prompt = super_programmatic_seo_get_easy_article_prompt($title, $company_name, $company_products, $company_slogan);
        
        // Use Groq API
        $content = PSEO_Google_Gemini_API::generate_article_with_ai($seo_prompt);
        
        if (is_wp_error($content)) {
            wp_delete_post($post_id, true);
            return [
                'success' => false,
                'message' => __('Failed to generate content: ' . $content->get_error_message(), 'super-programmatic-seo')
            ];
        }
        
        if (empty($content)) {
            wp_delete_post($post_id, true);
            return [
                'success' => false,
                'message' => __('No content was generated.', 'super-programmatic-seo')
            ];
        }
        
        // Update post with generated content
        wp_update_post([
            'ID' => $post_id,
            'post_content' => $content,
            'post_status' => $auto_publish ? 'publish' : 'draft'
        ]);

        // Attach featured image from enabled image provider (Pexels/Unsplash/Pixabay)
        if ( function_exists( 'sps_fetch_featured_image' ) ) {
            sps_fetch_featured_image( $title, $post_id );
        }
        
        // Mark post as AI-generated (for future features)
        // Note: TOC is not available in FREE version
        update_post_meta($post_id, '_super_programmatic_seo_generated', true);
        update_post_meta($post_id, '_super_programmatic_seo_generated_date', current_time('mysql'));
        
        // If auto-publishing, log the publication
        if ($auto_publish) {
            error_log('SPS FREE Campaigns: Article "' . $title . '" published automatically (Post ID: ' . $post_id . ')');
        }
        
        return [
            'success' => true,
            'post_id' => $post_id
        ];
        
    } catch (Exception $e) {
        if (isset($post_id)) {
            wp_delete_post($post_id, true);
        }
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Get SEO-optimized prompt for Easy Article
 */
function super_programmatic_seo_get_easy_article_prompt($title, $company_name, $company_products = '', $company_slogan = '') {
    $prompt = "You are an expert in SEO and Copywriting. Generate a complete article in English about the topic: '{$title}' for {$company_name}.\n\n";
    
    // Add company information if available
    if (!empty($company_products) || !empty($company_slogan)) {
        $prompt .= "--- COMPANY INFORMATION ---\n";
        $prompt .= "Company Name: {$company_name}\n";
        if (!empty($company_slogan)) {
            $prompt .= "Company Slogan/Tagline: {$company_slogan}\n";
        }
        if (!empty($company_products)) {
            $prompt .= "Company Products/Services: {$company_products}\n";
        }
        $prompt .= "\n";
    }
    
    $prompt .= "--- FORMAT AND CONTENT RULES ---\n";
    $prompt .= "1. Return ONLY the article body content. Do NOT include the main post title.\n";
    $prompt .= "2. Use **complete HTML tags** (`<h2>`, `<h3>`, `<p>`, `<ul>`, `<li>`, `<strong>`) for all structure. Do NOT use Markdown.\n";
    $prompt .= "3. CRITICAL: The article MUST be between **4,000 and 6,000 characters** (MANDATORY RANGE). This is a comprehensive article, not a short post.\n";
    $prompt .= "4. The tone should be engaging, persuasive (storytelling), and SEO-optimized with natural use of keyword synonyms.\n";
    $prompt .= "5. **Required H2 Structure:**\n";
    $prompt .= "   - `<h2>Introduction to: {$title}</h2>`\n";
    $prompt .= "   - Three thematic and relevant `<h2>` sections about the topic\n";
    $prompt .= "   - `<h2>Conclusion about {$title}</h2>`\n";
    $prompt .= "6. **H3 Structure and Lists:** Include at least one section with **three `<h3>` subheadings** and another section with an unordered list (`<ul>`).\n";
    $prompt .= "7. **SEO and Content:**\n";
    $prompt .= "   - Include the keyword '{$title}' naturally throughout the content\n";
    $prompt .= "   - Use synonyms and variations of the keyword\n";
    $prompt .= "   - Apply storytelling and persuasive copywriting techniques\n";
    $prompt .= "   - Include a call-to-action mentioning {$company_name}\n";
    $prompt .= "   - Make the content engaging and informative\n";
    $prompt .= "8. **HTML Format:** Use tags like `<p>`, `<strong>`, `<ul>`, `<li>` to structure the content.\n";
    
    // Add company commentary requirement
    if (!empty($company_products)) {
        $prompt .= "9. **Company Commentary (REQUIRED):** At the very end of the article, after the conclusion, add exactly ONE paragraph (wrapped in `<p>` tags) that:\n";
        $prompt .= "   - Comments on {$company_name} and how they relate to the topic '{$title}'\n";
        $prompt .= "   - Explains how {$company_name} views or approaches this topic based on their expertise\n";
        $prompt .= "   - Connects the topic to their products/services: {$company_products}\n";
        $prompt .= "   - Should be natural, relevant, and seamlessly integrated into the article flow\n";
        $prompt .= "   - Should be approximately 150-200 words\n";
    }
    
    $prompt .= "--- ARTICLE CONTENT ---";
    
    return $prompt;
}

// Image functions removed for FREE version - these are PRO features

// Add JavaScript for character counter
add_action('admin_footer', 'super_programmatic_seo_easy_article_scripts');
function super_programmatic_seo_easy_article_scripts() {
    $screen = get_current_screen();
    if ($screen && $screen->id === 'super-programmatic-seo_page_super-programmatic-seo-easy-article') {
        ?>
        <script>
        jQuery(document).ready(function($) {
            var titleInput = $('#article_title');
            var maxLength = 70;
            
            // Character counter is already in HTML, no need to add another one
            
            // Form validation
            $('form').on('submit', function(e) {
                var title = titleInput.val().trim();
                if (title.length > maxLength) {
                    e.preventDefault();
                    alert('Article title must be 70 characters or less.');
                    titleInput.focus();
                    return false;
                }
            });
            
            // Easy Article Button Visibility Diagnostic and Force
            const generateBtn = document.querySelector('input[name="generate_easy_article"]');
            const generateBtnDisabled = document.querySelector('input[name="generate_easy_article"][disabled]');
            const upgradeLink = document.querySelector('a[href*="superprogrammaticseo.ai/pricing"]');
            const submitContainer = document.querySelector('.submit');
            
            // Diagnostic: Check if buttons exist and are visible
            console.log('Easy Article Debug:', {
                generateBtn: generateBtn,
                generateBtnDisabled: generateBtnDisabled,
                upgradeLink: upgradeLink,
                submitContainer: submitContainer,
                containerDisplay: submitContainer ? window.getComputedStyle(submitContainer).display : 'not found'
            });
            
            // Force button visibility - Primary buttons
            if (generateBtn) {
                generateBtn.style.display = 'inline-block';
                generateBtn.style.visibility = 'visible';
                generateBtn.style.opacity = '1';
                console.log('Primary generate button forced to be visible');
            }
            
            if (generateBtnDisabled) {
                generateBtnDisabled.style.display = 'inline-block';
                generateBtnDisabled.style.visibility = 'visible';
                generateBtnDisabled.style.opacity = '1';
                console.log('Primary disabled button forced to be visible');
            }
            
            if (upgradeLink) {
                upgradeLink.style.display = 'inline-block';
                upgradeLink.style.visibility = 'visible';
                upgradeLink.style.opacity = '1';
                console.log('Upgrade link forced to be visible');
            }
            
            if (submitContainer) {
                submitContainer.style.display = 'block';
                submitContainer.style.visibility = 'visible';
                submitContainer.style.opacity = '1';
                console.log('Primary container forced to be visible');
            }
        });
        </script>
        
        <!-- Diagnostic and Force Visibility Styles -->
        <style>
            .submit {
                display: block !important;
                visibility: visible !important;
                opacity: 1 !important;
                margin-top: 20px !important;
                padding: 10px 0 !important;
                border-top: 1px solid #ddd !important;
            }
            .submit input[type="submit"] {
                display: inline-block !important;
                visibility: visible !important;
                opacity: 1 !important;
                margin-right: 10px !important;
                padding: 8px 16px !important;
                font-size: 14px !important;
                line-height: 1.5 !important;
                text-decoration: none !important;
                border-radius: 3px !important;
            }
            .submit input[type="submit"]:not([disabled]) {
                background: #0073aa !important;
                color: white !important;
                border: 1px solid #0073aa !important;
                cursor: pointer !important;
            }
            .submit input[type="submit"]:not([disabled]):hover {
                background: #005a87 !important;
                border-color: #005a87 !important;
            }
            .submit input[type="submit"][disabled] {
                background: #666 !important;
                color: white !important;
                border: 1px solid #666 !important;
                cursor: not-allowed !important;
            }
            .submit a.button {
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
            }
            .submit a.button:hover {
                background: #005a87 !important;
                border-color: #005a87 !important;
            }
            .submit .description {
                display: block !important;
                visibility: visible !important;
                opacity: 1 !important;
                margin-top: 10px !important;
                color: #666 !important;
                font-style: italic !important;
            }
            .character-counter {
                font-size: 12px;
                margin-top: 5px;
                font-weight: bold;
            }
        </style>
        <?php
    }
}
