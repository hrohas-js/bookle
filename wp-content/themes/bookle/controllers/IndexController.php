<?php
/**
 * Index Controller
 *
 * Handles the main blog index/home page.
 *
 * @package bookle
 */

namespace Bookle\Controllers;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * IndexController class
 */
class IndexController {

	/**
	 * Render the index/home page
	 */
	public static function render() {
		if ( ! class_exists( '\Timber\Timber' ) ) {
			echo '<p>Timber is not activated. Please run: composer install</p>';
			return;
		}

		// Check if this is a WooCommerce shop page
		// If so, delegate to ArchiveController which handles shop pages
		$is_shop_page = false;
		
		// Get shop page ID
		$shop_page_id = 0;
		if ( function_exists( 'wc_get_page_id' ) ) {
			$shop_page_id = wc_get_page_id( 'shop' );
		}
		
		// Check by URL slug first (most reliable)
		global $wp;
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
		if ( $request_uri ) {
			// Check for /shop or /hop in URL
			if ( strpos( $request_uri, '/shop' ) !== false || strpos( $request_uri, '/hop' ) !== false ) {
				$is_shop_page = true;
			}
		}
		
		// Check multiple ways to determine if this is the shop page
		if ( ! $is_shop_page && $shop_page_id > 0 ) {
			// Check by is_shop() function
			if ( function_exists( 'is_shop' ) && is_shop() ) {
				$is_shop_page = true;
			}
			// Check by is_page() with shop page ID
			elseif ( is_page( $shop_page_id ) ) {
				$is_shop_page = true;
			}
			// Check by queried object
			elseif ( get_queried_object_id() == $shop_page_id ) {
				$is_shop_page = true;
			}
			// Check by current page slug
			global $wp_query;
			if ( isset( $wp_query->queried_object ) && isset( $wp_query->queried_object->post_name ) ) {
				$current_slug = $wp_query->queried_object->post_name;
				$shop_page = get_post( $shop_page_id );
				if ( $shop_page && $current_slug === $shop_page->post_name ) {
					$is_shop_page = true;
				}
			}
		}
		
		// Also check if this is a product archive
		if ( ! $is_shop_page && is_post_type_archive( 'product' ) ) {
			$is_shop_page = true;
		}
		
		// Final check: if we're on index.php and have shop page ID, check if current query matches
		if ( ! $is_shop_page && $shop_page_id > 0 ) {
			global $wp_query;
			if ( isset( $wp_query->query_vars['page_id'] ) && $wp_query->query_vars['page_id'] == $shop_page_id ) {
				$is_shop_page = true;
			}
			if ( isset( $wp_query->query_vars['pagename'] ) ) {
				$shop_page = get_post( $shop_page_id );
				if ( $shop_page && $wp_query->query_vars['pagename'] === $shop_page->post_name ) {
					$is_shop_page = true;
				}
			}
		}
		
		if ( $is_shop_page ) {
			// Отладка: логируем информацию о shop page
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'IndexController: Shop page detected, delegating to ArchiveController' );
				error_log( 'IndexController: REQUEST_URI = ' . ( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : 'not set' ) );
				error_log( 'IndexController: shop_page_id = ' . $shop_page_id );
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

		// Prepare context for Twig template
		$context = Timber::context();
		$context['posts'] = Timber::get_posts();
		$context['is_home'] = is_home();
		$context['is_front_page'] = is_front_page();
		
		// Add GET parameters to context for contact form messages
		$context['contact_success'] = isset( $_GET['contact_success'] ) ? sanitize_text_field( $_GET['contact_success'] ) : '';
		$context['contact_error'] = isset( $_GET['contact_error'] ) ? sanitize_text_field( $_GET['contact_error'] ) : '';
		
		// Get front page ID for ACF fields
		// Используем ID 241 напрямую, так как там находятся ACF поля glavnyj_banner
		if ( is_front_page() ) {
			$context['front_page_id'] = 241;
			
			// Get WooCommerce product categories for front page
			if ( class_exists( 'WooCommerce' ) ) {
				// Get default/uncategorized category ID to exclude it
				$default_cat_id = get_option( 'default_product_cat', 0 );
				$exclude_ids = array();
				
				if ( $default_cat_id ) {
					$exclude_ids[] = $default_cat_id;
				}
				
				// Also try to find by slug 'uncategorized' or 'misc'
				$uncategorized = get_term_by( 'slug', 'uncategorized', 'product_cat' );
				if ( $uncategorized && ! in_array( $uncategorized->term_id, $exclude_ids ) ) {
					$exclude_ids[] = $uncategorized->term_id;
				}
				
				$misc = get_term_by( 'slug', 'misc', 'product_cat' );
				if ( $misc && ! in_array( $misc->term_id, $exclude_ids ) ) {
					$exclude_ids[] = $misc->term_id;
				}
				
				$product_categories = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'hide_empty' => false,
						'orderby'    => 'name',
						'order'      => 'ASC',
						'exclude'    => $exclude_ids,
					)
				);
				
				if ( ! is_wp_error( $product_categories ) && ! empty( $product_categories ) ) {
					// Extract term IDs from WP_Term objects
					$term_ids = array_map( function( $term ) {
						return $term->term_id;
					}, $product_categories );
					$timber_categories = Timber::get_terms( $term_ids );
					
					// Add thumbnail to each category
					foreach ( $timber_categories as $category ) {
						$term_id = $category->ID ?? $category->term_id ?? null;
						if ( $term_id ) {
							$thumbnail_id = get_term_meta( $term_id, 'thumbnail_id', true );
							if ( $thumbnail_id && wp_attachment_is_image( $thumbnail_id ) ) {
								$thumbnail = null;
								
								// Пробуем получить через Timber::get_image()
								if ( class_exists( '\Timber\Timber' ) && method_exists( '\Timber\Timber', 'get_image' ) ) {
									$thumbnail = \Timber\Timber::get_image( $thumbnail_id );
								} elseif ( class_exists( '\Timber' ) && method_exists( '\Timber', 'get_image' ) ) {
									$thumbnail = \Timber::get_image( $thumbnail_id );
								}
								
								// Если get_image() вернул null или не Image, пробуем через get_post()
								if ( ! $thumbnail || ! ( $thumbnail instanceof \Timber\Image ) ) {
									if ( class_exists( '\Timber\Timber' ) && method_exists( '\Timber\Timber', 'get_post' ) ) {
										$attachment = \Timber\Timber::get_post( $thumbnail_id );
										if ( $attachment instanceof \Timber\Image ) {
											$thumbnail = $attachment;
										}
									}
								}
								
								// Если все еще не получилось, пробуем прямой конструктор (для старых версий Timber)
								if ( ! $thumbnail || ! ( $thumbnail instanceof \Timber\Image ) ) {
									try {
										$thumbnail = new \Timber\Image( $thumbnail_id );
									} catch ( \Error $e ) {
										// Конструктор защищен, пробуем через ReflectionClass
										try {
											$reflection = new \ReflectionClass( '\Timber\Image' );
											$thumbnail = $reflection->newInstance( $thumbnail_id );
										} catch ( \Exception $e2 ) {
											// Если и это не сработало, получаем URL напрямую
											$image_url = wp_get_attachment_image_src( $thumbnail_id, 'large' );
											if ( $image_url && ! empty( $image_url[0] ) ) {
												// Сохраняем URL для использования в шаблоне через параметр src
												$category->thumbnail_url = $image_url[0];
												$thumbnail = null; // Не используем thumbnail, используем thumbnail_url
											} else {
												$thumbnail = null;
											}
										}
									}
								}
								
								// Проверяем, что thumbnail имеет валидный src
								if ( $thumbnail instanceof \Timber\Image ) {
									$test_src = $thumbnail->src( 'large' );
									if ( empty( $test_src ) ) {
										$thumbnail = null;
									}
								}
								
								// Устанавливаем thumbnail только если он валидный
								if ( $thumbnail instanceof \Timber\Image ) {
									$category->thumbnail = $thumbnail;
								} elseif ( ! empty( $category->thumbnail_url ) ) {
									// Если есть URL, но нет Timber Image, thumbnail остается null
									// и будет использован thumbnail_url в шаблоне
									$category->thumbnail = null;
								} else {
									$category->thumbnail = null;
								}
							} else {
								// Если thumbnail_id пустой или невалидный, устанавливаем null
								$category->thumbnail = null;
							}
						}
					}
					
					// Определяем порядок категорий как на изображении
					$category_order = array(
						'Раскладные диваны',
						'Дизайнерские диваны',
						'Модульные нераскладные диваны',
						'Кровати',
						'Кресла',
						'Стулья',
						'Пуфики и банкетки',
						'Аксессуары',
					);
					
					// Сортируем категории по заданному порядку
					usort( $timber_categories, function( $a, $b ) use ( $category_order ) {
						$a_name = $a->name ?? '';
						$b_name = $b->name ?? '';
						
						$a_index = array_search( $a_name, $category_order, true );
						$b_index = array_search( $b_name, $category_order, true );
						
						// Если категория не найдена в порядке, ставим её в конец
						if ( $a_index === false ) {
							$a_index = 999;
						}
						if ( $b_index === false ) {
							$b_index = 999;
						}
						
						return $a_index <=> $b_index;
					} );
					
					$context['product_categories'] = $timber_categories;
				}
				
				// Get popular products (8 products)
				$popular_products = bookle_get_popular_products( 8 );
				if ( ! empty( $popular_products ) ) {
					$context['popular_products'] = $popular_products;
				}
			}
		}

		// Render Twig template
		Timber::render( 'index.twig', $context );
	}
}

