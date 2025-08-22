<?php
/**
 * Admin Page Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Admin_Page {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_wpbr_toggle_module', array($this, 'ajax_toggle_module'));
        add_action('wp_ajax_wpbr_clear_cache', array($this, 'ajax_clear_cache'));
        add_action('wp_ajax_wpbr_test_module', array($this, 'ajax_test_module'));
    }
    
    public function add_admin_menu() {
        add_options_page(
            __('WP Bangla Radar Settings', 'wp-bangla-radar'),
            __('WP Bangla Radar', 'wp-bangla-radar'),
            'manage_options',
            'wp-bangla-radar',
            array($this, 'admin_page')
        );
    }
    
    public function register_settings() {
        register_setting('wpbr_settings_group', 'wpbr_settings', array($this, 'sanitize_settings'));
    }
    
    public function sanitize_settings($input) {
        $sanitized = array();
        
        $sanitized['enabled_modules'] = isset($input['enabled_modules']) ? 
            array_map('sanitize_text_field', (array) $input['enabled_modules']) : array();
        
        $sanitized['default_language'] = sanitize_text_field($input['default_language'] ?? 'en');
        $sanitized['cache_duration'] = max(60, min(3600, absint($input['cache_duration'] ?? 600)));
        $sanitized['show_attribution'] = isset($input['show_attribution']) ? true : false;
        $sanitized['chart_default_range'] = sanitize_text_field($input['chart_default_range'] ?? '7D');
        
        // Handle module-specific settings
        if (isset($input['module_settings'])) {
            $sanitized['module_settings'] = array();
            foreach ($input['module_settings'] as $module => $settings) {
                $module = sanitize_text_field($module);
                $sanitized['module_settings'][$module] = array(
                    'enable_chart' => isset($settings['enable_chart']) ? true : false,
                    'custom_styles' => sanitize_textarea_field($settings['custom_styles'] ?? ''),
                    'custom_colors' => array(
                        'primary' => sanitize_hex_color($settings['custom_colors']['primary'] ?? '#333333'),
                        'secondary' => sanitize_hex_color($settings['custom_colors']['secondary'] ?? '#666666'),
                        'background' => sanitize_hex_color($settings['custom_colors']['background'] ?? '#ffffff'),
                        'border' => sanitize_hex_color($settings['custom_colors']['border'] ?? '#e1e1e1')
                    )
                );
            }
        }
        
        return $sanitized;
    }
    
    public function admin_page() {
        $settings = get_option('wpbr_settings', array());
        $enabled_modules = $settings['enabled_modules'] ?? array();
        $cache_manager = new WPBR_Cache_Manager();
        $cache_stats = $cache_manager->get_cache_stats();
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <div class="wpbr-admin-container">
                <div class="wpbr-admin-main">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields('wpbr_settings_group');
                        do_settings_sections('wpbr_settings_group');
                        ?>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Enabled Modules', 'wp-bangla-radar'); ?></th>
                                <td>
                                    <div class="wpbr-modules-grid">
                                        <?php
                                        $modules = array(
                                            'gold' => __('Gold Prices (BAJUS)', 'wp-bangla-radar'),
                                            'silver' => __('Silver Prices (BAJUS)', 'wp-bangla-radar'),
                                            'cross_rates' => __('Cross Currency Rates (BB)', 'wp-bangla-radar'),
                                            'remittance' => __('Remittance Rates (Sonali)', 'wp-bangla-radar'),
                                            'stock' => __('Stock Market (DSE)', 'wp-bangla-radar')
                                        );
                                        
                                        foreach ($modules as $module => $label) {
                                            $checked = in_array($module, $enabled_modules) ? 'checked' : '';
                                            echo "<div class='wpbr-module-card'>";
                                            echo "<label>";
                                            echo "<input type='checkbox' name='wpbr_settings[enabled_modules][]' value='{$module}' {$checked} class='wpbr-module-toggle' data-module='{$module}'>";
                                            echo "<span class='wpbr-module-label'>{$label}</span>";
                                            echo "<span class='wpbr-module-status' data-module='{$module}'></span>";
                                            echo "</label>";
                                            echo "<button type='button' class='button wpbr-test-module' data-module='{$module}'>" . __('Test', 'wp-bangla-radar') . "</button>";
                                            echo "</div>";
                                        }
                                        ?>
                                    </div>
                                    <p class="description"><?php _e('Only enabled modules will load and consume resources. Disabled modules will not run any background processes.', 'wp-bangla-radar'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row"><?php _e('Default Language', 'wp-bangla-radar'); ?></th>
                                <td>
                                    <select name="wpbr_settings[default_language]">
                                        <option value="en" <?php selected($settings['default_language'] ?? 'en', 'en'); ?>><?php _e('English', 'wp-bangla-radar'); ?></option>
                                        <option value="bn" <?php selected($settings['default_language'] ?? 'en', 'bn'); ?>><?php _e('Bangla', 'wp-bangla-radar'); ?></option>
                                    </select>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row"><?php _e('Cache Duration', 'wp-bangla-radar'); ?></th>
                                <td>
                                    <input type="number" name="wpbr_settings[cache_duration]" value="<?php echo esc_attr($settings['cache_duration'] ?? 600); ?>" min="60" max="3600" step="60">
                                    <p class="description"><?php _e('Cache duration in seconds (60-3600). Default: 600 (10 minutes)', 'wp-bangla-radar'); ?></p>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row"><?php _e('Show Attribution', 'wp-bangla-radar'); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" name="wpbr_settings[show_attribution]" value="1" <?php checked($settings['show_attribution'] ?? true, true); ?>>
                                        <?php _e('Show data source attribution', 'wp-bangla-radar'); ?>
                                    </label>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row"><?php _e('Default Chart Range', 'wp-bangla-radar'); ?></th>
                                <td>
                                    <select name="wpbr_settings[chart_default_range]">
                                        <?php
                                        $ranges = array(
                                            '1D' => __('1 Day', 'wp-bangla-radar'),
                                            '7D' => __('7 Days', 'wp-bangla-radar'),
                                            '1M' => __('1 Month', 'wp-bangla-radar'),
                                            '3M' => __('3 Months', 'wp-bangla-radar'),
                                            '6M' => __('6 Months', 'wp-bangla-radar'),
                                            '1Y' => __('1 Year', 'wp-bangla-radar')
                                        );
                                        
                                        foreach ($ranges as $value => $label) {
                                            $selected = selected($settings['chart_default_range'] ?? '7D', $value, false);
                                            echo "<option value='{$value}' {$selected}>{$label}</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                        </table>
                        
                        <!-- Individual Module Settings -->
                        <h2><?php _e('Individual Module Settings', 'wp-bangla-radar'); ?></h2>
                        <p class="description"><?php _e('Configure styling and chart options for each module individually.', 'wp-bangla-radar'); ?></p>
                        
                        <?php foreach ($modules as $module => $label) : 
                            $module_settings = $settings['module_settings'][$module] ?? array();
                            $enable_chart = $module_settings['enable_chart'] ?? true;
                            $custom_styles = $module_settings['custom_styles'] ?? '';
                            $colors = $module_settings['custom_colors'] ?? array();
                        ?>
                        <div class="wpbr-module-settings-card">
                            <h3><?php echo esc_html($label); ?> Settings</h3>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('Enable Charts', 'wp-bangla-radar'); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox" 
                                                name="wpbr_settings[module_settings][<?php echo $module; ?>][enable_chart]" 
                                                value="1" 
                                                <?php checked($enable_chart, true); ?>>
                                            <?php _e('Allow charts for this module', 'wp-bangla-radar'); ?>
                                        </label>
                                        <p class="description"><?php _e('When disabled, charts will not show even if show_chart="true" in shortcode.', 'wp-bangla-radar'); ?></p>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row"><?php _e('Custom Colors', 'wp-bangla-radar'); ?></th>
                                    <td>
                                        <div class="wpbr-color-controls">
                                            <div class="wpbr-color-control">
                                                <label><?php _e('Primary Color', 'wp-bangla-radar'); ?></label>
                                                <input type="color" 
                                                    name="wpbr_settings[module_settings][<?php echo $module; ?>][custom_colors][primary]" 
                                                    value="<?php echo esc_attr($colors['primary'] ?? '#333333'); ?>">
                                            </div>
                                            <div class="wpbr-color-control">
                                                <label><?php _e('Secondary Color', 'wp-bangla-radar'); ?></label>
                                                <input type="color" 
                                                    name="wpbr_settings[module_settings][<?php echo $module; ?>][custom_colors][secondary]" 
                                                    value="<?php echo esc_attr($colors['secondary'] ?? '#666666'); ?>">
                                            </div>
                                            <div class="wpbr-color-control">
                                                <label><?php _e('Background Color', 'wp-bangla-radar'); ?></label>
                                                <input type="color" 
                                                    name="wpbr_settings[module_settings][<?php echo $module; ?>][custom_colors][background]" 
                                                    value="<?php echo esc_attr($colors['background'] ?? '#ffffff'); ?>">
                                            </div>
                                            <div class="wpbr-color-control">
                                                <label><?php _e('Border Color', 'wp-bangla-radar'); ?></label>
                                                <input type="color" 
                                                    name="wpbr_settings[module_settings][<?php echo $module; ?>][custom_colors][border]" 
                                                    value="<?php echo esc_attr($colors['border'] ?? '#e1e1e1'); ?>">
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <th scope="row"><?php _e('Custom CSS', 'wp-bangla-radar'); ?></th>
                                    <td>
                                        <textarea 
                                            name="wpbr_settings[module_settings][<?php echo $module; ?>][custom_styles]" 
                                            rows="6" 
                                            cols="80" 
                                            class="large-text code"
                                            placeholder="/* Custom CSS for <?php echo $module; ?> module */"><?php echo esc_textarea($custom_styles); ?></textarea>
                                        <p class="description"><?php _e('Add custom CSS rules for this module. Use .wpbr-container as the root selector.', 'wp-bangla-radar'); ?></p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php submit_button(); ?>
                    </form>
                </div>
                
                <div class="wpbr-admin-sidebar">
                    <div class="wpbr-card">
                        <h3><?php _e('Cache Statistics', 'wp-bangla-radar'); ?></h3>
                        <p><?php printf(__('Total Transients: %d', 'wp-bangla-radar'), $cache_stats['total_transients']); ?></p>
                        <p><?php printf(__('Active Transients: %d', 'wp-bangla-radar'), $cache_stats['active_transients']); ?></p>
                        <p><?php printf(__('Expired Transients: %d', 'wp-bangla-radar'), $cache_stats['expired_transients']); ?></p>
                        <button type="button" class="button" id="wpbr-clear-cache"><?php _e('Clear All Cache', 'wp-bangla-radar'); ?></button>
                    </div>
                    
                    <div class="wpbr-card">
                        <h3><?php _e('Available Shortcodes', 'wp-bangla-radar'); ?></h3>
                        <ul>
                            <li><code>[wpbr_gold]</code> - <?php _e('Gold prices', 'wp-bangla-radar'); ?></li>
                            <li><code>[wpbr_silver]</code> - <?php _e('Silver prices', 'wp-bangla-radar'); ?></li>
                            <li><code>[wpbr_rate currency="USD"]</code> - <?php _e('Exchange rates', 'wp-bangla-radar'); ?></li>
                            <li><code>[wpbr_remit country="saudi_arabia"]</code> - <?php _e('Remittance rates', 'wp-bangla-radar'); ?></li>
                            <li><code>[wpbr_stock type="index"]</code> - <?php _e('Stock market data', 'wp-bangla-radar'); ?></li>
                        </ul>
                        
                        <h4><?php _e('Chart Parameters', 'wp-bangla-radar'); ?></h4>
                        <ul>
                            <li><code>show_chart="true"</code> - <?php _e('Show chart', 'wp-bangla-radar'); ?></li>
                            <li><code>chart_height="300"</code> - <?php _e('Chart height', 'wp-bangla-radar'); ?></li>
                            <li><code>indicators="sma,rsi"</code> - <?php _e('Technical indicators', 'wp-bangla-radar'); ?></li>
                            <li><code>range="7D"</code> - <?php _e('Time range', 'wp-bangla-radar'); ?></li>
                        </ul>
                    </div>
                    
                    <div class="wpbr-card">
                        <h3><?php _e('Technical Indicators', 'wp-bangla-radar'); ?></h3>
                        <ul>
                            <li><strong>SMA</strong> - <?php _e('Simple Moving Average', 'wp-bangla-radar'); ?></li>
                            <li><strong>EMA</strong> - <?php _e('Exponential Moving Average', 'wp-bangla-radar'); ?></li>
                            <li><strong>RSI</strong> - <?php _e('Relative Strength Index', 'wp-bangla-radar'); ?></li>
                            <li><strong>MACD</strong> - <?php _e('MACD Indicator', 'wp-bangla-radar'); ?></li>
                            <li><strong>Bollinger</strong> - <?php _e('Bollinger Bands', 'wp-bangla-radar'); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function ajax_toggle_module() {
        check_ajax_referer('wpbr_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'wp-bangla-radar'));
        }
        
        $module = sanitize_text_field($_POST['module']);
        $enabled = $_POST['enabled'] === 'true';
        
        $settings = get_option('wpbr_settings', array());
        $enabled_modules = $settings['enabled_modules'] ?? array();
        
        if ($enabled) {
            if (!in_array($module, $enabled_modules)) {
                $enabled_modules[] = $module;
            }
        } else {
            $enabled_modules = array_filter($enabled_modules, function($m) use ($module) {
                return $m !== $module;
            });
        }
        
        $settings['enabled_modules'] = $enabled_modules;
        update_option('wpbr_settings', $settings);
        
        wp_send_json_success(array(
            'message' => sprintf(__('Module %s %s', 'wp-bangla-radar'), $module, $enabled ? 'enabled' : 'disabled')
        ));
    }
    
    public function ajax_clear_cache() {
        check_ajax_referer('wpbr_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'wp-bangla-radar'));
        }
        
        $cache_manager = new WPBR_Cache_Manager();
        $cache_manager->flush_all_cache();
        
        wp_send_json_success(array(
            'message' => __('Cache cleared successfully', 'wp-bangla-radar')
        ));
    }
    
    public function ajax_test_module() {
        check_ajax_referer('wpbr_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'wp-bangla-radar'));
        }
        
        $module = sanitize_text_field($_POST['module']);
        $module_manager = new WPBR_Module_Manager();
        
        // Force load the module for testing even if not enabled
        $module_manager->init_enabled_modules();
        
        // Try to get module data
        $module_instance = $module_manager->get_module_instance($module);
        
        if (!$module_instance) {
            // Try to load the module manually for testing
            $module_file = WPBR_PLUGIN_DIR . "modules/class-{$module}-module.php";
            
            if (file_exists($module_file)) {
                require_once $module_file;
                
                $class_name = 'WPBR_' . ucfirst(str_replace('_', '_', $module)) . '_Module';
                if (str_contains($module, '_')) {
                    $parts = explode('_', $module);
                    $class_name = 'WPBR_' . ucfirst($parts[0]) . '_' . ucfirst($parts[1]) . '_Module';
                }
                
                if (class_exists($class_name)) {
                    $module_instance = new $class_name();
                }
            }
        }
        
        if ($module_instance && method_exists($module_instance, 'get_data')) {
            try {
                $data = $module_instance->get_data();
                
                if ($data && !isset($data['error'])) {
                    wp_send_json_success(array(
                        'message' => sprintf(__('Module %s is working correctly', 'wp-bangla-radar'), $module),
                        'data_preview' => array(
                            'source' => $data['source'] ?? 'Unknown',
                            'last_updated' => $data['last_updated'] ?? 'Never',
                            'data_count' => is_array($data['prices'] ?? null) ? count($data['prices']) : 0
                        )
                    ));
                } else {
                    wp_send_json_error(array(
                        'message' => sprintf(__('Module %s returned error: %s', 'wp-bangla-radar'), $module, $data['error'] ?? 'Unknown error')
                    ));
                }
            } catch (Exception $e) {
                wp_send_json_error(array(
                    'message' => sprintf(__('Module %s threw exception: %s', 'wp-bangla-radar'), $module, $e->getMessage())
                ));
            }
        } else {
            wp_send_json_error(array(
                'message' => sprintf(__('Module %s could not be loaded or has no get_data method', 'wp-bangla-radar'), $module)
            ));
        }
    }
}
