<?php
/**
 * Catalog AJAX Handler
 * 
 * Handles AJAX requests for loading products in catalog with infinite scroll
 * 
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load PageController for price range functionality
if ( ! class_exists( '\Bookle\Controllers\PageController' ) ) {
	require_once get_template_directory() . '/controllers/PageController.php';
}

/**
 * AJAX handler for loading more products
 * 
 * Returns products as HTML rendered from product-card.twig template
 */
function bookle_ajax_load_catalog_products() {
	// Verify nonce for security
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'bookle_catalog_ajax' ) ) {
		wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		return;
	}

	// Get parameters
	$offset = isset( $_POST['offset'] ) ? intval( $_POST['offset'] ) : 0;
	$limit = isset( $_POST['limit'] ) ? intval( $_POST['limit'] ) : 48;
	$category_slug = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';
	$category_id = isset( $_POST['category_id'] ) ? intval( $_POST['category_id'] ) : 0;
	// Получаем цены, даже если они равны 0 (для фильтрации от минимальной цены)
	$min_price = isset( $_POST['min_price'] ) ? intval( $_POST['min_price'] ) : null;
	$max_price = isset( $_POST['max_price'] ) ? intval( $_POST['max_price'] ) : null;
	
	// Получаем параметр сортировки
	$sort_by = isset( $_POST['sort_by'] ) ? sanitize_text_field( $_POST['sort_by'] ) : 'price_asc';
	
	// Получаем цвета (множественный выбор)
	$colors = array();
	if ( isset( $_POST['colors'] ) && is_array( $_POST['colors'] ) ) {
		$colors = array_map( 'sanitize_text_field', $_POST['colors'] );
		$colors = array_filter( $colors, function( $color ) {
			return ! empty( $color );
		} );
		$colors = array_values( $colors );
	} elseif ( isset( $_POST['colors'] ) && is_string( $_POST['colors'] ) ) {
		$colors_string = sanitize_text_field( $_POST['colors'] );
		$colors_array = explode( ',', $colors_string );
		$colors = array_map( 'sanitize_text_field', $colors_array );
		$colors = array_filter( $colors, function( $color ) {
			return ! empty( $color );
		} );
		$colors = array_values( $colors );
	}
	
	
	// Get multiple category IDs (for multiple selection)
	$category_ids = array();
	// FormData отправляет массивы как category_ids[] - PHP автоматически преобразует это в массив
	// Но также проверяем прямой доступ к category_ids
	if ( isset( $_POST['category_ids'] ) && is_array( $_POST['category_ids'] ) ) {
		// Если это массив (стандартный случай)
		$category_ids = array_map( 'intval', $_POST['category_ids'] );
		// Фильтруем только валидные ID
		$category_ids = array_filter( $category_ids, function( $id ) {
			return $id > 0;
		} );
		// Переиндексируем массив
		$category_ids = array_values( $category_ids );
	} elseif ( isset( $_POST['category_ids'] ) && is_string( $_POST['category_ids'] ) ) {
		// Если это строка (может быть при отправке через URL или неправильном формате)
		$category_ids_string = sanitize_text_field( $_POST['category_ids'] );
		$category_ids_array = explode( ',', $category_ids_string );
		$category_ids = array_map( 'intval', $category_ids_array );
		$category_ids = array_filter( $category_ids, function( $id ) {
			return $id > 0;
		} );
		$category_ids = array_values( $category_ids );
	}
	
	// Get misc category ID to exclude it
	$misc_category = get_term_by( 'slug', 'misc', 'product_cat' );
	$exclude_categories = array();
	if ( $misc_category ) {
		$exclude_categories[] = $misc_category->term_id;
	}

	// Prepare query args
	$query_args = array(
		'post_type' => 'product',
		'posts_per_page' => $limit,
		'offset' => $offset,
		'post_status' => 'publish',
	);
	
	// Build tax_query
	$tax_query = array();
	
	// Exclude misc category
	if ( ! empty( $exclude_categories ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => $exclude_categories,
			'operator' => 'NOT IN',
		);
	}
	
	// Add category filter - priority: multiple category_ids > single category_id > category slug
	if ( ! empty( $category_ids ) ) {
		// Множественный выбор: используем IN логику (ИЛИ)
		// Показываем товары, которые есть В ЛЮБОЙ из выбранных категорий
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => $category_ids,
			'operator' => 'IN',
		);
	} elseif ( $category_id > 0 ) {
		// Одиночный выбор по ID
		$current_category = get_term( $category_id, 'product_cat' );
		if ( $current_category && ! is_wp_error( $current_category ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $current_category->term_id,
			);
		}
	} elseif ( ! empty( $category_slug ) && $category_slug !== 'all' ) {
		// Одиночный выбор по slug
		$current_category = get_term_by( 'slug', $category_slug, 'product_cat' );
		if ( $current_category && ! is_wp_error( $current_category ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $current_category->term_id,
			);
		}
	}
	
	if ( ! empty( $tax_query ) ) {
		$query_args['tax_query'] = $tax_query;
		// При использовании IN оператора внутри одной tax_query группы relation не требуется
		// но если будут другие фильтры (например, цена), они будут добавляться через AND
		if ( count( $tax_query ) > 1 ) {
			$query_args['tax_query']['relation'] = 'AND';
		}
	}

	// Add price filter
	// Применяем фильтр, если хотя бы одно значение задано (даже если оно 0)
	// ВАЖНО: Для вариативных товаров WooCommerce использует _min_variation_price и _max_variation_price
	// Используем OR логику ТОЛЬКО внутри price filter (простые ИЛИ вариативные товары)
	// Но сам price filter объединяется с другими фильтрами через AND
	if ( $min_price !== null || $max_price !== null ) {
		$price_meta_query = array();
		$price_meta_query['relation'] = 'OR';
		
		// Если оба значения заданы
		if ( $min_price !== null && $max_price !== null ) {
			// Простые товары: _price между min и max
			$price_meta_query[] = array(
				'key'     => '_price',
				'value'   => array( $min_price, $max_price ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
			// Вариативные товары: минимальная цена вариации <= max_price И максимальная цена вариации >= min_price
			$price_meta_query[] = array(
				'relation' => 'AND',
				array(
					'key'     => '_min_variation_price',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_min_variation_price',
					'value'   => $max_price,
					'compare' => '<=',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => '_max_variation_price',
					'value'   => $min_price,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				),
			);
		} elseif ( $min_price !== null ) {
			// Только минимальная цена
			// Простые товары: _price >= min_price
			$price_meta_query[] = array(
				'key'     => '_price',
				'value'   => $min_price,
				'compare' => '>=',
				'type'    => 'NUMERIC',
			);
			// Вариативные товары: максимальная цена вариации >= min_price
			$price_meta_query[] = array(
				'relation' => 'AND',
				array(
					'key'     => '_min_variation_price',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_max_variation_price',
					'value'   => $min_price,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				),
			);
		} elseif ( $max_price !== null ) {
			// Только максимальная цена
			// Простые товары: _price <= max_price
			$price_meta_query[] = array(
				'key'     => '_price',
				'value'   => $max_price,
				'compare' => '<=',
				'type'    => 'NUMERIC',
			);
			// Вариативные товары: минимальная цена вариации <= max_price
			$price_meta_query[] = array(
				'relation' => 'AND',
				array(
					'key'     => '_min_variation_price',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_min_variation_price',
					'value'   => $max_price,
					'compare' => '<=',
					'type'    => 'NUMERIC',
				),
			);
		}

		if ( ! empty( $price_meta_query ) ) {
			// Если уже есть meta_query, объединяем их через AND
			if ( isset( $query_args['meta_query'] ) ) {
				// Если существующий meta_query уже имеет relation, оборачиваем его
				if ( isset( $query_args['meta_query']['relation'] ) ) {
					$existing_meta_query = $query_args['meta_query'];
					$query_args['meta_query'] = array(
						'relation' => 'AND',
						$existing_meta_query,
						$price_meta_query,
					);
				} else {
					// Если это простой массив, оборачиваем его
					$existing_meta_query = $query_args['meta_query'];
					$query_args['meta_query'] = array(
						'relation' => 'AND',
						$existing_meta_query,
						$price_meta_query,
					);
				}
			} else {
				$query_args['meta_query'] = $price_meta_query;
			}
		}
	}

	// ============================================================
	//  COLORS
	// ============================================================

	// $colors уже получены выше из $_POST

	// PATCH: Нормализуем цвета - используем оригинальные slug'и из WooCommerce как canonical
	// Создаем маппинг для обратной совместимости с транслитерированными slug'ами
	$valid_colors = array();

	if ( ! empty( $colors ) && function_exists( 'bookle_get_product_colors' ) ) {
		$all_colors = bookle_get_product_colors(); // canonical_slug => data

		// Собираем карту: canonical → alt_slug (для обратной совместимости)
		$slug_map = array();
		foreach ( $all_colors as $canonical_slug => $color_data ) {
			$slug_map[ $canonical_slug ] = array();
			// Добавляем canonical slug в маппинг
			$slug_map[ $canonical_slug ][] = $canonical_slug;
			// Добавляем alt_slug, если он есть
			if ( ! empty( $color_data['alt_slug'] ) ) {
				$slug_map[ $canonical_slug ][] = $color_data['alt_slug'];
			}
		}
		
		// Нормализуем полученные $colors
		foreach ( $colors as $requested_slug ) {
			$found_canonical = null;

			// Ищем canonical slug по переданному значению
			foreach ( $slug_map as $canonical_slug => $alts ) {
				// Совпадение с canonical slug
				if ( $requested_slug === $canonical_slug ) {
					$found_canonical = $canonical_slug;
					break;
				}
				// Совпадение с alt_slug (транслитерированный для обратной совместимости)
				if ( in_array( $requested_slug, $alts, true ) ) {
					$found_canonical = $canonical_slug;
					break;
				}
			}

			// Если нашли canonical, добавляем его
			if ( $found_canonical ) {
				$valid_colors[] = $found_canonical;
		} else {
				// Fallback: проверяем, существует ли термин с таким slug напрямую
				if ( taxonomy_exists( 'pa_color' ) ) {
					$term = get_term_by( 'slug', $requested_slug, 'pa_color' );
					if ( $term && ! is_wp_error( $term ) ) {
						$valid_colors[] = $requested_slug;
					}
				}
			}
		}

		// Удаляем дубликаты
		$valid_colors = array_unique( $valid_colors );
	}

	// Заменяем $colors каноническими slug'ами
	$colors = $valid_colors;

	// ============================================================
	//  COLOR FILTER VIA VARIATIONS
	// ============================================================

	// ====================== COLOR FILTER VIA VARIATIONS ======================
	if ( ! empty( $colors ) ) {
		// 1) Находим родительские товары, у которых есть вариации с такими цветами
		$color_parent_ids = bookle_get_parent_ids_by_variation_colors( $colors );

		if ( empty( $color_parent_ids ) ) {
			// Ничего не нашли - принудительно пустой результат
			// чтобы не грузить всё подряд
			$query_args['post__in'] = array( 0 );
		} else {
			// 2) Если в запросе уже есть post__in (например, от других фильтров),
			//    пересекаем его с найденными по цветам товарами.
			if ( isset( $query_args['post__in'] ) && is_array( $query_args['post__in'] ) && ! empty( $query_args['post__in'] ) ) {
				$query_args['post__in'] = array_values( array_intersect(
					array_map( 'intval', $query_args['post__in'] ),
					$color_parent_ids
				) );

				// Если после пересечения пусто — явно говорим WP_Query, что нет результатов
				if ( empty( $query_args['post__in'] ) ) {
					$query_args['post__in'] = array( 0 );
				}
			} else {
				$query_args['post__in'] = $color_parent_ids;
			}
			
			// ВАЖНО: Когда используем post__in для фильтрации по цветам через вариации,
			// нужно вручную исключить категорию "misc" из списка ID, чтобы избежать конфликта
			// между post__in и tax_query
			if ( ! empty( $exclude_categories ) ) {
				// Получаем ID товаров в категории "misc"
				$misc_product_ids = get_posts(
					array(
						'post_type'      => 'product',
						'post_status'    => 'publish',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'tax_query'      => array(
							array(
								'taxonomy' => 'product_cat',
								'field'    => 'term_id',
								'terms'    => $exclude_categories,
								'operator' => 'IN',
							),
						),
						'no_found_rows'  => true,
						'cache_results'  => false,
					)
				);
				
				// Исключаем товары из категории "misc" из post__in
				if ( ! empty( $misc_product_ids ) ) {
					$query_args['post__in'] = array_values( array_diff( $query_args['post__in'], $misc_product_ids ) );
					
					// Если после исключения пусто — явно говорим WP_Query, что нет результатов
					if ( empty( $query_args['post__in'] ) ) {
						$query_args['post__in'] = array( 0 );
					}
				}
				
				// Убираем tax_query для исключения категории, так как мы уже исключили товары вручную
				if ( isset( $query_args['tax_query'] ) && is_array( $query_args['tax_query'] ) ) {
					// Удаляем условие исключения категории "misc" из tax_query
					$query_args['tax_query'] = array_filter(
						$query_args['tax_query'],
						function( $tax_condition ) use ( $exclude_categories ) {
							if ( isset( $tax_condition['taxonomy'] ) && $tax_condition['taxonomy'] === 'product_cat' ) {
								if ( isset( $tax_condition['operator'] ) && $tax_condition['operator'] === 'NOT IN' ) {
									if ( isset( $tax_condition['terms'] ) && is_array( $tax_condition['terms'] ) ) {
										// Проверяем, это условие для исключения категории "misc"
										$intersect = array_intersect( $tax_condition['terms'], $exclude_categories );
										if ( ! empty( $intersect ) ) {
											return false; // Удаляем это условие
										}
									}
								}
							}
							return true; // Оставляем другие условия
						}
					);
					
					// Переиндексируем массив
					$query_args['tax_query'] = array_values( $query_args['tax_query'] );
					
					// Если tax_query стал пустым, удаляем его
					if ( empty( $query_args['tax_query'] ) ) {
						unset( $query_args['tax_query'] );
					} elseif ( count( $query_args['tax_query'] ) > 1 ) {
						$query_args['tax_query']['relation'] = 'AND';
					}
				}
			}
		}

	}
	// ====================== /COLOR FILTER VIA VARIATIONS ======================

	// СТАРЫЙ КОД: УБРАН - фильтрация теперь через вариации
	/*
	if ( ! empty( $colors ) ) {
		$color_taxonomy = 'pa_color';
		
		// Пробуем использовать таксономию pa_color
		if ( taxonomy_exists( $color_taxonomy ) ) {
			$term_ids = array();

			// PATCH: Используем оригинальные slug'и из WooCommerce
			// Просто ищем термины по переданным slug'ам
			foreach ( $colors as $color_slug ) {
				$term = get_term_by( 'slug', $color_slug, $color_taxonomy );
				
				if ( $term && ! is_wp_error( $term ) ) {
					$term_ids[] = (int) $term->term_id;
				}
			}
			
			// если нашли — применяем фильтр
			if ( ! empty( $term_ids ) ) {
				if ( ! isset( $tax_query ) ) {
					$tax_query = array();
				}
				$tax_query[] = array(
					'taxonomy' => $color_taxonomy,
					'field'    => 'term_id',
					'terms'    => $term_ids,
					'operator' => 'IN',
				);
			}
		} else {
			// Если таксономии нет, фильтруем через мета-поля и атрибуты
			// Инициализируем meta_query если его еще нет
			if ( ! isset( $query_args['meta_query'] ) ) {
				$query_args['meta_query'] = array();
			}

			// Получаем названия цветов по canonical slug'ам из функции bookle_get_product_colors
			$color_names = array();
			if ( function_exists( 'bookle_get_product_colors' ) ) {
				$all_colors = bookle_get_product_colors();
				foreach ( $colors as $canonical_slug ) {
					if ( isset( $all_colors[ $canonical_slug ] ) ) {
						$color_names[] = $all_colors[ $canonical_slug ]['name'];
					}
				}
			}

			// Фильтруем товары по цветам через атрибуты
			// Используем OR логику для множественного выбора цветов
			$color_meta_query = array(
				'relation' => 'OR',
			);

			// Используем и slug'и и названия для поиска
			$search_terms = array_merge( $colors, $color_names );
			$search_terms = array_unique( $search_terms );

			foreach ( $search_terms as $search_term ) {
				if ( empty( $search_term ) ) {
					continue;
				}

				// Вариант 1: Через атрибуты (сериализованные данные)
				// Ищем по названию цвета в сериализованных данных
				$color_meta_query[] = array(
					'key'     => '_product_attributes',
					'value'   => $search_term,
					'compare' => 'LIKE',
				);

				// Вариант 2: Через кастомное мета-поле
				$color_meta_query[] = array(
					'key'     => '_product_color',
					'value'   => $search_term,
					'compare' => '=',
				);

				// Вариант 3: Через атрибут в формате serialized (альтернативные ключи)
				$color_meta_query[] = array(
					'key'     => 'attribute_color',
					'value'   => $search_term,
					'compare' => '=',
				);
			}

			$query_args['meta_query'][] = $color_meta_query;

			// Если есть другие meta_query, устанавливаем relation
			if ( count( $query_args['meta_query'] ) > 1 ) {
				$query_args['meta_query']['relation'] = 'AND';
			}
		}
	}
	*/
	
	// Обновляем tax_query если были добавлены цвета
	if ( ! empty( $tax_query ) ) {
		$query_args['tax_query'] = $tax_query;
		if ( count( $tax_query ) > 1 ) {
			$query_args['tax_query']['relation'] = 'AND';
		}
	}
	
	// Add sorting
	// ВАЖНО: Для вариативных товаров нужно использовать _min_variation_price для сортировки по возрастанию
	// и _max_variation_price для сортировки по убыванию
	switch ( $sort_by ) {
		case 'price_asc':
			// Сортировка по возрастанию цены
			// Используем сложную сортировку: сначала по _price, потом по _min_variation_price
			$query_args['orderby'] = array(
				'meta_value_num' => 'ASC',
			);
			// Для простых товаров используем _price, для вариативных - _min_variation_price
			// Но WP_Query не поддерживает условную сортировку, поэтому используем _price
			// и надеемся, что WooCommerce правильно установил _price для вариативных товаров
			$query_args['meta_key'] = '_price';
			$query_args['order'] = 'ASC';
			break;
		case 'price_desc':
			// Сортировка по убыванию цены
			$query_args['orderby'] = 'meta_value_num';
			$query_args['meta_key'] = '_price';
			$query_args['order'] = 'DESC';
			break;
		case 'popularity':
			// Сортировка по популярности (можно использовать total_sales или rating)
			$query_args['orderby'] = 'meta_value_num';
			$query_args['meta_key'] = 'total_sales';
			$query_args['order'] = 'DESC';
			break;
		case 'newest':
			$query_args['orderby'] = 'date';
			$query_args['order'] = 'DESC';
			break;
		default:
			// По умолчанию сортируем по цене (ASC)
			$query_args['orderby'] = 'meta_value_num';
			$query_args['meta_key'] = '_price';
			$query_args['order'] = 'ASC';
	}
	
	
	// Check if Timber is available
	if ( ! class_exists( '\Timber\Timber' ) ) {
		wp_send_json_error( array( 'message' => 'Timber is not available' ) );
		return;
	}
	
	// Get products
	try {
	$products = \Timber\Timber::get_posts( $query_args );
	
	// Логирование результатов запроса
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( 'Catalog AJAX: Получено товаров из запроса: ' . count( $products ) );
		if ( ! empty( $products ) ) {
			$product_ids_result = array();
			foreach ( $products as $product ) {
				if ( method_exists( $product, 'ID' ) ) {
					$product_ids_result[] = $product->ID;
				} elseif ( is_object( $product ) && isset( $product->ID ) ) {
					$product_ids_result[] = $product->ID;
				}
			}
			if ( ! empty( $product_ids_result ) ) {
				error_log( 'Catalog AJAX: ID товаров в результате: [' . implode( ', ', array_slice( $product_ids_result, 0, 20 ) ) . '] (показано первые 20)' );
				$our_products = array( 415, 414, 413, 412 );
				$found_in_result = array_intersect( $our_products, $product_ids_result );
				if ( ! empty( $found_in_result ) ) {
					error_log( 'Catalog AJAX: ✓ Наши товары в результате: [' . implode( ', ', $found_in_result ) . ']' );
				} else {
					error_log( 'Catalog AJAX: ❌ Наши товары (415, 414, 413, 412) НЕ в результате запроса!' );
				}
			}
		}
	}
	
	// Prepare product data (adds price, color, etc.) for each product
	if ( function_exists( 'bookle_prepare_product_data' ) ) {
		// Определяем выбранный цвет из фильтра (берем первый, если несколько)
		$selected_color_slug = ! empty( $colors ) ? $colors[0] : null;
		
		
		foreach ( $products as $key => $product ) {
			// Передаем выбранный цвет в функцию подготовки данных
			$prepared = bookle_prepare_product_data( $product, $selected_color_slug );

			/**
			 * PATCH 7.4 — FIX THUMBNAIL AFTER AJAX
			 * Гарантируем, что thumbnail всегда содержит Timber\Image объект.
			 * Иначе LazyImage ломает загрузку.
			 */

			// 1. Если у продукта нет thumbnail, пробуем получить из WooCommerce
			if ( empty( $prepared->thumbnail ) ) {
				if ( method_exists( $product, 'get_image_id' ) ) {
					$img_id = $product->get_image_id();
					if ( $img_id ) {
						$prepared->thumbnail = new \Timber\Image( $img_id );
					}
				}
			}

			// 2. Если thumbnail = URL (string) → превращаем в Timber\Image
			if ( ! empty( $prepared->thumbnail ) && is_string( $prepared->thumbnail ) ) {
				$prepared->thumbnail = new \Timber\Image( $prepared->thumbnail );
			}

			// 3. Если thumbnail всё ещё не объект — создаём заглушку
			if (
				empty( $prepared->thumbnail )
				|| ! is_object( $prepared->thumbnail )
				|| ! property_exists( $prepared->thumbnail, 'src' )
			) {
				$placeholder_path = get_template_directory() . '/assets/img/placeholder.png';

				if ( file_exists( $placeholder_path ) ) {
					$prepared->thumbnail = new \Timber\Image( $placeholder_path );
				} else {
					// Если нет изображения — создаём виртуальный объект
					$prepared->thumbnail = (object) [
						'src'     => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAn8B9mAnbcAAAAASUVORK5CYII=',
						'srcset'  => '',
						'width'   => 1,
						'height'  => 1,
					];
				}
			}

			/**
			 * FINALLY: кладём обратно
			 */
			$products[$key] = $prepared;
		}
	}
	
	// Render products as HTML
	$html = '';
	$context = \Timber\Timber::context();
	
	foreach ( $products as $product ) {
		$context['product'] = $product;
		// КРИТИЧНО: Передаем цвет через контекст Twig, минуя свойство объекта
		// Это обходит проблему с Timber __get() перезаписывающим свойство
		$product_color = '';
		if ( isset( $product->product_color ) ) {
			$product_color = $product->product_color;
		} elseif ( isset( $product->color ) ) {
			$product_color = $product->color;
		}
		$context['product_color'] = $product_color;
		
		
		$html .= \Timber\Timber::compile( 'components/product-card.twig', $context );
	}
	
		// Получаем ценовой диапазон для выбранных категорий
		$price_range = array( 'min' => 0, 'max' => 100000 );
		
		// Используем ту же логику, что и в PageController
		if ( function_exists( 'wc_get_products' ) ) {
			$tax_query = array();
			
			// Exclude misc category
			if ( ! empty( $exclude_categories ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $exclude_categories,
					'operator' => 'NOT IN',
				);
			}
			
			// Add category filter
			if ( ! empty( $category_ids ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_ids,
					'operator' => 'IN',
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
			
			if ( ! empty( $product_ids ) ) {
				$prices = array();
				foreach ( $product_ids as $product_id ) {
					$product = wc_get_product( $product_id );
					if ( ! $product ) continue;
					
					// Получаем цену в зависимости от типа товара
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
				
				if ( ! empty( $prices ) ) {
					$price_range = array(
						'min' => intval( floor( min( $prices ) ) ),
						'max' => intval( ceil( max( $prices ) ) ),
					);
				}
			}
	}
	
		// Получаем доступные цвета для фильтра (только те, что есть в товарах выбранных категорий)
		$available_colors = array();
		if ( function_exists( 'bookle_get_product_colors' ) ) {
			// Передаем выбранные категории для фильтрации цветов
			$colors_data = bookle_get_product_colors( $category_ids, $exclude_categories );
			// Преобразуем ассоциативный массив в обычный массив для JSON
			foreach ( $colors_data as $slug => $color_data ) {
				// Только цвета с товарами (count > 0)
				if ( isset( $color_data['count'] ) && $color_data['count'] > 0 ) {
					$available_colors[] = array(
						'name' => $color_data['name'],
						'slug' => $color_data['slug'],
						'hex'  => $color_data['hex'],
						'count' => intval( $color_data['count'] )
					);
				}
			}
		}

		// Send response (даже если товаров нет, это успешный ответ)
	wp_send_json_success( array(
		'html' => $html,
		'count' => count( $products ),
		'has_more' => count( $products ) === $limit, // If we got full limit, there might be more
		'price_range' => $price_range, // Добавляем ценовой диапазон в ответ
		'colors' => $available_colors, // Добавляем доступные цвета в ответ (только с count > 0)
	) );
	} catch ( \Exception $e ) {
		// Логируем ошибку для отладки
		error_log( 'Catalog AJAX Error: ' . $e->getMessage() );
		wp_send_json_error( array( 
			'message' => 'Ошибка при загрузке товаров: ' . $e->getMessage() 
		) );
	}
}
add_action( 'wp_ajax_bookle_load_catalog_products', 'bookle_ajax_load_catalog_products' );
add_action( 'wp_ajax_nopriv_bookle_load_catalog_products', 'bookle_ajax_load_catalog_products' );

/**
 * AJAX handler for getting price range only
 * 
 * Returns price range (min/max) for selected categories
 */
function bookle_ajax_get_price_range() {
	// Verify nonce for security
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'bookle_catalog_ajax' ) ) {
		wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		return;
	}

	// Get category IDs
	$category_ids = array();
	if ( isset( $_POST['category_ids'] ) && is_array( $_POST['category_ids'] ) ) {
		$category_ids = array_map( 'intval', $_POST['category_ids'] );
		$category_ids = array_filter( $category_ids, function( $id ) {
			return $id > 0;
		} );
		$category_ids = array_values( $category_ids );
	} elseif ( isset( $_POST['category_ids'] ) && is_string( $_POST['category_ids'] ) ) {
		$category_ids_string = sanitize_text_field( $_POST['category_ids'] );
		$category_ids_array = explode( ',', $category_ids_string );
		$category_ids = array_map( 'intval', $category_ids_array );
		$category_ids = array_filter( $category_ids, function( $id ) {
			return $id > 0;
		} );
		$category_ids = array_values( $category_ids );
	}

	// Get misc category ID to exclude it
	$misc_category = get_term_by( 'slug', 'misc', 'product_cat' );
	$exclude_categories = array();
	if ( $misc_category ) {
		$exclude_categories[] = $misc_category->term_id;
	}

	// Проверяем, запрошена ли предзагрузка всех категорий
	$preload_all = isset( $_POST['preload_all'] ) && $_POST['preload_all'] === '1';
	
	if ( $preload_all ) {
		// Предзагрузка цен для всех категорий
		$all_categories = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => $exclude_categories,
		) );
		
		$all_price_ranges = array();
		
		if ( ! is_wp_error( $all_categories ) && ! empty( $all_categories ) ) {
			foreach ( $all_categories as $category ) {
				$category_price_range = \Bookle\Controllers\PageController::get_price_range( 
					array( $category->term_id ), 
					$category, 
					$exclude_categories 
				);
				
				if ( is_array( $category_price_range ) && isset( $category_price_range['min'] ) && isset( $category_price_range['max'] ) ) {
					$all_price_ranges[ $category->term_id ] = $category_price_range;
				}
			}
		}
		
		wp_send_json_success( array(
			'price_ranges' => $all_price_ranges,
			'preload_all' => true,
		) );
		return;
	}
	
	// Get price range using PageController method
	if ( class_exists( '\Bookle\Controllers\PageController' ) ) {
		$current_category = null;
		if ( ! empty( $category_ids ) && count( $category_ids ) === 1 ) {
			$current_category = get_term( reset( $category_ids ), 'product_cat' );
		}
		
		$price_range = \Bookle\Controllers\PageController::get_price_range( $category_ids, $current_category, $exclude_categories );
		
		// Проверяем, что price_range имеет правильную структуру
		if ( ! is_array( $price_range ) || ! isset( $price_range['min'] ) || ! isset( $price_range['max'] ) ) {
			wp_send_json_error( array( 'message' => 'Invalid price_range structure from PageController' ) );
			return;
		}
		
		wp_send_json_success( array(
			'price_range' => $price_range,
		) );
	} else {
		wp_send_json_error( array( 'message' => 'PageController not available' ) );
	}
}
add_action( 'wp_ajax_bookle_get_price_range', 'bookle_ajax_get_price_range' );
add_action( 'wp_ajax_nopriv_bookle_get_price_range', 'bookle_ajax_get_price_range' );

