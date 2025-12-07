<?php
/**
 * Menu Setup Configuration
 *
 * Меню создается вручную через админ-панель WordPress
 * 
 * Содержит фильтр для передачи описаний пунктов меню в Timber
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Меню создается вручную через админ-панель WordPress

/**
 * Добавить описание пунктов меню в Timber контекст
 * 
 * @param object $item Объект пункта меню Timber
 * @return object
 */
function bookle_add_menu_item_description( $item ) {
	// Получаем ID пункта меню - Timber использует ID или db_id
	$menu_item_id = null;
	
	// Пробуем разные способы получить ID
	if ( isset( $item->ID ) ) {
		$menu_item_id = $item->ID;
	} elseif ( isset( $item->id ) ) {
		$menu_item_id = $item->id;
	} elseif ( isset( $item->db_id ) ) {
		$menu_item_id = $item->db_id;
	} elseif ( isset( $item->_menu_item_object_id ) ) {
		$menu_item_id = $item->_menu_item_object_id;
	}
	
	if ( $menu_item_id ) {
		// Получаем описание из мета-поля WordPress
		// WordPress хранит описание в мета-поле '_menu_item_description'
		$description = get_post_meta( $menu_item_id, '_menu_item_description', true );
		
		// Если нет в мета-поле, пробуем получить через wp_setup_nav_menu_item
		if ( empty( $description ) ) {
			$post = get_post( $menu_item_id );
			if ( $post && $post->post_type === 'nav_menu_item' ) {
				$wp_menu_item = wp_setup_nav_menu_item( $post );
				if ( isset( $wp_menu_item->description ) && ! empty( $wp_menu_item->description ) ) {
					$description = $wp_menu_item->description;
				}
			}
		}
		
		// Если все еще нет, пробуем получить из post_excerpt (альтернативный способ)
		if ( empty( $description ) && isset( $item->post_excerpt ) && ! empty( $item->post_excerpt ) ) {
			$description = $item->post_excerpt;
		}
		
		// Если все еще нет, пробуем получить из объекта меню напрямую
		if ( empty( $description ) && isset( $item->menu_object ) && is_object( $item->menu_object ) ) {
			if ( isset( $item->menu_object->description ) && ! empty( $item->menu_object->description ) ) {
				$description = $item->menu_object->description;
			}
		}
		
		if ( ! empty( $description ) ) {
			$item->description = trim( $description );
		}
	}
	
	return $item;
}
add_filter( 'timber/menu/item', 'bookle_add_menu_item_description', 10, 1 );

/**
 * Маппинг описаний для пунктов мега-меню
 * 
 * @return array Массив [название => описание]
 */
function bookle_get_mega_menu_descriptions() {
	return array(
		'Главная'   => 'Добро пожаловать в мир минималистичного дизайна',
		'О нас'      => 'История создания нашего бренда',
		'Контакты'   => 'Свяжитесь с нашей командой',
		'Корзина'    => 'Ваши избранные товары',
		'Доставка'   => 'Условия быстрой и надежной доставки',
		'Возврат'    => 'Простой процесс возврата товаров',
		'Гарантии'   => 'Качество и надежность каждого предмета',
	);
}

/**
 * Проверить и заполнить описания пунктов мега-меню
 * 
 * Автоматически добавляет описания к пунктам меню, если они отсутствуют
 */
function bookle_fill_mega_menu_descriptions() {
	// Получаем ID меню из location
	$menu_locations = get_nav_menu_locations();
	$mega_menu_id = isset( $menu_locations['mega-menu'] ) ? $menu_locations['mega-menu'] : null;
	
	if ( ! $mega_menu_id ) {
		return false;
	}
	
	// Получаем все пункты меню
	$menu_items = wp_get_nav_menu_items( $mega_menu_id );
	if ( ! $menu_items ) {
		return false;
	}
	
	// Получаем маппинг описаний
	$descriptions_map = bookle_get_mega_menu_descriptions();
	
	$updated_count = 0;
	
	foreach ( $menu_items as $item ) {
		// Проверяем, есть ли уже описание
		$current_description = get_post_meta( $item->ID, '_menu_item_description', true );
		
		// Если описания нет, добавляем его
		if ( empty( $current_description ) ) {
			$item_title = $item->title;
			
			// Ищем описание по названию пункта
			if ( isset( $descriptions_map[ $item_title ] ) ) {
				$description = $descriptions_map[ $item_title ];
				
				// Сохраняем описание в мета-поле
				update_post_meta( $item->ID, '_menu_item_description', $description );
				
				// Также обновляем через wp_update_nav_menu_item для полной синхронизации
				$menu_item_data = array(
					'menu-item-db-id'       => $item->ID,
					'menu-item-object-id'   => $item->object_id,
					'menu-item-object'      => $item->object,
					'menu-item-parent-id'   => $item->menu_item_parent,
					'menu-item-position'    => $item->menu_order,
					'menu-item-type'        => $item->type,
					'menu-item-title'       => $item->title,
					'menu-item-url'         => $item->url,
					'menu-item-description' => $description,
					'menu-item-attr-title'  => $item->attr_title,
					'menu-item-target'      => $item->target,
					'menu-item-classes'     => implode( ' ', $item->classes ),
					'menu-item-xfn'         => $item->xfn,
					'menu-item-status'      => 'publish',
				);
				
				wp_update_nav_menu_item( $mega_menu_id, $item->ID, $menu_item_data );
				$updated_count++;
			}
		}
	}
	
	return $updated_count;
}

