<?php
/**
 * Product Colors Helper
 * Список цветов товаров с hex-кодами
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Получить список всех доступных цветов с hex-кодами
 * Возвращает только те цвета, которые реально есть в товарах WooCommerce
 * 
 * @param array $category_ids Массив ID категорий для фильтрации (опционально)
 * @param array $exclude_categories Массив ID категорий для исключения (опционально)
 * @return array Массив цветов с ключами: name, slug, hex, count
 */
function bookle_get_product_colors( $category_ids = array(), $exclude_categories = array() ) {
	$colors = array();

	// ПРИОРИТЕТ 1: Используем таксономию pa_color (стандартный способ WooCommerce)
	// Проверяем несколько вариантов названия таксономии
	$possible_taxonomies = array( 'pa_color', 'color', 'pa_цвет' );
	$taxonomy_found = null;
	
	foreach ( $possible_taxonomies as $taxonomy_name ) {
		if ( taxonomy_exists( $taxonomy_name ) ) {
			$taxonomy_found = $taxonomy_name;
			break;
		}
	}

	if ( $taxonomy_found ) {
		// Если указаны категории, получаем цвета только из товаров этих категорий
		if ( ! empty( $category_ids ) || ! empty( $exclude_categories ) ) {
			// Получаем товары из выбранных категорий
			$query_args = array(
				'post_type'      => 'product',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'fields'         => 'ids',
			);
			
			$tax_query = array();
			
			// Исключаем категории
			if ( ! empty( $exclude_categories ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $exclude_categories,
					'operator' => 'NOT IN',
				);
			}
			
			// Фильтруем по категориям
			if ( ! empty( $category_ids ) ) {
				$tax_query[] = array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_ids,
					'operator' => 'IN',
				);
			}
			
			if ( ! empty( $tax_query ) ) {
				$query_args['tax_query'] = $tax_query;
				if ( count( $tax_query ) > 1 ) {
					$query_args['tax_query']['relation'] = 'AND';
				}
			}
			
			$product_ids = get_posts( $query_args );
			
			// Получаем цвета только из этих товаров
			$color_term_ids = array();
			foreach ( $product_ids as $product_id ) {
				$product_colors = wp_get_post_terms( $product_id, $taxonomy_found, array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $product_colors ) && ! empty( $product_colors ) ) {
					$color_term_ids = array_merge( $color_term_ids, $product_colors );
				}
			}
			
			$color_term_ids = array_unique( $color_term_ids );
			
			if ( ! empty( $color_term_ids ) ) {
				$terms = get_terms( array(
					'taxonomy'   => $taxonomy_found,
					'include'    => $color_term_ids,
					'hide_empty' => false,
				) );
			} else {
				$terms = array();
			}
		} else {
			// Используем hide_empty => false чтобы получить ВСЕ термины (включая пустые)
			// Потом отфильтруем по count > 0 в AJAX handler
			$terms = get_terms( array(
				'taxonomy'   => $taxonomy_found,
				'hide_empty' => false, // Получаем все термины для диагностики
			) );
		}

		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$color_name = trim( $term->name );
				if ( empty( $color_name ) ) {
					continue;
				}

				// PATCH: Используем оригинальный slug из WooCommerce как canonical
				// Это устраняет проблему с несоответствием транслитерированных и оригинальных slug'ов
				$canonical_slug = $term->slug; // оригинальный slug из WooCommerce

				// Получаем hex-код цвета из мета-поля термина
				$hex = get_term_meta( $term->term_id, 'color_hex', true );

				// 2. Валидация hex (#fff или #ffffff) — иначе null
				if ( ! is_string( $hex ) || ! preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $hex ) ) {
					// Если hex невалидный, пробуем получить через функцию поиска по названию
					$hex = bookle_get_color_hex_by_name( $color_name );
					// Нормализуем полученный hex
					$hex = bookle_normalize_hex_color( $hex );
					// Если после нормализации все еще невалидный, устанавливаем null
					if ( empty( $hex ) || ! bookle_is_valid_hex_color( $hex ) ) {
						$hex = null;
					}
				} else {
					// Если hex валидный, нормализуем формат (#ABC -> #AABBCC)
					$hex = bookle_normalize_hex_color( $hex );
				}

				// Убеждаемся, что hex всегда валидный, иначе используем значение по умолчанию
				if ( empty( $hex ) || ! bookle_is_valid_hex_color( $hex ) ) {
					$hex = '#808080'; // Серый по умолчанию
				}

				// Если указаны категории, пересчитываем count только для товаров в этих категориях
				if ( ! empty( $category_ids ) || ! empty( $exclude_categories ) ) {
					$count_query_args = array(
						'post_type'      => 'product',
						'posts_per_page' => -1,
						'post_status'    => 'publish',
						'fields'         => 'ids',
						'tax_query'      => array(
							'relation' => 'AND',
							array(
								'taxonomy' => $taxonomy_found,
								'field'    => 'term_id',
								'terms'    => $term->term_id,
							),
						),
					);
					
					$count_tax_query = array();
					
					if ( ! empty( $exclude_categories ) ) {
						$count_tax_query[] = array(
							'taxonomy' => 'product_cat',
							'field'    => 'term_id',
							'terms'    => $exclude_categories,
							'operator' => 'NOT IN',
						);
					}
					
					if ( ! empty( $category_ids ) ) {
						$count_tax_query[] = array(
							'taxonomy' => 'product_cat',
							'field'    => 'term_id',
							'terms'    => $category_ids,
							'operator' => 'IN',
						);
					}
					
					if ( ! empty( $count_tax_query ) ) {
						$count_query_args['tax_query'] = array_merge( $count_query_args['tax_query'], $count_tax_query );
					}
					
					$count_products = get_posts( $count_query_args );
					$count = count( $count_products );
				} else {
					$count = (int) $term->count;
				}
				
				// PATCH: Используем оригинальный slug WooCommerce как canonical
				// Транслитерированный slug сохраняем в alt_slug для обратной совместимости
				$translit_slug = null;
				if ( function_exists( 'bookle_transliterate_to_slug' ) ) {
					$translit_slug = bookle_transliterate_to_slug( $color_name );
				}
				
				// Если транслитерированный slug отличается от оригинального, сохраняем его как alt_slug
				$alt_slug = null;
				if ( ! empty( $translit_slug ) && $translit_slug !== $canonical_slug ) {
					$alt_slug = $translit_slug;
				}
				
				$colors[ $canonical_slug ] = array(
					'name'  => $color_name,
					'slug'  => $canonical_slug, // canonical slug (оригинальный из WooCommerce)
					'alt_slug' => $alt_slug, // транслитерированный slug (если отличается от canonical)
					'count' => (int) $count, // Количество товаров с этим цветом
					'hex'   => $hex,
					'exists_in_category' => true, // PATCH 7.1 — цвет существует в категории независимо от фильтрации
				);
			}
			
			// Логирование для диагностики
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'bookle_get_product_colors: Использована таксономия: ' . $taxonomy_found );
				error_log( 'bookle_get_product_colors: Найдено терминов: ' . count( $terms ) );
				error_log( 'bookle_get_product_colors: Обработано цветов: ' . count( $colors ) );
			}
		} else {
			// Логирование для диагностики
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				if ( is_wp_error( $terms ) ) {
					error_log( 'bookle_get_product_colors: Ошибка get_terms(): ' . $terms->get_error_message() );
				} else {
					error_log( 'bookle_get_product_colors: Таксономия ' . $taxonomy_found . ' существует, но терминов не найдено' );
				}
			}
		}
	}

	// FALLBACK: Если таксономия pa_color не найдена, используем старый метод
	// (перебор товаров и их атрибутов)
	if ( empty( $colors ) && function_exists( 'wc_get_products' ) ) {
		$products_args = array(
			'limit'  => -1,
			'status' => 'publish',
		);
		
		// Фильтруем по категориям, если указаны
		if ( ! empty( $category_ids ) || ! empty( $exclude_categories ) ) {
			$products_args['category'] = ! empty( $category_ids ) ? $category_ids : array();
			$products_args['exclude_category'] = ! empty( $exclude_categories ) ? $exclude_categories : array();
		}
		
		$products = wc_get_products( $products_args );

		$found_colors = array();

		foreach ( $products as $product ) {
			$product_colors = array();

			// Проверяем атрибуты товара
			$attributes = $product->get_attributes();
			
			// Проверяем все возможные варианты названий атрибута цвета
			foreach ( $attributes as $attr_name => $attr_obj ) {
				$decoded_attr_name = urldecode( $attr_name );
				$normalized_attr_name = mb_strtolower( trim( $decoded_attr_name ) );
				
				$is_color_attr = false;
				if ( $normalized_attr_name === 'color' || 
					 $normalized_attr_name === 'цвет' ||
					 $normalized_attr_name === 'colors' ||
					 $normalized_attr_name === 'цвета' ||
					 $normalized_attr_name === 'pa_color' ||
					 $normalized_attr_name === 'pa_цвет' ||
					 stripos( $normalized_attr_name, 'color' ) !== false ||
					 stripos( $normalized_attr_name, 'цвет' ) !== false ) {
					$is_color_attr = true;
				}

				if ( $is_color_attr ) {
					if ( $attr_obj->is_taxonomy() ) {
						$taxonomy_name = $attr_obj->get_name();
						$color_terms = wc_get_product_terms( $product->get_id(), $taxonomy_name, array( 'fields' => 'all' ) );
						
						foreach ( $color_terms as $term ) {
							if ( $term && ! is_wp_error( $term ) ) {
								$color_name = trim( $term->name );
								if ( ! empty( $color_name ) ) {
									$normalized_slug = bookle_transliterate_to_slug( $color_name );
									$product_colors[] = array(
										'name' => $color_name,
										'slug' => $normalized_slug
									);
								}
							}
						}
					} else {
						$options = $attr_obj->get_options();
						if ( ! empty( $options ) && is_array( $options ) ) {
							foreach ( $options as $option ) {
								if ( ! empty( $option ) ) {
									$normalized_slug = bookle_transliterate_to_slug( $option );
									$product_colors[] = array(
										'name' => $option,
										'slug' => $normalized_slug
									);
								}
							}
						}
					}
				}
			}

			// Обрабатываем найденные цвета
			foreach ( $product_colors as $color_data ) {
				$color_name = trim( $color_data['name'] );
				
				if ( empty( $color_name ) ) {
					continue;
				}

				$color_slug = bookle_transliterate_to_slug( $color_name );

				if ( empty( $color_slug ) ) {
					continue;
				}

				if ( isset( $found_colors[ $color_slug ] ) ) {
					$found_colors[ $color_slug ]['count']++;
				} else {
					$hex = bookle_get_color_hex_by_name( $color_name );
					// Нормализуем hex-код
					$hex = bookle_normalize_hex_color( $hex );
					
					// Убеждаемся, что hex всегда валидный, иначе используем значение по умолчанию
					if ( empty( $hex ) || ! bookle_is_valid_hex_color( $hex ) ) {
						$hex = '#808080'; // Серый по умолчанию
					}
					
					$found_colors[ $color_slug ] = array(
						'name' => $color_name,
						'slug' => $color_slug,
						'hex'  => $hex,
						'count' => 1
					);
				}
			}
		}

		// Возвращаем только те цвета, которые реально есть в товарах (count > 0)
		$colors = array_filter( $found_colors, function( $color ) {
			return isset( $color['count'] ) && $color['count'] > 0;
		} );
	}

	// Логирование для диагностики
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		if ( empty( $colors ) ) {
			if ( taxonomy_exists( 'pa_color' ) ) {
				$terms_count = wp_count_terms( array(
					'taxonomy'   => 'pa_color',
					'hide_empty' => false,
				) );
				error_log( 'bookle_get_product_colors: Таксономия pa_color существует, но цветов не найдено. Всего терминов (включая пустые): ' . $terms_count );
			} else {
				error_log( 'bookle_get_product_colors: Таксономия pa_color НЕ существует. Используется fallback метод.' );
				if ( function_exists( 'wc_get_products' ) ) {
					$products_count = count( wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) ) );
					error_log( 'bookle_get_product_colors: Fallback метод: не найдено цветов в товарах. Всего товаров: ' . $products_count );
				}
			}
		} else {
			error_log( 'bookle_get_product_colors: Найдено цветов: ' . count( $colors ) );
			if ( ! empty( $colors ) ) {
				$color_names = array_map( function( $color ) {
					return $color['name'] . ' (' . $color['count'] . ')';
				}, array_slice( $colors, 0, 10, true ) );
				error_log( 'bookle_get_product_colors: Цвета (первые 10): ' . implode( ', ', $color_names ) );
			}
		}
	}

	// Сортируем по количеству товаров (убывание), затем по названию
	uasort( $colors, function( $a, $b ) {
		$a_count = isset( $a['count'] ) ? $a['count'] : 0;
		$b_count = isset( $b['count'] ) ? $b['count'] : 0;
		
		if ( $a_count === $b_count ) {
			$a_name = isset( $a['name'] ) ? $a['name'] : '';
			$b_name = isset( $b['name'] ) ? $b['name'] : '';
			return strcmp( $a_name, $b_name );
		}
		return $b_count - $a_count;
	} );

	return $colors;
}

