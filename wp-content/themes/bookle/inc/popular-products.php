<?php
/**
 * Popular Products Functionality
 * 
 * Tracks product views and provides functions to get popular products
 * 
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Определяем, относится ли товар к категории "аксессуары".
 * ВАЖНО: вариативными считаем все КРОМЕ аксессуаров.
 */
if ( ! function_exists( 'bookle_is_accessory_product' ) ) {
	/**
	 * @param int $product_id
	 *
	 * @return bool
	 */
	function bookle_is_accessory_product( $product_id ) {
		if ( ! $product_id ) {
			return false;
		}

		/**
		 * Список слагов категорий, которые считаем "аксессуарами".
		 * Можно переопределить через фильтр, если слаг другой.
		 */
		$accessory_slugs = apply_filters(
			'bookle_accessory_category_slugs',
			array(
				'accessories',
				'aksessuary',
				'aksessuary-1',
				'aksessuary-2',
			)
		);

		foreach ( $accessory_slugs as $slug ) {
			if ( has_term( $slug, 'product_cat', $product_id ) ) {
				return true;
			}
		}

		return false;
	}
}

/**
 * Универсальный способ получить ID из Timber\Post объекта
 * Поддерживает все варианты: $post->post->ID, $post->id, $post->ID
 * 
 * @param object $timber_post Timber\Post объект
 * @return int|null ID поста или null если не найден
 */
function bookle_get_timber_post_id( $timber_post ) {
	if ( ! $timber_post ) {
		return null;
	}

	// Timber\Post → ID часто в $post->ID (режим Timber::get_posts())
	if ( isset( $timber_post->post ) && isset( $timber_post->post->ID ) ) {
		return (int) $timber_post->post->ID;
	}
	// Timber 2.x → свойство id
	elseif ( isset( $timber_post->id ) ) {
		return (int) $timber_post->id;
	}
	// Timber 1.x → свойство ID
	elseif ( isset( $timber_post->ID ) ) {
		return (int) $timber_post->ID;
	}

	return null;
}

/**
 * Track product view when a product page is visited
 * 
 * @param int $product_id Product ID
 */
function bookle_track_product_view( $product_id ) {
	if ( ! $product_id || ! is_numeric( $product_id ) ) {
		return;
	}

	// Get current view count
	$view_count = get_post_meta( $product_id, '_product_view_count', true );
	$view_count = $view_count ? (int) $view_count : 0;
	
	// Increment view count
	$view_count++;
	
	// Update meta
	update_post_meta( $product_id, '_product_view_count', $view_count );
	
	// Also update last viewed timestamp for sorting
	update_post_meta( $product_id, '_product_last_viewed', current_time( 'mysql' ) );
}

/**
 * Hook into WooCommerce single product page to track views
 */
add_action( 'woocommerce_single_product_summary', function() {
	global $product;
	if ( $product && is_a( $product, 'WC_Product' ) ) {
		bookle_track_product_view( $product->get_id() );
	}
}, 1 );

/**
 * Set recently viewed products cookie with 1 month expiration
 * 
 * @param string $value Cookie value (product IDs separated by |)
 */
function bookle_set_recently_viewed_cookie( $value ) {
	if ( ! function_exists( 'wc_setcookie' ) ) {
		return;
	}

	// Set cookie expiration to 1 month (30 days)
	// DAY_IN_SECONDS is a WordPress constant (86400 seconds = 1 day)
	$day_in_seconds = defined( 'DAY_IN_SECONDS' ) ? DAY_IN_SECONDS : 86400;
	$expire = time() + ( 30 * $day_in_seconds );
	
	// Use wc_setcookie with custom expiration
	// wc_setcookie signature: wc_setcookie( $name, $value, $expire = 0, $secure = false, $httponly = false )
	wc_setcookie( 'woocommerce_recently_viewed', $value, $expire );
}

/**
 * Ensure WooCommerce tracks recently viewed products even without widget
 * This hooks into template_redirect to track product views
 * We need to manually track since WooCommerce only tracks if widget is active
 */
add_action( 'template_redirect', function() {
	if ( ! is_singular( 'product' ) ) {
		return;
	}

	global $post;
	if ( ! $post || ! $post->ID ) {
		return;
	}

	// Manually track product view (similar to WooCommerce's wc_track_product_view)
	if ( empty( $_COOKIE['woocommerce_recently_viewed'] ) ) {
		$viewed_products = array();
	} else {
		$viewed_products = wp_parse_id_list( (array) explode( '|', wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) ) );
	}

	// Unset if already in viewed products list
	$keys = array_flip( $viewed_products );
	if ( isset( $keys[ $post->ID ] ) ) {
		unset( $viewed_products[ $keys[ $post->ID ] ] );
	}

	// Add current product to the end
	$viewed_products[] = $post->ID;

	// Keep only last 15 products
	if ( count( $viewed_products ) > 15 ) {
		array_shift( $viewed_products );
	}

	// Store in cookie with 1 month expiration
	bookle_set_recently_viewed_cookie( implode( '|', $viewed_products ) );
}, 19 ); // Priority 19 to run before WooCommerce's default (20)

