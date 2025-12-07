<?php
/**
 * 404 Not Found Controller
 *
 * Handles 404 error pages.
 *
 * @package bookle
 */

namespace Bookle\Controllers;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * NotFoundController class
 */
class NotFoundController {

	/**
	 * Render 404 page
	 */
	public static function render() {
		if ( ! class_exists( '\Timber\Timber' ) ) {
			echo '<p>Timber is not activated. Please run: composer install</p>';
			return;
		}

		// Prepare context for Twig template
		$context = Timber::context();
		$context['title'] = esc_html__( 'Oops! That page can&rsquo;t be found.', 'bookle' );
		$context['message'] = esc_html__( 'It looks like nothing was found at this location. Maybe try one of the links below or a search?', 'bookle' );

		// Render Twig template
		Timber::render( '404.twig', $context );
	}
}

