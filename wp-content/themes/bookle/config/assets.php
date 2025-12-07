<?php
/**
 * Assets Configuration
 *
 * Handles enqueuing of scripts and styles.
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Подключаем оригинальный фронтенд WBFF плагина
 * Важно: грузим раньше all-filters.js (приоритет 9)
 */
add_action('wp_enqueue_scripts', function () {
	// Проверяем, установлен ли плагин WBFF
	$wbff_js = WP_PLUGIN_DIR . '/wb-facet-filters/assets/js/facet-filters.js';

	if (file_exists($wbff_js)) {
		wp_enqueue_script(
			'wbff-frontend',
			plugins_url('wb-facet-filters/assets/js/facet-filters.js'),
			array(),
			filemtime($wbff_js),
			true
		);

		// Локализация данных
		wp_localize_script('wbff-frontend', 'WBFF', array(
			'ajax'     => admin_url('admin-ajax.php'),
			'nonce'    => wp_create_nonce('wbff_nonce'),
			
			// Гарантия что settings НЕ null
			'settings' => get_option('wbff_settings', array()),
		));
	}
}, 9);  // Важно: грузим раньше all-filters.js

/**
 * Enqueue scripts and styles.
 */
function bookle_scripts() {
	// Don't load theme styles on admin or login pages
	if ( is_admin() ) {
		return;
	}
	
	// Check if we're on login/register page
	$is_login_page = ( isset( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ), true ) )
		|| ( isset( $_SERVER['REQUEST_URI'] ) && strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) !== false )
		|| ( isset( $_SERVER['SCRIPT_NAME'] ) && strpos( $_SERVER['SCRIPT_NAME'], 'wp-login.php' ) !== false );
	
	if ( $is_login_page ) {
		return;
	}
	
	// Enqueue main compiled CSS from assets (variables, reset, typography, utilities)
	wp_enqueue_style( 'bookle-main', get_template_directory_uri() . '/assets/css/main.css', array(), _S_VERSION );
	
	// Enqueue theme stylesheet (should come after main.css for proper cascade)
	wp_enqueue_style( 'bookle-style', get_stylesheet_uri(), array( 'bookle-main' ), _S_VERSION );
	wp_style_add_data( 'bookle-style', 'rtl', 'replace' );

	// Enqueue JavaScript files
	// В production используем минифицированную версию, в development - отдельные файлы
	if ( function_exists( 'bookle_is_production' ) && bookle_is_production() && file_exists( get_template_directory() . '/js/theme.min.js' ) ) {
		// Production: один минифицированный файл
		wp_enqueue_script( 'bookle-theme', get_template_directory_uri() . '/js/theme.min.js', array(), _S_VERSION, true );
	} else {
		// Development: отдельные файлы для отладки
		wp_enqueue_script( 'bookle-navigation', get_template_directory_uri() . '/js/navigation.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-button-ripple', get_template_directory_uri() . '/js/button-ripple.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-input-validation', get_template_directory_uri() . '/js/input-validation.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-toast', get_template_directory_uri() . '/js/toast.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-newsletter-form', get_template_directory_uri() . '/js/newsletter-form.js', array( 'bookle-input-validation' ), _S_VERSION, true );
		wp_enqueue_script( 'bookle-contact-form', get_template_directory_uri() . '/js/contact-form.js', array( 'bookle-input-validation', 'bookle-toast' ), _S_VERSION, true );
		// New menu system
		wp_enqueue_script( 'bookle-menu-line-manager', get_template_directory_uri() . '/js/menu/MenuLineManager.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-primary-menu', get_template_directory_uri() . '/js/menu/PrimaryMenu.js', array( 'bookle-menu-line-manager' ), _S_VERSION, true );
		wp_enqueue_script( 'bookle-mega-menu', get_template_directory_uri() . '/js/menu/MegaMenu.js', array( 'bookle-menu-line-manager' ), _S_VERSION, true );
		wp_enqueue_script( 'bookle-footer-menu', get_template_directory_uri() . '/js/menu/FooterMenu.js', array( 'bookle-menu-line-manager' ), _S_VERSION, true );
		
		// Mega menu recently viewed products
		wp_enqueue_script( 'bookle-mega-menu-recently-viewed', get_template_directory_uri() . '/js/mega-menu-recently-viewed.js', array(), _S_VERSION, true );
		
		// Localize script for AJAX
		wp_localize_script( 'bookle-mega-menu-recently-viewed', 'bookleMegaMenuAjax', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'bookle_recently_viewed_ajax' ),
		) );
		
		wp_enqueue_script( 'bookle-product-categories', get_template_directory_uri() . '/js/product-categories.js', array(), _S_VERSION, true );
		
		// Custom Range Slider for price filter (only on shop/catalog page)
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() ) ) {
			// Подключаем скрипт кастомного слайдера
			wp_enqueue_script( 'bookle-custom-range-slider', get_template_directory_uri() . '/js/filters/custom-range-slider.js', array(), _S_VERSION, true );
			
			// Подключаем модуль кеширования цен (должен быть загружен перед all-filters)
			wp_enqueue_script( 'bookle-price-cache', get_template_directory_uri() . '/js/filters/price-cache.js', array(), _S_VERSION, true );
			
			// Подключаем модуль кеширования цветов (должен быть загружен перед all-filters)
			wp_enqueue_script( 'bookle-color-cache', get_template_directory_uri() . '/js/filters/color-cache.js', array(), _S_VERSION, true );
			
			// Основной скрипт фильтров зависит от слайдера, кешей И WBFF
			wp_enqueue_script( 'bookle-all-filters', get_template_directory_uri() . '/js/filters/all-filters.js', array( 'wbff-frontend', 'bookle-custom-range-slider', 'bookle-price-cache', 'bookle-color-cache' ), _S_VERSION, true );
			
			// Добавляем настройки WBFF для all-filters.js
			wp_add_inline_script(
				'bookle-all-filters',
				'window.WBFF = window.WBFF || {};
				window.WBFF.ajax = "' . admin_url('admin-ajax.php') . '";
				window.WBFF.nonce = "' . wp_create_nonce('wbff_filter_products') . '";
				window.wbffAjax = window.wbffAjax || {};
				window.wbffAjax.action = "wbff_filter_products";',
				'before'
			);
			
			// Тестовый скрипт загружается, но не запускается автоматически
			// Для запуска тестов вручную откройте консоль и выполните: WBFFTestRunner.runAll()
			wp_enqueue_script( 'bookle-filter-bugs-test', get_template_directory_uri() . '/js/test-filter-bugs.js', array( 'bookle-all-filters' ), filemtime( get_template_directory() . '/js/test-filter-bugs.js' ), true );
			
			// Автоматический запуск теста ОТКЛЮЧЕН
			// Для включения автоматического запуска раскомментируйте код ниже:
			/*
			wp_add_inline_script( 'bookle-filter-bugs-test', '
				(function() {
					function checkComponentsReady() {
						const hasColorDropdown = window.colorDropdown !== null && window.colorDropdown !== undefined;
						const hasCategoryDropdown = window.categoryDropdown !== null && window.categoryDropdown !== undefined;
						const hasPriceDropdown = window.priceDropdown !== null && window.priceDropdown !== undefined;
						return hasColorDropdown && hasCategoryDropdown && hasPriceDropdown;
					}
					
					function runTests(attempts = 0) {
						if (typeof WBFFTestRunner === "undefined") {
							setTimeout(() => runTests(attempts), 500);
							return;
						}
						
						if (!checkComponentsReady() && attempts < 10) {
							setTimeout(() => runTests(attempts + 1), 500);
							return;
						}
						
						console.log("%c🧪 Автоматический запуск тестов WBFF...", "font-size: 14px; font-weight: bold; color: #0066cc;");
						WBFFTestRunner.runAll();
					}
					
					if (document.readyState === "loading") {
						document.addEventListener("DOMContentLoaded", () => setTimeout(runTests, 1000));
					} else {
						setTimeout(runTests, 1000);
					}
				})();
			', 'after' );
			*/
			
			// ОТКЛЮЧЕН автоматический запуск тестов при WP_DEBUG
			// Тесты теперь запускаются только по явному запросу через параметры URL
			
			// Тест взаимодействия компонентов (можно запускать с параметром ?interaction_test=1)
			if ( isset( $_GET['interaction_test'] ) && $_GET['interaction_test'] === '1' ) {
				wp_enqueue_script( 'bookle-filters-interaction-test', get_template_directory_uri() . '/tests/filters-interaction-test.js', array( 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
			}
			
			// Глубокие тесты фильтров (можно запускать с параметром ?deep_test=1)
			if ( isset( $_GET['deep_test'] ) && $_GET['deep_test'] === '1' ) {
				wp_enqueue_script( 'bookle-filters-deep-test', get_template_directory_uri() . '/tests/filters-deep-test.js', array( 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
			}
			
			// Тесты фильтра цен (можно запускать с параметром ?price_test=1)
			if ( isset( $_GET['price_test'] ) && $_GET['price_test'] === '1' ) {
				wp_enqueue_script( 'bookle-price-filter-tests', get_template_directory_uri() . '/tests/price-filter-auto-test.js', array( 'bookle-all-filters' ), _S_VERSION, true );
				wp_enqueue_script( 'bookle-price-filter-comprehensive', get_template_directory_uri() . '/tests/price-filter-comprehensive-test.js', array( 'bookle-all-filters' ), _S_VERSION, true );
			}
			
			// Тест фильтра цветов (можно запускать с параметром ?color_test=1)
			if ( isset( $_GET['color_test'] ) && $_GET['color_test'] === '1' ) {
				wp_enqueue_script( 'bookle-color-filter-deep-test', get_template_directory_uri() . '/tests/color-filter-deep-test.js', array( 'bookle-all-filters' ), _S_VERSION, true );
			}
			
			// Глубокие тесты WBFF интеграции (можно запускать с параметром ?wbff_test=1)
			if ( isset( $_GET['wbff_test'] ) && $_GET['wbff_test'] === '1' ) {
				wp_enqueue_script( 'bookle-wbff-integration-deep-test', get_template_directory_uri() . '/tests/wbff-integration-deep-test.js', array( 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
			}
			
			// E2E тесты WBFF (можно запускать с параметром ?wbff_e2e_test=1)
			if ( isset( $_GET['wbff_e2e_test'] ) && $_GET['wbff_e2e_test'] === '1' ) {
				wp_enqueue_script( 'bookle-wbff-e2e-tester', get_template_directory_uri() . '/tests/wbff-e2e-tester.js', array( 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
			}
		} else {
			// Подключаем модуль кеширования цен
			wp_enqueue_script( 'bookle-price-cache', get_template_directory_uri() . '/js/filters/price-cache.js', array(), _S_VERSION, true );
			// Подключаем модуль кеширования цветов
			wp_enqueue_script( 'bookle-color-cache', get_template_directory_uri() . '/js/filters/color-cache.js', array(), _S_VERSION, true );
			// all-filters зависит от WBFF
			wp_enqueue_script( 'bookle-all-filters', get_template_directory_uri() . '/js/filters/all-filters.js', array( 'wbff-frontend', 'bookle-price-cache', 'bookle-color-cache' ), _S_VERSION, true );
		}
		wp_enqueue_script( 'bookle-our-furniture', get_template_directory_uri() . '/js/our-furniture.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-ideal-space-animation', get_template_directory_uri() . '/js/ideal-space-animation.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-advantages-animation', get_template_directory_uri() . '/js/advantages-animation.js', array(), _S_VERSION, true );
		wp_enqueue_script( 'bookle-lazy-image', get_template_directory_uri() . '/js/lazy-image.js', array(), _S_VERSION, true );
		// Swatches для карточек товаров (вариативные цвета)
		wp_enqueue_script( 'bookle-product-card-swatches', get_template_directory_uri() . '/js/product-card-swatches.js', array(), _S_VERSION, true );
		
		// Slick slider for popular products (only on front page)
		if ( is_front_page() ) {
			// Enqueue jQuery if not already loaded
			wp_enqueue_script( 'jquery' );
			
			// Enqueue Slick Slider CSS and JS from CDN
			wp_enqueue_style( 'slick-slider-css', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css', array(), '1.8.1' );
			wp_enqueue_style( 'slick-slider-theme-css', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css', array( 'slick-slider-css' ), '1.8.1' );
			wp_enqueue_script( 'slick-slider-js', 'https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js', array( 'jquery' ), '1.8.1', true );
			
			// Enqueue popular products script
			wp_enqueue_script( 'bookle-popular-products', get_template_directory_uri() . '/js/popular-products.js', array( 'jquery', 'slick-slider-js' ), _S_VERSION, true );
			
			// Enqueue popular products animation script
			wp_enqueue_script( 'bookle-popular-products-animation', get_template_directory_uri() . '/js/popular-products-animation.js', array(), _S_VERSION, true );
		}
		
		// Catalog infinite scroll (only on shop/catalog page)
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() ) ) {
			wp_enqueue_script( 'bookle-catalog-infinite-scroll', get_template_directory_uri() . '/js/catalog-infinite-scroll.js', array(), _S_VERSION, true );
			
			// Deep test for shop page rendering (only when ?render_test=1 parameter is present)
			// ОТКЛЮЧЕН автоматический запуск при WP_DEBUG - только по явному запросу
			if ( isset( $_GET['render_test'] ) && $_GET['render_test'] === '1' ) {
				wp_enqueue_script( 'bookle-shop-render-deep-test', get_template_directory_uri() . '/tests/shop-page-render-deep-test.js', array(), _S_VERSION, true );
			}
			
			// Lazy Image AJAX Test Suite (only when ?lazy_image_test=1 parameter is present)
			if ( isset( $_GET['lazy_image_test'] ) && $_GET['lazy_image_test'] === '1' ) {
				wp_enqueue_script( 'bookle-lazy-image-ajax-test', get_template_directory_uri() . '/js/test-lazy-image-ajax.js', array( 'bookle-lazy-image', 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
			}
			
			// Tooltip delay diagnostics (only when ?tooltip_diagnose=1 parameter is present)
			if ( isset( $_GET['tooltip_diagnose'] ) && $_GET['tooltip_diagnose'] === '1' ) {
				wp_enqueue_script( 'bookle-tooltip-diagnostics', get_template_directory_uri() . '/js/diagnose-tooltip-delay.js', array(), _S_VERSION . '.' . time(), true );
			}
		}
		
		// Универсальный тестовый набор для lazy-image (загружается всегда при WP_DEBUG)
		// Для использования на любой странице, не только shop
		// Для запуска: window.LazyImageUniversalTest.runAll()
		// Автоматический запуск: добавьте ?lazy_image_test=1 к URL
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// Загружаем скрипт с условными зависимостями
			$deps = array();
			if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() ) ) {
				// На shop странице добавляем зависимость от all-filters
				$deps[] = 'bookle-all-filters';
			}
			wp_enqueue_script( 
				'bookle-lazy-image-universal-test', 
				get_template_directory_uri() . '/tests/lazy-image/lazy-image-universal-test.js', 
				$deps, 
				filemtime( get_template_directory() . '/tests/lazy-image/lazy-image-universal-test.js' ), 
				true 
			);
		}
		
		// Lazy image demo page script
		$post = get_queried_object();
		$is_demo_page = false;
		if ( $post && isset( $post->post_name ) ) {
			$page_template = get_page_template_slug( $post->ID );
			$page_slug = $post->post_name;
			
			if ( $page_template === 'page-lazy-image-demo.php' || 
			     strpos( $page_template, 'lazy-image-demo' ) !== false ||
			     $page_slug === 'lazy-image-demo' ) {
				$is_demo_page = true;
			}
		}
		
		if ( $is_demo_page ) {
			wp_enqueue_script( 'bookle-lazy-image-demo', get_template_directory_uri() . '/js/lazy-image-demo.js', array( 'bookle-lazy-image' ), _S_VERSION, true );
		}
		
		// Customizer script только в админке или если нужен
		if ( is_customize_preview() ) {
			wp_enqueue_script( 'bookle-customizer', get_template_directory_uri() . '/js/customizer.js', array(), _S_VERSION, true );
		}
		
		// Test script for mega menu (only when ?test_megamenu=1 parameter is present)
		if ( isset( $_GET['test_megamenu'] ) && $_GET['test_megamenu'] === '1' ) {
			wp_enqueue_script( 'bookle-test-mega-menu', get_template_directory_uri() . '/js/test-mega-menu-bugs.js', array(), _S_VERSION . '.' . time(), true );
		}
		
		// Menu tests and debug (only when ?menu_test=1 or ?menu_debug=1 parameter is present)
		if ( isset( $_GET['menu_test'] ) && $_GET['menu_test'] === '1' ) {
			wp_enqueue_script( 'bookle-menu-tests', get_template_directory_uri() . '/js/menu/MenuTests.js', array( 'bookle-menu-line-manager' ), _S_VERSION . '.' . time(), true );
		}
		if ( isset( $_GET['menu_debug'] ) && $_GET['menu_debug'] === '1' ) {
			wp_enqueue_script( 'bookle-menu-tests', get_template_directory_uri() . '/js/menu/MenuTests.js', array( 'bookle-menu-line-manager' ), _S_VERSION . '.' . time(), true );
		}
		
		// Color filter deep tests (only when ?color_test=1 parameter is present and on shop page)
		if ( ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() ) ) && isset( $_GET['color_test'] ) && $_GET['color_test'] === '1' ) {
			wp_enqueue_script( 'bookle-color-filter-deep-test', get_template_directory_uri() . '/tests/color-filter-deep-test.js', array( 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
		}
			
			// Color dropdown validation test (only when ?color_validation_test=1 parameter is present and on shop page)
			if ( ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() ) ) && isset( $_GET['color_validation_test'] ) && $_GET['color_validation_test'] === '1' ) {
				wp_enqueue_script( 'bookle-color-dropdown-validation-test', get_template_directory_uri() . '/tests/color-dropdown-validation-test.js', array( 'bookle-all-filters' ), _S_VERSION . '.' . time(), true );
			}
			
			// Автоматический запуск теста валидации в development режиме - ОТКЛЮЧЕН
			// if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() ) ) ) {
			// 	wp_enqueue_script( 'bookle-color-dropdown-validation-test', get_template_directory_uri() . '/tests/color-dropdown-validation-test.js', array( 'bookle-all-filters' ), _S_VERSION, true );
			// }
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'bookle_scripts' );

/**
 * Dequeue all styles except theme styles
 * This removes all styles from WordPress core, plugins, and other sources
 * keeping only styles from the current theme
 */
function bookle_dequeue_all_external_styles() {
	// Don't run on admin or login pages
	if ( is_admin() ) {
		return;
	}
	
	// Check if we're on login/register page
	$is_login_page = ( isset( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ), true ) )
		|| ( isset( $_SERVER['REQUEST_URI'] ) && strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) !== false )
		|| ( isset( $_SERVER['SCRIPT_NAME'] ) && strpos( $_SERVER['SCRIPT_NAME'], 'wp-login.php' ) !== false );
	
	if ( $is_login_page ) {
		return;
	}
	
	// List of theme style handles to keep
	$theme_styles = array(
		'bookle-main',
		'bookle-style',
	);

	// Get all registered and enqueued styles
	global $wp_styles;
	
	if ( ! isset( $wp_styles ) || ! is_object( $wp_styles ) ) {
		return;
	}

	// Dequeue all styles except theme styles
	foreach ( $wp_styles->queue as $handle ) {
		if ( ! in_array( $handle, $theme_styles, true ) ) {
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
	}

	// Also remove from registered styles
	foreach ( $wp_styles->registered as $handle => $style ) {
		if ( ! in_array( $handle, $theme_styles, true ) ) {
			wp_deregister_style( $handle );
		}
	}
}
// Run with high priority to catch all styles
add_action( 'wp_enqueue_scripts', 'bookle_dequeue_all_external_styles', 999 );

/**
 * Remove inline styles added by scripts
 */
function bookle_remove_inline_styles( $tag, $handle ) {
	// Don't run on admin or login pages
	if ( is_admin() ) {
		return $tag;
	}
	
	// Check if we're on login/register page
	$is_login_page = ( isset( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ), true ) )
		|| ( isset( $_SERVER['REQUEST_URI'] ) && strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) !== false )
		|| ( isset( $_SERVER['SCRIPT_NAME'] ) && strpos( $_SERVER['SCRIPT_NAME'], 'wp-login.php' ) !== false );
	
	if ( $is_login_page ) {
		return $tag;
	}
	
	// Only allow inline styles for theme styles
	$theme_styles = array(
		'bookle-main',
		'bookle-style',
	);

	if ( ! in_array( $handle, $theme_styles, true ) ) {
		// Remove inline styles from non-theme styles
		$tag = preg_replace( '/<style[^>]*>.*?<\/style>/is', '', $tag );
	}

	return $tag;
}
add_filter( 'style_loader_tag', 'bookle_remove_inline_styles', 10, 2 );

/**
 * Block style sources that are not from theme
 */
function bookle_block_external_style_sources( $src, $handle ) {
	// Don't run on admin or login pages
	if ( is_admin() ) {
		return $src;
	}
	
	// Check if we're on login/register page
	$is_login_page = ( isset( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ), true ) )
		|| ( isset( $_SERVER['REQUEST_URI'] ) && strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) !== false )
		|| ( isset( $_SERVER['SCRIPT_NAME'] ) && strpos( $_SERVER['SCRIPT_NAME'], 'wp-login.php' ) !== false );
	
	if ( $is_login_page ) {
		return $src;
	}
	
	$theme_styles = array(
		'bookle-main',
		'bookle-style',
	);

	// Allow theme styles to load
	if ( in_array( $handle, $theme_styles, true ) ) {
		return $src;
	}

	// Block all other style sources
	return false;
}
add_filter( 'style_loader_src', 'bookle_block_external_style_sources', 10, 2 );

