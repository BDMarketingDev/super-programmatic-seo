<?php
/**
 * Company Templates and Shortcodes
 * * @package Super_Programmatic_SEO
 * * @author  Defin Azul Dev Team
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register company shortcodes
 */
add_action('init', 'pseo_register_company_shortcodes');
function pseo_register_company_shortcodes() {
    // Basic company info
    add_shortcode('pseo_company', 'pseo_company_shortcode');
    add_shortcode('pseo_company_name', 'pseo_company_name_shortcode');
    add_shortcode('pseo_company_slogan', 'pseo_company_slogan_shortcode');
    
    // Products and services (FREE version)
    add_shortcode('pseo_company_products', 'pseo_company_products_shortcode');
    
    // Contact information (FREE version - limited)
    add_shortcode('pseo_company_contact', 'pseo_company_contact_shortcode');
    add_shortcode('pseo_company_phone', 'pseo_company_phone_shortcode');
    add_shortcode('pseo_company_email', 'pseo_company_email_shortcode');
}

/**
 * Main company shortcode [pseo_company]
 */
function pseo_company_shortcode($atts) {
    $company = get_option('pseo_company_details', array());
    if (empty($company['name'])) return '';
    
    $atts = shortcode_atts(array(
        'show' => 'all', // name, slogan, products, exclusions, contact, all
        'layout' => 'block', // block, inline, list
        'show_titles' => 'true' // show section titles
    ), $atts, 'pseo_company');
    
    ob_start();
    
    // Determine wrapper
    $wrapper_open = $atts['layout'] === 'inline' ? '<span class="pseo-company-info">' : 
                   ($atts['layout'] === 'list' ? '<ul class="pseo-company-info">' : 
                   '<div class="pseo-company-info">');
    
    $wrapper_close = $atts['layout'] === 'inline' ? '</span>' : 
                    ($atts['layout'] === 'list' ? '</ul>' : '</div>');
    
    echo $wrapper_open;
    
    // Show selected elements
    $show_titles = filter_var($atts['show_titles'], FILTER_VALIDATE_BOOLEAN);
    
    if (in_array($atts['show'], ['all', 'name'])) {
        if ($atts['layout'] === 'list') {
            echo '<li>' . pseo_company_name_shortcode() . '</li>';
        } else {
            echo pseo_company_name_shortcode();
        }
    }
    
    if (in_array($atts['show'], ['all', 'slogan']) && !empty($company['slogan'])) {
        if ($atts['layout'] === 'list') {
            echo '<li>' . pseo_company_slogan_shortcode() . '</li>';
        } else {
            echo pseo_company_slogan_shortcode();
        }
    }
    
    if (in_array($atts['show'], ['all', 'products']) && !empty($company['products'])) {
        echo pseo_company_products_shortcode(array('show_title' => $show_titles));
    }
    
    // Exclusions removed for FREE version
    
    if (in_array($atts['show'], ['all', 'contact'])) {
        echo pseo_company_contact_shortcode(array('show_title' => $show_titles));
    }
    
    echo $wrapper_close;
    
    return ob_get_clean();
}

/**
 * Individual company shortcodes
 */
function pseo_company_name_shortcode($atts = array()) {
    $company = get_option('pseo_company_details', array());
    return !empty($company['name']) ? '<span class="pseo-company-name">' . esc_html($company['name']) . '</span>' : '';
}

function pseo_company_slogan_shortcode($atts = array()) {
    $company = get_option('pseo_company_details', array());
    return !empty($company['slogan']) ? '<span class="pseo-company-slogan">' . esc_html($company['slogan']) . '</span>' : '';
}

function pseo_company_products_shortcode($atts = array()) {
    $company = get_option('pseo_company_details', array());
    if (empty($company['products'])) return '';
    
    $atts = shortcode_atts(array(
        'show_title' => true,
        'wrapper' => 'div',
        'title' => __('Our Products/Services', 'super-programmatic-seo')
    ), $atts, 'pseo_company_products');
    
    ob_start();
    
    echo $atts['wrapper'] === 'div' ? '<div class="pseo-company-products">' : '';
    
    if (filter_var($atts['show_title'], FILTER_VALIDATE_BOOLEAN)) {
        echo '<h4 class="pseo-products-title">' . esc_html($atts['title']) . '</h4>';
    }
    
    echo wpautop(wp_kses_post($company['products']));
    
    echo $atts['wrapper'] === 'div' ? '</div>' : '';
    
    return ob_get_clean();
}

// Exclusions shortcode removed for FREE version