/**
 * Автоматически заполнить описания при загрузке админ-панели
 * Выполняется один раз в день или при запросе
 */
function bookle_auto_fill_mega_menu_descriptions() {
	// Проверяем, не выполняли ли мы это сегодня (или если запрошено принудительно)
	$transient_key = 'bookle_mega_menu_descriptions_filled';
	$force_update = isset( $_GET['bookle_fill_descriptions'] ) && current_user_can( 'manage_options' );
	$last_filled = get_transient( $transient_key );
	
	if ( $last_filled === false || $force_update ) {
		$updated = bookle_fill_mega_menu_descriptions();
		
		// Сохраняем, что выполнили проверку (на 24 часа)
		set_transient( $transient_key, time(), DAY_IN_SECONDS );
		
		// Показываем уведомление администратору
		if ( $updated > 0 && current_user_can( 'manage_options' ) ) {
			add_action( 'admin_notices', function() use ( $updated ) {
				?>
				<div class="notice notice-success is-dismissible">
					<p><strong>Мега-меню:</strong> Автоматически добавлено <?php echo esc_html( $updated ); ?> описаний к пунктам меню.</p>
				</div>
				<?php
			} );
		} elseif ( $updated === 0 && $force_update ) {
			add_action( 'admin_notices', function() {
				?>
				<div class="notice notice-info is-dismissible">
					<p><strong>Мега-меню:</strong> Все описания уже заполнены.</p>
				</div>
				<?php
			} );
		}
	}
}
add_action( 'admin_init', 'bookle_auto_fill_mega_menu_descriptions' );

// Автоматическое заполнение описаний выполняется через bookle_auto_fill_mega_menu_descriptions

/**
 * Изменить URL пунктов меню "Каталог" на /shop
 * 
 * @param array $items Массив объектов пунктов меню
 * @param object $args Аргументы меню
 * @return array
 */
function bookle_set_catalog_menu_url( $items, $args ) {
	if ( empty( $items ) || ! is_array( $items ) ) {
		return $items;
	}
	
	foreach ( $items as $item ) {
		// Проверяем название пункта меню (case-insensitive)
		$title = isset( $item->title ) ? $item->title : '';
		$title_lower = mb_strtolower( $title, 'UTF-8' );
		
		// Если название содержит "каталог", меняем URL на /shop
		if ( mb_strpos( $title_lower, 'каталог' ) !== false || mb_strpos( $title_lower, 'catalog' ) !== false ) {
			// Получаем базовый URL сайта и формируем URL для /shop
			$shop_url = home_url( '/shop' );
			
			// Устанавливаем новый URL
			$item->url = $shop_url;
			
			// Также обновляем в объекте WordPress, если доступен
			if ( isset( $item->ID ) ) {
				update_post_meta( $item->ID, '_menu_item_url', $shop_url );
			}
		}
	}
	
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'bookle_set_catalog_menu_url', 10, 2 );

/**
 * Изменить URL пунктов меню "Каталог" для Timber меню
 * 
 * @param array $items Массив объектов пунктов меню Timber
 * @param object $menu Объект меню Timber
 * @return array
 */
function bookle_set_catalog_menu_url_timber( $items, $menu ) {
	if ( empty( $items ) || ! is_array( $items ) ) {
		return $items;
	}
	
	foreach ( $items as $item ) {
		// Проверяем название пункта меню (case-insensitive)
		$title = isset( $item->title ) ? $item->title : '';
		$title_lower = mb_strtolower( $title, 'UTF-8' );
		
		// Если название содержит "каталог", меняем URL на /shop
		if ( mb_strpos( $title_lower, 'каталог' ) !== false || mb_strpos( $title_lower, 'catalog' ) !== false ) {
			// Получаем базовый URL сайта и формируем URL для /shop
			$shop_url = home_url( '/shop' );
			
			// Устанавливаем новый URL
			$item->url = $shop_url;
		}
	}
	
	return $items;
}
add_filter( 'timber/menu/item_objects', 'bookle_set_catalog_menu_url_timber', 10, 2 );

