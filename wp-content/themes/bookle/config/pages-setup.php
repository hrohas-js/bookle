<?php
/**
 * Pages Setup Configuration
 *
 * Automatically creates required pages if they don't exist.
 * Pages are created on theme activation and can be managed from WordPress admin.
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create required pages if they don't exist
 */
function bookle_create_required_pages() {
	// Define required pages with their titles
	$required_pages = array(
		'glavnaya'    => array(
			'title'   => 'Главная',
			'content' => 'Добро пожаловать в мир минималистичного дизайна',
		),
		'o-nas'       => array(
			'title'   => 'О нас',
			'content' => 'История создания нашего бренда',
		),
		'kontakty'    => array(
			'title'   => 'Контакты',
			'content' => 'Свяжитесь с нашей командой',
		),
		'korzina'     => array(
			'title'   => 'Корзина',
			'content' => 'Ваши избранные товары',
		),
		'dostavka'    => array(
			'title'   => 'Доставка',
			'content' => 'Условия быстрой и надежной доставки',
		),
		'vozvrat'     => array(
			'title'   => 'Возврат',
			'content' => 'Простой процесс возврата товаров',
		),
		'garantii'    => array(
			'title'   => 'Гарантии',
			'content' => 'Качество и надежность каждого предмета',
		),
		'lazy-image-demo' => array(
			'title'   => 'Lazy Image Demo',
			'content' => 'Демонстрационная страница для компонента lazy-image с эффектом shimmer',
			'template' => 'page-lazy-image-demo.php',
		),
	);

	// Check if pages were already created (to avoid recreating on every page load)
	$pages_created = get_option( 'bookle_pages_created', false );
	$pages_created_count = 0;

	if ( $pages_created ) {
		// Pages were already created, just verify they still exist
		foreach ( $required_pages as $slug => $page_data ) {
			$page = get_page_by_path( $slug );
			// Also check by title for "Главная" page
			if ( ! $page && $page_data['title'] === 'Главная' ) {
				global $wpdb;
				$page_by_title = $wpdb->get_var( $wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} 
					WHERE post_type = 'page' 
					AND post_title = %s 
					AND post_status != 'trash' 
					AND post_status != 'inherit'
					LIMIT 1",
					'Главная'
				) );
				if ( $page_by_title ) {
					$page = get_post( $page_by_title );
				}
			}
			
			if ( ! $page ) {
				// Page was deleted, recreate it
				// For "Главная" page, create directly to bypass the check
				if ( $page_data['title'] === 'Главная' ) {
					$page_id = wp_insert_post( array(
						'post_title'   => $page_data['title'],
						'post_content' => $page_data['content'],
						'post_status'  => 'publish',
						'post_type'    => 'page',
						'post_name'    => $slug,
						'post_author'  => 1,
					) );
					if ( $page_id && ! is_wp_error( $page_id ) ) {
						$pages_created_count++;
						// Trigger menu description update
						if ( function_exists( 'bookle_fill_mega_menu_descriptions' ) ) {
							delete_transient( 'bookle_mega_menu_descriptions_filled' );
							bookle_fill_mega_menu_descriptions();
						}
					}
				} else {
					if ( bookle_create_page( $slug, $page_data ) ) {
						$pages_created_count++;
					}
				}
			}
		}
		if ( $pages_created_count > 0 ) {
			add_action( 'admin_notices', 'bookle_pages_created_notice' );
		}
		return;
	}

	// Create all pages
	foreach ( $required_pages as $slug => $page_data ) {
		if ( bookle_create_page( $slug, $page_data ) ) {
			$pages_created_count++;
		}
	}

	// Mark pages as created
	if ( $pages_created_count > 0 ) {
		update_option( 'bookle_pages_created', true );
		add_action( 'admin_notices', 'bookle_pages_created_notice' );
	}
}

/**
 * Show admin notice when pages are created
 */
function bookle_pages_created_notice() {
	?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Необходимые страницы были успешно созданы. Вы можете найти их в разделе "Страницы" в админ-панели.', 'bookle' ); ?></p>
	</div>
	<?php
}

/**
 * Create a single page
 *
 * @param string $slug Page slug.
 * @param array  $page_data Page data (title, content).
 */
function bookle_create_page( $slug, $page_data ) {
	// Special handling for "Главная" page - check if one already exists
	if ( $slug === 'glavnaya' || $page_data['title'] === 'Главная' ) {
		// Check if a "Главная" page already exists (by title)
		global $wpdb;
		$existing_glavnaya = $wpdb->get_var( $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} 
			WHERE post_type = 'page' 
			AND post_title = %s 
			AND post_status != 'trash' 
			AND post_status != 'inherit'
			LIMIT 1",
			'Главная'
		) );

		if ( $existing_glavnaya ) {
			// A "Главная" page already exists, don't create another one
			return false;
		}
	}

	// Check if page already exists by slug
	$page = get_page_by_path( $slug );

	if ( ! $page ) {
		// Create the page
		$page_data_array = array(
			'post_title'   => $page_data['title'],
			'post_content' => $page_data['content'],
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_name'    => $slug,
			'post_author'  => 1,
		);

		$page_id = wp_insert_post( $page_data_array );

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			// Set page template if specified
			if ( ! empty( $page_data['template'] ) ) {
				update_post_meta( $page_id, '_wp_page_template', $page_data['template'] );
			}
			
			// Page created successfully
			return $page_id;
		}
	} else {
		// Page exists, but check if template needs to be updated
		if ( ! empty( $page_data['template'] ) ) {
			$current_template = get_post_meta( $page->ID, '_wp_page_template', true );
			if ( $current_template !== $page_data['template'] ) {
				update_post_meta( $page->ID, '_wp_page_template', $page_data['template'] );
			}
		}
	}

	return false;
}

// Create pages on theme activation
add_action( 'after_switch_theme', 'bookle_create_required_pages' );

// Check and create pages on admin init (once per day)
add_action( 'admin_init', function() {
	$last_check = get_transient( 'bookle_pages_check' );
	if ( false === $last_check ) {
		bookle_create_required_pages();
		set_transient( 'bookle_pages_check', true, DAY_IN_SECONDS );
	}
}, 10 );

