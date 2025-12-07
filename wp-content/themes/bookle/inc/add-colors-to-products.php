<?php
/**
 * Add Colors to Products
 * Добавляет цвета товарам, у которых их нет
 * Исключает категорию "Аксессуары"
 * 
 * Использование: запустить через WP-CLI или через админ-панель WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Если запускается напрямую, загружаем WordPress
	require_once( dirname( dirname( dirname( dirname( dirname( __FILE__ ) ) ) ) ) . '/wp-load.php' );
}

/**
 * Добавить цвета товарам без цвета (кроме категории "Аксессуары")
 * 
 * @return array Статистика выполнения
 */
function bookle_add_colors_to_products() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array(
			'success' => false,
			'message' => 'WooCommerce не активирован',
		);
	}

	// Получаем ID категории "Аксессуары"
	$accessories_category = null;
	$exclude_category_ids = array();
	
	// Пробуем найти категорию по разным вариантам названия
	$possible_names = array( 'Аксессуары', 'аксессуары', 'Аксессуар', 'аксессуар' );
	$possible_slugs = array( 'aksessuary', 'accessories', 'aksessuar' );
	
	foreach ( $possible_names as $name ) {
		$accessories_category = get_term_by( 'name', $name, 'product_cat' );
		if ( $accessories_category && ! is_wp_error( $accessories_category ) ) {
			break;
		}
	}
	
	if ( ! $accessories_category || is_wp_error( $accessories_category ) ) {
		// Пробуем по slug
		foreach ( $possible_slugs as $slug ) {
			$accessories_category = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $accessories_category && ! is_wp_error( $accessories_category ) ) {
				break;
			}
		}
	}
	
	if ( $accessories_category && ! is_wp_error( $accessories_category ) ) {
		$exclude_category_ids[] = $accessories_category->term_id;
	}

	// Получаем базу данных цветов
	if ( ! function_exists( 'bookle_get_color_database' ) ) {
		return array(
			'success' => false,
			'message' => 'Функция bookle_get_color_database не найдена',
		);
	}

	$color_database = bookle_get_color_database();
	if ( empty( $color_database ) ) {
		return array(
			'success' => false,
			'message' => 'База данных цветов пуста',
		);
	}

	// Получаем массив названий цветов для случайного выбора
	$color_names = array_keys( $color_database );

	// Убеждаемся, что таксономия pa_color существует
	if ( ! taxonomy_exists( 'pa_color' ) ) {
		// Создаем таксономию, если её нет
		if ( function_exists( 'wc_create_attribute' ) ) {
			$attr_id = wc_create_attribute( array(
				'slug'       => 'color',
				'name'       => 'Color',
				'type'       => 'select',
				'order_by'   => 'menu_order',
				'has_archives' => true,
			) );

			// Регистрируем таксономию
			register_taxonomy(
				'pa_color',
				array( 'product' ),
				array(
					'hierarchical' => false,
					'label'        => 'Color',
					'query_var'    => true,
					'show_ui'      => false,
					'public'       => true,
				)
			);
		}
	}

	// Получаем все товары, исключая категорию "Аксессуары"
	$query_args = array(
		'post_type'      => 'product',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'fields'         => 'ids',
	);

	// Исключаем категорию "Аксессуары"
	if ( ! empty( $exclude_category_ids ) ) {
		$query_args['tax_query'] = array(
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $exclude_category_ids,
				'operator' => 'NOT IN',
			),
		);
	}

	$product_ids = get_posts( $query_args );

	if ( empty( $product_ids ) ) {
		return array(
			'success' => true,
			'message' => 'Товары не найдены',
			'processed' => 0,
			'added' => 0,
			'skipped' => 0,
		);
	}

	$processed = 0;
	$added = 0;
	$skipped = 0;
	$errors = array();

	// Обрабатываем каждый товар
	foreach ( $product_ids as $product_id ) {
		$processed++;

		// Проверяем, есть ли у товара цвет
		$color_terms = wp_get_post_terms( $product_id, 'pa_color', array( 'fields' => 'all' ) );
		
		if ( ! is_wp_error( $color_terms ) && ! empty( $color_terms ) ) {
			// У товара уже есть цвет
			$skipped++;
			continue;
		}

		// Выбираем случайный цвет из базы данных
		$random_color_name = $color_names[ array_rand( $color_names ) ];
		$color_hex = $color_database[ $random_color_name ];

		// Проверяем, существует ли термин с таким названием
		$term = get_term_by( 'name', $random_color_name, 'pa_color' );
		
		if ( ! $term || is_wp_error( $term ) ) {
			// Создаем новый термин
			$term_result = wp_insert_term( $random_color_name, 'pa_color' );
			
			if ( is_wp_error( $term_result ) ) {
				$errors[] = sprintf( 
					'Ошибка создания термина для товара #%d: %s', 
					$product_id, 
					$term_result->get_error_message() 
				);
				continue;
			}
			
			$term_id = $term_result['term_id'];
			
			// Сохраняем hex-код в мета-поле термина
			update_term_meta( $term_id, 'color_hex', $color_hex );
		} else {
			$term_id = $term->term_id;
			
			// Обновляем hex-код, если его нет
			$existing_hex = get_term_meta( $term_id, 'color_hex', true );
			if ( empty( $existing_hex ) ) {
				update_term_meta( $term_id, 'color_hex', $color_hex );
			}
		}

		// Привязываем цвет к товару
		$set_result = wp_set_post_terms( $product_id, array( $term_id ), 'pa_color', false );
		
		if ( is_wp_error( $set_result ) ) {
			$errors[] = sprintf( 
				'Ошибка привязки цвета к товару #%d: %s', 
				$product_id, 
				$set_result->get_error_message() 
			);
			continue;
		}

		$added++;
	}

	// Очищаем кеш
	if ( function_exists( 'wc_delete_product_transients' ) ) {
		foreach ( $product_ids as $product_id ) {
			wc_delete_product_transients( $product_id );
		}
	}

	$result = array(
		'success' => true,
		'message' => sprintf( 
			'Обработано товаров: %d, добавлено цветов: %d, пропущено (уже есть цвет): %d', 
			$processed, 
			$added, 
			$skipped 
		),
		'processed' => $processed,
		'added' => $added,
		'skipped' => $skipped,
	);

	if ( ! empty( $errors ) ) {
		$result['errors'] = $errors;
		$result['error_count'] = count( $errors );
	}

	return $result;
}

