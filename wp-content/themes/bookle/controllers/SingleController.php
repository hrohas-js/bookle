<?php
/**
 * Single Controller
 *
 * Handles single post templates.
 *
 * @package bookle
 */

namespace Bookle\Controllers;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SingleController class
 */
class SingleController {

	/**
	 * Render a single post
	 */
	public static function render() {
		if ( ! class_exists( '\Timber\Timber' ) ) {
			echo '<p>Timber is not activated. Please run: composer install</p>';
			return;
		}

		// Prepare context for Twig template
		$context = Timber::context();
		$context['post'] = Timber::get_post();

		// Render Twig template
		Timber::render( 'single.twig', $context );
	}
}

