<?php
/**
 * Cleanup Colors Script
 * Удаляет все цифровые цвета и цвета, не соответствующие базе данных
 * 
 * Запуск: добавить ?cleanup_colors=1 в URL админки или выполнить через WP-CLI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Очистка цветов WooCommerce
 * Удаляет:
 * 1. Все цвета, которые являются только цифрами (например: "54", "46", "67")
 * 2. Все цвета, которых нет в базе данных color-database.php
 */
function bookle_cleanup_colors() {
	// Проверяем права доступа
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'У вас нет прав для выполнения этой операции.' );
	}

	// Получаем базу данных цветов
	if ( ! function_exists( 'bookle_get_color_database' ) ) {
		require_once get_template_directory() . '/inc/color-database.php';
	}
	
	$color_database = bookle_get_color_database();
	
	// Нормализуем названия цветов из базы данных (в нижний регистр, без пробелов)
	$valid_color_names = array();
	foreach ( $color_database as $color_name => $hex ) {
		$normalized = mb_strtolower( trim( $color_name ) );
		$valid_color_names[ $normalized ] = true;
	}
	
	// Проверяем все возможные таксономии цветов
	$possible_taxonomies = array( 'pa_color', 'color', 'pa_цвет' );
	$taxonomy_found = null;
	
	foreach ( $possible_taxonomies as $taxonomy_name ) {
		if ( taxonomy_exists( $taxonomy_name ) ) {
			$taxonomy_found = $taxonomy_name;
			break;
		}
	}
	
	if ( ! $taxonomy_found ) {
		return array(
			'success' => false,
			'message' => 'Таксономия цветов не найдена. Проверьте, что WooCommerce установлен и атрибут цвета создан.',
		);
	}
	
	// Получаем все термины цветов
	$color_terms = get_terms( array(
		'taxonomy'   => $taxonomy_found,
		'hide_empty' => false,
	) );
	
	if ( is_wp_error( $color_terms ) || empty( $color_terms ) ) {
		return array(
			'success' => true,
			'message' => 'Цветов не найдено для очистки.',
			'deleted' => 0,
		);
	}
	
	$deleted_count = 0;
	$deleted_colors = array();
	$errors = array();
	
	foreach ( $color_terms as $term ) {
		$term_name = trim( $term->name );
		$term_name_lower = mb_strtolower( $term_name );
		
		$should_delete = false;
		$delete_reason = '';
		
		// Проверка 1: Является ли цвет только цифрами?
		if ( preg_match( '/^\d+$/', $term_name ) ) {
			$should_delete = true;
			$delete_reason = 'Цифровой цвет';
		}
		
		// Проверка 2: Есть ли цвет в базе данных?
		if ( ! $should_delete && ! isset( $valid_color_names[ $term_name_lower ] ) ) {
			$should_delete = true;
			$delete_reason = 'Не найден в базе данных';
		}
		
		if ( $should_delete ) {
			// Получаем все товары с этим цветом
			$products = get_posts( array(
				'post_type'      => 'product',
				'posts_per_page' => -1,
				'tax_query'      => array(
					array(
						'taxonomy' => $taxonomy_found,
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			) );
			
			// Удаляем цвет из всех товаров
			foreach ( $products as $product ) {
				wp_remove_object_terms( $product->ID, $term->term_id, $taxonomy_found );
			}
			
			// Удаляем сам термин
			$result = wp_delete_term( $term->term_id, $taxonomy_found );
			
			if ( is_wp_error( $result ) ) {
				$errors[] = sprintf( 
					'Ошибка при удалении цвета "%s" (ID: %d): %s', 
					$term_name, 
					$term->term_id, 
					$result->get_error_message() 
				);
			} else {
				$deleted_count++;
				$deleted_colors[] = array(
					'name'   => $term_name,
					'id'     => $term->term_id,
					'reason' => $delete_reason,
					'products_count' => count( $products ),
				);
			}
		}
	}
	
	// Очищаем кеш
	clean_term_cache( null, $taxonomy_found );
	
	return array(
		'success'       => true,
		'message'      => sprintf( 'Удалено цветов: %d', $deleted_count ),
		'deleted'       => $deleted_count,
		'deleted_colors' => $deleted_colors,
		'errors'        => $errors,
		'total_checked' => count( $color_terms ),
	);
}

/**
 * Хук для запуска очистки через URL
 * Добавьте ?cleanup_colors=1 в URL админки
 */
add_action( 'admin_init', function() {
	if ( ! isset( $_GET['cleanup_colors'] ) || $_GET['cleanup_colors'] !== '1' ) {
		return;
	}
	
	// Проверяем права доступа
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'У вас нет прав для выполнения этой операции.' );
	}
	
	// Проверяем nonce для безопасности
	if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'cleanup_colors' ) ) {
		wp_die( 'Неверный nonce. Пожалуйста, используйте правильную ссылку.' );
	}
	
	$result = bookle_cleanup_colors();
	
	// Выводим результат
	echo '<div style="padding: 20px; font-family: monospace;">';
	echo '<h1>Очистка цветов WooCommerce</h1>';
	
	if ( $result['success'] ) {
		echo '<p style="color: green;">✅ ' . esc_html( $result['message'] ) . '</p>';
		echo '<p>Проверено цветов: ' . esc_html( $result['total_checked'] ) . '</p>';
		echo '<p>Удалено цветов: ' . esc_html( $result['deleted'] ) . '</p>';
		
		if ( ! empty( $result['deleted_colors'] ) ) {
			echo '<h2>Удаленные цвета:</h2>';
			echo '<table border="1" cellpadding="5" cellspacing="0">';
			echo '<tr><th>ID</th><th>Название</th><th>Причина</th><th>Товаров</th></tr>';
			foreach ( $result['deleted_colors'] as $color ) {
				echo '<tr>';
				echo '<td>' . esc_html( $color['id'] ) . '</td>';
				echo '<td>' . esc_html( $color['name'] ) . '</td>';
				echo '<td>' . esc_html( $color['reason'] ) . '</td>';
				echo '<td>' . esc_html( $color['products_count'] ) . '</td>';
				echo '</tr>';
			}
			echo '</table>';
		}
		
		if ( ! empty( $result['errors'] ) ) {
			echo '<h2 style="color: red;">Ошибки:</h2>';
			echo '<ul>';
			foreach ( $result['errors'] as $error ) {
				echo '<li style="color: red;">' . esc_html( $error ) . '</li>';
			}
			echo '</ul>';
		}
	} else {
		echo '<p style="color: red;">❌ ' . esc_html( $result['message'] ) . '</p>';
	}
	
	echo '</div>';
	exit;
} );

