<?php
/**
 * Stock Module Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Stock_Module {
    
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
        $cached_data = $this->cache_manager->get($cache_key, 'stock');
        
        if ($cached_data !== false) {
            return $cached_data;
        }
        
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $this->cache_manager->set($cache_key, $data, 'stock');
            $this->store_historical_stock_data($data);
        }
        
        return $data;
    }
    
    public function update_data() {
        $data = $this->fetch_fresh_data();
        
        if ($data) {
            $cache_key = 'current_data';
            $this->cache_manager->set($cache_key, $data, 'stock');
            $this->store_historical_stock_data($data);
            
            error_log('WPBR: Stock data updated successfully');
            return true;
        }
        
        error_log('WPBR: Failed to update stock data');
        return false;
    }
    
    private function fetch_fresh_data() {
        try {
            $stock_data = $this->data_scraper->scrape_dse_data();
            
            if ($stock_data) {
                return array(
                    'index' => $stock_data['dsex_index'] ?? 0,
                    'gainers' => $stock_data['gainers'] ?? array(),
                    'losers' => $stock_data['losers'] ?? array(),
                    'last_updated' => current_time('mysql'),
                    'source' => 'DSE',
                    'market' => 'Dhaka Stock Exchange'
                );
            }
            
            // Fallback data structure
            return array(
                'index' => 0,
                'gainers' => array(),
                'losers' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'DSE',
                'market' => 'Dhaka Stock Exchange',
                'error' => 'Unable to fetch current data'
            );
            
        } catch (Exception $e) {
            error_log('WPBR Stock Module Error: ' . $e->getMessage());
            
            return array(
                'index' => 0,
                'gainers' => array(),
                'losers' => array(),
                'last_updated' => current_time('mysql'),
                'source' => 'DSE',
                'market' => 'Dhaka Stock Exchange',
                'error' => 'Data source temporarily unavailable'
            );
        }
    }
    
    private function store_historical_stock_data($data) {
        $historical_data = array();
        
        if (isset($data['index']) && $data['index'] > 0) {
            $historical_data['dsex_index'] = $data['index'];
        }
        
        if (!empty($historical_data)) {
            $this->chart_manager->store_historical_data('stock', $historical_data);
        }
    }
    
    public function get_historical_data($range = '7D') {
        return $this->chart_manager->get_chart_data('stock', $range);
    }
    
    public function get_display_data($atts = array()) {
        $data = $this->get_data();
        $settings = get_option('wpbr_settings', array());
        $language = $settings['default_language'] ?? 'en';
        $type = $atts['type'] ?? 'index';
        
        if (!$data) {
            return array(
                'error' => true,
                'message' => $language === 'bn' ? 'তথ্য পাওয়া যায়নি' : 'Data not available'
            );
        }
        
        $formatted_data = array(
            'title' => $language === 'bn' ? 'শেয়ার বাজার' : 'Stock Market',
            'source' => 'DSE',
            'market' => $language === 'bn' ? 'ঢাকা স্টক এক্সচেঞ্জ' : 'Dhaka Stock Exchange',
            'last_updated' => $data['last_updated'],
            'show_attribution' => $settings['show_attribution'] ?? true,
            'type' => $type
        );
        
        switch ($type) {
            case 'index':
                $formatted_data['index'] = array(
                    'name' => 'DSEX',
                    'value' => number_format($data['index'], 2),
                    'raw_value' => $data['index']
                );
                break;
                
            case 'gainers':
                $formatted_data['stocks'] = array_slice($data['gainers'], 0, 10);
                $formatted_data['list_title'] = $language === 'bn' ? 'শীর্ষ লাভবান' : 'Top Gainers';
                break;
                
            case 'losers':
                $formatted_data['stocks'] = array_slice($data['losers'], 0, 10);
                $formatted_data['list_title'] = $language === 'bn' ? 'শীর্ষ ক্ষতিগ্রস্ত' : 'Top Losers';
                break;
                
            default:
                $formatted_data['index'] = array(
                    'name' => 'DSEX',
                    'value' => number_format($data['index'], 2),
                    'raw_value' => $data['index']
                );
                break;
        }
        
        return $formatted_data;
    }
}
