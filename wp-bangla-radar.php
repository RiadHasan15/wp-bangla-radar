<?php
/**
 * Plugin Name: WP Bangla Radar
 * Plugin URI: https://example.com/wp-bangla-radar
 * Description: Premium modular WordPress plugin for Bangladesh financial data with advanced charting and technical indicators
 * Version: 1.0.0
 * Author: WP Bangla Radar Team
 * Author URI: https://example.com
 * Text Domain: wp-bangla-radar
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WPBR_VERSION', '1.0.0');
define('WPBR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPBR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPBR_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Activation hook
register_activation_hook(__FILE__, 'wpbr_activate_plugin');
function wpbr_activate_plugin() {
    // Create database tables for historical data
    wpbr_create_tables();
    
    // Set default options
    $default_options = array(
        'enabled_modules' => array('gold', 'silver', 'cross_rates', 'remittance', 'stock'),
        'default_language' => 'en',
        'cache_duration' => 600, // 10 minutes
        'show_attribution' => true,
        'chart_default_range' => '7D'
    );
    
    add_option('wpbr_settings', $default_options);
    
    // Schedule cron for data updates
    if (!wp_next_scheduled('wpbr_update_data')) {
        wp_schedule_event(time(), 'wpbr_10min', 'wpbr_update_data');
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'wpbr_deactivate_plugin');
function wpbr_deactivate_plugin() {
    wp_clear_scheduled_hook('wpbr_update_data');
}

// Create database tables
function wpbr_create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $table_name = $wpdb->prefix . 'wpbr_historical_data';
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        module_type varchar(50) NOT NULL,
        data_key varchar(100) NOT NULL,
        value decimal(15,4) NOT NULL,
        timestamp datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY module_type (module_type),
        KEY data_key (data_key),
        KEY timestamp (timestamp)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Add custom cron schedule
add_filter('cron_schedules', 'wpbr_custom_cron_schedules');
function wpbr_custom_cron_schedules($schedules) {
    $schedules['wpbr_10min'] = array(
        'interval' => 600,
        'display' => __('Every 10 minutes', 'wp-bangla-radar')
    );
    return $schedules;
}

// Load plugin
add_action('plugins_loaded', 'wpbr_init_plugin');
function wpbr_init_plugin() {
    // Load text domain
    load_plugin_textdomain('wp-bangla-radar', false, dirname(WPBR_PLUGIN_BASENAME) . '/languages');
    
    // Load main plugin class
    require_once WPBR_PLUGIN_DIR . 'includes/class-wp-bangla-radar.php';
    
    // Initialize plugin
    $plugin = WP_Bangla_Radar::get_instance();
    
    // Debug: Check if plugin is properly initialized
    error_log("WPBR Debug: Plugin initialized: " . ($plugin ? 'Yes' : 'No'));
}