/**
 * Нормализовать hex-код цвета
 * Конвертирует #ABC в #AABBCC, проверяет валидность
 * 
 * @param string $hex Hex-код цвета (может быть #ABC или #AABBCC)
 * @return string Нормализованный hex-код (#AABBCC) или пустая строка если невалидный
 */
function bookle_normalize_hex_color( $hex ) {
	if ( empty( $hex ) || ! is_string( $hex ) ) {
		return '';
	}

	$hex = trim( $hex );
	
	// Убеждаемся, что начинается с #
	if ( strpos( $hex, '#' ) !== 0 ) {
		$hex = '#' . $hex;
	}

	// Проверяем формат #ABC (3 символа)
	if ( preg_match( '/^#([0-9A-Fa-f]{3})$/', $hex, $matches ) ) {
		// Конвертируем #ABC в #AABBCC
		$r = $matches[1][0];
		$g = $matches[1][1];
		$b = $matches[1][2];
		return '#' . strtoupper( $r . $r . $g . $g . $b . $b );
	}

	// Проверяем формат #AABBCC (6 символов)
	if ( preg_match( '/^#([0-9A-Fa-f]{6})$/', $hex, $matches ) ) {
		return '#' . strtoupper( $matches[1] );
	}

	// Если формат невалидный, возвращаем пустую строку
	return '';
}

