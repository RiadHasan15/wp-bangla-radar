<?php
/**
 * Chart Template
 * Used for rendering interactive charts
 */

if (!defined('ABSPATH')) {
    exit;
}

$chart_id = 'wpbr-chart-' . uniqid();
$module = $module ?? 'default';
$config = $config ?? array();
$settings = get_option('wpbr_settings', array());
$language = $settings['default_language'] ?? 'en';

// Default configuration
$default_config = array(
    'height' => 300,
    'range' => '7D',
    'indicators' => '',
    'show_controls' => true,
    'show_fullscreen' => true,
    'responsive' => true
);

$config = array_merge($default_config, $config);
?>

<div class="wpbr-chart-container" 
     data-chart-id="<?php echo esc_attr($chart_id); ?>"
     data-module="<?php echo esc_attr($module); ?>"
     data-config="<?php echo esc_attr(json_encode($config)); ?>"
     data-default-range="<?php echo esc_attr($config['range']); ?>"
     data-default-indicators="<?php echo esc_attr($config['indicators']); ?>">
     
    <?php if ($config['show_controls']): ?>
    <div class="wpbr-chart-header">
        <h3 class="wpbr-chart-title">
            <?php echo $language === 'bn' ? 'চার্ট' : __('Chart', 'wp-bangla-radar'); ?>
        </h3>
        
        <div class="wpbr-chart-controls" style="display: none;">
            <div class="wpbr-control-group">
                <label class="wpbr-control-label">
                    <?php echo $language === 'bn' ? 'সময়সীমা' : __('Time Range', 'wp-bangla-radar'); ?>:
                </label>
                <select class="wpbr-time-range">
                    <option value="1D"><?php echo $language === 'bn' ? '১ দিন' : __('1 Day', 'wp-bangla-radar'); ?></option>
                    <option value="7D" selected><?php echo $language === 'bn' ? '৭ দিন' : __('7 Days', 'wp-bangla-radar'); ?></option>
                    <option value="1M"><?php echo $language === 'bn' ? '১ মাস' : __('1 Month', 'wp-bangla-radar'); ?></option>
                    <option value="3M"><?php echo $language === 'bn' ? '৩ মাস' : __('3 Months', 'wp-bangla-radar'); ?></option>
                    <option value="6M"><?php echo $language === 'bn' ? '৬ মাস' : __('6 Months', 'wp-bangla-radar'); ?></option>
                    <option value="1Y"><?php echo $language === 'bn' ? '১ বছর' : __('1 Year', 'wp-bangla-radar'); ?></option>
                </select>
            </div>
            
            <div class="wpbr-control-group">
                <label class="wpbr-control-label">
                    <?php echo $language === 'bn' ? 'নির্দেশক' : __('Indicators', 'wp-bangla-radar'); ?>:
                </label>
                <select class="wpbr-indicators" multiple>
                    <option value="sma">SMA</option>
                    <option value="ema">EMA</option>
                    <option value="rsi">RSI</option>
                    <option value="macd">MACD</option>
                    <option value="bollinger">Bollinger</option>
                </select>
            </div>
            
            <div class="wpbr-chart-actions">
                <button class="wpbr-chart-btn wpbr-chart-refresh">
                    <?php echo $language === 'bn' ? 'রিফ্রেশ' : __('Refresh', 'wp-bangla-radar'); ?>
                </button>
                <?php if ($config['show_fullscreen']): ?>
                <button class="wpbr-chart-btn wpbr-chart-fullscreen">
                    <?php echo $language === 'bn' ? 'পূর্ণ পর্দা' : __('Fullscreen', 'wp-bangla-radar'); ?>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="wpbr-chart-wrapper">
        <canvas id="<?php echo esc_attr($chart_id); ?>" 
                class="wpbr-chart-canvas"
                style="height: <?php echo esc_attr($config['height']); ?>px;"></canvas>
                
        <div class="wpbr-chart-loading">
            <div class="wpbr-loading-spinner"></div>
            <div class="wpbr-loading-text">
                <?php echo $language === 'bn' ? 'চার্ট ডেটা লোড হচ্ছে...' : __('Loading chart data...', 'wp-bangla-radar'); ?>
            </div>
        </div>
        
        <?php if (empty($data) || (isset($data['datasets']) && empty($data['datasets']))): ?>
        <div class="wpbr-chart-empty" style="display: none;">
            <div class="wpbr-empty-icon">📈</div>
            <div class="wpbr-empty-message">
                <?php echo $language === 'bn' ? 'নির্বাচিত সময়ের জন্য কোন ডেটা পাওয়া যায়নি' : __('No data available for the selected time range', 'wp-bangla-radar'); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.wpbr-chart-container[data-module="<?php echo esc_attr($module); ?>"] .wpbr-chart-canvas {
    height: <?php echo esc_attr($config['height']); ?>px !important;
}

<?php if (!$config['responsive']): ?>
.wpbr-chart-container[data-module="<?php echo esc_attr($module); ?>"] {
    width: 100%;
    max-width: none;
}
<?php endif; ?>
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Initialize chart when this template is loaded
    if (typeof WPBR_Charts !== 'undefined') {
        const container = $('.wpbr-chart-container[data-chart-id="<?php echo esc_js($chart_id); ?>"]');
        if (container.length) {
            const chartId = container.data('chart-id');
            const module = container.data('module');
            const config = container.data('config');
            
            WPBR_Charts.createChart(chartId, module, config);
        }
    } else {
        console.warn('WPBR_Charts not available, chart initialization delayed');
    }
});
</script>
