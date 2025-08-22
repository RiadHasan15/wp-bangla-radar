<?php
/**
 * Technical Indicators Class - Calculates various technical indicators
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPBR_Technical_Indicators {
    
    public function calculate_sma($data, $period = 20) {
        if (count($data) < $period) {
            return false;
        }
        
        $sma_data = array();
        $values = array_map(function($point) { return $point['y']; }, $data);
        
        for ($i = $period - 1; $i < count($data); $i++) {
            $sum = 0;
            for ($j = $i - $period + 1; $j <= $i; $j++) {
                $sum += $values[$j];
            }
            $sma_value = $sum / $period;
            
            $sma_data[] = array(
                'x' => $data[$i]['x'],
                'y' => $sma_value
            );
        }
        
        return array(
            'label' => "SMA({$period})",
            'data' => $sma_data,
            'borderColor' => '#FF9F40',
            'backgroundColor' => 'transparent',
            'fill' => false,
            'tension' => 0.1,
            'pointRadius' => 0
        );
    }
    
    public function calculate_ema($data, $period = 20) {
        if (count($data) < $period) {
            return false;
        }
        
        $ema_data = array();
        $values = array_map(function($point) { return $point['y']; }, $data);
        $multiplier = 2 / ($period + 1);
        
        // Calculate initial SMA for first EMA value
        $sum = 0;
        for ($i = 0; $i < $period; $i++) {
            $sum += $values[$i];
        }
        $ema = $sum / $period;
        
        $ema_data[] = array(
            'x' => $data[$period - 1]['x'],
            'y' => $ema
        );
        
        // Calculate EMA for remaining values
        for ($i = $period; $i < count($data); $i++) {
            $ema = ($values[$i] * $multiplier) + ($ema * (1 - $multiplier));
            $ema_data[] = array(
                'x' => $data[$i]['x'],
                'y' => $ema
            );
        }
        
        return array(
            'label' => "EMA({$period})",
            'data' => $ema_data,
            'borderColor' => '#4BC0C0',
            'backgroundColor' => 'transparent',
            'fill' => false,
            'tension' => 0.1,
            'pointRadius' => 0
        );
    }
    
    public function calculate_rsi($data, $period = 14) {
        if (count($data) < $period + 1) {
            return false;
        }
        
        $rsi_data = array();
        $values = array_map(function($point) { return $point['y']; }, $data);
        
        // Calculate price changes
        $changes = array();
        for ($i = 1; $i < count($values); $i++) {
            $changes[] = $values[$i] - $values[$i - 1];
        }
        
        // Calculate initial average gain and loss
        $gains = array();
        $losses = array();
        
        for ($i = 0; $i < $period; $i++) {
            if ($changes[$i] > 0) {
                $gains[] = $changes[$i];
                $losses[] = 0;
            } else {
                $gains[] = 0;
                $losses[] = abs($changes[$i]);
            }
        }
        
        $avg_gain = array_sum($gains) / $period;
        $avg_loss = array_sum($losses) / $period;
        
        // Calculate RSI
        for ($i = $period; $i < count($changes); $i++) {
            $gain = $changes[$i] > 0 ? $changes[$i] : 0;
            $loss = $changes[$i] < 0 ? abs($changes[$i]) : 0;
            
            $avg_gain = (($avg_gain * ($period - 1)) + $gain) / $period;
            $avg_loss = (($avg_loss * ($period - 1)) + $loss) / $period;
            
            $rs = $avg_loss != 0 ? $avg_gain / $avg_loss : 0;
            $rsi = 100 - (100 / (1 + $rs));
            
            $rsi_data[] = array(
                'x' => $data[$i + 1]['x'],
                'y' => $rsi
            );
        }
        
        return array(
            'label' => "RSI({$period})",
            'data' => $rsi_data,
            'borderColor' => '#9966FF',
            'backgroundColor' => 'transparent',
            'fill' => false,
            'tension' => 0.1,
            'pointRadius' => 0,
            'yAxisID' => 'rsi'
        );
    }
    
    public function calculate_macd($data, $fast = 12, $slow = 26, $signal = 9) {
        if (count($data) < $slow + $signal) {
            return false;
        }
        
        $ema_fast = $this->calculate_ema_values($data, $fast);
        $ema_slow = $this->calculate_ema_values($data, $slow);
        
        if (!$ema_fast || !$ema_slow) {
            return false;
        }
        
        // Calculate MACD line
        $macd_line = array();
        $start_index = max(count($data) - count($ema_fast), count($data) - count($ema_slow));
        
        for ($i = 0; $i < min(count($ema_fast), count($ema_slow)); $i++) {
            $macd_value = $ema_fast[$i] - $ema_slow[$i];
            $macd_line[] = array(
                'x' => $data[$start_index + $i]['x'],
                'y' => $macd_value
            );
        }
        
        // Calculate signal line (EMA of MACD)
        $signal_line = $this->calculate_ema_values($macd_line, $signal);
        
        return array(
            'label' => "MACD({$fast},{$slow},{$signal})",
            'data' => $macd_line,
            'borderColor' => '#FF6384',
            'backgroundColor' => 'transparent',
            'fill' => false,
            'tension' => 0.1,
            'pointRadius' => 0,
            'yAxisID' => 'macd'
        );
    }
    
    public function calculate_bollinger($data, $period = 20, $std_dev = 2) {
        $sma_result = $this->calculate_sma($data, $period);
        
        if (!$sma_result) {
            return false;
        }
        
        $values = array_map(function($point) { return $point['y']; }, $data);
        $sma_values = array_map(function($point) { return $point['y']; }, $sma_result['data']);
        
        $upper_band = array();
        $lower_band = array();
        
        for ($i = 0; $i < count($sma_values); $i++) {
            $data_index = $i + $period - 1;
            
            // Calculate standard deviation
            $sum_squared_diff = 0;
            for ($j = $data_index - $period + 1; $j <= $data_index; $j++) {
                $diff = $values[$j] - $sma_values[$i];
                $sum_squared_diff += $diff * $diff;
            }
            $std_deviation = sqrt($sum_squared_diff / $period);
            
            $upper_band[] = array(
                'x' => $data[$data_index]['x'],
                'y' => $sma_values[$i] + ($std_dev * $std_deviation)
            );
            
            $lower_band[] = array(
                'x' => $data[$data_index]['x'],
                'y' => $sma_values[$i] - ($std_dev * $std_deviation)
            );
        }
        
        return array(
            array(
                'label' => "BB Upper({$period})",
                'data' => $upper_band,
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'transparent',
                'fill' => false,
                'tension' => 0.1,
                'pointRadius' => 0
            ),
            array(
                'label' => "BB Lower({$period})",
                'data' => $lower_band,
                'borderColor' => '#36A2EB',
                'backgroundColor' => 'transparent',
                'fill' => false,
                'tension' => 0.1,
                'pointRadius' => 0
            )
        );
    }
    
    private function calculate_ema_values($data, $period) {
        if (count($data) < $period) {
            return false;
        }
        
        $values = array_map(function($point) { return $point['y']; }, $data);
        $multiplier = 2 / ($period + 1);
        $ema_values = array();
        
        // Calculate initial SMA for first EMA value
        $sum = 0;
        for ($i = 0; $i < $period; $i++) {
            $sum += $values[$i];
        }
        $ema = $sum / $period;
        $ema_values[] = $ema;
        
        // Calculate EMA for remaining values
        for ($i = $period; $i < count($values); $i++) {
            $ema = ($values[$i] * $multiplier) + ($ema * (1 - $multiplier));
            $ema_values[] = $ema;
        }
        
        return $ema_values;
    }
}
