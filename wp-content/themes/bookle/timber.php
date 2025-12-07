<?php
namespace Bookle;

/**
 * Timber Theme Bootstrap
 *
 * This file extends Timber\Site and initializes the theme.
 * All configuration files are loaded from the /config directory.
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Timber\Timber;
use Timber\Site;

/**
 * Main theme class extending Timber\Site
 */
class Theme extends Site {

	/**
	 * Theme version
	 *
	 * @var string
	 */
	const VERSION = '1.0.0';

	/**
	 * Constructor
	 */
	public function __construct() {
		// Load environment variables first
		$this->load_environment();

		// Check if Timber is available
		if ( ! class_exists( '\Timber\Timber' ) ) {
			add_action(
				'admin_notices',
				function() {
					echo '<div class="error"><p>Timber не установлен. Запустите: composer install</p></div>';
				}
			);
			return;
		}

		// Set Timber directories
		Timber::$dirname = array( 'views', 'templates' );

		// Load all configuration files
		$this->load_config();

		// Initialize parent
		parent::__construct();

		// Add filters and actions
		$this->add_filters();
	}

	/**
	 * Load environment variables
	 */
	private function load_environment() {
		require_once __DIR__ . '/inc/env-loader.php';

		// Hook the environment settings function to after_setup_theme
		// The function is defined in the global namespace, use fully qualified name
		add_action( 'after_setup_theme', '\bookle_apply_env_settings', 1 );
	}

	/**
	 * Load all configuration files from /config directory
	 */
	private function load_config() {
		$config_dir = __DIR__ . '/config';

		// Load config files in order
		$config_files = array(
			'setup.php',           // Theme setup, menus, image sizes
			'pages-setup.php',     // Create required pages
			'menu-setup.php',      // Menu creation and setup
			'theme-supports.php',  // add_theme_support calls
			'custom-fields.php',   // ACF / meta registration
			'assets.php',          // Enqueue scripts and styles
		);

		foreach ( $config_files as $file ) {
			$file_path = $config_dir . '/' . $file;
			if ( file_exists( $file_path ) ) {
				require_once $file_path;
			}
		}
	}

	/**
	 * Add Timber context filters and other filters
	 */
	private function add_filters() {
		// Add to Timber context
		add_filter( 'timber/context', array( $this, 'add_to_context' ) );

		// Load additional theme functions
		require_once __DIR__ . '/inc/template-functions.php';
		require_once __DIR__ . '/inc/template-tags.php';
		require_once __DIR__ . '/inc/custom-header.php';
		require_once __DIR__ . '/inc/customizer.php';

		// Load Jetpack compatibility if available
		if ( defined( 'JETPACK__VERSION' ) ) {
			require_once __DIR__ . '/inc/jetpack.php';
		}
	}

	/**
	 * Add data to Timber context
	 *
	 * @param array $context The Timber context array.
	 * @return array
	 */
	public function add_to_context( $context ) {
		// Site is already in context by default in Timber 2.x
		// Get menu by location (menu-1 is the theme location registered in setup.php)
		$menu = Timber::get_menu( 'menu-1' );
		
		// Если меню не найдено по location, попробуем найти меню по имени
		if ( ! $menu || empty( $menu->items ) ) {
			// Попробуем найти меню "Главное меню"
			$menu = Timber::get_menu( 'Главное меню' );
		}
		
		// Если все еще нет меню, попробуем получить первое доступное меню
		if ( ! $menu || empty( $menu->items ) ) {
			$menus = wp_get_nav_menus();
			if ( ! empty( $menus ) && isset( $menus[0] ) ) {
				$menu = Timber::get_menu( $menus[0]->term_id );
			}
		}
		
		$context['menu'] = $menu;
		
		// Load mega menu separately (for last menu item)
		$mega_menu = Timber::get_menu( 'mega-menu' );
		
		// Добавляем описания к пунктам мега-меню
		if ( $mega_menu && ! empty( $mega_menu->items ) ) {
			// Получаем ID меню из location
			$menu_locations = get_nav_menu_locations();
			$mega_menu_id = isset( $menu_locations['mega-menu'] ) ? $menu_locations['mega-menu'] : null;
			
			if ( $mega_menu_id ) {
				// Получаем все пункты меню из WordPress
				$wp_menu_items = wp_get_nav_menu_items( $mega_menu_id );
				
				// Создаем маппинг ID => описание и URL => описание
				$descriptions_by_id = array();
				$descriptions_by_url = array();
				$descriptions_by_title = array();
				
				if ( $wp_menu_items ) {
					foreach ( $wp_menu_items as $wp_item ) {
						$description = get_post_meta( $wp_item->ID, '_menu_item_description', true );
						if ( ! empty( $description ) ) {
							$descriptions_by_id[ $wp_item->ID ] = $description;
							// Также создаем маппинг по URL для надежности
							if ( ! empty( $wp_item->url ) ) {
								$descriptions_by_url[ $wp_item->url ] = $description;
							}
							// И по title
							if ( ! empty( $wp_item->title ) ) {
								$descriptions_by_title[ $wp_item->title ] = $description;
							}
						}
					}
				}
				
				// Добавляем описания к элементам Timber меню
				foreach ( $mega_menu->items as $item ) {
					$description = null;
					
					// Пробуем найти описание по ID
					$item_id = isset( $item->ID ) ? $item->ID : ( isset( $item->id ) ? $item->id : null );
					if ( $item_id && isset( $descriptions_by_id[ $item_id ] ) ) {
						$description = $descriptions_by_id[ $item_id ];
					}
					
					// Если не нашли по ID, пробуем по URL
					if ( empty( $description ) && isset( $item->url ) && isset( $descriptions_by_url[ $item->url ] ) ) {
						$description = $descriptions_by_url[ $item->url ];
					}
					
					// Если все еще не нашли, пробуем по title
					if ( empty( $description ) && isset( $item->title ) && isset( $descriptions_by_title[ $item->title ] ) ) {
						$description = $descriptions_by_title[ $item->title ];
					}
					
					// Устанавливаем описание, если нашли
					if ( ! empty( $description ) ) {
						$item->description = trim( $description );
					}
				}
			}
		}
		
		$context['mega_menu'] = $mega_menu;
		
		// Load recently viewed products for mega menu
		if ( function_exists( 'bookle_get_recently_viewed_products' ) ) {
			$context['recently_viewed_products'] = bookle_get_recently_viewed_products( 2 );
		} else {
			$context['recently_viewed_products'] = array();
		}
		
		// Load footer menu
		$footer_menu = Timber::get_menu( 'footer-menu' );
		$context['footer_menu'] = $footer_menu;
		
		// Header button ACF fields
		if ( function_exists( 'get_field' ) ) {
			$context['header_button_text'] = get_field( 'header_button_text', 'option' );
			$context['header_button_url'] = get_field( 'header_button_url', 'option' );
			
			// Footer social media links from ACF
			// Try page ID 320 first (as specified by user), then fallback to option
			$context['social_facebook'] = get_field( 'facebook', 320 ) ?: get_field( 'facebook', 'option' );
			$context['social_instagram'] = get_field( 'instagram', 320 ) ?: get_field( 'instagram', 'option' );
			$context['social_x'] = get_field( 'x', 320 ) ?: get_field( 'x', 'option' );
			$context['social_youtube'] = get_field( 'youtube', 320 ) ?: get_field( 'youtube', 'option' );
		}
		
		return $context;
	}
}

// Initialize the theme
new Theme();

