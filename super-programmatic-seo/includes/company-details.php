<?php
/**
 * Company Details Management
 * @package Super_Programmatic_SEO
 * @author  Defin Azul Dev Team
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('super_programmatic_seo_render_company_page')) :

/**
 * Render the company details admin page
 */
function super_programmatic_seo_render_company_page() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'super-programmatic-seo'));
    }

    // Get saved company details
    $company = get_option('super_programmatic_seo_company_details', array(
        'name' => '',
        'slogan' => '',
        'products' => '',
        'phone_country_code' => '+1',
        'phone_number' => '',
        'email' => ''
    ));

    // Handle form submission
    if (isset($_POST['submit_company_details']) && check_admin_referer('super_programmatic_seo_save_company_details', '_wpnonce')) {
        // Sanitize all inputs
        // Use full_phone (with country code) if available, otherwise fall back to company_phone
        $phone_value = !empty($_POST['full_phone']) ? $_POST['full_phone'] : $_POST['company_phone'];
        
        $updated_company = array(
            'name' => sanitize_text_field($_POST['company_name'] ?? ''),
            'slogan' => sanitize_text_field($_POST['company_slogan'] ?? ''),
            'products' => sanitize_textarea_field($_POST['company_products'] ?? ''),
            'phone' => sanitize_text_field($phone_value ?? ''),
            'email' => sanitize_email($_POST['company_email'] ?? '')
        );

        // Validate required fields
        if (empty($updated_company['name'])) {
            add_settings_error('super_programmatic_seo_company_messages', 'super_programmatic_seo_company_error', __('Company name is required', 'super-programmatic-seo'), 'error');
        } elseif (empty($updated_company['products'])) {
            add_settings_error('super_programmatic_seo_company_messages', 'super_programmatic_seo_company_error', __('Products/Services description is required', 'super-programmatic-seo'), 'error');
        } elseif (!empty($updated_company['email']) && !is_email($updated_company['email'])) {
            add_settings_error('super_programmatic_seo_company_messages', 'super_programmatic_seo_company_error', __('Invalid email address', 'super-programmatic-seo'), 'error');
        } else {
            // Save to database
            update_option('super_programmatic_seo_company_details', $updated_company);
            $company = $updated_company;
            add_settings_error('super_programmatic_seo_company_messages', 'super_programmatic_seo_company_success', __('Company details saved successfully!', 'super-programmatic-seo'), 'success');
        }
    }

    // Show errors/success
    settings_errors('super_programmatic_seo_company_messages');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Company Details', 'super-programmatic-seo'); ?></h1>
        <p><?php esc_html_e('This information will be automatically included in generated articles where relevant.', 'super-programmatic-seo'); ?></p>

        <form method="post" action="">
            <?php wp_nonce_field('super_programmatic_seo_save_company_details', '_wpnonce'); ?>
            
            <div class="notice notice-info" style="margin-bottom: 20px;">
                <p><strong><?php esc_html_e('Save Your Information', 'super-programmatic-seo'); ?></strong></p>
                <p><?php esc_html_e('Fill out the information below and click "Save Company Details" to store your company information.', 'super-programmatic-seo'); ?></p>
            </div>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="company_name"><?php esc_html_e('Company Name', 'super-programmatic-seo'); ?> <span class="required">*</span></label></th>
                    <td>
                        <input required type="text" id="company_name" name="company_name" value="<?php echo esc_attr( !empty($company['name']) ? $company['name'] : get_bloginfo('name') ); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e('Your official business name (required)', 'super-programmatic-seo'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="company_slogan"><?php esc_html_e('Slogan/Tagline', 'super-programmatic-seo'); ?></label></th>
                    <td>
                        <input type="text" id="company_slogan" name="company_slogan" value="<?php echo esc_attr($company['slogan']); ?>" class="regular-text" placeholder="<?php esc_attr_e('e.g., Your Success is Our Mission', 'super-programmatic-seo'); ?>">
                        <p class="description"><?php esc_html_e('Your company tagline or slogan (optional)', 'super-programmatic-seo'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="company_products"><?php esc_html_e('Products/Services Description', 'super-programmatic-seo'); ?> <span class="required">*</span></label></th>
                    <td>
                        <textarea required id="company_products" name="company_products" rows="5" maxlength="500" class="large-text" placeholder="<?php esc_attr_e('Describe what your company offers...', 'super-programmatic-seo'); ?>"><?php echo esc_textarea($company['products']); ?></textarea>
                        <p class="description"><?php esc_html_e('Detailed description of what you offer (required, up to 500 characters)', 'super-programmatic-seo'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="company_phone"><?php esc_html_e('Phone Number', 'super-programmatic-seo'); ?></label>
                    </th>
                    <td>
                        <input type="tel" id="company_phone" name="company_phone"
                            value="<?php echo esc_attr($company['phone'] ?? ''); ?>" class="regular-text">
                        <input type="hidden" id="full_phone" name="full_phone">
                        <p class="description"><?php esc_html_e('Select country and enter phone number.', 'super-programmatic-seo'); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="company_email"><?php esc_html_e('Email Address', 'super-programmatic-seo'); ?></label></th>
                    <td>
                        <input type="email" id="company_email" name="company_email" value="<?php echo esc_attr($company['email']); ?>" class="regular-text" placeholder="<?php esc_attr_e('contact@yourcompany.com', 'super-programmatic-seo'); ?>">
                        <p class="description"><?php esc_html_e('Primary contact email (optional)', 'super-programmatic-seo'); ?></p>
                    </td>
                </tr>
            </table>
            
            <!-- Primary Submit Button -->
            <p class="submit" style="display: block !important; visibility: visible !important; margin-top: 20px; padding: 10px 0; border-top: 1px solid #ddd;">
                <input type="submit" name="submit_company_details" id="submit" class="button button-primary" value="<?php esc_attr_e('Save Company Details', 'super-programmatic-seo'); ?>" style="display: inline-block !important; visibility: visible !important; margin-right: 10px;">
                <p class="description" style="margin-top: 10px; display: block !important; visibility: visible !important;">
                    <?php esc_html_e('Click this button to save your company information to the database.', 'super-programmatic-seo'); ?>
                </p>
            </p>
        </form>
        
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
            .submit input[type="submit"]:hover {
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
        </style>
        
        <script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.querySelector("#company_phone");
    const hiddenFull = document.querySelector("#full_phone");

    if (input) {
        const iti = window.intlTelInput(input, {
            initialCountry: "auto",
            geoIpLookup: function (success) {
                fetch("https://ipapi.co/json")
                    .then(res => res.json())
                    .then(data => success(data.country_code))
                    .catch(() => success("us"));
            },
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"
        });

        // Store full number in hidden field before submit
        if (input.form && hiddenFull) {
            input.form.addEventListener('submit', function (e) {
                const fullNumber = iti.getNumber();
                hiddenFull.value = fullNumber;
                console.log('Saving phone number:', fullNumber);
            });
        }

        // Update hidden field when phone number changes
        input.addEventListener('blur', function() {
            if (hiddenFull) {
                hiddenFull.value = iti.getNumber();
            }
        });
    }
});
</script>

    </div>
    <?php
}

