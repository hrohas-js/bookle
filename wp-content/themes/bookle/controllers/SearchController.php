<?php
/**
 * Search Controller
 *
 * Handles search results pages.
 *
 * @package bookle
 */

namespace Bookle\Controllers;

use Timber\Timber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SearchController class
 */
class SearchController {

	/**
	 * Render search results page
	 */
	public static function render() {
		if ( ! class_exists( '\Timber\Timber' ) ) {
			echo '<p>Timber is not activated. Please run: composer install</p>';
			return;
		}

		// Prepare context for Twig template
		$context = Timber::context();
		$context['posts'] = Timber::get_posts();
		$context['search_query'] = get_search_query();
		$context['title'] = sprintf(
			/* translators: %s: search query. */
			esc_html__( 'Search Results for: %s', 'bookle' ),
			'<span>' . get_search_query() . '</span>'
		);

		// Render Twig template
		Timber::render( 'search.twig', $context );
	}
}