/**
 * Prepare product data for display (adds price, color, etc.)
 * 
 * @param \Timber\Post $timber_product Timber product object
 * @return \Timber\Post Prepared product object
 */
function bookle_prepare_product_data( $timber_product, $selected_color_slug = null ) {
	// КРИТИЧНО: Логируем входные параметры для диагностики
	// Логируем для всех товаров, если ищем "alyy"
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $selected_color_slug ) && sanitize_title( $selected_color_slug ) === 'alyy' ) {
		$product_id_temp = bookle_get_timber_post_id( $timber_product );
		error_log( sprintf( 
			'[bookle_prepare_product_data] ВХОД: Product ID %d, selected_color_slug="%s"', 
			$product_id_temp ?? 'unknown',
			$selected_color_slug 
		) );
	}
	
	if ( ! $timber_product || ! function_exists( 'wc_get_product' ) ) {
		return $timber_product;
	}

	/**
	 * Универсальный способ получить ID продукта из Timber
	 */
	$product_id = bookle_get_timber_post_id( $timber_product );

	// Если ID всё равно не нашли → возвращаем без изменений
	if ( ! $product_id ) {
		return $timber_product;
	}

	// Get WooCommerce product object for additional data
	$wc_product = wc_get_product( $product_id );
	
	if ( ! $wc_product ) {
		return $timber_product;
	}

	$timber_product->wc_product = $wc_product;
	
	// Исправляем thumbnail: всегда Timber Image
	// (важно и для lazy-image, и для swatches)
	$thumbnail_id = get_post_thumbnail_id( $product_id );
	if ( $thumbnail_id ) {
		// Сначала пробуем получить через метод thumbnail() из Timber Post
		$thumbnail = $timber_product->thumbnail();
		if ( $thumbnail instanceof \Timber\Image ) {
			// Проверяем, что Image объект имеет валидный src
			$test_src = $thumbnail->src('full');
			if ( ! empty( $test_src ) ) {
				$timber_product->thumbnail = $thumbnail;
			} else {
				// Если src пустой, создаем новый объект
				$image_class = $timber_product->ImageClass ?? 'Timber\Image';
				try {
					$timber_product->thumbnail = new $image_class( $thumbnail_id );
				} catch ( \Error $e ) {
					// Если конструктор защищен, пробуем через Timber::get_post()
					$thumbnail_post = \Timber\Timber::get_post( $thumbnail_id );
					if ( $thumbnail_post instanceof \Timber\Image ) {
						$timber_product->thumbnail = $thumbnail_post;
					} else {
						$timber_product->thumbnail = null;
					}
				}
			}
		} else {
			// Если метод не вернул Image, создаем напрямую через ImageClass
			$image_class = $timber_product->ImageClass ?? 'Timber\Image';
			try {
				$timber_product->thumbnail = new $image_class( $thumbnail_id );
			} catch ( \Error $e ) {
				// Если конструктор защищен, пробуем через Timber::get_post()
				$thumbnail_post = \Timber\Timber::get_post( $thumbnail_id );
				if ( $thumbnail_post instanceof \Timber\Image ) {
					$timber_product->thumbnail = $thumbnail_post;
				} else {
					$timber_product->thumbnail = null;
				}
			}
		}
	} else {
		$timber_product->thumbnail = null;
	}
	
	// Форматируем цену с символом рубля перед ценой
	$price_raw = $wc_product->get_price();
	$currency_symbol = get_woocommerce_currency_symbol();
	$formatted_price = number_format( (float) $price_raw, 0, ',', ' ' );
	$timber_product->price = $currency_symbol . ' ' . $formatted_price;
	$timber_product->price_raw = $price_raw;
	
	// Новый WooCommerce-совместимый код — только глобальный атрибут pa_color
	// Получаем цвет напрямую из терминов таксономии
	$color = '';
	$default_color = ''; // Дефолтный цвет (первый родительский)
	$selected_color_name = null; // Название выбранного цвета из фильтра
	
	if (taxonomy_exists('pa_color')) {
		$terms = wp_get_post_terms($wc_product->get_id(), 'pa_color');
		if (!is_wp_error($terms) && !empty($terms)) {
			$default_color = $terms[0]->name;
			$default_color = trim($default_color);
			$color = $default_color;
			
			// Проверяем, совпадает ли выбранный цвет из фильтра с цветом родительского товара
			if (!empty($selected_color_slug)) {
				$selected_color_slug_normalized = sanitize_title($selected_color_slug);
				// Отладочное логирование
				if (defined('WP_DEBUG') && WP_DEBUG) {
					$term_slugs = array_map(function($t) {
						return sanitize_title($t->slug);
					}, $terms);
					error_log(sprintf(
						'[bookle_prepare_product_data] Product ID %d: Ищу выбранный цвет "%s" (нормализован: "%s") в родительских терминах. Доступные slug\'и: %s',
						$product_id,
						$selected_color_slug,
						$selected_color_slug_normalized,
						implode(', ', $term_slugs)
					));
				}
				foreach ($terms as $term) {
					/**
					 * PATCH 10.4 — корректное сравнение slug'ов:
					 * WooCommerce term->slug может быть "alyy",
					 * Timber может дать translit "alyj",
					 * sanitize_title приводит к одному формату.
					 */
					$term_slug = sanitize_title($term->slug);
					if ($term_slug === $selected_color_slug_normalized) {
						// Нашли совпадение - используем название цвета из термина
						$selected_color_name = $term->name;
						$color = $selected_color_name;
						if (defined('WP_DEBUG') && WP_DEBUG) {
							error_log(sprintf(
								'[bookle_prepare_product_data] Product ID %d: ✅ Найден выбранный цвет в родительских терминах: "%s" (slug: "%s")',
								$product_id,
								$selected_color_name,
								$term_slug
							));
						}
						break;
					}
				}
				// Если не нашли в родительских терминах, логируем
				if (empty($selected_color_name) && defined('WP_DEBUG') && WP_DEBUG) {
					$term_slugs = array_map(function($t) {
						return sanitize_title($t->slug);
					}, $terms);
					error_log(sprintf(
						'[bookle_prepare_product_data] Product ID %d: ❌ Выбранный цвет "%s" (нормализован: "%s") НЕ найден в родительских терминах. Доступные slug\'и: %s',
						$product_id,
						$selected_color_slug,
						$selected_color_slug_normalized,
						implode(', ', $term_slugs)
					));
				}
			}
			}
		}
		
	// Fallback: если не получили через термины, пробуем через get_attribute
	if (empty($color)) {
		$color = $wc_product->get_attribute('pa_color');
		$color = trim($color);
		$default_color = $color;
	}
	
	// Сохраняем дефолтный цвет для восстановления
	$timber_product->default_color = $default_color;
	
	/**
	 * ===== COLOR VARIATIONS (SWATCHES) =====
	 *
	 * Вариант A:
	 * - Если товар вариативный (variable) И НЕ аксессуар,
	 *   собираем вариации по цвету и прокидываем в Twig как:
	 *     - $timber_product->product_type
	 *     - $timber_product->has_color_variations
	 *     - $timber_product->variation_colors[]
	 */

	$timber_product->product_type         = $wc_product ? $wc_product->get_type() : 'simple';
	$timber_product->has_color_variations = false;
	$timber_product->variation_colors     = array();

	// Только для вариативных товаров и только если это НЕ аксессуар
	if ( $wc_product && $wc_product->is_type( 'variable' ) && ! bookle_is_accessory_product( $product_id ) ) {

		// Глобальная палитра цветов (slug => [name, slug, hex, count])
		$all_colors = array();
		if ( function_exists( 'bookle_get_product_colors' ) ) {
			$all_colors = bookle_get_product_colors();
		}

		$variation_colors = array();

		// ============================================
		// ШАГ 1: Собираем цвета из родительского товара (основной цвет)
		// ============================================
		$parent_color_terms = get_the_terms( $product_id, 'pa_color' );
		if ( ! is_wp_error( $parent_color_terms ) && ! empty( $parent_color_terms ) ) {
			foreach ( $parent_color_terms as $term ) {
				if ( ! $term || empty( $term->slug ) ) {
					continue;
				}

				$slug = sanitize_title( $term->slug );
				$color_name = $term->name;
				$color_hex  = '';

				// Получаем hex-код
				if ( isset( $all_colors[ $slug ] ) ) {
					$color_name = $all_colors[ $slug ]['name'] ?? $color_name;
					$color_hex  = $all_colors[ $slug ]['hex'] ?? '';
				}

				// ПРИОРИТЕТ: Всегда пытаемся получить hex из color-database.php
				if ( empty( $color_hex ) && function_exists( 'bookle_color_hex_from_slug' ) ) {
					$hex_from_db = bookle_color_hex_from_slug( $slug );
					if ( $hex_from_db && $hex_from_db !== '#808080' ) {
						$color_hex = $hex_from_db;
					}
				}

				// Если все еще нет hex, пробуем найти по названию цвета из термина
				if ( empty( $color_hex ) ) {
					$term_name_normalized = mb_strtolower( trim( $term->name ) );
					if ( function_exists( 'bookle_color_hex_from_slug' ) ) {
						$hex_from_name = bookle_color_hex_from_slug( $term_name_normalized );
						if ( $hex_from_name && $hex_from_name !== '#808080' ) {
							$color_hex = $hex_from_name;
						}
					}
				}

				// Нормализуем hex-код
				if ( ! empty( $color_hex ) && function_exists( 'bookle_normalize_hex_color' ) ) {
					$color_hex = bookle_normalize_hex_color( $color_hex );
				} elseif ( empty( $color_hex ) ) {
					$color_hex = '#808080';
				}

				// Используем основной thumbnail товара для родительского цвета
				$parent_image_id = $thumbnail_id;
				if ( ! $parent_image_id ) {
					continue;
				}

				$image_large  = wp_get_attachment_image_url( $parent_image_id, 'large' );
				$image_srcset = wp_get_attachment_image_srcset( $parent_image_id, 'large' );
				$image_sizes  = wp_get_attachment_image_sizes( $parent_image_id, 'large' );

				if ( ! $image_large ) {
					continue;
				}

				// Добавляем основной цвет (родительский)
				$variation_colors[ $slug ] = array(
					'slug'         => $slug,
					'name'         => $color_name,
					'hex'          => $color_hex,
					'image_id'     => $parent_image_id,
					'image_large'  => $image_large,
					'image_srcset' => $image_srcset,
					'image_sizes'  => $image_sizes,
					'is_primary'   => true, // Флаг основного цвета
				);
			}
		}

		// ============================================
		// ШАГ 2: Добавляем цвета из вариаций (вторичные цвета)
		// ============================================
		// Перебираем дочерние вариации
		$variation_ids = $wc_product->get_children();

		foreach ( $variation_ids as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation ) {
				continue;
			}

			$attributes = $variation->get_attributes();
			if ( empty( $attributes ) ) {
				continue;
			}

			$color_slug = '';

			// Ищем цвет среди атрибутов вариации
			foreach ( $attributes as $attr_name => $attr_value ) {
				$attr_name_normalized = wc_sanitize_taxonomy_name( $attr_name );

				// Ищем атрибут pa_color или color
				if ( in_array( $attr_name_normalized, array( 'pa_color', 'color' ), true ) ) {
					// Вариант: строка или массив
					if ( is_array( $attr_value ) ) {
						$color_slug = reset( $attr_value );
					} else {
						$color_slug = $attr_value;
					}
					break;
				}
			}

			if ( empty( $color_slug ) ) {
				continue;
			}

			// КРИТИЧНО: Нормализуем slug
			// Если $color_slug это название цвета (кириллица), нужно получить slug термина
			// Если это уже slug, то sanitize_title() вернет его как есть
			$color_slug_normalized = sanitize_title( $color_slug );
			
			// Дополнительная проверка: если нормализованный slug не совпадает с исходным,
			// возможно это название цвета, а не slug - пробуем найти термин по названию
			if ( $color_slug_normalized !== $color_slug && taxonomy_exists( 'pa_color' ) ) {
				$term = get_term_by( 'name', $color_slug, 'pa_color' );
				if ( $term && ! is_wp_error( $term ) ) {
					// Нашли термин по названию - используем его slug
					$color_slug_normalized = sanitize_title( $term->slug );
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $selected_color_slug ) && sanitize_title( $selected_color_slug ) === 'alyy' ) {
						error_log( sprintf( 
							'[bookle_prepare_product_data] Product ID %d: Найден термин по названию "%s" → slug="%s" → нормализован="%s"', 
							$product_id, 
							$color_slug,
							$term->slug,
							$color_slug_normalized
						) );
					}
				} else {
					// Пробуем найти по slug (если $color_slug это уже slug)
					$term = get_term_by( 'slug', $color_slug, 'pa_color' );
					if ( $term && ! is_wp_error( $term ) ) {
						$color_slug_normalized = sanitize_title( $term->slug );
					}
				}
			}
			
			// Отладочное логирование для диагностики нормализации slug'ов
			// Логируем для всех товаров, если ищем "alyy"
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $selected_color_slug ) && sanitize_title( $selected_color_slug ) === 'alyy' ) {
				$selected_normalized = sanitize_title( $selected_color_slug );
				$match = ( $color_slug_normalized === $selected_normalized );
				error_log( sprintf( 
					'[bookle_prepare_product_data] Product ID %d: Вариация color_slug="%s" → нормализован="%s" (ищем: "%s" → "%s") %s', 
					$product_id, 
					$color_slug,
					$color_slug_normalized,
					$selected_color_slug,
					$selected_normalized,
					$match ? '✅ СОВПАДЕНИЕ' : '❌'
				) );
			}

			// Берём данные из глобальной палитры, если есть
			$color_name = $color_slug_normalized;
			$color_hex  = '';

			if ( isset( $all_colors[ $color_slug_normalized ] ) ) {
				$color_name = $all_colors[ $color_slug_normalized ]['name'] ?? $color_name;
				$color_hex  = $all_colors[ $color_slug_normalized ]['hex'] ?? '';
			}

			// ПРИОРИТЕТ: Всегда пытаемся получить hex из color-database.php
			// Это гарантирует, что мы используем актуальную базу данных цветов
			if ( empty( $color_hex ) && function_exists( 'bookle_color_hex_from_slug' ) ) {
				$hex_from_db = bookle_color_hex_from_slug( $color_slug_normalized );
				// Используем только если это не fallback серый цвет
				if ( $hex_from_db && $hex_from_db !== '#808080' ) {
					$color_hex = $hex_from_db;
				}
			}

			// Если все еще нет hex, пробуем найти по названию цвета из термина
			if ( empty( $color_hex ) ) {
				$term = get_term_by( 'slug', $color_slug, 'pa_color' );
				if ( $term && ! is_wp_error( $term ) && function_exists( 'bookle_color_hex_from_slug' ) ) {
					// Пробуем по названию термина
					$term_name_normalized = mb_strtolower( trim( $term->name ) );
					$hex_from_name = bookle_color_hex_from_slug( $term_name_normalized );
					if ( $hex_from_name && $hex_from_name !== '#808080' ) {
						$color_hex = $hex_from_name;
					}
				}
			}

			// Нормализуем hex-код (убеждаемся, что он содержит # и в правильном формате)
			if ( ! empty( $color_hex ) && function_exists( 'bookle_normalize_hex_color' ) ) {
				$color_hex = bookle_normalize_hex_color( $color_hex );
			} elseif ( empty( $color_hex ) ) {
				$color_hex = '#808080'; // Fallback серый цвет
			}

			// Картинка вариации: своя или fallback на основной thumbnail
			$variation_image_id = $variation->get_image_id();
			if ( ! $variation_image_id ) {
				$variation_image_id = $thumbnail_id;
			}

			if ( ! $variation_image_id ) {
				continue;
			}

			$image_large  = wp_get_attachment_image_url( $variation_image_id, 'large' );
			$image_srcset = wp_get_attachment_image_srcset( $variation_image_id, 'large' );
			$image_sizes  = wp_get_attachment_image_sizes( $variation_image_id, 'large' );

			if ( ! $image_large ) {
				continue;
			}

			// Уникализируем по slug цвета
			// Если цвет уже есть (из родительского товара), обновляем изображение вариации
			// но сохраняем флаг is_primary, если он был установлен
			$is_primary = isset( $variation_colors[ $color_slug_normalized ]['is_primary'] ) 
				? $variation_colors[ $color_slug_normalized ]['is_primary'] 
				: false;

			// КРИТИЧНО: Логируем формирование ключа для диагностики
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $selected_color_slug ) && sanitize_title( $selected_color_slug ) === 'alyy' ) {
				$selected_normalized = sanitize_title( $selected_color_slug );
				$match = ( $color_slug_normalized === $selected_normalized );
				error_log( sprintf( 
					'[bookle_prepare_product_data] Product ID %d: Формирую ключ в variation_colors: "%s" (из color_slug="%s") %s (ищем: "%s")', 
					$product_id, 
					$color_slug_normalized,
					$color_slug,
					$match ? '✅ СОВПАДЕНИЕ' : '❌',
					$selected_normalized
				) );
			}
			
			$variation_colors[ $color_slug_normalized ] = array(
				'slug'         => $color_slug_normalized,
				'name'         => $color_name,
				'hex'          => $color_hex,
				'image_id'     => $variation_image_id,
				'image_large'  => $image_large,
				'image_srcset' => $image_srcset,
				'image_sizes'  => $image_sizes,
				'is_primary'   => $is_primary, // Сохраняем флаг, если цвет был из родителя
			);
		}

		if ( ! empty( $variation_colors ) ) {
			$timber_product->has_color_variations = true;
			
			// Если передан выбранный цвет из фильтра и он еще не был найден в родительском товаре
			if ( ! empty( $selected_color_slug ) && empty( $selected_color_name ) ) {
				$selected_color_slug_normalized = sanitize_title( $selected_color_slug );
				// Отладочное логирование - ВСЕГДА для первых 10 товаров
				$available_slugs = array_keys( $variation_colors );
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( sprintf( 
						'[bookle_prepare_product_data] Product ID %d: Ищу выбранный цвет "%s" (нормализован: "%s") в вариациях. Доступные slug\'и (ключи массива): %s. Количество вариаций: %d', 
						$product_id, 
						$selected_color_slug, 
						$selected_color_slug_normalized,
						implode( ', ', $available_slugs ),
						count( $variation_colors )
					) );
				}
				// Ищем выбранный цвет в вариациях
				// КРИТИЧНО: $variation_colors - это ассоциативный массив, где ключи - это нормализованные slug'и
				// Проверяем напрямую по ключу массива
				if ( isset( $variation_colors[ $selected_color_slug_normalized ] ) ) {
					// Нашли выбранный цвет - используем его название
					$selected_color_name = $variation_colors[ $selected_color_slug_normalized ]['name'];
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( sprintf( 
							'[bookle_prepare_product_data] Product ID %d: ✅ Найден выбранный цвет в вариациях (по ключу массива): "%s" (slug: "%s")', 
							$product_id, 
							$selected_color_name, 
							$selected_color_slug_normalized
						) );
					}
				} else {
					// Дополнительная диагностика: проверяем все ключи на частичное совпадение
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG && $selected_color_slug_normalized === 'alyy' ) {
						$partial_matches = array();
						foreach ( $available_slugs as $key ) {
							if ( strpos( $key, 'aly' ) !== false || strpos( $key, 'alyy' ) !== false ) {
								$partial_matches[] = $key;
							}
						}
						if ( ! empty( $partial_matches ) ) {
							error_log( sprintf( 
								'[bookle_prepare_product_data] Product ID %d: ⚠️ Частичные совпадения для "alyy": %s', 
								$product_id, 
								implode( ', ', $partial_matches )
							) );
						}
					}
					// Если не нашли по ключу, пробуем итерироваться по значениям (fallback)
					foreach ( $variation_colors as $variation_color ) {
						$variation_slug = isset( $variation_color['slug'] ) ? $variation_color['slug'] : '';
						if ( ! empty( $variation_slug ) && $variation_slug === $selected_color_slug_normalized ) {
							// Нашли выбранный цвет - используем его название
							$selected_color_name = $variation_color['name'];
							if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
								error_log( sprintf( 
									'[bookle_prepare_product_data] Product ID %d: ✅ Найден выбранный цвет в вариациях (через итерацию): "%s" (slug: "%s")', 
									$product_id, 
									$selected_color_name, 
									$variation_slug
								) );
							}
							break;
						}
					}
					// Если не нашли, логируем все доступные slug'и для отладки
					if ( empty( $selected_color_name ) && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						$available_slugs = array_keys( $variation_colors );
						error_log( sprintf( 
							'[bookle_prepare_product_data] Product ID %d: ❌ Выбранный цвет "%s" (нормализован: "%s") НЕ найден в вариациях. Доступные slug\'и (ключи): %s', 
							$product_id, 
							$selected_color_slug,
							$selected_color_slug_normalized, 
							implode( ', ', $available_slugs )
						) );
					}
				}
			}
			
			// В Twig проще работать с индексированным массивом
			// ВАЖНО: Делаем это ПОСЛЕ поиска выбранного цвета
			// Сохраняем ассоциативную версию для PATCH 10.2
			$variation_colors_assoc = $variation_colors; // Сохраняем до преобразования
			$timber_product->variation_colors = array_values( $variation_colors );
		} else {
			$variation_colors_assoc = array();
		}
	} else {
		$variation_colors_assoc = array();
	}
	
	/**
	 * ---------------------------------------------------------
	 *  PATCH 10.2 — Корректный выбор цвета для product-card__variant
	 * ---------------------------------------------------------
	 *
	 *  Задача:
	 *   - Если товар прошёл фильтрацию по цвету — выводим именно этот цвет
	 *   - Swatches при этом остаются полными (все вариации)
	 *   - При отсутствии фильтра выводим default_color
	 */

	/* 1) Нормализуем выбранный цвет */
	$selected_color_slug_normalized = null;
	if ( ! empty( $selected_color_slug ) ) {
		$selected_color_slug_normalized = sanitize_title( $selected_color_slug );
	}

	/* 2) Соберём список parent-цветов (pa_color термины) */
	$parent_colors = array();
	if ( taxonomy_exists( 'pa_color' ) ) {
		$parent_terms = wp_get_post_terms( $product_id, 'pa_color', array( 'fields' => 'all' ) );
		if ( ! is_wp_error( $parent_terms ) && ! empty( $parent_terms ) ) {
			foreach ( $parent_terms as $t ) {
				$parent_colors[ sanitize_title( $t->slug ) ] = $t->name;
			}
		}
	}

	/* 3) Соберём список цветов из вариаций */
	$variation_color_map = array();
	if ( ! empty( $variation_colors_assoc ) && is_array( $variation_colors_assoc ) ) {
		foreach ( $variation_colors_assoc as $slug => $data ) {
			if ( is_array( $data ) && isset( $data['name'] ) ) {
				$variation_color_map[ sanitize_title( $slug ) ] = $data['name'];
			}
		}
	}

	/**
	 * 4) Если выбранный цвет есть среди parent или variation — используем его
	 */
	$final_color = null;

	if ( $selected_color_slug_normalized ) {
		// 4.1 Parent color match
		if ( isset( $parent_colors[ $selected_color_slug_normalized ] ) ) {
			$final_color = $parent_colors[ $selected_color_slug_normalized ];
		}
		// 4.2 Variation color match
		elseif ( isset( $variation_color_map[ $selected_color_slug_normalized ] ) ) {
			$final_color = $variation_color_map[ $selected_color_slug_normalized ];
		}
	}

	/**
	 * PATCH 10.4 — финальный выбор цвета:
	 * Если товар прошёл фильтр по цвету — показываем выбранный цвет
	 * Иначе показываем default_color
	 */
	if ( empty( $final_color ) ) {
		$final_color = $default_color;
	}

	/**
	 * 6) Назначаем итоговый цвет в объект Timber
	 *    Это значение будет использоваться Twig → product-card__variant
	 */
	$timber_product->product_color = $final_color;

	// Также оставляем старое поле color (для обратной совместимости)
	$timber_product->color = $final_color;
	
	// КРИТИЧНО: Также сохраняем в массив custom, который Timber не перезаписывает
	// Это гарантирует доступность цвета в Twig через product.custom.product_color
	if ( ! property_exists( $timber_product, 'custom' ) || ! is_array( $timber_product->custom ) ) {
		$timber_product->custom = array();
	}
	$timber_product->custom['product_color'] = $final_color;
	$timber_product->custom['color'] = $final_color;
	
	// КРИТИЧНО: Логируем финальное значение color для всех товаров при наличии selected_color_slug
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $selected_color_slug ) ) {
		$product_color_value = isset( $timber_product->product_color ) ? $timber_product->product_color : 'НЕ УСТАНОВЛЕН';
		error_log( sprintf( 
			'[bookle_prepare_product_data] Product ID %d: ФИНАЛЬНОЕ ЗНАЧЕНИЕ color="%s", product_color="%s" (selected_color_slug="%s", selected_color_name=%s, default_color="%s")', 
			$product_id, 
			$final_color,
			$product_color_value,
			$selected_color_slug,
			$selected_color_name ?? 'null',
			$default_color
		) );
	}
	
	return $timber_product;
}

