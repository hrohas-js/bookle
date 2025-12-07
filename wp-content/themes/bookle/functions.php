<?php
/**
 * bookle functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Load Composer dependencies
 */
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Подключение Curcor (если используется как composer-пакет или MU-plugin)
 */
if ( file_exists( WP_PLUGIN_DIR . '/curcor-framework/curcor.php' ) ) {
	require_once WP_PLUGIN_DIR . '/curcor-framework/curcor.php';
}

/**
 * Check if Curcor is available
 *
 * @return bool
 */
function bookle_is_curcor_available() {
	return class_exists('Curcor') || file_exists( WP_PLUGIN_DIR . '/curcor-framework/curcor.php' );
}

/**
 * Helper function to include SVG files from assets directory
 * 
 * @param string $svg_path Path to SVG file relative to assets/images/svg/
 * @return string SVG content
 */
function bookle_get_svg( $svg_path ) {
	$svg_file = get_template_directory() . '/assets/images/svg/' . ltrim( $svg_path, '/' );
	
	if ( file_exists( $svg_file ) ) {
		return file_get_contents( $svg_file );
	}
	
	return '';
}

/**
 * Initialize Timber Theme
 * This file bootstraps the theme using Timber
 */
require_once __DIR__ . '/timber.php';

/**
 * Load product categories creation script
 */
require_once __DIR__ . '/inc/create-product-categories.php';

/**
 * Load popular products functionality
 */
require_once __DIR__ . '/inc/popular-products.php';

/**
 * Load contact form handler
 */
require_once __DIR__ . '/inc/contact-form-handler.php';

/**
 * Load newsletter form handler
 */
require_once __DIR__ . '/inc/newsletter-form-handler.php';

/**
 * Load 80 products generator
 */
require_once __DIR__ . '/inc/generate-80-products.php';

/**
 * Load catalog AJAX handler
 */
require_once __DIR__ . '/inc/catalog-ajax.php';

/**
 * Load product colors helper
 */
require_once __DIR__ . '/inc/product-colors.php';

/**
 * Load color database
 */
require_once __DIR__ . '/inc/color-database.php';

/**
 * Load script to add colors to products
 */
require_once __DIR__ . '/inc/add-colors-to-products.php';

/**
 * Load color cleanup script
 */
require_once __DIR__ . '/inc/cleanup-colors.php';

/**
 * Load WBFF initialization
 */
require_once __DIR__ . '/inc/wbff-init.php';

/**
 * Ensure global WooCommerce attribute 'color' (pa_color) exists.
 */
add_action('init', function () {
    if ( taxonomy_exists('pa_color') ) {
        return;
    }

    if ( function_exists('wc_create_attribute') ) {
        $attr_id = wc_create_attribute([
            'slug'       => 'color',
            'name'       => 'Color',
            'type'       => 'select',
            'order_by'   => 'menu_order',
            'has_archives' => true,
        ]);

        // Register taxonomy if WooCommerce didn't auto-register yet
        register_taxonomy(
            'pa_color',
            ['product'],
            [
                'hierarchical' => false,
                'label'        => 'Color',
                'query_var'    => true,
                'show_ui'      => false,
                'public'       => true,
            ]
        );
    }
});

/**
 * Migrate product colors from local attributes to global pa_color.
 * Run once, then disable.
 */
add_action('admin_init', function () {
    if (!isset($_GET['migrate_colors'])) return;

    $products = wc_get_products(['limit' => -1]);

    foreach ($products as $product) {
        $local_color = $product->get_attribute('color');
        if (empty($local_color)) {
            $local_color = $product->get_attribute('цвет');
        }
        if (empty($local_color)) continue;

        // Ensure term exists
        $term = term_exists($local_color, 'pa_color');
        if (!$term) {
            $term = wp_insert_term($local_color, 'pa_color');
        }

        if (!is_wp_error($term)) {
            wp_set_post_terms(
                $product->get_id(),
                [$term['term_id']],
                'pa_color',
                false
            );
        }

        // Remove local attribute
        $product->set_attributes([]);
        $product->save();
    }
});

/**
 * WBFF Color Debug
 * Debug tool for testing color retrieval from products
 * Usage: ?wbff_color_debug=1&color=red&id=123
 */
