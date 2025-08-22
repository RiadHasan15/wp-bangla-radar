<?php
/**
 * Cross Rates Module Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Cross_Rates_Module {
    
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
        $cached_data = $this->cache_manager->get($cache_key, 'cross_rates');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $this->cache_manager->set($cache_key, $data, 'cross_rates');
            $this->store_historical_rates($data['rates']);
        }
        
        return $data;
    }
    
    public function update_data() {
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $cache_key = 'current_data';
            $this->cache_manager->set($cache_key, $data, 'cross_rates');
            $this->store_historical_rates($data['rates']);
            
            error_log('WPBR: Cross rates data updated successfully');
            return true;
        }
        
        error_log('WPBR: Failed to update cross rates data');
        return false;
    }
    
    private function fetch_fresh_data() {
        try {
            $exchange_rates = $this->data_scraper->scrape_bangladesh_bank_rates();
            
            if ($exchange_rates && !empty($exchange_rates)) {
                return array(
                    'rates' => $exchange_rates,
                    'last_updated' => current_time('mysql'),
                    'source' => 'Bangladesh Bank',
                    'base_currency' => 'BDT'
                );
            }
            
            // Fallback data structure
            return array(
                'rates' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'Bangladesh Bank',
                'base_currency' => 'BDT',
                'error' => 'Unable to fetch current data'
            );
            
        } catch (Exception $e) {
            error_log('WPBR Cross Rates Module Error: ' . $e->getMessage());
            
            return array(
                'rates' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'Bangladesh Bank',
                'base_currency' => 'BDT',
                'error' => 'Data source temporarily unavailable'
            );
        }
    }
    
    private function store_historical_rates($rates) {
        $historical_data = array();
        
        foreach ($rates as $currency => $rate_data) {
            if (isset($rate_data['average'])) {
                $historical_data[$currency . '_average'] = $rate_data['average'];
            }
            if (isset($rate_data['buying'])) {
                $historical_data[$currency . '_buying'] = $rate_data['buying'];
            }
            if (isset($rate_data['selling'])) {
                $historical_data[$currency . '_selling'] = $rate_data['selling'];
            }
        }
        
        if (!empty($historical_data)) {
            $this->chart_manager->store_historical_data('cross_rates', $historical_data);
        }
    }
    
    public function get_historical_data($range = '7D') {
        return $this->chart_manager->get_chart_data('cross_rates', $range);
    }
    
    public function get_display_data($atts = array()) {
        $data = $this->get_data();
        $settings = get_option('wpbr_settings', array());
        $language = $settings['default_language'] ?? 'en';
        $currency_filter = $atts['currency'] ?? 'all';
        
        if (!$data || empty($data['rates'])) {
            return array(
                'error' => true,
                'message' => $language === 'bn' ? 'তথ্য পাওয়া যায়নি' : 'Data not available'
            );
        }
        
        $formatted_data = array(
            'title' => $language === 'bn' ? 'বিনিময় হার' : 'Exchange Rates',
            'base_currency' => 'BDT',
            'source' => 'Bangladesh Bank',
            'last_updated' => $data['last_updated'],
            'show_attribution' => $settings['show_attribution'] ?? true,
            'rates' => array()
        );
        
        foreach ($data['rates'] as $currency => $rate_data) {
            if ($currency_filter !== 'all' && strtoupper($currency) !== strtoupper($currency_filter)) {
                continue;
            }
            
            $formatted_data['rates'][] = array(
                'currency' => strtoupper($currency),
                'currency_name' => $this->get_currency_name($currency, $language),
                'buying' => isset($rate_data['buying']) ? number_format($rate_data['buying'], 4) : 'N/A',
                'selling' => isset($rate_data['selling']) ? number_format($rate_data['selling'], 4) : 'N/A',
                'average' => isset($rate_data['average']) ? number_format($rate_data['average'], 4) : 'N/A',
                'raw_buying' => $rate_data['buying'] ?? 0,
                'raw_selling' => $rate_data['selling'] ?? 0,
                'raw_average' => $rate_data['average'] ?? 0
            );
        }
        
        return $formatted_data;
    }
    
    private function get_currency_name($currency, $language) {
        $currency_names = array(
            'USD' => array('en' => 'US Dollar', 'bn' => 'মার্কিন ডলার'),
            'EUR' => array('en' => 'Euro', 'bn' => 'ইউরো'),
            'GBP' => array('en' => 'British Pound', 'bn' => 'ব্রিটিশ পাউন্ড'),
            'JPY' => array('en' => 'Japanese Yen', 'bn' => 'জাপানি ইয়েন'),
            'CAD' => array('en' => 'Canadian Dollar', 'bn' => 'কানাডিয়ান ডলার'),
            'AUD' => array('en' => 'Australian Dollar', 'bn' => 'অস্ট্রেলিয়ান ডলার'),
            'SGD' => array('en' => 'Singapore Dollar', 'bn' => 'সিঙ্গাপুর ডলার'),
            'INR' => array('en' => 'Indian Rupee', 'bn' => 'ভারতীয় রুপি'),
            'PKR' => array('en' => 'Pakistani Rupee', 'bn' => 'পাকিস্তানি রুপি'),
            'LKR' => array('en' => 'Sri Lankan Rupee', 'bn' => 'শ্রীলঙ্কান রুপি')
        );
        
        $currency = strtoupper($currency);
        if (isset($currency_names[$currency][$language])) {
            return $currency_names[$currency][$language];
        }
        
        return $currency;
    }
}