/**
 * Get popular products based on view count
 * 
 * @param int $limit Number of products to return (default: 8)
 * @return array Array of Timber\Post product objects
 */
function bookle_get_popular_products( $limit = 8 ) {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( '\Timber\Timber' ) ) {
		return array();
	}

	// Query products ordered by view count
	$args = array(
		'post_type'      => 'product',
		'posts_per_page' => $limit,
		'post_status'    => 'publish',
		'meta_key'       => '_product_view_count',
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
		'meta_query'     => array(
			array(
				'key'     => '_product_view_count',
				'value'   => 0,
				'compare' => '>',
			),
		),
	);

	$products = get_posts( $args );

	// If we don't have enough popular products (or none at all), fill with regular products
	if ( count( $products ) < $limit ) {
		$popular_ids = array();
		if ( ! empty( $products ) ) {
			$popular_ids = wp_list_pluck( $products, 'ID' );
		}
		
		$additional_args = array(
			'post_type'      => 'product',
			'posts_per_page' => $limit - count( $products ),
			'post_status'    => 'publish',
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		
		// Exclude popular products if we have any
		if ( ! empty( $popular_ids ) ) {
			$additional_args['post__not_in'] = $popular_ids;
		}

		$additional_products = get_posts( $additional_args );
		if ( ! empty( $additional_products ) ) {
			$products = array_merge( $products, $additional_products );
		}
	}
	
	// Limit to exactly $limit products
	$products = array_slice( $products, 0, $limit );

	// Convert to Timber posts and prepare product data
	$timber_products = array();
	foreach ( $products as $product ) {
		$timber_product = \Timber\Timber::get_post( $product->ID );
		if ( $timber_product ) {
			// Prepare product data (adds price, color, etc.)
			$timber_product = bookle_prepare_product_data( $timber_product );
			$timber_products[] = $timber_product;
		}
	}

	return $timber_products;
}

