<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @link https://codex.wordpress.org/Creating_an_Error_404_Page
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load the controller
require_once get_template_directory() . '/controllers/NotFoundController.php';

use Bookle\Controllers\NotFoundController;

NotFoundController::render();