function super_programmatic_seo_admin_phone_input_assets($hook) {
    // Load intl-tel-input library
    wp_enqueue_style('intl-tel-input-css', 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.min.css');
    wp_enqueue_script('intl-tel-input-js', 'https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js', [], null, true);
}
add_action('admin_enqueue_scripts', 'super_programmatic_seo_admin_phone_input_assets');

/**
 * Register company details settings
 */
function super_programmatic_seo_register_company_settings() {
    register_setting(
        'super_programmatic_seo_company_settings',
        'super_programmatic_seo_company_details',
        array(
            'sanitize_callback' => 'super_programmatic_seo_sanitize_company_details'
        )
    );
}
add_action('admin_init', 'super_programmatic_seo_register_company_settings');

/**
 * Sanitize and validate company details before saving
 */
function super_programmatic_seo_sanitize_company_details($input) {
    $output = array();
    
    // Required fields
    $output['name'] = sanitize_text_field($input['name'] ?? '');
    $output['products'] = sanitize_textarea_field($input['products'] ?? '');
    
    // Optional fields
    $output['slogan'] = sanitize_text_field($input['slogan'] ?? '');
    $output['phone'] = sanitize_text_field($input['phone'] ?? '');
    $output['email'] = sanitize_email($input['email'] ?? '');

    // Validation
    if (empty($output['name'])) {
        add_settings_error('super_programmatic_seo_company_details', 'invalid-name', __('Company name is required', 'super-programmatic-seo'));
    }

    if (empty($output['products'])) {
        add_settings_error('super_programmatic_seo_company_details', 'invalid-products', __('Products/Services description is required', 'super-programmatic-seo'));
    }

    if (!empty($output['email']) && !is_email($output['email'])) {
        add_settings_error('super_programmatic_seo_company_details', 'invalid-email', __('Invalid email address format', 'super-programmatic-seo'));
        $output['email'] = '';
    }

    // Limit products description to 500 chars
    if (isset($output['products']) && strlen($output['products']) > 500) {
        $output['products'] = substr($output['products'], 0, 500);
        add_settings_error('super_programmatic_seo_company_details', 'truncated-products', 
            __('Products/Services description was truncated to 500 characters', 'super-programmatic-seo'), 
            'notice-info'
        );
    }

    return $output;
}

endif; // End if(!function_exists())