/**
 * Get recently viewed products from WooCommerce cookie
 * 
 * @param int $limit Number of products to return (default: 2)
 * @return array Array of Timber\Post product objects
 */
function bookle_get_recently_viewed_products( $limit = 2 ) {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( '\Timber\Timber' ) ) {
		return array();
	}

	// Get viewed products from cookie
	$viewed_products = array();
	if ( ! empty( $_COOKIE['woocommerce_recently_viewed'] ) ) {
		$viewed_products = wp_parse_id_list( (array) explode( '|', wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) ) );
		// Reverse to get most recent first
		$viewed_products = array_reverse( array_filter( array_map( 'absint', $viewed_products ) ) );
	}

	if ( empty( $viewed_products ) ) {
		return array();
	}

	// Limit to requested number
	$viewed_products = array_slice( $viewed_products, 0, $limit );

	// Query products
	$args = array(
		'post_type'      => 'product',
		'posts_per_page' => $limit,
		'post_status'    => 'publish',
		'post__in'       => $viewed_products,
		'orderby'        => 'post__in', // Maintain order from cookie
	);

	// Exclude out of stock products if option is enabled
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => 'outofstock',
				'operator' => 'NOT IN',
			),
		);
	}

	$products = get_posts( $args );

	if ( empty( $products ) ) {
		return array();
	}

	// Convert to Timber posts and prepare product data
	$timber_products = array();
	foreach ( $products as $product ) {
		$timber_product = \Timber\Timber::get_post( $product->ID );
		if ( $timber_product ) {
			// Prepare product data (adds price, color, etc.)
			$timber_product = bookle_prepare_product_data( $timber_product );
			$timber_products[] = $timber_product;
		}
	}

	return $timber_products;
}

