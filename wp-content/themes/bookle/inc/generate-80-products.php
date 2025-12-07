<?php
/**
 * Generate 80 Products Script
 * 
 * Скрипт для генерации 80 товаров:
 * - Создает ровно 80 товаров
 * - У каждой категории свой товар (минимум 1 товар на категорию)
 * - Переиспользует существующие изображения
 * - Генерирует случайные цены, цвета, названия
 * - Назначает категории (исключая misc)
 * 
 * Usage: 
 * - WP-CLI: wp eval-file inc/generate-80-products.php
 * - Or add to functions.php temporarily and visit admin page
 * - Or access via: http://localhost/wp-content/themes/bookle/inc/generate-80-products.php?run=1
 */

if ( ! defined( 'ABSPATH' ) ) {
	// If running via WP-CLI or direct access
	if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
		require_once dirname( __FILE__ ) . '/../../../../wp-load.php';
	}
}

if ( ! function_exists( 'bookle_generate_80_products' ) ) {
	/**
	 * Generate exactly 80 products, one per category minimum
	 */
	function bookle_generate_80_products() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array( 'error' => 'WooCommerce is not active' );
		}
		
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			return array( 'error' => 'WC_Product_Simple class not found. Please ensure WooCommerce is properly installed.' );
		}
		
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array( 'error' => 'WooCommerce functions not available. Please ensure WooCommerce is properly installed.' );
		}

		// Массивы для генерации данных
		$product_names = array(
			'Диван', 'Кресло', 'Стул', 'Кровать', 'Пуфик', 'Банкетка',
			'Стол', 'Комод', 'Шкаф', 'Тумба', 'Полка', 'Стеллаж',
			'Диван-кровать', 'Кресло-кровать', 'Оттоманка', 'Кушетка',
			'Диван угловой', 'Диван прямой', 'Диван модульный', 'Кресло-мешок'
		);

		$product_adjectives = array(
			'Элегантный', 'Современный', 'Классический', 'Минималистичный',
			'Уютный', 'Стильный', 'Премиальный', 'Дизайнерский',
			'Комфортный', 'Практичный', 'Роскошный', 'Уникальный',
			'Эксклюзивный', 'Престижный', 'Изысканный', 'Утонченный'
		);

		$colors = array(
			'Бежевый', 'Серый', 'Черный', 'Белый', 'Коричневый',
			'Синий', 'Зеленый', 'Красный', 'Желтый', 'Оранжевый',
			'Фиолетовый', 'Розовый', 'Бирюзовый', 'Темно-синий',
			'Светло-серый', 'Темно-серый', 'Кремовый', 'Шоколадный',
			'Бордовый', 'Голубой', 'Персиковый', 'Лавандовый'
		);

		$materials = array(
			'из кожи', 'из ткани', 'из велюра', 'из жаккарда',
			'из экокожи', 'из микрофибры', 'из льна', 'из хлопка',
			'из замши', 'из бархата', 'из гобелена', 'из шелка'
		);

		$descriptions = array(
			'Идеальное сочетание комфорта и стиля для вашего дома.',
			'Премиальное качество и неповторимый дизайн.',
			'Создаст уютную атмосферу в любой комнате.',
			'Современное решение для интерьера.',
			'Элегантность и функциональность в одном изделии.',
			'Долговечность и комфорт на долгие годы.',
			'Уникальный дизайн, который подчеркнет ваш вкус.',
			'Идеальный выбор для современного интерьера.'
		);

		// Получаем все существующие товары для сбора изображений
		$existing_products = wc_get_products( array(
			'limit'  => -1,
			'status' => 'publish',
		) );

		// Собираем все изображения товаров
		$all_images = array();
		foreach ( $existing_products as $product ) {
			$image_id = $product->get_image_id();
			if ( $image_id ) {
				$all_images[] = $image_id;
			}
			// Также собираем изображения из галереи
			$gallery_ids = $product->get_gallery_image_ids();
			if ( ! empty( $gallery_ids ) ) {
				$all_images = array_merge( $all_images, $gallery_ids );
			}
		}

		if ( empty( $all_images ) ) {
			return array( 'error' => 'No product images found. Please add images to existing products first.' );
		}

		// Перемешиваем изображения для случайного распределения
		shuffle( $all_images );

		// Получаем все категории товаров (исключая misc)
		$categories = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		) );

		$valid_categories = array();
		foreach ( $categories as $category ) {
			// Исключаем категорию misc (в любом регистре)
			$slug_lower = strtolower( $category->slug );
			$name_lower = strtolower( $category->name );
			if ( $slug_lower !== 'misc' && $name_lower !== 'misc' ) {
				$valid_categories[] = array(
					'id'   => $category->term_id,
					'name' => $category->name,
					'slug' => $category->slug,
				);
			}
		}

		if ( empty( $valid_categories ) ) {
			return array( 'error' => 'No valid categories found (excluding misc)' );
		}

		// Целевое количество товаров
		$target_count = 80;
		$category_count = count( $valid_categories );
		
		// Распределяем товары по категориям
		// Минимум 1 товар на категорию, остальные распределяем равномерно
		$products_per_category = array();
		
		if ( $category_count <= $target_count ) {
			// Если категорий меньше или равно 80, распределяем равномерно
			$base_count = floor( $target_count / $category_count );
			$remainder = $target_count % $category_count;
			
			for ( $i = 0; $i < $category_count; $i++ ) {
				$products_per_category[ $i ] = $base_count + ( $i < $remainder ? 1 : 0 );
			}
		} else {
			// Если категорий больше 80, по 1 товару на категорию (первые 80)
			for ( $i = 0; $i < $target_count; $i++ ) {
				$products_per_category[ $i ] = 1;
			}
		}

		$created_count = 0;
		$errors = array();
		$image_index = 0;
		$product_counter = 1;

		// Генерируем товары для каждой категории
		foreach ( $valid_categories as $cat_index => $category ) {
			$products_to_create = isset( $products_per_category[ $cat_index ] ) ? $products_per_category[ $cat_index ] : 0;
			
			if ( $products_to_create <= 0 ) {
				continue;
			}

			for ( $p = 0; $p < $products_to_create; $p++ ) {
				// Выбираем изображение (циклически)
				$random_image_id = $all_images[ $image_index % count( $all_images ) ];
				$image_index++;

				// Генерируем случайное название
				$random_name = $product_adjectives[ array_rand( $product_adjectives ) ] . ' ' .
				               $product_names[ array_rand( $product_names ) ] . ' ' .
				               $materials[ array_rand( $materials ) ];

				// Добавляем номер для уникальности
				$product_name = $random_name . ' #' . $product_counter;

				// Генерируем случайную цену (от 5000 до 150000 рублей)
				$random_price = rand( 5000, 150000 );

				// Выбираем случайный цвет
				$random_color = $colors[ array_rand( $colors ) ];

				// Выбираем случайное описание
				$random_description = $descriptions[ array_rand( $descriptions ) ];
				$random_short_description = $product_adjectives[ array_rand( $product_adjectives ) ] . ' ' . 
				                            $product_names[ array_rand( $product_names ) ] . ' для вашего дома.';

				// Создаем товар
				$product = new WC_Product_Simple();
				$product->set_name( $product_name );
				$product->set_status( 'publish' );
				$product->set_regular_price( $random_price );
				$product->set_price( $random_price );
				$product->set_image_id( $random_image_id );
				$product->set_description( $random_description );
				$product->set_short_description( $random_short_description );

				// Устанавливаем категорию
				$product->set_category_ids( array( $category['id'] ) );

				// Генерируем случайный SKU
				$product->set_sku( 'PROD-' . strtoupper( substr( md5( $product_name . time() ), 0, 8 ) ) );

				// Устанавливаем наличие на складе
				$product->set_stock_status( 'in_stock' );
				$product->set_manage_stock( false );

				// Сохраняем товар сначала
				try {
					$product_id = $product->save();
					if ( ! $product_id ) {
						$errors[] = "Failed to create product: {$product_name}";
						continue;
					}
				} catch ( Exception $e ) {
					$errors[] = "Error creating product {$product_name}: " . $e->getMessage();
					continue;
				}

				// Теперь устанавливаем цвет как атрибут (после сохранения)
				$product = wc_get_product( $product_id );
				if ( ! $product ) {
					$errors[] = "Failed to load product after creation: {$product_name}";
					continue;
				}

			// Устанавливаем цвет как кастомный атрибут
			$attributes = $product->get_attributes();
			$color_attribute = new WC_Product_Attribute();
			$color_attribute->set_id( 0 );
			$color_attribute->set_name( 'Цвет' );
			$color_attribute->set_options( array( $random_color ) );
			$color_attribute->set_visible( true );
			$color_attribute->set_variation( false );
			$attributes['color'] = $color_attribute;
			$product->set_attributes( $attributes );
			$product->save();

				$created_count++;
				$product_counter++;

				// Показываем прогресс каждые 20 товаров
				if ( $created_count % 20 === 0 ) {
					if ( defined( 'WP_CLI' ) && WP_CLI ) {
						WP_CLI::log( "Created {$created_count} products so far..." );
					}
				}
			}
		}

		$result = array(
			'success'        => true,
			'created'       => $created_count,
			'target'        => $target_count,
			'categories'    => $category_count,
			'errors'        => $errors,
			'errors_count'  => count( $errors ),
			'distribution' => $products_per_category,
		);

		return $result;
	}
}

