<?php
/**
 * Custom Fields Configuration
 *
 * Handles ACF options pages and custom field registration.
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register ACF Options Page for theme settings
 */
function bookle_register_acf_options() {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page(
			array(
				'page_title' => __( 'Theme Settings', 'bookle' ),
				'menu_title' => __( 'Theme Settings', 'bookle' ),
				'menu_slug'  => 'theme-settings',
				'capability' => 'edit_posts',
				'icon_url'   => 'dashicons-admin-generic',
				'position'   => 60,
			)
		);

		acf_add_options_sub_page(
			array(
				'page_title'  => __( 'Header Settings', 'bookle' ),
				'menu_title'  => __( 'Header', 'bookle' ),
				'parent_slug' => 'theme-settings',
			)
		);
	}
}
add_action( 'acf/init', 'bookle_register_acf_options' );

