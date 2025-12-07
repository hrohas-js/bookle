<?php
/**
 * Functions which enhance the theme by hooking into WordPress
 *
 * @package bookle
 */

/**
 * Adds custom classes to the array of body classes.
 *
 * @param array $classes Classes for the body element.
 * @return array
 */
function bookle_body_classes( $classes ) {
	// Adds a class of hfeed to non-singular pages.
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	// Adds a class of no-sidebar when there is no sidebar present.
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'bookle_body_classes' );

/**
 * Add a pingback url auto-discovery header for single posts, pages, or attachments.
 */
function bookle_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'bookle_pingback_header' );

/**
 * Конвертировать цвет в hex формат для Twig
 * Поддерживает rgb(r, g, b) → #RRGGBB
 * 
 * @param string $color - Цвет в любом формате (hex, rgb)
 * @return string|null Hex цвет в формате #RRGGBB или null
 */
function bookle_to_hex( $color ) {
	if ( empty( $color ) || ! is_string( $color ) ) {
		return null;
	}

	$color = trim( $color );

	// Проверяем формат rgb(r, g, b)
	if ( preg_match( '/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/', $color, $matches ) ) {
		$r = str_pad( dechex( (int) $matches[1] ), 2, '0', STR_PAD_LEFT );
		$g = str_pad( dechex( (int) $matches[2] ), 2, '0', STR_PAD_LEFT );
		$b = str_pad( dechex( (int) $matches[3] ), 2, '0', STR_PAD_LEFT );
		return '#' . strtoupper( $r . $g . $b );
	}

	// Если уже hex, возвращаем как есть (в верхнем регистре)
	if ( preg_match( '/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', $color ) ) {
		return strtoupper( $color );
	}

	return $color;
}

/**
 * Добавить кастомные Twig фильтры
 */
add_filter( 'timber/twig', function( $twig ) {
	// Проверяем, что TwigFilter доступен и метод addFilter существует
	if ( method_exists( $twig, 'addFilter' ) ) {
		// Пробуем использовать Twig\TwigFilter если доступен
		if ( class_exists( '\Twig\TwigFilter' ) ) {
			try {
				$twig->addFilter( new \Twig\TwigFilter( 'toHex', 'bookle_to_hex' ) );
			} catch ( \Exception $e ) {
				// Если не удалось добавить фильтр, просто игнорируем ошибку
				// error_log может быть отключен, поэтому используем условную проверку
				if ( function_exists( 'error_log' ) ) {
					error_log( 'Bookle: Не удалось добавить Twig фильтр toHex: ' . $e->getMessage() );
				}
			}
		}
	}
	return $twig;
} );

/**
 * КРИТИЧНО: Фильтр для переопределения значения color ДО загрузки мета-полей
 * Это предотвращает перезапись product->color значением из мета-полей WordPress
 * Используем новый фильтр timber/post/pre_meta (вместо устаревшего timber_post_get_meta_pre)
 */
add_filter( 'timber/post/pre_meta', function( $post_meta, $post_id, $post ) {
	// Если это запрос мета-полей для товара и у объекта уже установлено свойство color
	// (через bookle_prepare_product_data), переопределяем значение в массиве мета-полей
	if ( isset( $post->color ) && ! empty( $post->color ) && property_exists( $post, 'color' ) ) {
		// Инициализируем массив, если он пустой
		if ( ! is_array( $post_meta ) ) {
			$post_meta = array();
		}
		// Переопределяем значение color в массиве мета-полей
		$post_meta['color'] = $post->color;
	}
	return $post_meta;
}, 10, 3 );

/**
 * Обратная совместимость: старый фильтр (deprecated, но может использоваться)
 * ВАЖНО: Отключен, чтобы убрать предупреждения. Используется только новый фильтр timber/post/pre_meta
 */
