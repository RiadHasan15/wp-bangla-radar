<?php
/**
 * Module Manager Class - Handles conditional module loading
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Module_Manager {
    
    private $enabled_modules = array();
    private $loaded_modules = array();
    
    public function __construct() {
        $settings = get_option('wpbr_settings', array());
        $this->enabled_modules = $settings['enabled_modules'] ?? array();
    }
    
    public function init_enabled_modules() {
        foreach ($this->enabled_modules as $module) {
            $this->load_module($module);
        }
    }
    
    private function load_module($module) {
        // Handle different filename patterns
        $possible_files = array(
            WPBR_PLUGIN_DIR . "modules/class-{$module}-module.php",
            WPBR_PLUGIN_DIR . "modules/class-" . str_replace('_', '-', $module) . "-module.php"
        );
        
        $module_file = null;
        foreach ($possible_files as $file) {
            if (file_exists($file)) {
                $module_file = $file;
                break;
            }
        }
        
        error_log("WPBR Debug: Attempting to load module: {$module}");
        error_log("WPBR Debug: Module file path: {$module_file}");
        
        if ($module_file && file_exists($module_file)) {
            error_log("WPBR Debug: Module file exists");
            require_once $module_file;
            
            $class_name = 'WPBR_' . ucfirst(str_replace('_', '_', $module)) . '_Module';
            if (str_contains($module, '_')) {
                $parts = explode('_', $module);
                $class_name = 'WPBR_' . ucfirst($parts[0]) . '_' . ucfirst($parts[1]) . '_Module';
            }
            
            error_log("WPBR Debug: Looking for class: {$class_name}");
            
            if (class_exists($class_name)) {
                $this->loaded_modules[$module] = new $class_name();
                error_log("WPBR Debug: Successfully loaded module {$module}");
            } else {
                error_log("WPBR Debug: Class {$class_name} does not exist");
            }
        } else {
            error_log("WPBR Debug: Module file does not exist: " . implode(', ', $possible_files));
        }
    }
    
    public function is_module_enabled($module) {
        return in_array($module, $this->enabled_modules);
    }
    
    public function get_enabled_modules() {
        return $this->enabled_modules;
    }
    
    public function get_loaded_modules() {
        return $this->loaded_modules;
    }
    
    public function update_enabled_modules_data() {
        foreach ($this->loaded_modules as $module_name => $module_instance) {
            if (method_exists($module_instance, 'update_data')) {
                try {
                    $module_instance->update_data();
                    error_log("WPBR: Updated data for module {$module_name}");
                } catch (Exception $e) {
                    error_log("WPBR: Error updating {$module_name}: " . $e->getMessage());
                }
            }
        }
    }
    
    public function get_module_data($module, $params = array()) {
        if (isset($this->loaded_modules[$module])) {
            if (method_exists($this->loaded_modules[$module], 'get_data')) {
                return $this->loaded_modules[$module]->get_data($params);
            }
        }
        return false;
    }
    
    public function get_module_display_data($module, $atts = array()) {
        error_log("WPBR Debug: Getting display data for module: {$module}");
        error_log("WPBR Debug: Loaded modules: " . print_r(array_keys($this->loaded_modules), true));
        
        if (isset($this->loaded_modules[$module])) {
            error_log("WPBR Debug: Module {$module} is loaded");
            if (method_exists($this->loaded_modules[$module], 'get_display_data')) {
                $result = $this->loaded_modules[$module]->get_display_data($atts);
                error_log("WPBR Debug: Module {$module} returned: " . print_r($result, true));
                return $result;
            } else {
                error_log("WPBR Debug: Module {$module} does not have get_display_data method");
            }
        } else {
            error_log("WPBR Debug: Module {$module} is not loaded");
        }
        return false;
    }
    
    public function get_module_instance($module) {
        return isset($this->loaded_modules[$module]) ? $this->loaded_modules[$module] : false;
    }
    
    public function get_module_historical_data($module, $range = '7D') {
        if (isset($this->loaded_modules[$module])) {
            if (method_exists($this->loaded_modules[$module], 'get_historical_data')) {
                return $this->loaded_modules[$module]->get_historical_data($range);
            }
        }
        return false;
    }
}
