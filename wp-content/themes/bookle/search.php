<?php
/**
 * The template for displaying search results pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#search-result
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load the controller
require_once get_template_directory() . '/controllers/SearchController.php';

use Bookle\Controllers\SearchController;

SearchController::render();