/**
 * AJAX handler for getting recently viewed products
 * Returns JSON with product data for dynamic menu update
 */
function bookle_ajax_get_recently_viewed_products() {
	// Verify nonce for security
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'bookle_recently_viewed_ajax' ) ) {
		wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
		return;
	}

	$limit = isset( $_POST['limit'] ) ? intval( $_POST['limit'] ) : 2;
	$products = bookle_get_recently_viewed_products( $limit );

	if ( empty( $products ) ) {
		wp_send_json_success( array( 'html' => '', 'has_products' => false ) );
		return;
	}

	// Check if Timber is available
	if ( ! class_exists( '\Timber\Timber' ) ) {
		wp_send_json_error( array( 'message' => 'Timber is not available' ) );
		return;
	}

	// Prepare product data (adds price, color, etc.) for each product
	if ( function_exists( 'bookle_prepare_product_data' ) ) {
		foreach ( $products as $key => $product ) {
			$products[ $key ] = bookle_prepare_product_data( $product );
		}
	}

	// Render products as HTML using product-card.twig
	$html = '';
	$context = \Timber\Timber::context();
	
	foreach ( $products as $product ) {
		$context['product'] = $product;
		// КРИТИЧНО: Передаем цвет через контекст Twig, минуя свойство объекта
		// Это обходит проблему с Timber __get() перезаписывающим свойство
		$context['product_color'] = isset( $product->product_color ) ? $product->product_color : ( isset( $product->color ) ? $product->color : '' );
		$html .= \Timber\Timber::compile( 'components/product-card.twig', $context );
	}

	wp_send_json_success( array(
		'html' => $html,
		'has_products' => true,
	) );
}