/**
 * AJAX handler for getting available colors
 * 
 * Returns colors that are actually used in products (only colors with count > 0)
 * Includes caching support
 * Supports filtering by selected categories
 */
function bookle_ajax_get_colors() {
	// Verify nonce for security
	// Пробуем оба варианта nonce для совместимости
	$nonce_valid = false;
	$nonce_received = isset( $_POST['nonce'] ) ? $_POST['nonce'] : '';
	
	if ( $nonce_received ) {
		// Сначала пробуем wbff_nonce (используется в WBFF плагине)
		if ( wp_verify_nonce( $nonce_received, 'wbff_nonce' ) ) {
			$nonce_valid = true;
		}
		// Если не прошел, пробуем bookle_catalog_ajax (для обратной совместимости)
		elseif ( wp_verify_nonce( $nonce_received, 'bookle_catalog_ajax' ) ) {
			$nonce_valid = true;
		}
		// Если не прошел, пробуем wbff_filter_products (используется в WBFF плагине для фильтров)
		elseif ( wp_verify_nonce( $nonce_received, 'wbff_filter_products' ) ) {
			$nonce_valid = true;
		}
	}
	
	if ( ! $nonce_valid ) {
		// Логируем для диагностики (только в режиме отладки)
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( sprintf(
				'bookle_ajax_get_colors: Invalid nonce. Received: %s (length: %d), verified wbff_nonce: %s, verified bookle_catalog_ajax: %s, verified wbff_filter_products: %s',
				$nonce_received ? 'present' : 'missing',
				$nonce_received ? strlen( $nonce_received ) : 0,
				$nonce_received && wp_verify_nonce( $nonce_received, 'wbff_nonce' ) ? 'yes' : 'no',
				$nonce_received && wp_verify_nonce( $nonce_received, 'bookle_catalog_ajax' ) ? 'yes' : 'no',
				$nonce_received && wp_verify_nonce( $nonce_received, 'wbff_filter_products' ) ? 'yes' : 'no'
			) );
		}
		wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		return;
	}

	// Get category IDs for filtering
	$category_ids = array();
	if ( isset( $_POST['category_ids'] ) && is_array( $_POST['category_ids'] ) ) {
		$category_ids = array_map( 'intval', $_POST['category_ids'] );
		$category_ids = array_filter( $category_ids, function( $id ) {
			return $id > 0;
		} );
		$category_ids = array_values( $category_ids );
	} elseif ( isset( $_POST['category_ids'] ) && is_string( $_POST['category_ids'] ) ) {
		$category_ids_string = sanitize_text_field( $_POST['category_ids'] );
		$category_ids_array = explode( ',', $category_ids_string );
		$category_ids = array_map( 'intval', $category_ids_array );
		$category_ids = array_filter( $category_ids, function( $id ) {
			return $id > 0;
		} );
		$category_ids = array_values( $category_ids );
	}

	// Get misc category ID to exclude it
	$misc_category = get_term_by( 'slug', 'misc', 'product_cat' );
	$exclude_categories = array();
	if ( $misc_category ) {
		$exclude_categories[] = $misc_category->term_id;
	}

	// Get available colors (only those that exist in products, filtered by categories)
	$colors = array();
	if ( function_exists( 'bookle_get_product_colors' ) ) {
		$colors = bookle_get_product_colors( $category_ids, $exclude_categories );
		// Логирование для диагностики
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'bookle_ajax_get_colors: Получено цветов из bookle_get_product_colors: ' . count( $colors ) );
			if ( ! empty( $colors ) ) {
				error_log( 'bookle_ajax_get_colors: Цвета (первые 5): ' . print_r( array_slice( array_keys( $colors ), 0, 5 ), true ) );
			}
		}
	}

	// Format response: array of colors with name, slug, hex, count
	// КРИТИЧНО: Сохраняем порядок сортировки из bookle_get_product_colors
	// (сортировка по count убывание, затем по name)
	$formatted_colors = array();
	
	// Проверяем, что $colors - это массив
	if ( ! is_array( $colors ) ) {
		error_log( 'bookle_ajax_get_colors: bookle_get_product_colors() вернул не массив: ' . gettype( $colors ) );
		wp_send_json_success( array( 'colors' => array() ) );
		return;
	}
	
	// PATCH: Возвращаем ВСЕ цвета категории (не только с count > 0)
	// Это нужно для отображения всех цветов в фильтре, даже если у них нет товаров
	foreach ( $colors as $slug => $color_data ) {
		// Проверяем структуру данных
		if ( ! is_array( $color_data ) ) {
			error_log( 'bookle_ajax_get_colors: Неверная структура данных цвета для slug: ' . $slug );
			continue;
		}
		
		// Если count не установлен, считаем что это 0
		$count = isset( $color_data['count'] ) ? intval( $color_data['count'] ) : 0;
		
		// Включаем все цвета, которые существуют в категории (exists_in_category = true)
		$exists_in_category = isset( $color_data['exists_in_category'] ) ? $color_data['exists_in_category'] : true;
		
		if ( $exists_in_category ) {
			$formatted_colors[] = array(
				'name' => isset( $color_data['name'] ) ? $color_data['name'] : '',
				'slug' => isset( $color_data['slug'] ) ? $color_data['slug'] : $slug,
				'hex'  => isset( $color_data['hex'] ) ? $color_data['hex'] : '#808080',
				'count' => $count
			);
		}
	}

	// Порядок уже установлен в bookle_get_product_colors (сортировка по count убывание, затем по name)
	// Не меняем порядок, сохраняем как есть для хеш-таблицы

	// Логируем для отладки, если цветов нет
	if ( empty( $formatted_colors ) && ! empty( $colors ) ) {
		error_log( 'bookle_ajax_get_colors: Найдено ' . count( $colors ) . ' цветов, но все имеют count = 0' );
	} elseif ( empty( $formatted_colors ) && empty( $colors ) ) {
		error_log( 'bookle_ajax_get_colors: bookle_get_product_colors() вернул пустой массив' );
	}

	wp_send_json_success( array(
		'colors' => $formatted_colors
	) );
}
add_action( 'wp_ajax_bookle_get_colors', 'bookle_ajax_get_colors' );
add_action( 'wp_ajax_nopriv_bookle_get_colors', 'bookle_ajax_get_colors' );

