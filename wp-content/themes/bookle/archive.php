<?php
/**
 * The template for displaying archive pages
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package bookle
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load the controller
require_once get_template_directory() . '/controllers/ArchiveController.php';

use Bookle\Controllers\ArchiveController;

ArchiveController::render();
