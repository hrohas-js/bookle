(function($) {
	'use strict';

	function loadStatus() {
		$.ajax({
			url: WBFF_DEBUG.ajax,
			type: 'POST',
			data: {
				action: 'wbff_debug_status',
				nonce: WBFF_DEBUG.nonce
			},
			success: function(response) {
				if (response.success) {
					displayStatus(response.data);
				} else {
					$('#wbff-debug-status').html('<p class="error">Error loading status</p>');
				}
			},
			error: function() {
				$('#wbff-debug-status').html('<p class="error">Failed to load status</p>');
			}
		});
	}

	function displayStatus(data) {
		var html = '<div class="wbff-status-list">';
		
		// Curcor
		html += '<div class="wbff-status-item ' + (data.curcor ? 'ok' : 'error') + '">';
		html += '<strong>Curcor Framework:</strong> ' + (data.curcor ? '✅ Installed' : '❌ Not found');
		html += '</div>';

		// Timber
		html += '<div class="wbff-status-item ' + (data.timber ? 'ok' : 'error') + '">';
		html += '<strong>Timber:</strong> ' + (data.timber ? '✅ Installed' : '❌ Not found');
		html += '</div>';

		// Redis
		html += '<div class="wbff-status-item ' + (data.redis ? 'ok' : 'warning') + '">';
		html += '<strong>Redis:</strong> ' + (data.redis ? '✅ Available' : '⚠️ Not available (optional)');
		html += '</div>';

		// Rewrite rules
		html += '<div class="wbff-status-item ' + (data.rewrite ? 'ok' : 'error') + '">';
		html += '<strong>Rewrite Rules:</strong> ' + (data.rewrite ? '✅ Configured' : '❌ Not configured');
		html += '</div>';

		// AJAX Preview
		html += '<div class="wbff-status-item ' + (data.ajax_preview ? 'ok' : 'error') + '">';
		html += '<strong>AJAX Preview:</strong> ' + (data.ajax_preview ? '✅ Working' : '❌ Not working');
		html += '</div>';

		// Settings
		html += '<div class="wbff-status-item ' + (data.settings ? 'ok' : 'warning') + '">';
		html += '<strong>Settings:</strong> ' + (data.settings ? '✅ Configured' : '⚠️ No settings found');
		html += '</div>';

		// File system
		if (data.file_system === 'ok') {
			html += '<div class="wbff-status-item ok">';
			html += '<strong>Templates:</strong> ✅ All files present';
			html += '</div>';
		} else {
			html += '<div class="wbff-status-item error">';
			html += '<strong>Templates:</strong> ❌ Missing files: ' + data.file_system.join(', ');
			html += '</div>';
		}

		html += '</div>';
		$('#wbff-debug-status').html(html);
	}

	// Load status on page load
	$(document).ready(function() {
		loadStatus();
	});

	// Refresh button
	$('#wbff-debug-refresh').on('click', function() {
		$('#wbff-debug-status').html('<p>Loading status...</p>');
		loadStatus();
	});
})(jQuery);

