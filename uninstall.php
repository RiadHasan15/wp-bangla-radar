<?php
/**
 * WP Bangla Radar Uninstall Script
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Security check
if (!current_user_can('activate_plugins')) {
    return;
}

check_admin_referer('bulk-plugins');

// Remove plugin data
delete_option('wpbr_settings');

// Remove scheduled cron jobs
wp_clear_scheduled_hook('wpbr_update_data');

// Drop custom database tables
global $wpdb;

$table_name = $wpdb->prefix . 'wpbr_historical_data';
$wpdb->query("DROP TABLE IF EXISTS $table_name");

// Remove all transients
$wpdb->query($wpdb->prepare(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
    '_transient_wpbr_%'
));

$wpdb->query($wpdb->prepare(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
    '_transient_timeout_wpbr_%'
));

// Clean up any remaining options that might have been created
$wpdb->query($wpdb->prepare(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
    'wpbr_%'
));

// Remove user meta data related to the plugin
$wpdb->query($wpdb->prepare(
    "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
    'wpbr_%'
));

// Clear any cached data
if (function_exists('wp_cache_flush')) {
    wp_cache_flush();
}

// Log uninstallation
error_log('WP Bangla Radar: Plugin uninstalled and all data removed');

// Optional: Remove uploaded files or custom directories if any
// This plugin doesn't create custom directories, but keeping for reference
/*
$upload_dir = wp_upload_dir();
$plugin_dir = $upload_dir['basedir'] . '/wp-bangla-radar/';

if (is_dir($plugin_dir)) {
    // Recursively remove directory and contents
    function wpbr_remove_directory($dir) {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != '.' && $object != '..') {
                    if (filetype($dir . '/' . $object) == 'dir') {
                        wpbr_remove_directory($dir . '/' . $object);
                    } else {
                        unlink($dir . '/' . $object);
                    }
                }
            }
            reset($objects);
            rmdir($dir);
        }
    }
    
    wpbr_remove_directory($plugin_dir);
}
*/

// Clear object cache if available
if (function_exists('wp_cache_flush_group')) {
    wp_cache_flush_group('wpbr');
}

// Clear any persistent cache plugins
if (function_exists('w3tc_flush_all')) {
    w3tc_flush_all();
}

if (function_exists('wp_cache_clear_cache')) {
    wp_cache_clear_cache();
}

if (function_exists('rocket_clean_domain')) {
    rocket_clean_domain();
}

// Final cleanup - ensure no residual data remains
$wpdb->query("OPTIMIZE TABLE {$wpdb->options}");
$wpdb->query("OPTIMIZE TABLE {$wpdb->usermeta}");

// Log completion
error_log('WP Bangla Radar: Uninstallation completed successfully');