// Если запускается напрямую через WP-CLI
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'bookle add-colors', function() {
		$result = bookle_add_colors_to_products();
		
		if ( $result['success'] ) {
			WP_CLI::success( $result['message'] );
			if ( isset( $result['errors'] ) && ! empty( $result['errors'] ) ) {
				foreach ( $result['errors'] as $error ) {
					WP_CLI::warning( $error );
				}
			}
		} else {
			WP_CLI::error( $result['message'] );
		}
	} );
}

// Добавляем админ-хук для запуска через URL (только для администраторов)
add_action( 'admin_init', function() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_GET['bookle_add_colors'] ) && $_GET['bookle_add_colors'] === '1' ) {
		check_admin_referer( 'bookle_add_colors' );
		
		$result = bookle_add_colors_to_products();
		
		// Сохраняем результат в транзиенте для отображения
		set_transient( 'bookle_add_colors_result', $result, 60 );
		
		// Перенаправляем обратно, убирая параметр из URL
		wp_redirect( remove_query_arg( array( 'bookle_add_colors', '_wpnonce' ) ) );
		exit;
	}
} );

// Добавляем уведомление в админке о результате выполнения
add_action( 'admin_notices', function() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$result = get_transient( 'bookle_add_colors_result' );
	if ( ! $result ) {
		return;
	}

	delete_transient( 'bookle_add_colors_result' );

	$class = $result['success'] ? 'notice-success' : 'notice-error';
	?>
	<div class="notice <?php echo esc_attr( $class ); ?> is-dismissible">
		<p><strong>Добавление цветов к товарам:</strong> <?php echo esc_html( $result['message'] ); ?></p>
		<?php if ( isset( $result['errors'] ) && ! empty( $result['errors'] ) ) : ?>
			<ul>
				<?php foreach ( $result['errors'] as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
} );

