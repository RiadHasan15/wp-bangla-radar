jQuery(document).ready(function($) {
    
    // Module toggle functionality
    $('.wpbr-module-toggle').on('change', function() {
        const module = $(this).data('module');
        const enabled = $(this).is(':checked');
        const statusElement = $(`.wpbr-module-status[data-module="${module}"]`);
        
        statusElement.html('<span class="spinner is-active"></span>');
        
        $.ajax({
            url: wpbr_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbr_toggle_module',
                module: module,
                enabled: enabled,
                nonce: wpbr_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    statusElement.html(`<span class="wpbr-status-${enabled ? 'enabled' : 'disabled'}">${enabled ? 'Enabled' : 'Disabled'}</span>`);
                    showNotice(response.data.message, 'success');
                } else {
                    statusElement.html('<span class="wpbr-status-error">Error</span>');
                    showNotice('Failed to toggle module', 'error');
                    // Revert checkbox state
                    $(this).prop('checked', !enabled);
                }
            }.bind(this),
            error: function() {
                statusElement.html('<span class="wpbr-status-error">Error</span>');
                showNotice('AJAX error occurred', 'error');
                // Revert checkbox state
                $(this).prop('checked', !enabled);
            }.bind(this)
        });
    });
    
    // Test module functionality
    $('.wpbr-test-module').on('click', function() {
        const module = $(this).data('module');
        const button = $(this);
        const originalText = button.text();
        
        button.text('Testing...').prop('disabled', true);
        
        $.ajax({
            url: wpbr_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbr_test_module',
                module: module,
                nonce: wpbr_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    console.log('Module test data:', response.data.data);
                } else {
                    showNotice(response.data.message, 'error');
                }
            },
            error: function() {
                showNotice('Failed to test module', 'error');
            },
            complete: function() {
                button.text(originalText).prop('disabled', false);
            }
        });
    });
    
    // Clear cache functionality
    $('#wpbr-clear-cache').on('click', function() {
        const button = $(this);
        const originalText = button.text();
        
        button.text('Clearing...').prop('disabled', true);
        
        $.ajax({
            url: wpbr_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbr_clear_cache',
                nonce: wpbr_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    // Reload page to refresh cache stats
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showNotice('Failed to clear cache', 'error');
                }
            },
            error: function() {
                showNotice('Failed to clear cache', 'error');
            },
            complete: function() {
                button.text(originalText).prop('disabled', false);
            }
        });
    });
    
    // Initialize module status on page load
    $('.wpbr-module-toggle').each(function() {
        const module = $(this).data('module');
        const enabled = $(this).is(':checked');
        const statusElement = $(`.wpbr-module-status[data-module="${module}"]`);
        
        statusElement.html(`<span class="wpbr-status-${enabled ? 'enabled' : 'disabled'}">${enabled ? 'Enabled' : 'Disabled'}</span>`);
    });
    
    // Helper function to show admin notices
    function showNotice(message, type = 'info') {
        const noticeClass = type === 'error' ? 'notice-error' : 'notice-success';
        const notice = $(`
            <div class="notice ${noticeClass} is-dismissible">
                <p>${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `);
        
        $('.wrap h1').after(notice);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            notice.fadeOut();
        }, 5000);
        
        // Handle manual dismiss
        notice.find('.notice-dismiss').on('click', function() {
            notice.fadeOut();
        });
    }
    
    // Shortcode copy functionality
    $('code').on('click', function() {
        const text = $(this).text();
        navigator.clipboard.writeText(text).then(() => {
            showNotice('Shortcode copied to clipboard!', 'success');
        }).catch(() => {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            showNotice('Shortcode copied to clipboard!', 'success');
        });
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        const cacheInput = $('input[name="wpbr_settings[cache_duration]"]');
        const cacheValue = parseInt(cacheInput.val());
        
        if (cacheValue < 60 || cacheValue > 3600) {
            e.preventDefault();
            showNotice('Cache duration must be between 60 and 3600 seconds', 'error');
            cacheInput.focus();
            return false;
        }
    });
});
