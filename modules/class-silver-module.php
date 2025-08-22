<?php
/**
 * Silver Module Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Silver_Module {
    
    private $cache_manager;
    private $data_scraper;
    private $chart_manager;
    
    public function __construct() {
        $this->cache_manager = new WPBR_Cache_Manager();
        $this->data_scraper = new WPBR_Data_Scraper();
        $this->chart_manager = new WPBR_Chart_Manager();
    }
    
    public function get_data($params = array()) {
        $cache_key = 'current_data';
        $cached_data = $this->cache_manager->get($cache_key, 'silver');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $this->cache_manager->set($cache_key, $data, 'silver');
            $this->chart_manager->store_historical_data('silver', $data['prices']);
        }
        
        return $data;
    }
    
    public function update_data() {
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $cache_key = 'current_data';
            $this->cache_manager->set($cache_key, $data, 'silver');
            $this->chart_manager->store_historical_data('silver', $data['prices']);
            
            error_log('WPBR: Silver data updated successfully');
            return true;
        }
        
        error_log('WPBR: Failed to update silver data');
        return false;
    }
    
    private function fetch_fresh_data() {
        try {
            $silver_prices = $this->data_scraper->scrape_bajus_silver();
            
            if ($silver_prices && !empty($silver_prices)) {
                return array(
                    'prices' => $silver_prices,
                    'last_updated' => current_time('mysql'),
                    'source' => 'BAJUS',
                    'currency' => 'BDT'
                );
            }
            
            // Fallback data structure
            return array(
                'prices' => array(
                    'silver_per_gram' => 0
                ),
                'last_updated' => current_time('mysql'),
                'source' => 'BAJUS',
                'currency' => 'BDT',
                'error' => 'Unable to fetch current data'
            );
            
        } catch (Exception $e) {
            error_log('WPBR Silver Module Error: ' . $e->getMessage());
            
            return array(
                'prices' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'BAJUS',
                'currency' => 'BDT',
                'error' => 'Data source temporarily unavailable'
            );
        }
    }
    
    public function get_historical_data($range = '7D') {
        return $this->chart_manager->get_chart_data('silver', $range);
    }
    
    public function get_display_data($atts = array()) {
        $data = $this->get_data();
        $settings = get_option('wpbr_settings', array());
        $language = $settings['default_language'] ?? 'en';
        
        if (!$data || empty($data['prices'])) {
            return array(
                'error' => true,
                'message' => $language === 'bn' ? 'তথ্য পাওয়া যায়নি' : 'Data not available'
            );
        }
        
        $formatted_data = array(
            'title' => $language === 'bn' ? 'রুপার দাম' : 'Silver Prices',
            'currency' => 'BDT',
            'source' => 'BAJUS',
            'last_updated' => $data['last_updated'],
            'show_attribution' => $settings['show_attribution'] ?? true,
            'prices' => array()
        );
        
        foreach ($data['prices'] as $type => $price) {
            $label = $type === 'silver_per_gram' ? 
                ($language === 'bn' ? 'প্রতি গ্রাম' : 'Per Gram') : 
                ucfirst(str_replace('_', ' ', $type));
                
            $formatted_data['prices'][] = array(
                'label' => $label,
                'value' => number_format($price, 2),
                'raw_value' => $price
            );
        }
        
        return $formatted_data;
    }
}
