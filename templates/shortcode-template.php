<?php
/**
 * Main Shortcode Template
 * Used by all shortcode handlers for consistent rendering
 */

if (!defined('ABSPATH')) {
    exit;
}

// Ensure variables are defined (passed from render_shortcode)
// Module and attributes should be passed from render_shortcode method
if (!isset($module) || !isset($atts) || !isset($module_manager)) {
    echo '<div class="wpbr-error">Module configuration error</div>';
    return;
}

// Check if module is enabled
if (!$module_manager->is_module_enabled($module)) {
    echo '<div class="wpbr-error">' . 
         ($language === 'bn' ? 'মডিউল সক্রিয় নয়' : __('Module is not enabled', 'wp-bangla-radar')) . 
         '</div>';
    return;
}

// Get module data using the passed module manager instance
$display_data = $module_manager->get_module_display_data($module, $atts);

if (!$display_data) {
    echo '<div class="wpbr-error">' . 
         ($language === 'bn' ? 'তথ্য সাময়িকভাবে পাওয়া যাচ্ছে না' : __('Data temporarily unavailable', 'wp-bangla-radar')) . 
         '</div>';
    return;
}

// Settings and language are now passed from render_shortcode method

// Get module-specific settings
$module_settings = $settings['module_settings'][$module] ?? array();
$module_chart_enabled = $module_settings['enable_chart'] ?? true;
$show_chart = $module_chart_enabled && filter_var($atts['show_chart'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
$chart_height = intval($atts['chart_height'] ?? 300);
$indicators = sanitize_text_field($atts['indicators'] ?? '');
$range = sanitize_text_field($atts['range'] ?? '7D');

?>
<div class="wpbr-container wpbr-module-<?php echo esc_attr($module); ?>" dir="ltr" data-module="<?php echo esc_attr($module); ?>">
    <div class="wpbr-card">
        <div class="wpbr-header">
            <h2 class="wpbr-title">
                <span class="wpbr-title-icon">
                    <?php
                    switch ($module) {
                        case 'gold':
                            echo '🥇';
                            break;
                        case 'silver':
                            echo '🥈';
                            break;
                        case 'cross_rates':
                            echo '💱';
                            break;
                        case 'remittance':
                            echo '💸';
                            break;
                        case 'stock':
                            echo '📈';
                            break;
                        default:
                            echo '💰';
                    }
                    ?>
                </span>
                <?php echo esc_html($display_data['title'] ?? ''); ?>
            </h2>
            
            <div class="wpbr-meta">
                <?php if (isset($display_data['last_updated'])): ?>
                <div class="wpbr-last-updated">
                    <?php 
                    echo ($language === 'bn' ? 'সর্বশেষ আপডেট' : __('Last updated', 'wp-bangla-radar')) . ': ';
                    echo esc_html(date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($display_data['last_updated'])));
                    ?>
                </div>
                <?php endif; ?>
                
                <?php if ($display_data['show_attribution'] && isset($display_data['source'])): ?>
                <div class="wpbr-source">
                    <?php echo ($language === 'bn' ? 'সূত্র' : __('Source', 'wp-bangla-radar')) . ': ' . esc_html($display_data['source']); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (isset($display_data['error'])): ?>
            <div class="wpbr-error">
                <?php echo esc_html($display_data['message']); ?>
            </div>
        <?php else: ?>
            
            <?php if ($module === 'stock' && $display_data['type'] === 'index' && isset($display_data['index'])): ?>
                <!-- Stock Index Display -->
                <div class="wpbr-stock-index">
                    <div class="wpbr-index-name"><?php echo esc_html($display_data['index']['name']); ?></div>
                    <div class="wpbr-index-value"><?php echo esc_html($display_data['index']['value']); ?></div>
                </div>
                
            <?php elseif ($module === 'stock' && in_array($display_data['type'], ['gainers', 'losers']) && isset($display_data['stocks'])): ?>
                <!-- Stock List Display -->
                <h3><?php echo esc_html($display_data['list_title']); ?></h3>
                <div class="wpbr-stock-list">
                    <?php foreach ($display_data['stocks'] as $stock): ?>
                    <div class="wpbr-stock-item">
                        <div class="wpbr-stock-symbol"><?php echo esc_html($stock['symbol']); ?></div>
                        <div class="wpbr-stock-price"><?php echo esc_html($stock['price']); ?></div>
                        <div class="wpbr-stock-change <?php echo strpos($stock['change'], '+') === 0 ? 'wpbr-change-positive' : 'wpbr-change-negative'; ?>">
                            <?php echo esc_html($stock['change']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
            <?php elseif ($module === 'cross_rates' && isset($display_data['rates'])): ?>
                <!-- Exchange Rates Table -->
                <div class="wpbr-table-responsive">
                    <table class="wpbr-table">
                        <thead>
                            <tr>
                                <th><?php echo $language === 'bn' ? 'মুদ্রা' : 'Currency'; ?></th>
                                <th class="wpbr-number"><?php echo $language === 'bn' ? 'ক্রয়' : 'Buying'; ?></th>
                                <th class="wpbr-number"><?php echo $language === 'bn' ? 'বিক্রয়' : 'Selling'; ?></th>
                                <th class="wpbr-number"><?php echo $language === 'bn' ? 'গড়' : 'Average'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($display_data['rates'] as $rate): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($rate['currency']); ?></strong>
                                    <br><small><?php echo esc_html($language === 'bn' ? $rate['currency_name'] : $rate['currency_name']); ?></small>
                                </td>
                                <td class="wpbr-number"><?php echo esc_html($rate['buying']); ?></td>
                                <td class="wpbr-number"><?php echo esc_html($rate['selling']); ?></td>
                                <td class="wpbr-number"><?php echo esc_html($rate['average']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($module === 'remittance' && isset($display_data['rates'])): ?>
                <!-- Remittance Rates Table -->
                <div class="wpbr-table-responsive">
                    <table class="wpbr-table">
                        <thead>
                            <tr>
                                <th><?php echo $language === 'bn' ? 'দেশ' : 'Country'; ?></th>
                                <th class="wpbr-number"><?php echo $language === 'bn' ? 'হার (BDT)' : 'Rate (BDT)'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($display_data['rates'] as $rate): ?>
                            <tr>
                                <td><?php echo esc_html($language === 'bn' ? $rate['country_bn'] : $rate['country']); ?></td>
                                <td class="wpbr-number"><?php echo esc_html($rate['rate']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php else: ?>
                <!-- Default Grid Display (Gold, Silver, etc.) -->
                <?php if (isset($display_data['prices']) && !empty($display_data['prices'])): ?>
                <div class="wpbr-data-grid">
                    <?php foreach ($display_data['prices'] as $price): ?>
                    <div class="wpbr-data-item">
                        <div class="wpbr-data-label"><?php echo esc_html($price['label']); ?></div>
                        <div class="wpbr-data-value">
                            <?php echo esc_html($price['value']); ?>
                            <?php if (isset($display_data['currency'])): ?>
                            <span class="wpbr-currency"><?php echo esc_html($display_data['currency']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($show_chart): ?>
                <!-- Chart Display -->
                <?php 
                $chart_config = array(
                    'height' => $chart_height,
                    'range' => $range,
                    'indicators' => $indicators,
                    'show_controls' => true,
                    'show_fullscreen' => true,
                    'responsive' => true
                );
                
                include WPBR_PLUGIN_DIR . 'templates/chart-template.php';
                ?>
            <?php endif; ?>
            
        <?php endif; ?>
        
        <?php if ($display_data['show_attribution'] && isset($display_data['source'])): ?>
        <div class="wpbr-attribution">
            <?php printf(
                $language === 'bn' ? 'তথ্যসূত্র: %s' : 'Data source: %s',
                esc_html($display_data['source'])
            ); ?>
        </div>
        <?php endif; ?>
    </div>
</div>
