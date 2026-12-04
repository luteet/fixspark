<?php

/**
 * Empty archive views and the rewrite cache.
 *
 * The theme has no archive templates: `index.php` prints `the_content()`, which
 * returns nothing on an archive, so every archive URL renders as an empty page.
 * `services` and `brands` archives are switched off in
 * includes/custom-post-types.php (their lists live in home page sections). The
 * remaining empty WordPress views — category, tag, author and date archives —
 * are redirected to the Guides hub, which lists the same posts with real
 * content, instead of being indexed as thin pages.
 *
 * Turning `has_archive` off changes the generated rewrite rules, and WordPress
 * does not rebuild them by itself when code changes, hence the one-time flush
 * below.
 *
 * @package FixSpark
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Current value of the rewrite cache version.
 *
 * Bump it whenever registered post types, taxonomies or their rewrite rules
 * change, so the flush below runs once afterwards.
 */
const FIXSPARK_REWRITE_VERSION = '3';

/**
 * URL of the Guides hub that lists the published posts.
 *
 * @return string
 */
function fixspark_guides_hub_url() {
	$page = get_page_by_path('guides');

	if ($page instanceof WP_Post) {
		$link = get_permalink($page);

		if ($link) {
			return $link;
		}
	}

	return home_url('/');
}

/**
 * Redirect archive views the theme can not render to the Guides hub.
 *
 * Only GET requests are redirected, so feeds, previews and REST calls keep
 * working. The 301 keeps the URL useful for visitors and drops the empty page
 * from the index.
 *
 * @return void
 */
function fixspark_redirect_empty_archives() {
	if (is_admin() || is_feed() || is_embed() || is_robots() || is_trackback()) {
		return;
	}

	if (isset($_SERVER['REQUEST_METHOD']) && 'GET' !== strtoupper((string) $_SERVER['REQUEST_METHOD'])) {
		return;
	}

	if (!is_category() && !is_tag() && !is_author() && !is_date()) {
		return;
	}

	wp_safe_redirect(fixspark_guides_hub_url(), 301);
	exit;
}

add_action('template_redirect', 'fixspark_redirect_empty_archives', 5);

/**
 * Flush the rewrite cache once per registered rule change.
 *
 * @return void
 */
function fixspark_maybe_flush_rewrite_rules() {
	if (FIXSPARK_REWRITE_VERSION === (string) get_option('fixspark_rewrite_version')) {
		return;
	}

	flush_rewrite_rules(false);
	update_option('fixspark_rewrite_version', FIXSPARK_REWRITE_VERSION);
}

add_action('init', 'fixspark_maybe_flush_rewrite_rules', 99);
