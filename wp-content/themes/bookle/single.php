<?php
/**
 * The template for displaying all single posts
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#single-post
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load the controller
require_once get_template_directory() . '/controllers/SingleController.php';

use Bookle\Controllers\SingleController;

SingleController::render();
