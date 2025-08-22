/**
 * WP Bangla Radar Charts JavaScript
 * Handles interactive charts with technical indicators
 */

(function($) {
    'use strict';
    
    const WPBR_Charts = {
        charts: {},
        colors: {
            primary: '#0073aa',
            secondary: '#005a87',
            success: '#46b450',
            danger: '#dc3232',
            warning: '#ffb900',
            info: '#00a0d2',
            light: '#f8f9fa',
            dark: '#343a40'
        },
        
        init: function() {
            this.bindEvents();
            this.initializeCharts();
        },
        
        bindEvents: function() {
            $(document).on('change', '.wpbr-time-range', this.handleTimeRangeChange.bind(this));
            $(document).on('change', '.wpbr-indicators', this.handleIndicatorsChange.bind(this));
            $(document).on('click', '.wpbr-chart-refresh', this.refreshChart.bind(this));
            $(document).on('click', '.wpbr-chart-fullscreen', this.toggleFullscreen.bind(this));
        },
        
        initializeCharts: function() {
            $('.wpbr-chart-container').each(function() {
                const container = $(this);
                const chartId = container.data('chart-id');
                const module = container.data('module');
                const config = container.data('config') || {};
                
                WPBR_Charts.createChart(chartId, module, config);
            });
        },
        
        createChart: function(chartId, module, config) {
            console.log('WPBR: Creating chart for', chartId, 'module:', module);
            
            const canvas = document.getElementById(chartId);
            if (!canvas) {
                console.error('Chart canvas not found:', chartId);
                return;
            }
            
            const ctx = canvas.getContext('2d');
            const defaultConfig = this.getDefaultChartConfig(module);
            const mergedConfig = this.mergeConfigs(defaultConfig, config);
            
            console.log('WPBR: Chart config:', mergedConfig);
            
            // Load chart data
            this.loadChartData(module, mergedConfig.range, mergedConfig.indicators)
                .then(data => {
                    console.log('WPBR: Chart data loaded:', data);
                    const chartConfig = this.buildChartConfig(data, mergedConfig);
                    this.charts[chartId] = new Chart(ctx, chartConfig);
                    this.postChartCreation(chartId, module);
                })
                .catch(error => {
                    console.error('Failed to load chart data:', error);
                    this.showChartError(chartId, error.message);
                });
        },
        
        getDefaultChartConfig: function(module) {
            return {
                range: '7D',
                indicators: [],
                height: 300,
                responsive: true,
                maintainAspectRatio: false,
                showLegend: true,
                showGrid: true,
                showTooltips: true,
                animation: true
            };
        },
        
        mergeConfigs: function(defaultConfig, userConfig) {
            return Object.assign({}, defaultConfig, userConfig);
        },
        
        loadChartData: function(module, range, indicators) {
            const indicatorsString = Array.isArray(indicators) ? indicators.join(',') : indicators;
            
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: wpbr_ajax.rest_url + 'chart-data/' + module,
                    type: 'GET',
                    data: {
                        range: range,
                        indicators: indicatorsString
                    },
                    success: function(response) {
                        if (response && response.datasets) {
                            resolve(response);
                        } else {
                            reject(new Error('Invalid chart data received'));
                        }
                    },
                    error: function(xhr, status, error) {
                        reject(new Error('Failed to load chart data: ' + error));
                    }
                });
            });
        },
        
        buildChartConfig: function(data, config) {
            const hasMultipleYAxes = this.checkForMultipleYAxes(data.datasets);
            
            return {
                type: 'line',
                data: {
                    datasets: data.datasets
                },
                options: {
                    responsive: config.responsive,
                    maintainAspectRatio: config.maintainAspectRatio,
                    plugins: {
                        legend: {
                            display: config.showLegend,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            enabled: config.showTooltips,
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#ccc',
                            borderWidth: 1,
                            cornerRadius: 6,
                            displayColors: true,
                            callbacks: {
                                title: function(tooltipItems) {
                                    if (tooltipItems.length > 0) {
                                        return WPBR_Charts.formatDate(tooltipItems[0].parsed.x);
                                    }
                                    return '';
                                },
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += WPBR_Charts.formatValue(context.parsed.y, context.dataset.yAxisID);
                                    return label;
                                }
                            }
                        },
                        zoom: {
                            pan: {
                                enabled: true,
                                mode: 'x'
                            },
                            zoom: {
                                wheel: {
                                    enabled: true
                                },
                                pinch: {
                                    enabled: true
                                },
                                mode: 'x'
                            }
                        }
                    },
                    scales: this.buildScalesConfig(hasMultipleYAxes, config),
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    animation: {
                        duration: config.animation ? 1000 : 0
                    }
                }
            };
        },
        
        buildScalesConfig: function(hasMultipleYAxes, config) {
            const scales = {
                x: {
                    type: 'time',
                    display: true,
                    grid: {
                        display: config.showGrid,
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    grid: {
                        display: config.showGrid,
                        color: 'rgba(0, 0, 0, 0.1)'
                    },
                    ticks: {
                        font: {
                            size: 11
                        },
                        callback: function(value) {
                            return WPBR_Charts.formatValue(value, 'y');
                        }
                    }
                }
            };
            
            // Add additional Y axes for technical indicators
            if (hasMultipleYAxes) {
                scales.rsi = {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    min: 0,
                    max: 100,
                    grid: {
                        drawOnChartArea: false
                    },
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                };
                
                scales.macd = {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                };
            }
            
            return scales;
        },
        
        checkForMultipleYAxes: function(datasets) {
            return datasets.some(dataset => 
                dataset.yAxisID && dataset.yAxisID !== 'y'
            );
        },
        
        formatDate: function(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleDateString(wpbr_ajax.language === 'bn' ? 'bn-BD' : 'en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        },
        
        formatValue: function(value, axisId) {
            if (axisId === 'rsi') {
                return value.toFixed(2);
            } else if (axisId === 'macd') {
                return value.toFixed(4);
            } else {
                return new Intl.NumberFormat(wpbr_ajax.language === 'bn' ? 'bn-BD' : 'en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 4
                }).format(value);
            }
        },
        
        postChartCreation: function(chartId, module) {
            const container = $('#' + chartId).closest('.wpbr-chart-container');
            container.find('.wpbr-chart-loading').hide();
            container.find('.wpbr-chart-controls').show();
            
            // Initialize chart controls
            this.initializeChartControls(container, chartId, module);
        },
        
        initializeChartControls: function(container, chartId, module) {
            const timeRangeSelect = container.find('.wpbr-time-range');
            const indicatorsSelect = container.find('.wpbr-indicators');
            
            // Set default values
            const defaultRange = container.data('default-range') || '7D';
            const defaultIndicators = container.data('default-indicators') || '';
            
            timeRangeSelect.val(defaultRange);
            if (defaultIndicators) {
                indicatorsSelect.val(defaultIndicators.split(','));
            }
            
            // Store chart metadata
            container.data('chart-id', chartId);
            container.data('module', module);
        },
        
        handleTimeRangeChange: function(event) {
            const select = $(event.target);
            const container = select.closest('.wpbr-chart-container');
            const chartId = container.data('chart-id');
            const module = container.data('module');
            const newRange = select.val();
            
            this.updateChart(chartId, module, {
                range: newRange,
                indicators: container.find('.wpbr-indicators').val()
            });
        },
        
        handleIndicatorsChange: function(event) {
            const select = $(event.target);
            const container = select.closest('.wpbr-chart-container');
            const chartId = container.data('chart-id');
            const module = container.data('module');
            const newIndicators = select.val() || [];
            
            this.updateChart(chartId, module, {
                range: container.find('.wpbr-time-range').val(),
                indicators: newIndicators
            });
        },
        
        updateChart: function(chartId, module, params) {
            const chart = this.charts[chartId];
            if (!chart) {
                console.error('Chart not found:', chartId);
                return;
            }
            
            const container = $('#' + chartId).closest('.wpbr-chart-container');
            container.find('.wpbr-chart-loading').show();
            
            this.loadChartData(module, params.range, params.indicators)
                .then(data => {
                    chart.data.datasets = data.datasets;
                    chart.update('active');
                    container.find('.wpbr-chart-loading').hide();
                })
                .catch(error => {
                    console.error('Failed to update chart:', error);
                    this.showChartError(chartId, error.message);
                    container.find('.wpbr-chart-loading').hide();
                });
        },
        
        refreshChart: function(event) {
            event.preventDefault();
            const button = $(event.target);
            const container = button.closest('.wpbr-chart-container');
            const chartId = container.data('chart-id');
            const module = container.data('module');
            
            const params = {
                range: container.find('.wpbr-time-range').val(),
                indicators: container.find('.wpbr-indicators').val()
            };
            
            button.prop('disabled', true).text('Refreshing...');
            
            this.updateChart(chartId, module, params);
            
            setTimeout(() => {
                button.prop('disabled', false).text('Refresh');
            }, 2000);
        },
        
        toggleFullscreen: function(event) {
            event.preventDefault();
            console.log('WPBR: Toggle fullscreen triggered');
            
            const button = $(event.target);
            const container = button.closest('.wpbr-chart-container');
            console.log('WPBR: Container found:', container.length > 0);
            
            if (container.hasClass('wpbr-chart-fullscreen')) {
                console.log('WPBR: Exiting fullscreen');
                this.exitFullscreen(container);
            } else {
                console.log('WPBR: Entering fullscreen');
                this.enterFullscreen(container);
            }
        },
        
        enterFullscreen: function(container) {
            console.log('WPBR: Entering fullscreen for container:', container);
            container.addClass('wpbr-chart-fullscreen');
            $('body').addClass('wpbr-fullscreen-active');
            
            const chartId = container.data('chart-id');
            const chart = this.charts[chartId];
            if (chart) {
                setTimeout(() => chart.resize(), 100);
            }
        },
        
        exitFullscreen: function(container) {
            container.removeClass('wpbr-chart-fullscreen');
            $('body').removeClass('wpbr-fullscreen-active');
            
            const chartId = container.data('chart-id');
            const chart = this.charts[chartId];
            if (chart) {
                setTimeout(() => chart.resize(), 100);
            }
        },
        
        showChartError: function(chartId, message) {
            const container = $('#' + chartId).closest('.wpbr-chart-container');
            const errorHtml = `
                <div class="wpbr-chart-error">
                    <div class="wpbr-error-icon">⚠</div>
                    <div class="wpbr-error-message">${message}</div>
                    <button class="wpbr-retry-button" onclick="location.reload()">Retry</button>
                </div>
            `;
            
            container.find('.wpbr-chart-wrapper').html(errorHtml);
            container.find('.wpbr-chart-loading').hide();
        },
        
        destroy: function(chartId) {
            if (this.charts[chartId]) {
                this.charts[chartId].destroy();
                delete this.charts[chartId];
            }
        },
        
        destroyAll: function() {
            Object.keys(this.charts).forEach(chartId => {
                this.destroy(chartId);
            });
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        WPBR_Charts.init();
    });
    
    // Handle page visibility changes
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            // Pause any ongoing animations when page is hidden
            Object.values(WPBR_Charts.charts).forEach(chart => {
                if (chart && chart.options) {
                    chart.options.animation.duration = 0;
                }
            });
        } else {
            // Resume animations when page becomes visible
            Object.values(WPBR_Charts.charts).forEach(chart => {
                if (chart && chart.options) {
                    chart.options.animation.duration = 1000;
                }
            });
        }
    });
    
    // Handle window resize
    $(window).on('resize', function() {
        Object.values(WPBR_Charts.charts).forEach(chart => {
            if (chart) {
                chart.resize();
            }
        });
    });
    
    // Cleanup on page unload
    $(window).on('beforeunload', function() {
        WPBR_Charts.destroyAll();
    });
    
    // Export for global access
    window.WPBR_Charts = WPBR_Charts;
    
})(jQuery);
