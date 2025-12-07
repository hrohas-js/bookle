<?php
/**
 * Create WooCommerce Product Categories with Images
 * 
 * This script creates product categories and assigns images to them.
 * Run this once via WP-CLI or add to functions.php temporarily.
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create product categories with images
 * 
 * @return void
 */
function bookle_create_product_categories() {
	// Check if WooCommerce is active
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Required WordPress functions for media handling
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// Categories to create
	$categories = array(
		'Аксессуары' => 'Аксессуары.webp',
		'Дизайнерские диваны' => 'Дизайнерские-диваны.webp',
		'Кресла' => 'Кресла.webp',
		'Кровати' => 'Кровати.webp',
		'Модульные нераскладные диваны' => 'Модульные-нераскладные-диваны.webp',
		'Пуфики и банкетки' => 'Пуфики-и-банкетки.webp',
		'Раскладные диваны' => 'Раскладные-диваны.webp',
		'Стулья' => 'Стулья.webp',
	);

	$theme_dir = get_template_directory();
	$images_dir = $theme_dir . '/tempCategory/';

	foreach ( $categories as $category_name => $image_filename ) {
		// Check if category already exists
		$term = get_term_by( 'name', $category_name, 'product_cat' );
		
		if ( $term ) {
			$term_id = $term->term_id;
		} else {
			// Create category
			$term_result = wp_insert_term(
				$category_name,
				'product_cat',
				array(
					'description' => '',
					'slug'        => sanitize_title( $category_name ),
				)
			);

			if ( is_wp_error( $term_result ) ) {
				continue;
			}

			$term_id = $term_result['term_id'];
		}

		// Upload and assign image
		$image_path = $images_dir . $image_filename;
		
		if ( ! file_exists( $image_path ) ) {
			continue;
		}

		// Check if category already has an image
		$existing_thumbnail_id = get_term_meta( $term_id, 'thumbnail_id', true );
		
		// If category already has a valid image, skip
		if ( $existing_thumbnail_id && wp_attachment_is_image( $existing_thumbnail_id ) ) {
			continue;
		}

		// Read file contents
		$file_contents = file_get_contents( $image_path );
		
		if ( false === $file_contents ) {
			continue;
		}

		// Upload image using wp_upload_bits
		$upload = wp_upload_bits( $image_filename, null, $file_contents );

		if ( ! empty( $upload['error'] ) ) {
			continue;
		}

		// Get file type
		$filetype = wp_check_filetype( basename( $upload['file'] ), null );
		$image_title = preg_replace( '/\.[^.]+$/', '', $category_name );

		// Prepare attachment data
		$attachment = array(
			'guid'           => $upload['url'],
			'post_mime_type' => $filetype['type'],
			'post_title'     => $image_title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		// Insert attachment
		$attachment_id = wp_insert_attachment( $attachment, $upload['file'] );

		if ( ! is_wp_error( $attachment_id ) ) {
			// Generate attachment metadata
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
		} else {
			continue;
		}

		// Assign image to category
		if ( $attachment_id ) {
			update_term_meta( $term_id, 'thumbnail_id', $attachment_id );
		}
	}
}

// Hook to run on theme activation or manually call this function
// Uncomment the line below to run automatically on theme activation:
// add_action( 'after_switch_theme', 'bookle_create_product_categories' );

/**
 * Force add images to existing categories
 * This function will add images to categories even if they already exist
 */
function bookle_force_add_category_images() {
	// Check if WooCommerce is active
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Required WordPress functions for media handling
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// Categories and their images
	$categories = array(
		'Аксессуары' => 'Аксессуары.webp',
		'Дизайнерские диваны' => 'Дизайнерские-диваны.webp',
		'Кресла' => 'Кресла.webp',
		'Кровати' => 'Кровати.webp',
		'Модульные нераскладные диваны' => 'Модульные-нераскладные-диваны.webp',
		'Пуфики и банкетки' => 'Пуфики-и-банкетки.webp',
		'Раскладные диваны' => 'Раскладные-диваны.webp',
		'Стулья' => 'Стулья.webp',
	);

	$theme_dir = get_template_directory();
	$images_dir = $theme_dir . '/tempCategory/';

	foreach ( $categories as $category_name => $image_filename ) {
		// Find category
		$term = get_term_by( 'name', $category_name, 'product_cat' );
		
		if ( ! $term ) {
			continue; // Category doesn't exist, skip
		}

		$term_id = $term->term_id;
		
		// Check if category already has a valid image
		$existing_thumbnail_id = get_term_meta( $term_id, 'thumbnail_id', true );
		if ( $existing_thumbnail_id && wp_attachment_is_image( $existing_thumbnail_id ) ) {
			continue; // Already has image, skip
		}

		// Upload and assign image
		$image_path = $images_dir . $image_filename;
		
		if ( ! file_exists( $image_path ) ) {
			continue;
		}

		// Read file contents
		$file_contents = file_get_contents( $image_path );
		
		if ( false === $file_contents ) {
			continue;
		}

		// Upload image using wp_upload_bits
		$upload = wp_upload_bits( $image_filename, null, $file_contents );

		if ( ! empty( $upload['error'] ) ) {
			continue;
		}

		// Get file type
		$filetype = wp_check_filetype( basename( $upload['file'] ), null );
		$image_title = preg_replace( '/\.[^.]+$/', '', $category_name );

		// Prepare attachment data
		$attachment = array(
			'guid'           => $upload['url'],
			'post_mime_type' => $filetype['type'],
			'post_title'     => $image_title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		// Insert attachment
		$attachment_id = wp_insert_attachment( $attachment, $upload['file'] );

		if ( ! is_wp_error( $attachment_id ) ) {
			// Generate attachment metadata
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
			
			// Assign image to category
			update_term_meta( $term_id, 'thumbnail_id', $attachment_id );
		}
	}
}

// Автоматическое создание категорий отключено
// Используйте страницу "Инструменты → Создать категории" для ручного создания

// Уведомление о необходимости создания категорий отключено
// Используйте страницу "Инструменты → Создать категории" для ручного создания

/**
 * Add admin page for creating categories
 */
function bookle_add_product_categories_admin_page() {
	add_submenu_page(
		'tools.php',
		__( 'Создать категории товаров', 'bookle' ),
		__( 'Создать категории', 'bookle' ),
		'manage_options',
		'bookle-create-categories',
		'bookle_product_categories_admin_page'
	);
}
add_action( 'admin_menu', 'bookle_add_product_categories_admin_page' );

/**
 * Admin page callback
 */
function bookle_product_categories_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_GET['bookle_force_update_images'] ) && check_admin_referer( 'bookle_force_update_images' ) ) {
		// Force update: delete transients and recreate
		delete_transient( 'bookle_categories_creation_attempted' );
		delete_transient( 'bookle_category_images_added' );
		bookle_create_product_categories();
		bookle_force_add_category_images();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Создать категории товаров', 'bookle' ); ?></h1>
			<div class="notice notice-success">
				<p><?php esc_html_e( 'Изображения категорий успешно обновлены!', 'bookle' ); ?></p>
			</div>
			<p><a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ); ?>" class="button">
				<?php esc_html_e( 'Просмотреть категории', 'bookle' ); ?>
			</a></p>
		</div>
		<?php
		return;
	}

	if ( isset( $_GET['bookle_create_categories'] ) && check_admin_referer( 'bookle_create_categories' ) ) {
		bookle_create_product_categories();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Создать категории товаров', 'bookle' ); ?></h1>
			<div class="notice notice-success">
				<p><?php esc_html_e( 'Категории товаров успешно созданы!', 'bookle' ); ?></p>
			</div>
			<p><a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) ); ?>" class="button">
				<?php esc_html_e( 'Просмотреть категории', 'bookle' ); ?>
			</a></p>
		</div>
		<?php
		return;
	}

	$create_url = wp_nonce_url( admin_url( 'tools.php?page=bookle-create-categories&bookle_create_categories=1' ), 'bookle_create_categories' );
	$force_update_url = wp_nonce_url( admin_url( 'tools.php?page=bookle-create-categories&bookle_force_update_images=1' ), 'bookle_force_update_images' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Создать категории товаров', 'bookle' ); ?></h1>
		<p><?php esc_html_e( 'Этот инструмент создаст категории товаров WooCommerce и загрузит изображения для них из папки tempCategory.', 'bookle' ); ?></p>
		<p>
			<a href="<?php echo esc_url( $create_url ); ?>" class="button button-primary button-large">
				<?php esc_html_e( 'Создать/Обновить категории', 'bookle' ); ?>
			</a>
			<a href="<?php echo esc_url( $force_update_url ); ?>" class="button button-secondary" style="margin-left: 10px;">
				<?php esc_html_e( 'Принудительно обновить изображения', 'bookle' ); ?>
			</a>
		</p>
	</div>
	<?php
}