// Если запускается напрямую через браузер
if ( isset( $_GET['run'] ) && $_GET['run'] === '1' && ! defined( 'WP_CLI' ) ) {
	header( 'Content-Type: text/html; charset=utf-8' );
	
	if ( ! current_user_can( 'manage_options' ) ) {
		die( 'Access denied. You must be an administrator.' );
	}
	
	echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Генерация товаров</title>';
	echo '<style>body{font-family:Arial,sans-serif;padding:40px;max-width:800px;margin:0 auto;}';
	echo '.success{color:#46b450;}.error{color:#dc3232;}.info{color:#0073aa;}</style></head><body>';
	echo '<h1>Генерация 80 товаров WooCommerce</h1>';
	
	$result = bookle_generate_80_products();
	
	if ( isset( $result['error'] ) ) {
		echo '<p class="error"><strong>Ошибка:</strong> ' . esc_html( $result['error'] ) . '</p>';
	} else {
		echo '<p class="success"><strong>Успешно создано:</strong> ' . $result['created'] . ' товаров</p>';
		echo '<p class="info"><strong>Целевое количество:</strong> ' . $result['target'] . '</p>';
		echo '<p class="info"><strong>Категорий использовано:</strong> ' . $result['categories'] . '</p>';
		
		if ( $result['errors_count'] > 0 ) {
			echo '<p class="error"><strong>Ошибок:</strong> ' . $result['errors_count'] . '</p>';
			if ( ! empty( $result['errors'] ) ) {
				echo '<ul>';
				foreach ( $result['errors'] as $error ) {
					echo '<li>' . esc_html( $error ) . '</li>';
				}
				echo '</ul>';
			}
		}
		
		echo '<p><a href="' . admin_url( 'edit.php?post_type=product' ) . '">Перейти к списку товаров</a></p>';
	}
	
	echo '</body></html>';
	exit;
}

