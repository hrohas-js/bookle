<?php
/**
 * WBFF Admin Settings Class
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Prevent duplicate class declaration if plugin is active
if ( ! class_exists( 'WBFF_Admin_Settings' ) ) {

class WBFF_Admin_Settings {

	/**
	 * Attribute taxonomies for filtering
	 *
	 * @var array
	 */
	public $attribute_taxonomies = [];

	public function __construct() {
		// Register menu with priority 10 to ensure it's registered before submenus
		add_action('admin_menu', [ $this, 'menu' ], 10);
		add_action('init', [ $this, 'curcor_init' ]);
		add_action('admin_notices', [ $this, 'check_curcor_notice' ]);
		
		// Initialize settings
		$settings = $this->get_all_settings();
		$this->attribute_taxonomies = $settings['attribute_taxonomies'] ?? [];
	}

	/**
	 * Check if Curcor is available and show notice if not
	 */
	public function check_curcor_notice() {
		if (!class_exists('Curcor')) {
			$screen = get_current_screen();
			if ($screen && $screen->id === 'toplevel_page_wbff_settings') {
				echo '<div class="notice notice-error"><p>';
				echo '<strong>WB Facet Filters:</strong> ';
				echo 'Curcor Framework не установлен или не активен. ';
				echo 'Пожалуйста, установите плагин Curcor Framework в папку ';
				echo '<code>/wp-content/plugins/curcor-framework/</code>';
				echo '</p></div>';
			}
		}
	}

	/**
	 * Register admin menu
	 */
	public function menu() {
		add_menu_page(
			'WB Facet Filters',
			'WB Facet Filters',
			'manage_options',
			'wbff_settings',
			[$this, 'render_page'],
			'dashicons-filter',
			30
		);
	}

	/**
	 * Register settings
	 */
	public function register_settings() {}

	/**
	 * Get all settings
	 *
	 * @return array|mixed
	 */
	public function get_all_settings() {
		if (!class_exists('Curcor')) {
			return [];
		}

		return Curcor::get('wbff_settings');
	}

	/**
	 * Get setting value
	 *
	 * @param string $key Setting key
	 * @param mixed  $default Default value
	 * @return mixed
	 */
	public function get($key, $default = null) {
		if (!class_exists('Curcor')) return $default;

		return Curcor::get('wbff_settings.' . $key, $default);
	}

	/**
	 * Check if cache is enabled
	 *
	 * @return bool
	 */
	public function is_cache_enabled() {
		$settings = $this->get_all_settings();
		return !empty($settings['enable_cache']);
	}

	/**
	 * Localize script for WBFF
	 *
	 * @param string $handle Script handle
	 */
	public function localize_script($handle = 'wbff-js') {
		if (!class_exists('Curcor')) {
			return;
		}

		wp_localize_script($handle, 'WBFF', [
			'ajax' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('wbff_nonce'),
			'settings' => Curcor::get('wbff_settings')
		]);
	}

	/**
	 * Render settings page
	 */
	public function render_page() {
		echo '<div class="wrap"><h1>WB Facet Filters (Curcor)</h1>';
		echo '<div style="display:flex;gap:20px;">';

		echo '<div style="flex:1;">';
		echo '<p><strong>Настройки справа. Изменяйте, и предпросмотр будет обновляться автоматически.</strong></p>';
		echo '</div>';

		echo '<div style="flex:1;min-width:480px;border-left:1px solid #ccc;padding-left:20px;">';
		echo '<h2>Live Preview</h2>';
		echo '<iframe id="wbff-preview-frame" style="width:100%;height:600px;border:1px solid #ccc;"></iframe>';
		echo '</div>';

		echo '</div></div>';
	}

	/**
	 * Initialize Curcor
	 */
	public function curcor_init() {
		if ( ! class_exists( 'Curcor' ) ) {
			return;
		}

		Curcor::make()
			->page('WB Facet Filters', 'wbff_settings')
			->section('Основные настройки')
			->field([
				'id' => 'attribute_taxonomies',
				'type' => 'repeater',
				'label' => 'Атрибуты для фильтрации',
				'placeholder' => 'pa_color',
			])
			->field([
				'id' => 'enable_brands',
				'type' => 'switcher',
				'label' => 'Включить фильтр брендов',
				'default' => false,
			])
			->field([
				'id' => 'products_per_page',
				'type' => 'number',
				'label' => 'Товаров на страницу',
				'default' => 40,
			])
			->field([
				'id' => 'pagination_mode',
				'type' => 'select',
				'label' => 'Тип пагинации',
				'options' => [
					'standard' => 'Стандартная',
					'load-more' => 'Показать ещё',
					'infinite-scroll' => 'Бесконечная прокрутка',
				],
			])
			->field([
				'id' => 'enable_cache',
				'type' => 'switcher',
				'label' => 'Включить кеш фасетов',
				'default' => false,
			])
			->field([
				'id' => 'cache_ttl',
				'type' => 'number',
				'label' => 'TTL кеша Redis (сек)',
				'default' => 300,
			]);
	}
}

} // End if !class_exists('WBFF_Admin_Settings')