add_action('init', function() {
    if (!isset($_GET['wbff_color_debug'])) return;

    $color = sanitize_title($_GET['color'] ?? '');
    $product_id = intval($_GET['id'] ?? 0);

    echo "<h1>WBFF COLOR DEBUG</h1>";

    echo "<h2>Input slug:</h2>";
    var_dump($color);

    echo "<h2>Product ID:</h2>";
    var_dump($product_id);

    echo "<h2>wp_get_post_terms:</h2>";
    var_dump(wp_get_post_terms($product_id, 'pa_color'));

    echo "<h2>get_attribute('pa_color'):</h2>";
    $p = wc_get_product($product_id);
    var_dump($p ? $p->get_attribute('pa_color') : null);

    echo "<h2>wc_get_product_terms:</h2>";
    var_dump(wc_get_product_terms($product_id, 'pa_color'));
    
    exit;
});

/**
 * Fix Color Slugs
 * Fixes color term slugs by transliterating them from URL-encoded Cyrillic to Latin
 * Usage: ?fix_color_slugs=1
 */
add_action('init', function() {
    if (!isset($_GET['fix_color_slugs'])) return;

    $terms = get_terms([
        'taxonomy' => 'pa_color',
        'hide_empty' => false
    ]);

    if (is_wp_error($terms) || empty($terms)) {
        exit("No terms found or error: " . (is_wp_error($terms) ? $terms->get_error_message() : 'empty'));
    }

    $updated_count = 0;
    foreach ($terms as $term) {
        $decoded = rawurldecode($term->slug);

        // transliteration:
        $latin = function_exists('bookle_transliterate_to_slug') 
            ? bookle_transliterate_to_slug($decoded) 
            : sanitize_title($decoded);

        if ($latin !== $term->slug) {
            $result = wp_update_term($term->term_id, 'pa_color', [
                'slug' => $latin
            ]);
            
            if (!is_wp_error($result)) {
                error_log("Updated {$term->name}: {$term->slug} → $latin");
                $updated_count++;
            } else {
                error_log("Error updating {$term->name}: " . $result->get_error_message());
            }
        }
    }

    exit("Slug fixing done. Updated: $updated_count terms");
});

/**
 * Disable WooCommerce Coming Soon mode for shop page
 * This allows our custom ArchiveController to handle the shop page rendering
 * instead of WooCommerce showing the "Coming Soon" block
 * 
 * Priority 5 to run early, before WooCommerce checks
 */
add_filter('woocommerce_coming_soon_exclude', function($is_excluded) {
	// Early return if already excluded
	if ($is_excluded) {
		return $is_excluded;
	}
	
	// Get shop page ID
	$shop_page_id = function_exists('wc_get_page_id') ? wc_get_page_id('shop') : 0;
	
	// Check by shop page ID (most reliable)
	if ($shop_page_id > 0) {
		$queried_object_id = get_queried_object_id();
		if ($queried_object_id === $shop_page_id) {
			return true; // Exclude from coming soon mode
		}
		
		// Check by is_page()
		if (is_page($shop_page_id)) {
			return true; // Exclude from coming soon mode
		}
		
		// Check by global wp_query
		global $wp_query;
		if (isset($wp_query->query_vars['page_id']) && $wp_query->query_vars['page_id'] == $shop_page_id) {
			return true; // Exclude from coming soon mode
		}
		
		// Check by queried object
		if (isset($wp_query->queried_object) && isset($wp_query->queried_object->ID) && $wp_query->queried_object->ID == $shop_page_id) {
			return true; // Exclude from coming soon mode
		}
	}
	
	// Check if this is the shop page using WooCommerce function
	if (function_exists('is_shop') && is_shop()) {
		return true; // Exclude from coming soon mode
	}
	
	// Check if this is a product archive
	if (is_post_type_archive('product')) {
		return true; // Exclude from coming soon mode
	}
	
	// Check by URL as fallback (before query is parsed)
	$request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
	if ($request_uri) {
		$request_path = parse_url($request_uri, PHP_URL_PATH);
		if ($request_path && (strpos($request_path, '/shop') !== false || strpos($request_uri, '/shop') !== false)) {
			return true; // Exclude from coming soon mode
		}
	}
	
	return $is_excluded;
}, 5, 1); // Priority 5 to run before WooCommerce's default priority (10)

