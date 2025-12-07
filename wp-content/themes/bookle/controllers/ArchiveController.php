<?php
/**
 * Archive Controller
 *
 * Handles archive pages (category, tag, date, author, etc.).
 *
 * @package bookle
 */

namespace Bookle\Controllers;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ArchiveController class
 */
class ArchiveController {

	/**
	 * Initial products per page for infinite scroll (3 pages of 16)
	 */
	const INITIAL_PRODUCTS_PER_PAGE = 48;

	/**
	 * Default maximum price for price filter
	 */
	const DEFAULT_MAX_PRICE = 100000;

	/**
	 * Misc category slug to exclude
	 */
	const MISC_CATEGORY_SLUG = 'misc';

	/**
	 * Render archive page
	 */
	public static function render() {
		if ( ! class_exists( '\Timber\Timber' ) ) {
			echo '<p>Timber is not activated. Please run: composer install</p>';
			return;
		}

		// Handle product category redirect to /shop
		self::handle_product_category_redirect();

		// Prepare base context
		$context = Timber::context();

		// Determine if this is a product archive and get template
		$template_data = self::determine_template();
		$template = $template_data['template'];
		$is_product_archive = $template_data['is_product_archive'];

		// Prepare context based on archive type
		if ( $is_product_archive ) {
			$context = self::prepare_product_archive_context( $context );
		} else {
			$context = self::prepare_standard_archive_context( $context );
		}

		// Log debug information
		self::log_debug_info( $template, $is_product_archive, $context );

		// Render Twig template
		Timber::render( $template, $context );
	}

	/**
	 * Handle redirect from product category pages to /shop
	 */
	private static function handle_product_category_redirect() {
		if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
			return;
		}

		$current_category = get_queried_object();
		if ( ! $current_category || empty( $current_category->slug ) ) {
			return;
		}