function pseo_company_contact_shortcode($atts = array()) {
    $company = get_option('pseo_company_details', array());
    $contact_items = array();
    
    if (!empty($company['phone'])) {
        $contact_items[] = sprintf(
            '<span class="pseo-contact-phone">%s: <a href="tel:%s">%s</a></span>',
            __('Phone', 'super-programmatic-seo'),
            esc_attr(preg_replace('/[^0-9+]/', '', $company['phone'])),
            esc_html($company['phone'])
        );
    }
    
    if (!empty($company['email'])) {
        $contact_items[] = sprintf(
            '<span class="pseo-contact-email">%s: <a href="mailto:%s">%s</a></span>',
            __('Email', 'super-programmatic-seo'),
            esc_attr($company['email']),
            esc_html($company['email'])
        );
    }
    
    // Website and address removed for FREE version
    
    if (empty($contact_items)) return '';
    
    $atts = shortcode_atts(array(
        'show_title' => true,
        'title' => __('Contact Us', 'super-programmatic-seo'),
        'layout' => 'block'
    ), $atts, 'pseo_company_contact');
    
    ob_start();
    
    echo '<div class="pseo-company-contact">';
    
    if (filter_var($atts['show_title'], FILTER_VALIDATE_BOOLEAN)) {
        echo '<h4 class="pseo-contact-title">' . esc_html($atts['title']) . '</h4>';
    }
    
    if ($atts['layout'] === 'inline') {
        echo '<div class="pseo-contact-items-inline">';
        echo implode(' | ', $contact_items);
        echo '</div>';
    } else {
        echo '<div class="pseo-contact-items">';
        echo implode('<br>', $contact_items);
        echo '</div>';
    }
    
    echo '</div>';
    
    return ob_get_clean();
}

// Individual contact shortcodes (remain unchanged from previous version)
function pseo_company_phone_shortcode($atts = array()) {
    $company = get_option('pseo_company_details', array());
    if (empty($company['phone'])) return '';
    
    return sprintf(
        '<a href="tel:%s" class="pseo-company-phone">%s</a>',
        esc_attr(preg_replace('/[^0-9+]/', '', $company['phone'])),
        esc_html($company['phone'])
    );
}

function pseo_company_email_shortcode($atts = array()) {
    $company = get_option('pseo_company_details', array());
    if (empty($company['email'])) return '';
    
    return sprintf(
        '<a href="mailto:%s" class="pseo-company-email">%s</a>',
        esc_attr($company['email']),
        esc_html($company['email'])
    );
}

// Website and address shortcodes removed for FREE version

/**
 * Default company footer template
 */
function pseo_get_company_footer_template() {
    $company = get_option('pseo_company_details', array());
    if (empty($company['name'])) return '';
    
    ob_start();
    ?>
    <footer class="pseo-company-footer">
        <div class="pseo-company-footer-inner">
            <div class="pseo-company-branding">
                <h3><?php echo esc_html($company['name']); ?></h3>
                <?php if (!empty($company['slogan'])) : ?>
                    <p class="pseo-company-slogan"><?php echo esc_html($company['slogan']); ?></p>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($company['products'])) : ?>
            <div class="pseo-company-offerings">
                <h4><?php _e('Our Offerings', 'super-programmatic-seo'); ?></h4>
                <?php echo wpautop(wp_kses_post($company['products'])); ?>
            </div>
            <?php endif; ?>
            
            <!-- Exclusions section removed for FREE version -->
            
            <div class="pseo-company-contact">
                <h4><?php _e('Contact Us', 'super-programmatic-seo'); ?></h4>
                <?php echo pseo_company_contact_shortcode(array('show_title' => false)); ?>
            </div>
        </div>
    </footer>
    <?php
    return ob_get_clean();
}

/**
 * Enqueue template styles when shortcodes are used
 */
add_action('wp_enqueue_scripts', 'pseo_maybe_enqueue_company_styles');
function pseo_maybe_enqueue_company_styles() {
    global $post;
    if (is_a($post, 'WP_Post') && (
        has_shortcode($post->post_content, 'pseo_company') || 
        has_shortcode($post->post_content, 'pseo_company_products') ||
        has_shortcode($post->post_content, 'pseo_company_exclusions') ||
        strpos($post->post_content, 'pseo-company-') !== false
    )) {
        wp_enqueue_style(
            'pseo-company-styles',
            plugins_url('assets/css/company-styles.css', dirname(__FILE__)),
            array(),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'assets/css/company-styles.css')
        );
    }
}