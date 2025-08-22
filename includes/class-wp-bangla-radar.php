<?php
/**
 * Main plugin class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WP_Bangla_Radar {
    
    private static $instance = null;
    private $module_manager;
    private $cache_manager;
    private $chart_manager;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
        $this->init_managers();
    }
    
    private function load_dependencies() {
        require_once WPBR_PLUGIN_DIR . 'includes/class-module-manager.php';
        require_once WPBR_PLUGIN_DIR . 'includes/class-cache-manager.php';
        require_once WPBR_PLUGIN_DIR . 'includes/class-data-scraper.php';
        require_once WPBR_PLUGIN_DIR . 'includes/class-chart-manager.php';
        require_once WPBR_PLUGIN_DIR . 'includes/class-technical-indicators.php';
        
        if (is_admin()) {
            require_once WPBR_PLUGIN_DIR . 'admin/class-admin-page.php';
        }
    }
    
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        add_action('wpbr_update_data', array($this, 'update_data_cron'));
    }
    
    private function init_managers() {
        $this->module_manager = new WPBR_Module_Manager();
        $this->cache_manager = new WPBR_Cache_Manager();
        $this->chart_manager = new WPBR_Chart_Manager();
    }
    
    public function init() {
        // Initialize modules based on enabled status
        $this->module_manager->init_enabled_modules();
        
        // Register shortcodes only for enabled modules
        $this->register_conditional_shortcodes();
        
        if (is_admin()) {
            new WPBR_Admin_Page();
        }
    }
    
    private function register_conditional_shortcodes() {
        $enabled_modules = get_option('wpbr_settings', array())['enabled_modules'] ?? array();
        
        // Always register debug shortcode
        add_shortcode('wpbr_debug', array($this, 'debug_shortcode'));
        
        if (in_array('gold', $enabled_modules)) {
            add_shortcode('wpbr_gold', array($this, 'gold_shortcode'));
        }
        
        if (in_array('silver', $enabled_modules)) {
            add_shortcode('wpbr_silver', array($this, 'silver_shortcode'));
        }
        
        if (in_array('cross_rates', $enabled_modules)) {
            add_shortcode('wpbr_rate', array($this, 'cross_rate_shortcode'));
        }
        
        if (in_array('remittance', $enabled_modules)) {
            add_shortcode('wpbr_remit', array($this, 'remittance_shortcode'));
        }
        
        if (in_array('stock', $enabled_modules)) {
            add_shortcode('wpbr_stock', array($this, 'stock_shortcode'));
        }
    }
    
    public function enqueue_frontend_scripts() {
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js', array(), '3.9.1', true);
        wp_enqueue_script('chartjs-adapter-date-fns', 'https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@2.0.0/dist/chartjs-adapter-date-fns.bundle.min.js', array('chart-js'), '2.0.0', true);
        wp_enqueue_script('wpbr-charts', WPBR_PLUGIN_URL . 'assets/js/charts.js', array('chart-js'), WPBR_VERSION, true);
        wp_enqueue_style('wpbr-frontend', WPBR_PLUGIN_URL . 'assets/css/frontend.css', array(), WPBR_VERSION);
        
        // Enqueue module-specific custom styles
        $this->enqueue_module_styles();
        
        wp_localize_script('wpbr-charts', 'wpbr_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('wpbr/v1/'),
            'nonce' => wp_create_nonce('wpbr_nonce'),
            'language' => get_option('wpbr_settings', array())['default_language'] ?? 'en'
        ));
    }
    
    private function enqueue_module_styles() {
        $settings = get_option('wpbr_settings', array());
        $module_settings = $settings['module_settings'] ?? array();
        
        $custom_css = "";
        
        foreach ($module_settings as $module => $config) {
            if (!empty($config['custom_colors']) || !empty($config['custom_styles'])) {
                $colors = $config['custom_colors'] ?? array();
                $custom_styles = $config['custom_styles'] ?? '';
                
                // Generate CSS from color settings
                if (!empty($colors)) {
                    $custom_css .= ".wpbr-module-{$module} {\n";
                    
                    if (!empty($colors['primary'])) {
                        $custom_css .= "    --wpbr-primary-color: {$colors['primary']};\n";
                        $custom_css .= "    color: {$colors['primary']};\n";
                    }
                    
                    if (!empty($colors['background'])) {
                        $custom_css .= "    --wpbr-bg-color: {$colors['background']};\n";
                        $custom_css .= "    background-color: {$colors['background']};\n";
                    }
                    
                    if (!empty($colors['border'])) {
                        $custom_css .= "    --wpbr-border-color: {$colors['border']};\n";
                        $custom_css .= "    border-color: {$colors['border']};\n";
                    }
                    
                    if (!empty($colors['secondary'])) {
                        $custom_css .= "    --wpbr-secondary-color: {$colors['secondary']};\n";
                    }
                    
                    $custom_css .= "}\n";
                    
                    // Apply secondary color to specific elements
                    if (!empty($colors['secondary'])) {
                        $custom_css .= ".wpbr-module-{$module} .wpbr-meta, ";
                        $custom_css .= ".wpbr-module-{$module} .wpbr-source, ";
                        $custom_css .= ".wpbr-module-{$module} .wpbr-last-updated { ";
                        $custom_css .= "color: {$colors['secondary']}; }\n";
                    }
                }
                
                // Add custom CSS
                if (!empty($custom_styles)) {
                    $custom_css .= "/* Custom styles for {$module} module */\n";
                    $custom_css .= $custom_styles . "\n";
                }
            }
        }
        
        if (!empty($custom_css)) {
            wp_add_inline_style('wpbr-frontend', $custom_css);
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wp-bangla-radar') === false) {
            return;
        }
        
        wp_enqueue_script('wpbr-admin', WPBR_PLUGIN_URL . 'admin/js/admin.js', array('jquery'), WPBR_VERSION, true);
        wp_enqueue_style('wpbr-admin', WPBR_PLUGIN_URL . 'admin/css/admin.css', array(), WPBR_VERSION);
        
        wp_localize_script('wpbr-admin', 'wpbr_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpbr_admin_nonce')
        ));
    }
    
    public function register_rest_routes() {
        register_rest_route('wpbr/v1', '/chart-data/(?P<module>[a-zA-Z0-9_-]+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_chart_data'),
            'permission_callback' => '__return_true',
            'args' => array(
                'module' => array(
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'range' => array(
                    'default' => '7D',
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'indicators' => array(
                    'default' => '',
                    'sanitize_callback' => 'sanitize_text_field'
                )
            )
        ));
        
        register_rest_route('wpbr/v1', '/module-status', array(
            'methods' => 'POST',
            'callback' => array($this, 'toggle_module_status'),
            'permission_callback' => array($this, 'admin_permission_check'),
            'args' => array(
                'module' => array(
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field'
                ),
                'enabled' => array(
                    'required' => true,
                    'sanitize_callback' => 'rest_sanitize_boolean'
                )
            )
        ));
    }
    
    public function get_chart_data($request) {
        $module = $request->get_param('module');
        $range = $request->get_param('range');
        $indicators = $request->get_param('indicators');
        
        // Check if module is enabled
        $enabled_modules = get_option('wpbr_settings', array())['enabled_modules'] ?? array();
        if (!in_array($module, $enabled_modules)) {
            return new WP_Error('module_disabled', 'Module is not enabled', array('status' => 403));
        }
        
        return $this->chart_manager->get_chart_data($module, $range, $indicators);
    }
    
    public function toggle_module_status($request) {
        $module = $request->get_param('module');
        $enabled = $request->get_param('enabled');
        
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
        
        return array('success' => true, 'enabled_modules' => $enabled_modules);
    }
    
    public function admin_permission_check() {
        return current_user_can('manage_options');
    }
    
    public function update_data_cron() {
        $this->module_manager->update_enabled_modules_data();
    }
    
    // Debug method to test plugin functionality
    public function debug_plugin_status() {
        $settings = get_option('wpbr_settings', array());
        $enabled_modules = $settings['enabled_modules'] ?? array();
        $loaded_modules = $this->module_manager->get_loaded_modules();
        
        error_log("WPBR Debug: Plugin Status");
        error_log("WPBR Debug: Settings: " . print_r($settings, true));
        error_log("WPBR Debug: Enabled modules: " . print_r($enabled_modules, true));
        error_log("WPBR Debug: Loaded modules: " . print_r(array_keys($loaded_modules), true));
        
        return array(
            'settings' => $settings,
            'enabled_modules' => $enabled_modules,
            'loaded_modules' => array_keys($loaded_modules)
        );
    }
    
    // Shortcode handlers
    public function gold_shortcode($atts) {
        $atts = shortcode_atts(array(
            'show_chart' => 'true',
            'chart_height' => '300',
            'indicators' => '',
            'range' => '7D'
        ), $atts, 'wpbr_gold');
        
        return $this->render_shortcode('gold', $atts);
    }
    
    public function silver_shortcode($atts) {
        $atts = shortcode_atts(array(
            'show_chart' => 'true',
            'chart_height' => '300',
            'indicators' => '',
            'range' => '7D'
        ), $atts, 'wpbr_silver');
        
        return $this->render_shortcode('silver', $atts);
    }
    
    public function cross_rate_shortcode($atts) {
        $atts = shortcode_atts(array(
            'currency' => 'USD',
            'show_chart' => 'true',
            'chart_height' => '300',
            'indicators' => '',
            'range' => '7D'
        ), $atts, 'wpbr_rate');
        
        return $this->render_shortcode('cross_rates', $atts);
    }
    
    public function remittance_shortcode($atts) {
        $atts = shortcode_atts(array(
            'country' => 'all',
            'show_chart' => 'true',
            'chart_height' => '300',
            'indicators' => '',
            'range' => '7D'
        ), $atts, 'wpbr_remit');
        
        return $this->render_shortcode('remittance', $atts);
    }
    
    public function stock_shortcode($atts) {
        $atts = shortcode_atts(array(
            'type' => 'index',
            'show_chart' => 'true',
            'chart_height' => '300',
            'indicators' => '',
            'range' => '7D'
        ), $atts, 'wpbr_stock');
        
        return $this->render_shortcode('stock', $atts);
    }
    
    public function debug_shortcode($atts) {
        $debug_info = $this->debug_plugin_status();
        
        $output = '<div class="wpbr-debug">';
        $output .= '<h3>WP Bangla Radar Debug Info</h3>';
        $output .= '<p><strong>Settings:</strong> ' . print_r($debug_info['settings'], true) . '</p>';
        $output .= '<p><strong>Enabled Modules:</strong> ' . print_r($debug_info['enabled_modules'], true) . '</p>';
        $output .= '<p><strong>Loaded Modules:</strong> ' . print_r($debug_info['loaded_modules'], true) . '</p>';
        $output .= '</div>';
        
        return $output;
    }
    
    private function render_shortcode($module, $atts) {
        ob_start();
        
        // Ensure modules are loaded before rendering
        if (empty($this->module_manager->get_loaded_modules())) {
            $this->module_manager->init_enabled_modules();
        }
        
        // Get settings and language before including template
        $settings = get_option('wpbr_settings', array());
        $language = $settings['default_language'] ?? 'en';
        
        // Debug logging
        error_log("WPBR Debug: Rendering shortcode for module: {$module}");
        error_log("WPBR Debug: Settings: " . print_r($settings, true));
        error_log("WPBR Debug: Language: {$language}");
        
        // Pass module manager instance to avoid creating new instances
        $module_manager = $this->module_manager;
        
        // Variables are accessible to template via PHP include scope
        include WPBR_PLUGIN_DIR . 'templates/shortcode-template.php';
        return ob_get_clean();
    }
}
