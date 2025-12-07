<?php
/**
 * Page Controller
 *
 * Handles single page templates.
 *
 * @package bookle
 */

namespace Bookle\Controllers;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load ArchiveController for shop page delegation
if ( ! class_exists( '\Bookle\Controllers\ArchiveController' ) ) {
	require_once get_template_directory() . '/controllers/ArchiveController.php';
}

/**
 * PageController class
 */
class PageController {

	/**
	 * Render a single page
	 */
	public static function render() {
		if ( ! class_exists( '\Timber\Timber' ) ) {
			echo '<p>Timber is not activated. Please run: composer install</p>';
			return;
		}

		// Prepare context for Twig template
		$context = Timber::context();
		$post = Timber::get_post();
		$context['post'] = $post;

		// Check if this is the lazy image demo page
		$is_demo_page = false;
		if ( $post ) {
			$page_template = get_page_template_slug( $post->ID );
			$page_slug = $post->post_name;
			
			// Check by template name or slug
			if ( $page_template === 'page-lazy-image-demo.php' || 
			     strpos( $page_template, 'lazy-image-demo' ) !== false ||
			     $page_slug === 'lazy-image-demo' ) {
				$is_demo_page = true;
			}
		}

		// Check if this is the WooCommerce shop page
		$template = 'page.twig';
		$is_shop_page = false;
		
		// Get shop page ID
		$shop_page_id = 0;
		if ( function_exists( 'wc_get_page_id' ) ) {
			$shop_page_id = wc_get_page_id( 'shop' );
		}
		
		// Отладка
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'PageController: post ID = ' . ( $post ? $post->ID : 'null' ) );
			error_log( 'PageController: shop_page_id = ' . $shop_page_id );
			error_log( 'PageController: queried_object_id = ' . get_queried_object_id() );
			error_log( 'PageController: is_page(shop_page_id) = ' . ( is_page( $shop_page_id ) ? 'true' : 'false' ) );
			error_log( 'PageController: is_shop() = ' . ( function_exists( 'is_shop' ) && is_shop() ? 'true' : 'false' ) );
		}
		
		// Check by page ID first (most reliable)
		if ( $shop_page_id > 0 ) {
			// Check by page ID (most reliable)
			if ( $post && $post->ID == $shop_page_id ) {
				$is_shop_page = true;
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'PageController: Shop page detected by post ID' );
				}
			}
			// Check by queried object ID
			elseif ( get_queried_object_id() == $shop_page_id ) {
				$is_shop_page = true;
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'PageController: Shop page detected by queried_object_id' );
				}
			}
			// Check by is_page() with shop page ID
			elseif ( is_page( $shop_page_id ) ) {
				$is_shop_page = true;
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( 'PageController: Shop page detected by is_page()' );
				}
			}
		}
		
		// Check by is_shop() function
		if ( ! $is_shop_page && function_exists( 'is_shop' ) && is_shop() ) {
			$is_shop_page = true;
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'PageController: Shop page detected by is_shop()' );
			}
		}
		
		// Check by URL slug as fallback
		if ( ! $is_shop_page ) {
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
			if ( $request_uri ) {
				// Check for /shop or /hop in URL
				if ( strpos( $request_uri, '/shop' ) !== false || strpos( $request_uri, '/hop' ) !== false ) {
					// Double-check by getting the page by slug
					$shop_page = get_page_by_path( 'shop' );
					if ( $shop_page && ( $shop_page_id == 0 || $shop_page->ID == $shop_page_id ) ) {
						$is_shop_page = true;
						if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
							error_log( 'PageController: Shop page detected by URL slug' );
						}
					}
				}
			}
		}
		
		if ( $is_shop_page ) {
			// Отладка: логируем информацию о shop page
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'PageController: Shop page detected, delegating to ArchiveController' );
				error_log( 'PageController: REQUEST_URI = ' . ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : 'not set' ) );
				error_log( 'PageController: shop_page_id = ' . $shop_page_id );
			}
			
			// Force set query vars to make is_shop() work
			global $wp_query;
			if ( $shop_page_id > 0 ) {
				$wp_query->set( 'page_id', $shop_page_id );
				$wp_query->set( 'post_type', 'product' );
				// Устанавливаем флаги для WooCommerce
				$wp_query->is_shop = true;
				$wp_query->is_archive = true;
				$wp_query->is_post_type_archive = true;
				$wp_query->is_page = false;
				// Устанавливаем queried object
				$wp_query->queried_object = get_post( $shop_page_id );
				$wp_query->queried_object_id = $shop_page_id;
			}
			ArchiveController::render();
			return;
		}

		// Check if this is the lazy image demo page
		if ( $is_demo_page ) {
			$template = 'page-lazy-image-demo.twig';
			// Добавляем класс для body
			add_filter( 'body_class', function( $classes ) {
				$classes[] = 'lazy-image-demo-page';
				return $classes;
			} );
		}

		// Render Twig template
		Timber::render( $template, $context );
	}

	/**
	 * Get min/max price range for products in selected categories
	 * 
	 * @param array $selected_category_ids Selected category IDs
	 * @param object|null $current_category Current category object
	 * @param array $exclude_categories Categories to exclude
	 * @return array Array with 'min' and 'max' keys
	 */
	public static function get_price_range( $selected_category_ids = array(), $current_category = null, $exclude_categories = array() ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array( 'min' => 0, 'max' => 100000 );
		}

		// Build tax query similar to product query
		$tax_query = array();
		
		if ( ! empty( $exclude_categories ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $exclude_categories,
				'operator' => 'NOT IN',
			);
		}

		if ( ! empty( $selected_category_ids ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $selected_category_ids,
				'operator' => 'IN',
			);
		} elseif ( $current_category ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $current_category->term_id,
			);
		}

		// Используем WP_Query для более надежной работы с tax_query
		$wp_query_args = array(
			'post_type' => 'product',
			'posts_per_page' => -1,
			'post_status' => 'publish',
			'fields' => 'ids',
		);

		if ( ! empty( $tax_query ) ) {
			$wp_query_args['tax_query'] = $tax_query;
			if ( count( $tax_query ) > 1 ) {
				$wp_query_args['tax_query']['relation'] = 'AND';
			}
		}

		$wp_query = new \WP_Query( $wp_query_args );
		$product_ids = $wp_query->posts;
		
		// Debug: логируем количество найденных товаров (всегда, для отладки)
		error_log( 'PriceRange Debug: Found ' . count( $product_ids ) . ' products' );
		
		if ( empty( $product_ids ) ) {
			return array( 'min' => 0, 'max' => 100000 );
		}

		$prices = array();
		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) continue;

			// Получаем цену в зависимости от типа товара
			$price = null;
			
			if ( $product->is_type( 'variable' ) ) {
				// Для вариативных товаров берем минимальную и максимальную цену
				$variation_prices = $product->get_variation_prices( true );
				if ( ! empty( $variation_prices['price'] ) && is_array( $variation_prices['price'] ) ) {
					$min_var_price = min( $variation_prices['price'] );
					$max_var_price = max( $variation_prices['price'] );
					if ( $min_var_price > 0 ) {
						$prices[] = floatval( $min_var_price );
					}
					if ( $max_var_price > 0 ) {
						$prices[] = floatval( $max_var_price );
					}
				} else {
					// Если вариации не найдены, пробуем получить цену напрямую
					$price = $product->get_price();
					if ( $price !== '' && $price !== false && $price > 0 ) {
						$prices[] = floatval( $price );
					}
				}
			} elseif ( $product->is_type( 'grouped' ) ) {
				// Для групповых товаров берем цены дочерних товаров
				$children = $product->get_children();
				foreach ( $children as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( $child ) {
						$child_price = $child->get_price();
						if ( $child_price !== '' && $child_price !== false && $child_price > 0 ) {
							$prices[] = floatval( $child_price );
						}
					}
				}
			} else {
				// Для обычных товаров
				$price = $product->get_price();
				// Проверяем, что цена не пустая, не false и больше 0
				if ( $price !== '' && $price !== false && $price > 0 ) {
					$prices[] = floatval( $price );
				}
			}
		}

		if ( empty( $prices ) ) {
			// Debug: логируем, если цены не найдены (всегда, для отладки)
			error_log( 'PriceRange Debug: No prices found for ' . count( $product_ids ) . ' products' );
			return array( 'min' => 0, 'max' => 100000 );
		}

		$min_price = intval( floor( min( $prices ) ) );
		$max_price = intval( ceil( max( $prices ) ) );
		
		// Debug: логируем результат (всегда, для отладки)
		error_log( 'PriceRange Debug: Min=' . $min_price . ', Max=' . $max_price . ', Prices count=' . count( $prices ) );

		return array(
			'min' => $min_price,
			'max' => $max_price,
		);
	}

	/**
	 * Получить минимальную цену продукта WooCommerce
	 * 
	 * @param int|\WC_Product $product Product ID or WC_Product object
	 * @return float|null Минимальная цена продукта или null, если цена не найдена
	 */
	public static function get_product_min_price( $product ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		// Получаем объект продукта, если передан ID
		if ( is_numeric( $product ) ) {
			$product = wc_get_product( $product );
		}

		// Проверяем, что продукт существует
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return null;
		}

		$min_price = null;

		if ( $product->is_type( 'variable' ) ) {
			// Для вариативных товаров берем минимальную цену вариаций
			$variation_prices = $product->get_variation_prices( true );
			if ( ! empty( $variation_prices['price'] ) && is_array( $variation_prices['price'] ) ) {
				$min_var_price = min( $variation_prices['price'] );
				if ( $min_var_price > 0 ) {
					$min_price = floatval( $min_var_price );
				}
			} else {
				// Если вариации не найдены, пробуем получить цену напрямую
				$price = $product->get_price();
				if ( $price !== '' && $price !== false && $price > 0 ) {
					$min_price = floatval( $price );
				}
			}
		} elseif ( $product->is_type( 'grouped' ) ) {
			// Для групповых товаров берем минимальную цену дочерних товаров
			$children = $product->get_children();
			$child_prices = array();
			
			foreach ( $children as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child ) {
					$child_price = $child->get_price();
					if ( $child_price !== '' && $child_price !== false && $child_price > 0 ) {
						$child_prices[] = floatval( $child_price );
					}
				}
			}
			
			if ( ! empty( $child_prices ) ) {
				$min_price = min( $child_prices );
			}
		} else {
			// Для обычных товаров (simple, external и т.д.)
			$price = $product->get_price();
			// Проверяем, что цена не пустая, не false и больше 0
			if ( $price !== '' && $price !== false && $price > 0 ) {
				$min_price = floatval( $price );
			}
		}

		return $min_price;
	}
}

