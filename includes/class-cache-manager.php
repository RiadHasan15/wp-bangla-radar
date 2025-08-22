<?php
/**
 * Cache Manager Class - Handles transient-based caching
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Cache_Manager {
    
    private $cache_duration;
    
    public function __construct() {
        $settings = get_option('wpbr_settings', array());
        $this->cache_duration = $settings['cache_duration'] ?? 600; // 10 minutes default
    }
    
    public function get($key, $module = '') {
        $cache_key = $this->build_cache_key($key, $module);
        return get_transient($cache_key);
    }
    
    public function set($key, $data, $module = '', $expiration = null) {
        $cache_key = $this->build_cache_key($key, $module);
        $expiration = $expiration ?? $this->cache_duration;
        
        return set_transient($cache_key, $data, $expiration);
    }
    
    public function delete($key, $module = '') {
        $cache_key = $this->build_cache_key($key, $module);
        return delete_transient($cache_key);
    }
    
    public function flush_module_cache($module) {
        global $wpdb;
        
        $pattern = "wpbr_{$module}_%";
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_' . $pattern
        ));
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_timeout_' . $pattern
        ));
    }
    
    public function flush_all_cache() {
        global $wpdb;
        
        $pattern = "wpbr_%";
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_' . $pattern
        ));
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_timeout_' . $pattern
        ));
    }
    
    private function build_cache_key($key, $module = '') {
        if ($module) {
            return "wpbr_{$module}_{$key}";
        }
        return "wpbr_{$key}";
    }
    
    public function get_cache_stats() {
        global $wpdb;
        
        $total_transients = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
            '_transient_wpbr_%'
        ));
        
        $expired_transients = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} o1 
             INNER JOIN {$wpdb->options} o2 ON o1.option_name = REPLACE(o2.option_name, '_timeout_', '_')
             WHERE o1.option_name LIKE %s AND o2.option_value < %d",
            '_transient_timeout_wpbr_%',
            time()
        ));
        
        return array(
            'total_transients' => $total_transients,
            'expired_transients' => $expired_transients,
            'active_transients' => $total_transients - $expired_transients
        );
    }
}