// Register AJAX handlers
add_action( 'wp_ajax_bookle_get_recently_viewed_products', 'bookle_ajax_get_recently_viewed_products' );
add_action( 'wp_ajax_nopriv_bookle_get_recently_viewed_products', 'bookle_ajax_get_recently_viewed_products' );

/**
 * Debug function to test recently viewed products tracking
 * Usage: Add ?bookle_test_recently_viewed=1 to any page URL (admin only)
 */
add_action( 'template_redirect', function() {
	if ( ! isset( $_GET['bookle_test_recently_viewed'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$viewed_products = array();
	if ( ! empty( $_COOKIE['woocommerce_recently_viewed'] ) ) {
		$viewed_products = wp_parse_id_list( (array) explode( '|', wp_unslash( $_COOKIE['woocommerce_recently_viewed'] ) ) );
		$viewed_products = array_reverse( array_filter( array_map( 'absint', $viewed_products ) ) );
	}

	$products = bookle_get_recently_viewed_products( 2 );

	echo '<pre>';
	echo "Cookie value: " . ( isset( $_COOKIE['woocommerce_recently_viewed'] ) ? esc_html( $_COOKIE['woocommerce_recently_viewed'] ) : 'Not set' ) . "\n";
	echo "Parsed IDs: " . print_r( $viewed_products, true ) . "\n";
	echo "Products found: " . count( $products ) . "\n";
	if ( ! empty( $products ) ) {
		foreach ( $products as $product ) {
			echo "  - " . $product->title . " (ID: " . $product->ID . ")\n";
		}
	}
	echo '</pre>';
	exit;
} );


