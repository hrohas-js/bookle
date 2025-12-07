<?php
/**
 * WBFF Initialization File
 *
 * Loads and initializes all WBFF classes
 *
 * @package bookle
 */

if (!defined('ABSPATH')) {
	exit;
}

// Define WBFF_PATH if not already defined
if (!defined('WBFF_PATH')) {
	define('WBFF_PATH', get_template_directory() . '/inc/');
}

// Load WBFF classes (only if files exist)
$wbff_files = [
	'wbff-admin-settings.php' => 'WBFF_Admin_Settings',
	'wbff-admin-preview.php' => 'WBFF_Admin_Preview',
	'class-debug.php' => 'WBFF_Debug',
	// Optional files - uncomment when created
	// 'class-filter-engine.php' => 'WBFF_Filter_Engine',
	// 'class-admin.php' => 'WBFF_Admin',
	// 'class-assets.php' => 'WBFF_Assets',
];

foreach ($wbff_files as $file => $class) {
	$file_path = WBFF_PATH . $file;
	if (file_exists($file_path)) {
		require_once $file_path;
	}
}

// Initialize classes immediately if in admin context
// This ensures menus are registered before admin_menu hook fires
if (is_admin() || (defined('WP_ADMIN') && WP_ADMIN)) {
	// Initialize only existing classes
	// IMPORTANT: WBFF_Admin_Settings must be initialized first to register parent menu
	if (class_exists('WBFF_Admin_Settings')) {
		new WBFF_Admin_Settings();
	}
	// Then initialize other classes that depend on parent menu
	if (class_exists('WBFF_Admin_Preview')) {
		new WBFF_Admin_Preview();
	}
	if (class_exists('WBFF_Debug')) {
		new WBFF_Debug();
	}
} else {
	// Initialize frontend classes on init hook
	add_action('init', function() {
		// Optional classes - uncomment when created
		// if (class_exists('WBFF_Filter_Engine')) {
		// 	new WBFF_Filter_Engine();
		// }
		// if (class_exists('WBFF_Assets')) {
		// 	new WBFF_Assets();
		// }
	}, 10);
}

