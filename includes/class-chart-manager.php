<?php
/**
 * Chart Manager Class - Handles chart data and technical indicators
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Chart_Manager {
    
    private $technical_indicators;
    
    public function __construct() {
        $this->technical_indicators = new WPBR_Technical_Indicators();
    }
    
    public function get_chart_data($module, $range = '7D', $indicators = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'wpbr_historical_data';
        $start_date = $this->get_start_date($range);
        
        // Get historical data
        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT data_key, value, timestamp 
             FROM {$table_name} 
             WHERE module_type = %s AND timestamp >= %s 
             ORDER BY timestamp ASC",
            $module,
            $start_date
        ));
        
        if (empty($data)) {
            return array(
                'labels' => array(),
                'datasets' => array(),
                'indicators' => array()
            );
        }
        
        // Group data by key
        $grouped_data = array();
        foreach ($data as $row) {
            $grouped_data[$row->data_key][] = array(
                'x' => $row->timestamp,
                'y' => floatval($row->value)
            );
        }
        
        // Prepare chart datasets
        $datasets = array();
        $colors = array('#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40');
        $color_index = 0;
        
        foreach ($grouped_data as $key => $values) {
            $datasets[] = array(
                'label' => $this->format_data_key($key),
                'data' => $values,
                'borderColor' => $colors[$color_index % count($colors)],
                'backgroundColor' => $colors[$color_index % count($colors)] . '20',
                'fill' => false,
                'tension' => 0.1
            );
            $color_index++;
        }
        
        // Calculate technical indicators if requested
        $indicator_datasets = array();
        if (!empty($indicators)) {
            $indicator_list = explode(',', $indicators);
            foreach ($indicator_list as $indicator) {
                $indicator = trim($indicator);
                if (method_exists($this->technical_indicators, 'calculate_' . $indicator)) {
                    $primary_data = !empty($grouped_data) ? array_values($grouped_data)[0] : array();
                    if (!empty($primary_data)) {
                        $indicator_data = $this->technical_indicators->{'calculate_' . $indicator}($primary_data);
                        if ($indicator_data) {
                            $indicator_datasets[] = $indicator_data;
                        }
                    }
                }
            }
        }
        
        return array(
            'datasets' => array_merge($datasets, $indicator_datasets),
            'indicators' => $indicator_datasets,
            'meta' => array(
                'module' => $module,
                'range' => $range,
                'total_points' => count($data),
                'last_updated' => !empty($data) ? end($data)->timestamp : null
            )
        );
    }
    
    private function get_start_date($range) {
        $current_time = current_time('mysql');
        
        switch ($range) {
            case '1D':
                return date('Y-m-d H:i:s', strtotime('-1 day', strtotime($current_time)));
            case '7D':
                return date('Y-m-d H:i:s', strtotime('-7 days', strtotime($current_time)));
            case '1M':
                return date('Y-m-d H:i:s', strtotime('-1 month', strtotime($current_time)));
            case '3M':
                return date('Y-m-d H:i:s', strtotime('-3 months', strtotime($current_time)));
            case '6M':
                return date('Y-m-d H:i:s', strtotime('-6 months', strtotime($current_time)));
            case '1Y':
                return date('Y-m-d H:i:s', strtotime('-1 year', strtotime($current_time)));
            default:
                return date('Y-m-d H:i:s', strtotime('-7 days', strtotime($current_time)));
        }
    }
    
    private function format_data_key($key) {
        $formatted = str_replace('_', ' ', $key);
        return ucwords($formatted);
    }
    
    public function store_historical_data($module, $data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'wpbr_historical_data';
        $current_time = current_time('mysql');
        
        foreach ($data as $key => $value) {
            if (is_numeric($value)) {
                $wpdb->insert(
                    $table_name,
                    array(
                        'module_type' => $module,
                        'data_key' => $key,
                        'value' => $value,
                        'timestamp' => $current_time
                    ),
                    array('%s', '%s', '%f', '%s')
                );
            }
        }
        
        // Clean old data (keep only last 1 year)
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} 
             WHERE module_type = %s AND timestamp < %s",
            $module,
            date('Y-m-d H:i:s', strtotime('-1 year'))
        ));
    }
    
    public function get_available_indicators() {
        return array(
            'sma' => array(
                'name' => 'Simple Moving Average',
                'params' => array('period' => 20)
            ),
            'ema' => array(
                'name' => 'Exponential Moving Average',
                'params' => array('period' => 20)
            ),
            'rsi' => array(
                'name' => 'Relative Strength Index',
                'params' => array('period' => 14)
            ),
            'macd' => array(
                'name' => 'MACD',
                'params' => array('fast' => 12, 'slow' => 26, 'signal' => 9)
            ),
            'bollinger' => array(
                'name' => 'Bollinger Bands',
                'params' => array('period' => 20, 'std_dev' => 2)
            )
        );
    }
}
