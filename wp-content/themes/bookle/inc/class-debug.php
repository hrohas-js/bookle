<?php
/**
 * WBFF Debug Class
 *
 * Provides debugging tools and status information for WB Facet Filters
 *
 * @package bookle
 */

if (!defined('ABSPATH')) exit;

// Prevent duplicate class declaration if plugin is active
if (!class_exists('WBFF_Debug')) {

class WBFF_Debug {

	public function __construct() {
		// Use higher priority to ensure parent menu is registered first
		add_action('admin_menu', [$this, 'menu'], 20);
		add_action('admin_enqueue_scripts', [$this, 'assets']);
		add_action('wp_ajax_wbff_debug_status', [$this, 'ajax_status']);
	}

	/**
	 * Register admin menu
	 */
	public function menu() {
		// Add submenu to 'wbff_settings' parent menu
		// Parent menu should be registered by WBFF_Admin_Settings class
		// Use higher priority to ensure parent menu is registered first
		$result = add_submenu_page(
			'wbff_settings',
			'WBFF Debug',
			'Debug',
			'manage_options',
			'wbff_debug',
			[$this, 'render']
		);
		
		// If submenu registration failed, try to add as standalone menu
		if (!$result) {
			// Fallback: add as top-level menu if parent doesn't exist
			add_menu_page(
				'WBFF Debug',
				'WBFF Debug',
				'manage_options',
				'wbff_debug',
				[$this, 'render'],
				'dashicons-admin-tools',
				31
			);
		}
	}

	/**
	 * Enqueue debug scripts
	 *
	 * @param string $hook Current admin page hook
	 */
	public function assets($hook) {
		// Hook format for submenu: {parent_slug}_page_{submenu_slug}
		// For 'wbff_settings' parent and 'wbff_debug' submenu, hook should be: wb-facet-filters_page_wbff_debug
		if (strpos($hook, 'wbff_debug') === false) {
			return;
		}

		// Define WBFF_URL if not already defined
		if (!defined('WBFF_URL')) {
			define('WBFF_URL', get_template_directory_uri() . '/');
		}

		wp_enqueue_script(
			'wbff-debug',
			WBFF_URL . 'assets/js/debug.js',
			['jquery'],
			'1.0.0',
			true
		);

		wp_localize_script(
			'wbff-debug',
			'WBFF_DEBUG',
			[
				'ajax' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('wbff_debug_nonce'),
			]
		);
	}

	/**
	 * Render debug page
	 */
	public function render() {
		?>
		<div class="wrap">
			<h1>WBFF Debug</h1>

			<div class="wbff-debug-container" style="margin-top: 20px;">
				<h2>Server Information</h2>
				<table class="widefat">
					<thead>
						<tr>
							<th>Parameter</th>
							<th>Value</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><strong>PHP Version</strong></td>
							<td><?php echo esc_html(phpversion()); ?></td>
						</tr>
						<tr>
							<td><strong>WordPress Version</strong></td>
							<td><?php echo esc_html(get_bloginfo('version')); ?></td>
						</tr>
					</tbody>
				</table>

				<h2 style="margin-top: 30px;">System Status</h2>
				<div id="wbff-debug-status" style="margin-top: 15px;">
					<p>Loading status...</p>
				</div>

				<button id="wbff-debug-refresh" class="button button-primary" style="margin-top: 15px;">
					Refresh Status
				</button>
			</div>
		</div>

		<style>
		.wbff-debug-container {
			max-width: 1200px;
		}
		.wbff-status-item {
			padding: 10px;
			margin: 5px 0;
			border-left: 4px solid #ccc;
			background: #f9f9f9;
		}
		.wbff-status-item.ok {
			border-left-color: #46b450;
		}
		.wbff-status-item.error {
			border-left-color: #dc3232;
		}
		.wbff-status-item.warning {
			border-left-color: #ffb900;
		}
		</style>
		<?php
	}

	/**
	 * AJAX handler for debug status
	 */
	public function ajax_status() {
		check_ajax_referer('wbff_debug_nonce', 'nonce');

		$response = [
			'curcor'  => class_exists('Curcor'),
			'timber'  => class_exists('Timber'),
			'redis'   => class_exists('Redis'),
			'rewrite' => $this->check_rewrite(),
			'ajax_preview' => $this->check_ajax_preview(),
			'settings' => get_option('wbff_settings'),
			'file_system' => $this->check_templates(),
		];

		wp_send_json_success($response);
	}

	/**
	 * Check if rewrite rules are set
	 *
	 * @return bool
	 */
	private function check_rewrite() {
		global $wp_rewrite;
		return !empty($wp_rewrite->rules);
	}

	/**
	 * Check if AJAX preview endpoint works
	 *
	 * @return bool
	 */
	private function check_ajax_preview() {
		$url = admin_url('admin-ajax.php?action=wbff_admin_preview');
		$res = wp_remote_get($url);
		return !is_wp_error($res) && $res['response']['code'] == 200;
	}

	/**
	 * Check if required template files exist
	 *
	 * @return string|array
	 */
	private function check_templates() {
		$needed = [
			'admin-preview.twig',
			'debug.twig'
		];

		// Optional templates
		$optional = [
			'product-card.twig',
			'product-list.twig'
		];

		$missing = [];
		$views_path = get_template_directory() . '/views/';

		foreach ($needed as $file) {
			if (!file_exists($views_path . $file)) {
				$missing[] = $file;
			}
		}

		// Check optional templates but don't mark as missing
		foreach ($optional as $file) {
			if (!file_exists($views_path . $file)) {
				// Optional files are not required
			}
		}

		return empty($missing) ? 'ok' : $missing;
	}
}

} // End if !class_exists('WBFF_Debug')