/**
 * Добавляем пункт меню для очистки цветов (опционально)
 */
add_action( 'admin_menu', function() {
	add_submenu_page(
		'tools.php',
		'Очистка цветов',
		'Очистка цветов',
		'manage_options',
		'cleanup-colors',
		function() {
			if ( isset( $_POST['cleanup_colors'] ) && check_admin_referer( 'cleanup_colors_action' ) ) {
				$result = bookle_cleanup_colors();
				
				echo '<div class="wrap">';
				echo '<h1>Очистка цветов WooCommerce</h1>';
				
				if ( $result['success'] ) {
					echo '<div class="notice notice-success"><p>' . esc_html( $result['message'] ) . '</p></div>';
					
					if ( ! empty( $result['deleted_colors'] ) ) {
						echo '<h2>Удаленные цвета:</h2>';
						echo '<table class="wp-list-table widefat fixed striped">';
						echo '<thead><tr><th>ID</th><th>Название</th><th>Причина</th><th>Товаров</th></tr></thead>';
						echo '<tbody>';
						foreach ( $result['deleted_colors'] as $color ) {
							echo '<tr>';
							echo '<td>' . esc_html( $color['id'] ) . '</td>';
							echo '<td>' . esc_html( $color['name'] ) . '</td>';
							echo '<td>' . esc_html( $color['reason'] ) . '</td>';
							echo '<td>' . esc_html( $color['products_count'] ) . '</td>';
							echo '</tr>';
						}
						echo '</tbody></table>';
					}
				} else {
					echo '<div class="notice notice-error"><p>' . esc_html( $result['message'] ) . '</p></div>';
				}
				
				if ( ! empty( $result['errors'] ) ) {
					echo '<h2>Ошибки:</h2>';
					echo '<ul>';
					foreach ( $result['errors'] as $error ) {
						echo '<li>' . esc_html( $error ) . '</li>';
					}
					echo '</ul>';
				}
				
				echo '</div>';
			} else {
				// Форма для запуска очистки
				echo '<div class="wrap">';
				echo '<h1>Очистка цветов WooCommerce</h1>';
				echo '<p>Этот инструмент удалит:</p>';
				echo '<ul>';
				echo '<li>Все цвета, которые являются только цифрами (например: "54", "46", "67")</li>';
				echo '<li>Все цвета, которых нет в базе данных color-database.php</li>';
				echo '</ul>';
				echo '<p><strong>Внимание:</strong> Эта операция необратима. Рекомендуется сделать резервную копию базы данных перед выполнением.</p>';
				echo '<form method="post">';
				wp_nonce_field( 'cleanup_colors_action' );
				echo '<p><input type="submit" name="cleanup_colors" class="button button-primary" value="Запустить очистку" onclick="return confirm(\'Вы уверены, что хотите удалить все цифровые и невалидные цвета? Эта операция необратима.\');"></p>';
				echo '</form>';
				echo '</div>';
			}
		}
	);
} );

