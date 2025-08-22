<?php
/**
 * Data Scraper Class - Handles web scraping for various data sources
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Data_Scraper {
    
    private $user_agent;
    private $timeout;
    
    public function __construct() {
        $this->user_agent = 'WP Bangla Radar Plugin/' . WPBR_VERSION;
        $this->timeout = 30;
    }
    
    public function fetch_url($url, $options = array()) {
        $args = wp_parse_args($options, array(
            'timeout' => $this->timeout,
            'user-agent' => $this->user_agent,
            'headers' => array(
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
                'Accept-Encoding' => 'gzip, deflate',
                'Cache-Control' => 'no-cache'
            )
        ));
        
        $response = wp_remote_get($url, $args);
        
        if (is_wp_error($response)) {
            throw new Exception('Failed to fetch URL: ' . $response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            throw new Exception("HTTP Error {$status_code} when fetching {$url}");
        }
        
        return wp_remote_retrieve_body($response);
    }
    
    public function scrape_bajus_gold() {
        try {
            $url = 'https://bajus.org/gold-price';
            $html = $this->fetch_url($url);
            
            // Parse BAJUS gold prices
            $pattern = '/(\d+)\s*(?:carat|k)\s*(?:gold)?\s*[:\-]?\s*(?:tk\.?|৳)?\s*(\d+(?:,\d{3})*(?:\.\d{2})?)/i';
            preg_match_all($pattern, $html, $matches, PREG_SET_ORDER);
            
            $gold_prices = array();
            foreach ($matches as $match) {
                $carat = intval($match[1]);
                $price = floatval(str_replace(',', '', $match[2]));
                
                if ($carat >= 18 && $carat <= 24 && $price > 0) {
                    $gold_prices[$carat . 'k'] = $price;
                }
            }
            
            if (empty($gold_prices)) {
                // Fallback pattern for different HTML structure
                $pattern = '/class="price"[^>]*>.*?(\d+)\s*k.*?(\d+(?:,\d{3})*)/is';
                preg_match_all($pattern, $html, $matches, PREG_SET_ORDER);
                
                foreach ($matches as $match) {
                    $carat = intval($match[1]);
                    $price = floatval(str_replace(',', '', $match[2]));
                    
                    if ($carat >= 18 && $carat <= 24 && $price > 0) {
                        $gold_prices[$carat . 'k'] = $price;
                    }
                }
            }
            
            return $gold_prices;
            
        } catch (Exception $e) {
            error_log('WPBR Gold Scraping Error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function scrape_bajus_silver() {
        try {
            $url = 'https://bajus.org/silver-price';
            $html = $this->fetch_url($url);
            
            // Parse BAJUS silver prices
            $pattern = '/silver\s*price.*?(?:tk\.?|৳)?\s*(\d+(?:,\d{3})*(?:\.\d{2})?)/i';
            preg_match($pattern, $html, $matches);
            
            if (isset($matches[1])) {
                $price = floatval(str_replace(',', '', $matches[1]));
                return array('silver_per_gram' => $price);
            }
            
            // Alternative pattern
            $pattern = '/class="silver-price"[^>]*>.*?(\d+(?:,\d{3})*)/is';
            preg_match($pattern, $html, $matches);
            
            if (isset($matches[1])) {
                $price = floatval(str_replace(',', '', $matches[1]));
                return array('silver_per_gram' => $price);
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log('WPBR Silver Scraping Error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function scrape_bangladesh_bank_rates() {
        try {
            $url = 'https://www.bb.org.bd/en/index.php/econdata/exchangerate';
            $html = $this->fetch_url($url);
            
            // Parse exchange rates table
            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            
            $rates = array();
            $table_rows = $xpath->query('//table//tr');
            
            foreach ($table_rows as $row) {
                $cells = $xpath->query('.//td', $row);
                if ($cells->length >= 3) {
                    $currency = trim($cells->item(0)->textContent);
                    $buying_rate = trim($cells->item(1)->textContent);
                    $selling_rate = trim($cells->item(2)->textContent);
                    
                    $buying_rate = floatval(str_replace(',', '', $buying_rate));
                    $selling_rate = floatval(str_replace(',', '', $selling_rate));
                    
                    if ($buying_rate > 0 && $selling_rate > 0) {
                        $rates[$currency] = array(
                            'buying' => $buying_rate,
                            'selling' => $selling_rate,
                            'average' => ($buying_rate + $selling_rate) / 2
                        );
                    }
                }
            }
            
            return $rates;
            
        } catch (Exception $e) {
            error_log('WPBR Exchange Rates Scraping Error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function scrape_sonali_remittance() {
        try {
            $url = 'https://www.sonaliexchange.com/exchange-rate';
            $html = $this->fetch_url($url);
            
            // Parse remittance rates
            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            
            $rates = array();
            $table_rows = $xpath->query('//table//tr');
            
            foreach ($table_rows as $row) {
                $cells = $xpath->query('.//td', $row);
                if ($cells->length >= 2) {
                    $country = trim($cells->item(0)->textContent);
                    $rate = trim($cells->item(1)->textContent);
                    
                    $rate = floatval(str_replace(',', '', $rate));
                    
                    if ($rate > 0 && !empty($country)) {
                        $rates[strtolower(str_replace(' ', '_', $country))] = $rate;
                    }
                }
            }
            
            return $rates;
            
        } catch (Exception $e) {
            error_log('WPBR Remittance Scraping Error: ' . $e->getMessage());
            return false;
        }
    }
    
    public function scrape_dse_data() {
        try {
            $url = 'https://www.dsebd.org/';
            $html = $this->fetch_url($url);
            
            $data = array();
            
            // Parse DSE index
            $pattern = '/DSEX.*?(\d+(?:,\d{3})*(?:\.\d{2})?)/i';
            preg_match($pattern, $html, $matches);
            
            if (isset($matches[1])) {
                $data['dsex_index'] = floatval(str_replace(',', '', $matches[1]));
            }
            
            // Parse top gainers/losers (simplified)
            $dom = new DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            
            // Look for gainers table
            $gainers = array();
            $losers = array();
            
            $gainer_rows = $xpath->query('//table[contains(@class, "gainer")]//tr');
            foreach ($gainer_rows as $row) {
                $cells = $xpath->query('.//td', $row);
                if ($cells->length >= 3) {
                    $symbol = trim($cells->item(0)->textContent);
                    $price = trim($cells->item(1)->textContent);
                    $change = trim($cells->item(2)->textContent);
                    
                    if (!empty($symbol) && is_numeric($price)) {
                        $gainers[] = array(
                            'symbol' => $symbol,
                            'price' => floatval($price),
                            'change' => $change
                        );
                    }
                }
            }
            
            $data['gainers'] = array_slice($gainers, 0, 10);
            $data['losers'] = array_slice($losers, 0, 10);
            
            return $data;
            
        } catch (Exception $e) {
            error_log('WPBR DSE Scraping Error: ' . $e->getMessage());
            return false;
        }
    }
}