/**
 * Проверить, является ли строка валидным hex-кодом цвета
 * 
 * @param string $hex Hex-код цвета
 * @return bool true если валидный, false если нет
 */
function bookle_is_valid_hex_color( $hex ) {
	if ( empty( $hex ) || ! is_string( $hex ) ) {
		return false;
	}

	$hex = trim( $hex );
	
	// Проверяем формат #ABC или #AABBCC
	return preg_match( '/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', $hex ) === 1;
}

/**
 * Транслитерация кириллицы в латинские slug'и
 * 
 * @param string $text Текст для транслитерации
 * @return string Транслитерированный slug
 */
function bookle_transliterate_to_slug( $text ) {
	$translit_map = array(
		'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
		'е' => 'e', 'ё' => 'yo', 'ж' => 'zh', 'з' => 'z', 'и' => 'i',
		'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
		'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
		'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch',
		'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '',
		'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
		'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
		'Е' => 'E', 'Ё' => 'Yo', 'Ж' => 'Zh', 'З' => 'Z', 'И' => 'I',
		'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N',
		'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T',
		'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'Ts', 'Ч' => 'Ch',
		'Ш' => 'Sh', 'Щ' => 'Sch', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '',
		'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya',
	);

	$text = mb_strtolower( trim( $text ) );
	$text = strtr( $text, $translit_map );
	
	// Заменяем пробелы и дефисы на дефисы, удаляем все остальные спецсимволы
	$text = preg_replace( '/[^a-z0-9-]/', '-', $text );
	$text = preg_replace( '/-+/', '-', $text );
	$text = trim( $text, '-' );
	
	return $text;
}

