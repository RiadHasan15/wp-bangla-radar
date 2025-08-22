<?php
/**
 * Remittance Module Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Remittance_Module {
    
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
        $cached_data = $this->cache_manager->get($cache_key, 'remittance');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $this->cache_manager->set($cache_key, $data, 'remittance');
            $this->chart_manager->store_historical_data('remittance', $data['rates']);
        }
        
        return $data;
    }
    
    public function update_data() {
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $cache_key = 'current_data';
            $this->cache_manager->set($cache_key, $data, 'remittance');
            $this->chart_manager->store_historical_data('remittance', $data['rates']);
            
            error_log('WPBR: Remittance data updated successfully');
            return true;
        }
        
        error_log('WPBR: Failed to update remittance data');
        return false;
    }
    
    private function fetch_fresh_data() {
        try {
            $remittance_rates = $this->data_scraper->scrape_sonali_remittance();
            
            if ($remittance_rates && !empty($remittance_rates)) {
                return array(
                    'rates' => $remittance_rates,
                    'last_updated' => current_time('mysql'),
                    'source' => 'Sonali Exchange',
                    'currency' => 'BDT'
                );
            }
            
            // Fallback data structure
            return array(
                'rates' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'Sonali Exchange',
                'currency' => 'BDT',
                'error' => 'Unable to fetch current data'
            );
            
        } catch (Exception $e) {
            error_log('WPBR Remittance Module Error: ' . $e->getMessage());
            
            return array(
                'rates' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'Sonali Exchange',
                'currency' => 'BDT',
                'error' => 'Data source temporarily unavailable'
            );
        }
    }
    
    public function get_historical_data($range = '7D') {
        return $this->chart_manager->get_chart_data('remittance', $range);
    }
    
    public function get_display_data($atts = array()) {
        $data = $this->get_data();
        $settings = get_option('wpbr_settings', array());
        $language = $settings['default_language'] ?? 'en';
        $country_filter = $atts['country'] ?? 'all';
        
        if (!$data || empty($data['rates'])) {
            return array(
                'error' => true,
                'message' => $language === 'bn' ? 'তথ্য পাওয়া যায়নি' : 'Data not available'
            );
        }
        
        $formatted_data = array(
            'title' => $language === 'bn' ? 'রেমিট্যান্স হার' : 'Remittance Rates',
            'currency' => 'BDT',
            'source' => 'Sonali Exchange',
            'last_updated' => $data['last_updated'],
            'show_attribution' => $settings['show_attribution'] ?? true,
            'rates' => array()
        );
        
        foreach ($data['rates'] as $country => $rate) {
            if ($country_filter !== 'all' && strtolower($country) !== strtolower($country_filter)) {
                continue;
            }
            
            $formatted_data['rates'][] = array(
                'country' => $this->format_country_name($country),
                'country_bn' => $this->get_country_name_bangla($country),
                'rate' => number_format($rate, 2),
                'raw_rate' => $rate
            );
        }
        
        return $formatted_data;
    }
    
    private function format_country_name($country) {
        return ucwords(str_replace('_', ' ', $country));
    }
    
    private function get_country_name_bangla($country) {
        $country_names_bn = array(
            'saudi_arabia' => 'সৌদি আরব',
            'united_arab_emirates' => 'সংযুক্ত আরব আমিরাত',
            'kuwait' => 'কুয়েত',
            'qatar' => 'কাতার',
            'bahrain' => 'বাহরাইন',
            'oman' => 'ওমান',
            'malaysia' => 'মালয়েশিয়া',
            'singapore' => 'সিঙ্গাপুর',
            'united_kingdom' => 'যুক্তরাজ্য',
            'united_states' => 'যুক্তরাষ্ট্র',
            'canada' => 'কানাডা',
            'australia' => 'অস্ট্রেলিয়া',
            'italy' => 'ইতালি',
            'south_korea' => 'দক্ষিণ কোরিয়া',
            'japan' => 'জাপান'
        );
        
        return $country_names_bn[$country] ?? $this->format_country_name($country);
    }
}