// Если запускается через WP-CLI
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::log( 'Starting 80 products generation...' );
	$result = bookle_generate_80_products();
	
	if ( isset( $result['error'] ) ) {
		WP_CLI::error( $result['error'] );
	} else {
		WP_CLI::success( sprintf(
			'Created %d products (target: %d, categories: %d). Errors: %d',
			$result['created'],
			$result['target'],
			$result['categories'],
			$result['errors_count']
		) );
		
		if ( ! empty( $result['errors'] ) ) {
			WP_CLI::warning( 'Some errors occurred:' );
			foreach ( $result['errors'] as $error ) {
				WP_CLI::line( "  - {$error}" );
			}
		}
	}
}

// Хук для запуска через админ-панель WordPress
// Добавьте ?generate_80_products=1 в URL админ-панели для запуска
if ( ! function_exists( 'bookle_admin_generate_80_products' ) ) {
	function bookle_admin_generate_80_products() {
		// Проверяем параметр и права доступа
		if ( ! isset( $_GET['generate_80_products'] ) || $_GET['generate_80_products'] !== '1' ) {
			return;
		}
		
		// Проверяем права администратора
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'У вас нет прав для выполнения этого действия.', 'Доступ запрещен', array( 'back_link' => true ) );
		}
		
		// Проверяем, что WooCommerce активен
		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_die( 'WooCommerce не активен. Пожалуйста, активируйте плагин WooCommerce.', 'Ошибка', array( 'back_link' => true ) );
		}
		
		// Проверяем, что класс WC_Product_Simple существует
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			wp_die( 'Класс WC_Product_Simple не найден. Убедитесь, что WooCommerce правильно установлен.', 'Ошибка', array( 'back_link' => true ) );
		}
		
		// Запускаем генерацию с обработкой ошибок
		try {
			$result = bookle_generate_80_products();
		} catch ( Exception $e ) {
			wp_die( 
				'Произошла ошибка при генерации товаров: ' . esc_html( $e->getMessage() ),
				'Ошибка генерации',
				array( 'back_link' => true )
			);
		} catch ( Error $e ) {
			wp_die( 
				'Произошла критическая ошибка: ' . esc_html( $e->getMessage() ),
				'Критическая ошибка',
				array( 'back_link' => true )
			);
		}
		
		// Формируем красивый вывод результата
		$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Генерация товаров</title>';
		$html .= '<style>body{font-family:Arial,sans-serif;padding:40px;max-width:800px;margin:0 auto;background:#f5f5f5;}';
		$html .= '.container{background:white;padding:30px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}';
		$html .= 'h1{color:#333;margin-top:0;}.success{color:#46b450;font-weight:bold;font-size:18px;padding:15px;background:#f0f8f0;border-left:4px solid #46b450;margin:20px 0;}';
		$html .= '.error{color:#dc3232;font-weight:bold;padding:15px;background:#fff0f0;border-left:4px solid #dc3232;margin:20px 0;}';
		$html .= '.info{color:#0073aa;padding:10px 0;border-bottom:1px solid #eee;}.info strong{display:inline-block;width:200px;}';
		$html .= '.button{display:inline-block;padding:10px 20px;background:#0073aa;color:white;text-decoration:none;border-radius:4px;margin-top:20px;}.button:hover{background:#005a87;}';
		$html .= 'ul{margin:10px 0;padding-left:20px;}</style></head><body><div class="container">';
		
		if ( isset( $result['error'] ) ) {
			$html .= '<h1>Ошибка генерации товаров</h1>';
			$html .= '<div class="error"><strong>Ошибка:</strong> ' . esc_html( $result['error'] ) . '</div>';
		} else {
			$html .= '<h1>Генерация товаров завершена</h1>';
			$html .= '<div class="success">✓ Успешно создано: ' . $result['created'] . ' товаров</div>';
			$html .= '<div class="info"><strong>Целевое количество:</strong> ' . $result['target'] . '</div>';
			$html .= '<div class="info"><strong>Категорий использовано:</strong> ' . $result['categories'] . '</div>';
			$html .= '<div class="info"><strong>Ошибок:</strong> ' . $result['errors_count'] . '</div>';
			
			if ( $result['errors_count'] > 0 && ! empty( $result['errors'] ) ) {
				$html .= '<div class="error" style="margin-top:20px;"><strong>Список ошибок:</strong><ul>';
				foreach ( $result['errors'] as $error ) {
					$html .= '<li>' . esc_html( $error ) . '</li>';
				}
				$html .= '</ul></div>';
			}
			
			// Показываем распределение по категориям, если доступно
			if ( isset( $result['distribution'] ) && ! empty( $result['distribution'] ) ) {
				$categories = get_terms( array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => false,
				) );
				$valid_categories = array();
				foreach ( $categories as $category ) {
					$slug_lower = strtolower( $category->slug );
					$name_lower = strtolower( $category->name );
					if ( $slug_lower !== 'misc' && $name_lower !== 'misc' ) {
						$valid_categories[] = $category;
					}
				}
				
				if ( ! empty( $valid_categories ) ) {
					$html .= '<div class="info" style="margin-top:20px;"><strong>Распределение по категориям:</strong><ul>';
					foreach ( $result['distribution'] as $index => $count ) {
						if ( isset( $valid_categories[ $index ] ) ) {
							$html .= '<li>' . esc_html( $valid_categories[ $index ]->name ) . ': ' . $count . ' товаров</li>';
						}
					}
					$html .= '</ul></div>';
				}
			}
		}
		
		$html .= '<a href="' . admin_url( 'edit.php?post_type=product' ) . '" class="button">Перейти к списку товаров</a>';
		$html .= '</div></body></html>';
		
		wp_die( $html, 'Генерация товаров', array( 'back_link' => false ) );
	}
}
add_action( 'admin_init', 'bookle_admin_generate_80_products' );