/**
 * Remove inline styles added directly to wp_head
 */
function bookle_remove_wp_head_inline_styles() {
	// Remove inline styles from WordPress core
	remove_action( 'wp_head', 'wp_generator' );
	
	// Remove custom CSS from customizer if not needed
	if ( ! is_customize_preview() ) {
		remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
	}
}
add_action( 'init', 'bookle_remove_wp_head_inline_styles' );

/**
 * Remove inline styles from registered styles
 * This cleans up inline styles that were added before dequeuing
 */
function bookle_remove_inline_styles_from_registered() {
	// Don't run on admin or login pages
	if ( is_admin() ) {
		return;
	}
	
	// Check if we're on login/register page
	$is_login_page = ( isset( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'wp-login.php', 'wp-register.php' ), true ) )
		|| ( isset( $_SERVER['REQUEST_URI'] ) && strpos( $_SERVER['REQUEST_URI'], 'wp-login.php' ) !== false )
		|| ( isset( $_SERVER['SCRIPT_NAME'] ) && strpos( $_SERVER['SCRIPT_NAME'], 'wp-login.php' ) !== false );
	
	if ( $is_login_page ) {
		return;
	}
	
	$theme_styles = array(
		'bookle-main',
		'bookle-style',
	);

	global $wp_styles;
	
	if ( ! isset( $wp_styles ) || ! is_object( $wp_styles ) ) {
		return;
	}

	// Remove inline styles from non-theme registered styles
	foreach ( $wp_styles->registered as $handle => $style ) {
		if ( ! in_array( $handle, $theme_styles, true ) ) {
			if ( isset( $style->extra['after'] ) ) {
				unset( $wp_styles->registered[ $handle ]->extra['after'] );
			}
			if ( isset( $style->extra['before'] ) ) {
				unset( $wp_styles->registered[ $handle ]->extra['before'] );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'bookle_remove_inline_styles_from_registered', 1000 );

/**
 * Prevent theme styles from loading on login page
 */
function bookle_prevent_theme_styles_on_login() {
	// Remove theme styles if they were enqueued
	wp_dequeue_style( 'bookle-main' );
	wp_dequeue_style( 'bookle-style' );
	wp_deregister_style( 'bookle-main' );
	wp_deregister_style( 'bookle-style' );
}
add_action( 'login_enqueue_scripts', 'bookle_prevent_theme_styles_on_login', 999 );