		$shop_url = self::get_shop_url();
		if ( $shop_url ) {
			$redirect_url = add_query_arg( 'product_cat', $current_category->slug, $shop_url );
			wp_safe_redirect( $redirect_url, 301 );
			exit;
		}
	}

	/**
	 * Get shop page URL
	 *
	 * @return string|false Shop URL or false on failure
	 */
	private static function get_shop_url() {
		$shop_page_id = self::get_shop_page_id();
		if ( $shop_page_id > 0 ) {
			return get_permalink( $shop_page_id );
		}

		return get_post_type_archive_link( 'product' );
	}

	/**
	 * Get WooCommerce shop page ID
	 *
	 * @return int Shop page ID or 0 if not found
	 */
	private static function get_shop_page_id() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return 0;
		}

		return wc_get_page_id( 'shop' );
	}

	/**
	 * Determine template and archive type
	 *
	 * @return array Array with 'template' and 'is_product_archive' keys
	 */
	private static function determine_template() {
		$template = 'archive.twig';
		$is_product_archive = false;
		$shop_page_id = self::get_shop_page_id();

		// Check by page ID first (most reliable)
		if ( $shop_page_id > 0 && self::is_shop_by_page_id( $shop_page_id ) ) {
			$template = 'catalog.twig';
			$is_product_archive = true;
			self::set_woocommerce_query_flags( $shop_page_id );
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$template = 'catalog.twig';
			$is_product_archive = true;
		} elseif ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			$template = 'catalog.twig';
			$is_product_archive = true;
		} elseif ( is_post_type_archive( 'product' ) ) {
			$template = 'catalog.twig';
			$is_product_archive = true;
		} elseif ( self::is_shop_by_url() ) {
			$template = 'catalog.twig';
			$is_product_archive = true;
			if ( $shop_page_id > 0 ) {
				self::set_woocommerce_query_flags( $shop_page_id, true );
			}
		}

		return array(
			'template'          => $template,
			'is_product_archive' => $is_product_archive,
		);
	}

	/**
	 * Check if current page is shop by page ID
	 *
	 * @param int $shop_page_id Shop page ID
	 * @return bool True if shop page by ID
	 */
	private static function is_shop_by_page_id( $shop_page_id ) {
		global $wp_query;
		$queried_object_id = get_queried_object_id();

		return $queried_object_id === $shop_page_id
			|| ( isset( $wp_query->query_vars['page_id'] ) && $wp_query->query_vars['page_id'] === $shop_page_id );
	}

	/**
	 * Check if current page is shop by URL
	 *
	 * @return bool True if URL contains /shop
	 */
	private static function is_shop_by_url() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
		$request_path = parse_url( $request_uri, PHP_URL_PATH );

		return strpos( $request_path, '/shop' ) !== false || strpos( $request_uri, '/shop' ) !== false;
	}

	/**
	 * Set WooCommerce query flags
	 *
	 * @param int  $shop_page_id Shop page ID
	 * @param bool $set_queried_object Whether to set queried object
	 */
	private static function set_woocommerce_query_flags( $shop_page_id, $set_queried_object = false ) {
		global $wp_query;
		$wp_query->is_shop = true;
		$wp_query->is_archive = true;
		$wp_query->is_post_type_archive = true;
		$wp_query->is_page = false;

		if ( $set_queried_object ) {
			$wp_query->queried_object = get_post( $shop_page_id );
			$wp_query->queried_object_id = $shop_page_id;
		}
	}

	/**
	 * Get categories to exclude (misc category)
	 *
	 * @return array Array of category term IDs to exclude
	 */
	private static function get_exclude_categories() {
		$misc_category = get_term_by( 'slug', self::MISC_CATEGORY_SLUG, 'product_cat' );
		if ( ! $misc_category ) {
			return array();
		}

		return array( $misc_category->term_id );
	}

	/**
	 * Get selected categories from request
	 *
	 * @return array Array with 'current_category' and 'selected_category_ids' keys
	 */
	private static function get_selected_categories() {
		$current_category = null;
		$selected_category_ids = array();

		// Support multiple category selection via category_ids
		if ( isset( $_GET['category_ids'] ) ) {
			$category_ids_string = sanitize_text_field( $_GET['category_ids'] );
			$category_ids_array = explode( ',', $category_ids_string );
			$selected_category_ids = array_filter(
				array_map( 'intval', $category_ids_array ),
				function( $id ) {
					return $id > 0;
				}
			);

			// If only one category selected, use it as current_category
			if ( count( $selected_category_ids ) === 1 ) {
				$current_category = get_term( reset( $selected_category_ids ), 'product_cat' );
			}
		} elseif ( isset( $_GET['product_cat'] ) ) {
			$category_slug = sanitize_text_field( $_GET['product_cat'] );
			$current_category = get_term_by( 'slug', $category_slug, 'product_cat' );
		}

		return array(
			'current_category'     => $current_category,
			'selected_category_ids' => $selected_category_ids,
		);
	}

	/**
	 * Build tax query for product filtering
	 *
	 * @param array $selected_category_ids Selected category IDs
	 * @param object|null $current_category Current category object
	 * @param array $exclude_categories Categories to exclude
	 * @return array Tax query array
	 */
	private static function build_tax_query( $selected_category_ids, $current_category, $exclude_categories ) {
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
		if ( ! empty( $selected_category_ids ) ) {
			// Multiple selection: use IN logic (OR)
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $selected_category_ids,
				'operator' => 'IN',
			);
		} elseif ( $current_category ) {
			// Single selection
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $current_category->term_id,
			);
		}

		return $tax_query;
	}

	/**
	 * Prepare context for product archive (catalog)
	 *
	 * @param array $context Base context
	 * @return array Prepared context
	 */
	private static function prepare_product_archive_context( $context ) {
		// Check if WBFF Filter Engine is available
		if ( ! class_exists( 'WBFF_Filter_Engine' ) ) {
			// Fallback to old logic if WBFF is not available
			return self::prepare_product_archive_context_legacy( $context );
		}

		// Get category information
		$category_data = self::get_selected_categories();
		$current_category = $category_data['current_category'];
		$selected_category_ids = $category_data['selected_category_ids'];

		// Get selected colors from URL
		$selected_colors = self::get_selected_colors();
		
		// Определяем primary_selected_color (первый цвет) и selected_color_slugs (весь массив)
		$primary_selected_color = ! empty( $selected_colors ) && is_array( $selected_colors ) 
			? $selected_colors[0] 
			: ( ! empty( $selected_colors ) && is_string( $selected_colors ) 
				? $selected_colors 
				: null );
		$selected_color_slugs = is_array( $selected_colors ) ? $selected_colors : ( ! empty( $selected_colors ) ? array( $selected_colors ) : array() );

		// Get price parameters from URL
		$current_min_price = isset( $_GET['min_price'] ) ? intval( $_GET['min_price'] ) : null;
		$current_max_price = isset( $_GET['max_price'] ) ? intval( $_GET['max_price'] ) : null;

		// Get sort order
		$sort_by = self::get_sort_order();

		// Initialize WBFF Filter Engine
		$engine = new \WBFF_Filter_Engine();

		// Query products using WBFF
		$result = $engine->query( array(
			'category_ids' => $selected_category_ids,
			'colors'       => $selected_colors,
			'min_price'    => $current_min_price,
			'max_price'    => $current_max_price,
			'sort_by'      => $sort_by,
			'paged'        => get_query_var( 'paged' ) ?: 1,
			'limit'        => self::INITIAL_PRODUCTS_PER_PAGE,
		) );

		$products = $result['products'];
		$facets = $result['facets'];
		$price_range = $result['price_range'];

		// КРИТИЧНО: Прогоняем каждый товар через bookle_prepare_product_data
		// с учетом выбранного цвета из фильтра
		$prepared_products = array();
		if ( function_exists( 'bookle_prepare_product_data' ) ) {
			foreach ( $products as $key => $product ) {
				$prepared_products[ $key ] = bookle_prepare_product_data( $product, $primary_selected_color );
			}
		} else {
			$prepared_products = $products;
		}

		// Set products (используем подготовленные товары)
		$context['posts'] = $prepared_products;

		// Convert facets to format compatible with existing Twig templates
		// Categories
		$context['categories'] = array();
		if ( ! empty( $facets['categories'] ) ) {
			foreach ( $facets['categories'] as $facet_cat ) {
				$term = get_term( $facet_cat['id'], 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$context['categories'][] = $term;
				}
			}
		}

		$context['current_category'] = $current_category;
		$context['selected_category_ids'] = $selected_category_ids;

		// Price range
		$context['min_price'] = $price_range['min'];
		$context['max_price'] = $price_range['max'];
		$context['current_min_price'] = $current_min_price !== null ? $current_min_price : $price_range['min'];
		$context['current_max_price'] = $current_max_price !== null ? $current_max_price : $price_range['max'];

		// PATCH: Всегда получаем ВСЕ цвета категории, независимо от фильтров
		// Это нужно, чтобы после перезагрузки страницы с ?colors=... отображались все цвета,
		// а не только выбранные. Facets содержат только цвета отфильтрованных товаров.
		$context['colors'] = self::get_product_colors( $selected_category_ids, $current_category, array() );

		$context['selected_colors'] = $selected_colors;

		// Get shop URL
		$context['shop_url'] = self::get_shop_url();

		// Set title and description
		if ( $current_category ) {
			$context['title'] = $current_category->name;
			$context['description'] = $current_category->description;
		} else {
			// For shop page, use page title instead of archive title
			$context['title'] = self::get_shop_page_title();
			$context['description'] = self::get_shop_page_description();
		}

		// Store facets for potential future use
		$context['facets'] = $facets;

		return $context;
	}

	/**
	 * Legacy method for preparing product archive context (fallback)
	 *
	 * @param array $context Base context
	 * @return array Prepared context
	 */
	private static function prepare_product_archive_context_legacy( $context ) {
		// Get category information
		$category_data = self::get_selected_categories();
		$current_category = $category_data['current_category'];
		$selected_category_ids = $category_data['selected_category_ids'];

		// Get categories to exclude
		$exclude_categories = self::get_exclude_categories();

		// Build query args
		$query_args = array(
			'post_type'      => 'product',
			'posts_per_page' => self::INITIAL_PRODUCTS_PER_PAGE,
		);

		// Build tax query
		$tax_query = self::build_tax_query( $selected_category_ids, $current_category, $exclude_categories );
		
		// Add color filter if colors are selected in URL
		$selected_colors = self::get_selected_colors();
		
		// Определяем primary_selected_color (первый цвет) и selected_color_slugs (весь массив)
		$primary_selected_color = ! empty( $selected_colors ) && is_array( $selected_colors ) 
			? $selected_colors[0] 
			: ( ! empty( $selected_colors ) && is_string( $selected_colors ) 
				? $selected_colors 
				: null );
		$selected_color_slugs = is_array( $selected_colors ) ? $selected_colors : ( ! empty( $selected_colors ) ? array( $selected_colors ) : array() );
		
		if ( ! empty( $selected_colors ) ) {
			$color_tax_query = self::build_color_tax_query( $selected_colors );
			if ( ! empty( $color_tax_query ) ) {
				$tax_query = array_merge( $tax_query, $color_tax_query );
			}
		}
		
		if ( ! empty( $tax_query ) ) {
			$query_args['tax_query'] = $tax_query;
			if ( count( $tax_query ) > 1 ) {
				$query_args['tax_query']['relation'] = 'AND';
			}
		}

		// Get products
		$products = Timber::get_posts( $query_args );

		// КРИТИЧНО: Прогоняем каждый товар через bookle_prepare_product_data
		// с учетом выбранного цвета из фильтра
		$prepared_products = array();
		if ( function_exists( 'bookle_prepare_product_data' ) ) {
			foreach ( $products as $key => $product ) {
				$prepared_products[ $key ] = bookle_prepare_product_data( $product, $primary_selected_color );
			}
		} else {
			$prepared_products = $products;
		}

		// Set products (используем подготовленные товары)
		$context['posts'] = $prepared_products;

		// Get product categories for filter
		$categories = self::get_product_categories( $exclude_categories );
		$context['categories'] = $categories;
		$context['current_category'] = $current_category;
		$context['selected_category_ids'] = $selected_category_ids;

		// Get price range
		$price_data = self::get_price_data( $selected_category_ids, $current_category, $exclude_categories );
		$context['min_price'] = $price_data['min'];
		$context['max_price'] = $price_data['max'];
		$context['current_min_price'] = $price_data['current_min'];
		$context['current_max_price'] = $price_data['current_max'];

		// Get shop URL
		$context['shop_url'] = self::get_shop_url();

		// Get product colors (filtered by selected categories)
		$context['colors'] = self::get_product_colors( $selected_category_ids, $current_category, $exclude_categories );

		// Get selected colors from URL
		$context['selected_colors'] = self::get_selected_colors();

		// Set title and description
		if ( $current_category ) {
			$context['title'] = $current_category->name;
			$context['description'] = $current_category->description;
		} else {
			// For shop page, use page title instead of archive title
			$context['title'] = self::get_shop_page_title();
			$context['description'] = self::get_shop_page_description();
		}

		return $context;
	}

	/**
	 * Get sort order from URL
	 *
	 * @return string Sort order
	 */
	private static function get_sort_order() {
		if ( isset( $_GET['orderby'] ) ) {
			$orderby = sanitize_text_field( $_GET['orderby'] );
			// Map WooCommerce orderby to WBFF sort_by
			$mapping = array(
				'price'      => 'price_asc',
				'price-desc' => 'price_desc',
				'popularity' => 'popularity',
				'date'       => 'newest',
			);
			if ( isset( $mapping[ $orderby ] ) ) {
				return $mapping[ $orderby ];
			}
		}
		return 'price_asc'; // Default
	}

	/**
	 * Get product categories for filter
	 *
	 * @param array $exclude_categories Categories to exclude
	 * @return array Array of category term objects
	 */
	private static function get_product_categories( $exclude_categories ) {
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'pad_counts' => true,
				'orderby'    => 'menu_order',
				'order'      => 'ASC',
				'exclude'    => $exclude_categories,
			)
		);

		// Filter out categories with count = 0
		if ( is_array( $categories ) && ! empty( $categories ) ) {
			$categories = array_filter(
				$categories,
				function( $category ) {
					return isset( $category->count ) && $category->count > 0;
				}
			);
		}

		return is_array( $categories ) ? $categories : array();
	}

	/**
	 * Get price data for price filter
	 *
	 * @param array $selected_category_ids Selected category IDs
	 * @param object|null $current_category Current category object
	 * @param array $exclude_categories Categories to exclude
	 * @return array Array with min, max, current_min, current_max keys
	 */
	private static function get_price_data( $selected_category_ids, $current_category, $exclude_categories ) {
		if ( class_exists( '\Bookle\Controllers\PageController' ) ) {
			$price_range = \Bookle\Controllers\PageController::get_price_range(
				$selected_category_ids,
				$current_category,
				$exclude_categories
			);
			$min = $price_range['min'];
			$max = $price_range['max'];
		} else {
			$min = 0;
			$max = self::DEFAULT_MAX_PRICE;
		}

		return array(
			'min'          => $min,
			'max'          => $max,
			'current_min' => isset( $_GET['min_price'] ) ? intval( $_GET['min_price'] ) : $min,
			'current_max' => isset( $_GET['max_price'] ) ? intval( $_GET['max_price'] ) : $max,
		);
	}

	/**
	 * Get product colors for color filter
	 *
	 * @param array $selected_category_ids Selected category IDs
	 * @param object|null $current_category Current category object
	 * @param array $exclude_categories Categories to exclude
	 * @return array Array of color data for Twig
	 */
	private static function get_product_colors( $selected_category_ids = array(), $current_category = null, $exclude_categories = array() ) {
		if ( ! function_exists( 'bookle_get_product_colors' ) ) {
			return array();
		}

		// Подготавливаем массив ID категорий для фильтрации
		$category_ids = array();
		if ( ! empty( $selected_category_ids ) ) {
			$category_ids = $selected_category_ids;
		} elseif ( $current_category ) {
			$category_ids = array( $current_category->term_id );
		}

		$colors_raw = bookle_get_product_colors( $category_ids, $exclude_categories );
		$colors = array();

		// Convert associative array to indexed array for Twig
		foreach ( $colors_raw as $slug => $color_data ) {
			if ( is_array( $color_data ) && isset( $color_data['name'] ) ) {
				$colors[] = array(
					'name'  => $color_data['name'],
					'slug'  => isset( $color_data['slug'] ) ? $color_data['slug'] : $slug,
					'hex'   => isset( $color_data['hex'] ) ? $color_data['hex'] : '#808080',
					'count' => isset( $color_data['count'] ) ? $color_data['count'] : 0,
					'exists_in_category' => isset( $color_data['exists_in_category'] ) ? $color_data['exists_in_category'] : true,
				);
			}
		}

		return $colors;
	}

	/**
	 * Get selected colors from URL
	 *
	 * @return array Array of selected color slugs
	 */
	private static function get_selected_colors() {
		if ( ! isset( $_GET['colors'] ) ) {
			return array();
		}

		$colors_param = sanitize_text_field( $_GET['colors'] );
		$selected_colors = array_map( 'trim', explode( ',', $colors_param ) );

		return array_filter( $selected_colors );
	}

	/**
	 * Build tax query for color filtering
	 *
	 * @param array $selected_colors Array of color slugs
	 * @return array Tax query array for colors
	 */
	private static function build_color_tax_query( $selected_colors ) {
		if ( empty( $selected_colors ) ) {
			return array();
		}

		$color_taxonomy = 'pa_color';
		
		// Check if taxonomy exists
		if ( ! taxonomy_exists( $color_taxonomy ) ) {
			return array();
		}

		// Validate colors - get available colors
		$available_colors = array();
		if ( function_exists( 'bookle_get_product_colors' ) ) {
			$all_colors = bookle_get_product_colors();
			foreach ( $all_colors as $color_slug => $color_data ) {
				if ( isset( $color_data['count'] ) && $color_data['count'] > 0 ) {
					$available_colors[] = $color_slug;
				}
			}
		}

		// Filter colors: keep only those that actually exist in products
		$valid_colors = array();
		foreach ( $selected_colors as $color_slug ) {
			if ( in_array( $color_slug, $available_colors, true ) ) {
				$valid_colors[] = $color_slug;
			}
		}

		if ( empty( $valid_colors ) ) {
			return array();
		}

		// Get term IDs by slugs
		$color_term_ids = array();
		foreach ( $valid_colors as $color_slug ) {
			$term = get_term_by( 'slug', $color_slug, $color_taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				$color_term_ids[] = $term->term_id;
			}
		}

		if ( empty( $color_term_ids ) ) {
			return array();
		}

		// Return tax query for colors
		return array(
			array(
				'taxonomy' => $color_taxonomy,
				'field'    => 'term_id',
				'terms'    => $color_term_ids,
				'operator' => 'IN',
			),
		);
	}

	/**
	 * Get shop page title
	 *
	 * @return string Shop page title
	 */
	private static function get_shop_page_title() {
		$shop_page_id = self::get_shop_page_id();
		if ( $shop_page_id > 0 ) {
			$shop_page = get_post( $shop_page_id );
			if ( $shop_page ) {
				return get_the_title( $shop_page_id );
			}
		}

		// Fallback to archive title if shop page not found
		return get_the_archive_title();
	}

	/**
	 * Get shop page description
	 *
	 * @return string Shop page description
	 */
	private static function get_shop_page_description() {
		$shop_page_id = self::get_shop_page_id();
		if ( $shop_page_id > 0 ) {
			$shop_page = get_post( $shop_page_id );
			if ( $shop_page && ! empty( $shop_page->post_content ) ) {
				return apply_filters( 'the_content', $shop_page->post_content );
			}
		}

		// Fallback to archive description if shop page not found
		return get_the_archive_description();
	}

	/**
	 * Prepare context for standard archive (non-product)
	 *
	 * @param array $context Base context
	 * @return array Prepared context
	 */
	private static function prepare_standard_archive_context( $context ) {
		// Get categories to exclude
		$exclude_categories = self::get_exclude_categories();

		// Get posts
		$posts = Timber::get_posts();

		// Filter out products in misc category
		if ( ! empty( $exclude_categories ) && ! empty( $posts ) ) {
			$filtered_posts = array();
			foreach ( $posts as $post ) {
				if ( isset( $post->post_type ) && $post->post_type === 'product' ) {
					$product_cats = wp_get_post_terms( $post->ID, 'product_cat', array( 'fields' => 'ids' ) );
					$has_misc = ! empty( array_intersect( $product_cats, $exclude_categories ) );
					if ( ! $has_misc ) {
						$filtered_posts[] = $post;
					}
				} else {
					$filtered_posts[] = $post;
				}
			}
			$posts = $filtered_posts;
		}

		$context['posts'] = $posts;
		$context['title'] = get_the_archive_title();
		$context['description'] = get_the_archive_description();

		return $context;
	}

	/**
	 * Log debug information
	 *
	 * @param string $template Template name
	 * @param bool   $is_product_archive Whether this is a product archive
	 * @param array  $context Context array
	 */
	private static function log_debug_info( $template, $is_product_archive, $context ) {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			return;
		}

		$shop_page_id = self::get_shop_page_id();
	}
}
