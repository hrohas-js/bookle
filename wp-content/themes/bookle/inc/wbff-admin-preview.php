<?php
/**
 * WBFF Admin Preview Class
 *
 * Handles admin preview functionality for WB Facet Filters
 *
 * @package bookle
 */

if (!defined('ABSPATH')) exit;

// Prevent duplicate class declaration if plugin is active
if (!class_exists('WBFF_Admin_Preview')) {

class WBFF_Admin_Preview {

	public function __construct() {
		add_action('admin_enqueue_scripts', [$this, 'enqueue']);
		add_action('wp_ajax_wbff_admin_preview', [$this, 'render_preview']);
	}

	/**
	 * Enqueue admin preview scripts
	 *
	 * @param string $hook Current admin page hook
	 */
	public function enqueue($hook) {
		if ($hook !== 'toplevel_page_wbff_settings') return;

		wp_enqueue_script(
			'wbff-admin-preview',
			get_template_directory_uri() . '/assets/js/admin-preview.js',
			['jquery'],
			'1.0.0',
			true
		);

		wp_localize_script(
			'wbff-admin-preview',
			'WBFF_PREVIEW',
			[
				'ajax' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('wbff_preview_nonce'),
			]
		);
	}

	/**
	 * Render admin preview via AJAX
	 */
	public function render_preview() {
		check_ajax_referer('wbff_preview_nonce', 'nonce');

		if (!class_exists('Timber')) {
			wp_send_json_error(['message' => 'Timber is not available']);
			return;
		}

		$context = Timber::context();

		// демо-категория
		$context['products'] = Timber::get_posts([
			'post_type' => 'product',
			'posts_per_page' => 6,
		]);

		echo Timber::compile('admin-preview.twig', $context);
		wp_die();
	}
}

} // End if !class_exists('WBFF_Admin_Preview')

