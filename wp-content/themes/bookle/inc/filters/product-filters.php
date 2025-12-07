<?php
/**
 * Product Filters
 * 
 * Helper functions for product filtering
 * 
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Example tax_query structure with corrected taxonomy
$tax_query = array(
	'taxonomy' => 'pa_color',
);