/**
 * Возвращает ID родительских товаров, у которых есть хотя бы одна вариация
 * с цветом из списка $color_slugs (attribute_pa_color) ИЛИ цвет указан
 * на родительском товаре через термины pa_color.
 *
 * @param array $color_slugs Массив slug'ов цветов (например, ['grafit', 'alyy'])
 *
 * @return array Массив ID родительских товаров
 */
function bookle_get_parent_ids_by_variation_colors( $color_slugs ) {
	if ( empty( $color_slugs ) || ! is_array( $color_slugs ) ) {
		return array();
	}

	// Санитизация slug'ов
	$color_slugs = array_map( 'sanitize_title', $color_slugs );
	$color_slugs = array_filter( $color_slugs );
	$color_slugs = array_values( array_unique( $color_slugs ) );

	if ( empty( $color_slugs ) ) {
		return array();
	}

	$parent_ids = array();

	// ============================================
	// СПОСОБ 1: Ищем товары через вариации
	// ============================================
	$variation_ids = get_posts(
		array(
			'post_type'      => 'product_variation',
			'post_status'    => 'publish',
			'numberposts'    => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => 'attribute_pa_color',
					'value'   => $color_slugs,
					'compare' => 'IN',
				),
			),
			// Чистим кэш, чтобы не было сюрпризов
			'no_found_rows'  => true,
			'cache_results'  => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( ! empty( $variation_ids ) ) {
		foreach ( $variation_ids as $variation_id ) {
			$parent_id = wp_get_post_parent_id( $variation_id );

			if ( $parent_id ) {
				$parent_ids[] = (int) $parent_id;
			}
		}
	}

	// ============================================
	// СПОСОБ 2: Ищем товары через термины pa_color на родительском товаре
	// ============================================
	$parent_ids_from_terms = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array(
				array(
					'taxonomy' => 'pa_color',
					'field'    => 'slug',
					'terms'    => $color_slugs,
					'operator' => 'IN',
				),
			),
			'no_found_rows'  => true,
			'cache_results'  => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( ! empty( $parent_ids_from_terms ) ) {
		$parent_ids = array_merge( $parent_ids, $parent_ids_from_terms );
	}

	// Убираем дубликаты и возвращаем
	$parent_ids = array_values( array_unique( $parent_ids ) );

	return $parent_ids;
}