/**
 * Получить hex-код цвета по названию
 * Использует базу данных из 1000 цветов
 * 
 * @param string $color_name Название цвета
 * @return string Hex-код цвета
 */
function bookle_get_color_hex_by_name( $color_name ) {
	// Используем базу данных цветов если она доступна
	if ( function_exists( 'bookle_get_color_database' ) ) {
		$color_database = bookle_get_color_database();
		$normalized = mb_strtolower( trim( $color_name ) );
		
		// Прямое совпадение
		if ( isset( $color_database[ $normalized ] ) ) {
			return $color_database[ $normalized ];
		}

		// Частичное совпадение (для составных названий)
		foreach ( $color_database as $key => $hex ) {
			if ( stripos( $normalized, $key ) !== false || stripos( $key, $normalized ) !== false ) {
				return $hex;
			}
		}
	}

	// Fallback на базовую карту цветов
	$color_map = array(
		'черный' => '#000000', 'black' => '#000000',
		'белый' => '#FFFFFF', 'white' => '#FFFFFF',
		'серый' => '#808080', 'gray' => '#808080', 'grey' => '#808080',
		'красный' => '#FF0000', 'red' => '#FF0000',
		'синий' => '#0000FF', 'blue' => '#0000FF',
		'зеленый' => '#008000', 'green' => '#008000',
		'желтый' => '#FFFF00', 'yellow' => '#FFFF00',
		'оранжевый' => '#FFA500', 'orange' => '#FFA500',
		'розовый' => '#FFC0CB', 'pink' => '#FFC0CB',
		'фиолетовый' => '#800080', 'purple' => '#800080',
		'коричневый' => '#A52A2A', 'brown' => '#A52A2A',
		'бежевый' => '#F5F5DC', 'beige' => '#F5F5DC',
	);

	$normalized = mb_strtolower( trim( $color_name ) );
	
	if ( isset( $color_map[ $normalized ] ) ) {
		return $color_map[ $normalized ];
	}

	// Если не нашли, возвращаем серый по умолчанию
	$default_hex = '#808080';
	
	// Нормализуем hex перед возвратом
	return bookle_normalize_hex_color( $default_hex );
}

