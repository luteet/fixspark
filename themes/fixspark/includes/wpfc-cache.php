<?php
/**
 * Flushes the WP Fastest Cache cache after saving ACF options page fields.
 *
 * Why this is needed: values from options pages (e.g. "Settings" — global
 * texts, labels, distribution map) are output in the header, footer and on most
 * pages of the site. WP Fastest Cache serves pre-built HTML to visitors, so
 * after editing such fields the cache must be fully flushed — otherwise the
 * changes will only be visible in the admin until the cache expires on its own.
 *
 * The plugin provides public wrapper functions (see plugins/wp-fastest-cache/wpFastestCache.php,
 * the block at the very bottom of the file):
 *   wpfc_clear_all_cache( $minified = false ) — clear the entire page cache;
 *   wpfc_clear_post_cache_by_id( $post_id )   — clear the cache of a single post;
 *   wpfc_clear_cache_by_url( $url )           — clear the cache of a single URL.
 * Options fields are global and cannot be tied to a specific URL, so we call
 * the full flush wpfc_clear_all_cache(). We do not touch minified CSS/JS
 * (the second argument): options affect the HTML, not the assets themselves.
 */

/**
 * One-time cache flush within a single request.
 *
 * `acf/update_value` fires for every field and repeater sub-field, so without
 * such a flag we would walk the whole cache dozens of times during one form
 * save. The static variable guarantees exactly one flush per request.
 */
function cache_flush_once(): void {
	static $flushed = false;

	if ($flushed) {
		return;
	}

	/* Primary path: the plugin's public wrapper (available when WP Fastest Cache
	   is active — the function is declared in the plugin's main file). If the site
	   owner has deliberately disabled the cache-clearing hook system via the
	   WPFC_DISABLE_HOOK_CLEAR_ALL_CACHE constant, the wrapper simply does nothing —
	   that is an intentional decision on the site's side, and we should not argue
	   with it. */
	if (function_exists('wpfc_clear_all_cache')) {
		$flushed = true;
		wpfc_clear_all_cache();
		return;
	}

	/* Fallback path: if the wrapper is somehow missing, but the plugin object itself is loaded. */
	if (isset($GLOBALS['wp_fastest_cache']) && method_exists($GLOBALS['wp_fastest_cache'], 'deleteCache')) {
		$flushed = true;
		$GLOBALS['wp_fastest_cache']->deleteCache();
	}
}

/**
 * Returns true if $post_id is an ACF options identifier: 'options', 'options_de_DE'
 * (Polylang stores translations in separate rows), 'options_page_*', etc.
 *
 * For regular posts $post_id is an integer, so the string prefix check is safe
 * and will not affect the cache of individual pages.
 *
 * @param mixed $post_id The post_id value received from the ACF hook.
 * @return bool
 */
function is_acf_options_id($post_id): bool {
	return is_string($post_id) && strpos($post_id, 'options') === 0;
}

/**
 * Scenario 1 — a normal save from the settings page in wp-admin.
 *
 * After publishing changes on an options page, ACF fires `acf/options_page/save`
 * with the arguments ($post_id, $menu_slug). We hook exactly this event so the
 * cache is flushed when an options page is saved (both the built-in "Settings"
 * and our own ones — "B2B Settings", "Statuses", etc.).
 *
 * @param string|int $post_id   Options identifier ('options', 'options_de_DE', ...).
 * @param string     $menu_slug Slug of the saved options page.
 */
function cache_flush_on_options_save($post_id = '', $menu_slug = ''): void {
	cache_flush_once();
}

add_action('acf/options_page/save', 'cache_flush_on_options_save', 20, 2);

/**
 * Scenario 2 — programmatic writing of options fields (REST/mcp, update_field()).
 *
 * `acf/options_page/save` does not fire here (this is not a form submission),
 * while `acf/update_value` fires for every updated field. The flag inside
 * cache_flush_once() collapses a series of calls from one save into a single
 * flush. This is a filter, so the value must be returned unchanged.
 *
 * @param mixed      $value   The new field value.
 * @param string|int $post_id Post/options identifier.
 * @param array|null $field   ACF field definition.
 * @return mixed The field value, unchanged.
 */
function cache_flush_on_option_value_update($value, $post_id = '', $field = null) {
	if (is_acf_options_id($post_id)) {
		cache_flush_once();
	}

	return $value;
}

add_filter('acf/update_value', 'cache_flush_on_option_value_update', 20, 3);

/**
 * Excluding individual pages from caching (by ID).
 *
 * The WP Fastest Cache core cannot exclude a page by its ID: rules in the
 * "Exclude" tab are matched against $_SERVER['REQUEST_URI'], i.e. by URL
 * (see plugins/wp-fastest-cache/inc/cache.php, exclude_page()). Therefore we
 * perform the ID check ourselves on template_redirect and tell the plugin
 * "do not cache this page" via its public wrapper wpfc_exclude_current_page()
 * (declared at the end of plugins/wp-fastest-cache/wpFastestCache.php). After
 * that the plugin handler sets the exclude_current_page_text flag, and the page
 * is served to the visitor without being written to wp-content/cache/all.
 *
 * Important: the wrapper only prevents CREATING the cache. If a file for this
 * URL has already been built, it will keep being served from .htaccess until it
 * is deleted — after rollout you need to clear the page cache once (the
 * "Clear cache of this page" button in the toolbar or wpfc_clear_post_cache_by_id()).
 */

/**
 * IDs of pages that are not cached, including their Polylang translations.
 *
 * The plugin compares the ID of a specific post, while a page translation has
 * its own ID, so without accounting for Polylang the exclusion would only work
 * for one language of the site.
 *
 * @return int[] List of page IDs.
 */
function wpfc_excluded_page_ids(): array {
	$base_ids = [880, 17];

	if (!function_exists('pll_get_post')) {
		return $base_ids;
	}

	$ids = $base_ids;

	foreach ($base_ids as $base_id) {
		$translation_id = pll_get_post($base_id);

		if ($translation_id) {
			$ids[] = (int) $translation_id;
		}
	}

	return array_values(array_unique(array_map('intval', $ids)));
}

/**
 * Prevents caching of excluded pages on the current request.
 *
 * template_redirect is chosen because by that moment WP has already resolved
 * the post and is_page() returns the correct ID, while HTML has not started
 * being generated yet.
 */
function wpfc_exclude_pages_from_cache(): void {
	/* The plugin is disabled — nothing to exclude, and without this check it would be a fatal error. */
	if (!function_exists('wpfc_exclude_current_page')) {
		return;
	}

	if (is_page(wpfc_excluded_page_ids())) {
		wpfc_exclude_current_page();
	}
}

add_action('template_redirect', 'wpfc_exclude_pages_from_cache', 5);