// add_filter( 'timber_post_get_meta_pre', function( $post_meta, $post_id, $post ) {
// 	// Если это запрос мета-полей для товара и у объекта уже установлено свойство color
// 	// (через bookle_prepare_product_data), переопределяем значение в массиве мета-полей
// 	if ( isset( $post->color ) && ! empty( $post->color ) && property_exists( $post, 'color' ) ) {
// 		// Инициализируем массив, если он пустой
// 		if ( ! is_array( $post_meta ) ) {
// 			$post_meta = array();
// 		}
// 		// Переопределяем значение color в массиве мета-полей
// 		$post_meta['color'] = $post->color;
// 	}
// 	return $post_meta;
// }, 10, 3 );

/**
 * Дополнительный фильтр для переопределения значения color в массиве мета-полей ПОСЛЕ загрузки
 * ВАЖНО: Используем новый фильтр timber/post/meta вместо устаревшего timber_post_get_meta
 */
add_filter( 'timber/post/meta', function( $post_meta, $post_id, $post ) {
	// Если у объекта уже установлено свойство color (через bookle_prepare_product_data),
	// переопределяем значение в массиве мета-полей, чтобы оно не перезаписывало установленное значение
	if ( isset( $post->color ) && ! empty( $post->color ) && property_exists( $post, 'color' ) ) {
		// Инициализируем массив, если он пустой
		if ( ! is_array( $post_meta ) ) {
			$post_meta = array();
		}
		// Переопределяем значение color в массиве мета-полей
		$post_meta['color'] = $post->color;
		// Также устанавливаем в массив custom для совместимости
		if ( property_exists( $post, 'custom' ) && is_array( $post->custom ) ) {
			$post->custom['color'] = $post->color;
		}
	}
	return $post_meta;
}, 10, 3 );

/**
 * Дополнительный фильтр для переопределения значения color при обращении через get_field()
 * ВАЖНО: Используем новый фильтр timber/post/meta вместо устаревшего timber_post_get_meta_field
 */
// Отключен, так как новый фильтр timber/post/meta обрабатывает это автоматически
// add_filter( 'timber_post_get_meta_field', function( $value, $post_id, $field_name, $post ) {
// 	// Если запрашивается поле 'color' и у объекта уже установлено свойство color
// 	// (установлено через bookle_prepare_product_data), возвращаем его вместо значения из мета-полей
// 	if ( $field_name === 'color' && isset( $post->color ) && ! empty( $post->color ) && property_exists( $post, 'color' ) ) {
// 		return $post->color;
// 	}
// 	return $value;
// }, 10, 4 );

/**
 * КРИТИЧНО: Фильтр для переопределения результата метода meta() для поля 'color'
 * Это предотвращает перезапись свойства color при обращении через __get()
 */
add_filter( 'timber/post/meta', function( $value, $field_name, $post ) {
	// Если запрашивается поле 'color' и у объекта уже установлено свойство color
	// (установлено через bookle_prepare_product_data), возвращаем его вместо значения из мета-полей
	if ( $field_name === 'color' && isset( $post->color ) && ! empty( $post->color ) && property_exists( $post, 'color' ) ) {
		return $post->color;
	}
	return $value;
}, 10, 3 );

/**
 * КРИТИЧНО: Фильтр для переопределения результата метода meta() для поля 'product_color'
 * Это предотвращает перезапись свойства product_color при обращении через __get()
 */
add_filter( 'timber/post/meta', function( $value, $field_name, $post ) {
	// Если запрашивается поле 'product_color' и у объекта уже установлено свойство product_color
	// (установлено через bookle_prepare_product_data), возвращаем его вместо значения из мета-полей
	if ( $field_name === 'product_color' && isset( $post->product_color ) && ! empty( $post->product_color ) && property_exists( $post, 'product_color' ) ) {
		// Используем get_object_vars для получения свойства напрямую, минуя __get()
		$product_vars = get_object_vars( $post );
		if ( isset( $product_vars['product_color'] ) ) {
			return $product_vars['product_color'];
		}
		return $post->product_color;
	}
	return $value;
}, 10, 3 );