/**
 * Получить hex-код цвета по slug термина
 * Использует транслитерацию для поиска в базе данных цветов
 * 
 * @param string $slug Slug термина цвета (например, 'temno-sinij', 'kozha')
 * @return string Hex-код цвета
 */
function bookle_color_hex_from_slug( $slug ) {
	if ( empty( $slug ) || ! is_string( $slug ) ) {
		return '#808080'; // fallback
	}

	// Получаем базу данных цветов
	if ( ! function_exists( 'bookle_get_color_database' ) ) {
		return '#808080'; // fallback
	}

	$db = bookle_get_color_database();
	
	// Пробуем найти по slug напрямую (если slug совпадает с ключом в базе)
	$slug_lower = mb_strtolower( trim( $slug ) );
	if ( isset( $db[ $slug_lower ] ) ) {
		return bookle_normalize_hex_color( $db[ $slug_lower ] );
	}

	// Пробуем найти через транслитерацию: ищем название цвета, которое транслитерируется в этот slug
	if ( function_exists( 'bookle_transliterate_to_slug' ) ) {
		foreach ( $db as $name => $hex ) {
			$transliterated = bookle_transliterate_to_slug( $name );
			if ( $transliterated === $slug_lower ) {
				return bookle_normalize_hex_color( $hex );
			}
		}
	}

	// Если не нашли, пробуем получить hex из мета-поля термина pa_color
	if ( taxonomy_exists( 'pa_color' ) ) {
		$term = get_term_by( 'slug', $slug, 'pa_color' );
		if ( $term && ! is_wp_error( $term ) ) {
			// Пробуем получить hex из мета-поля термина
			$hex_from_meta = get_term_meta( $term->term_id, 'color_hex', true );
			if ( ! empty( $hex_from_meta ) && bookle_is_valid_hex_color( $hex_from_meta ) ) {
				return bookle_normalize_hex_color( $hex_from_meta );
			}

			// Если мета-поля нет, пробуем найти по названию термина
			$term_name = $term->name;
			if ( ! empty( $term_name ) ) {
				$hex_from_name = bookle_get_color_hex_by_name( $term_name );
				if ( ! empty( $hex_from_name ) && $hex_from_name !== '#808080' ) {
					return bookle_normalize_hex_color( $hex_from_name );
				}
			}
		}
	}

	// Fallback: серый цвет
	return '#808080';
}



