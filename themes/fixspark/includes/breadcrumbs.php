<?php

/**
 * Breadcrumbs: the visible trail and the matching BreadcrumbList schema.
 *
 * The trail is built once by fixspark_breadcrumb_items() and then used by both
 * the <nav> markup and the JSON-LD node, so the schema can not describe a path
 * the page does not show.
 *
 * The links follow the site structure rather than the WordPress one:
 * `services` and `brands` post type archives are disabled, so their breadcrumb
 * points at the matching section of the home page, and posts point at the
 * Guides hub.
 *
 * @package FixSpark
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Breadcrumb trail of the current view.
 *
 * Every item is `label` plus `url`; the url is empty for an item that is not a
 * link (the current page, or a period label in date archives).
 *
 * @return array<int, array{label: string, url: string}>
 */
function fixspark_breadcrumb_items() {
	$home  = home_url('/');
	$items = [];

	$add = static function ($label, $url = '') use (&$items) {
		$label = trim((string) $label);

		if ('' === $label) {
			return;
		}

		$items[] = [
			'label' => $label,
			'url'   => (string) $url,
		];
	};

	// The front page is the root of the trail, not a crumb on it.
	if (is_front_page() || is_home()) {
		return $items;
	}

	$add('Home', $home);

	if (is_category()) {
		$cat_id = (int) get_query_var('cat');

		foreach (array_reverse(get_ancestors($cat_id, 'category')) as $ancestor_id) {
			$add(get_cat_name($ancestor_id), get_category_link($ancestor_id));
		}

		$add(single_cat_title('', false), get_category_link($cat_id));

		if (get_query_var('paged')) {
			$add(sprintf('Page %s', get_query_var('paged')));
		}
	} elseif (is_search()) {
		$query = get_search_query();

		$add(
			sprintf('Search by result "%s"', $query),
			$home . '?s=' . rawurlencode($query)
		);

		if (get_query_var('paged')) {
			$add(sprintf('Page %s', get_query_var('paged')));
		}
	} elseif (is_year()) {
		$add(get_the_time('Y'));
	} elseif (is_month()) {
		$add(get_the_time('Y'), get_year_link(get_the_time('Y')));
		$add(get_the_time('F'));
	} elseif (is_day()) {
		$add(get_the_time('Y'), get_year_link(get_the_time('Y')));
		$add(get_the_time('F'), get_month_link(get_the_time('Y'), get_the_time('m')));
		$add(get_the_time('d'));
	} elseif (is_single() && !is_attachment()) {
		$post_type = (string) get_post_type();

		if ('post' === $post_type) {
			$guides = get_permalink(677);

			if ($guides) {
				$add('Guides', $guides);
			}
		} elseif ('services' === $post_type || 'brands' === $post_type) {
			$add(ucfirst($post_type), $home . '#' . $post_type);
		}

		$add(get_the_title());
	} elseif (is_post_type_archive()) {
		$object = get_post_type_object((string) get_post_type());

		if ($object) {
			if (get_query_var('paged')) {
				$add($object->label, (string) get_post_type_archive_link($object->name));
				$add(sprintf('Page %s', get_query_var('paged')));
			} else {
				$add($object->label);
			}
		}
	} elseif (is_attachment()) {
		global $post;

		$parent = $post && $post->post_parent ? get_post($post->post_parent) : null;

		if ($parent) {
			$categories = get_the_category($parent->ID);
			$cat_id     = $categories ? (int) $categories[0]->cat_ID : 0;

			if ($cat_id > 0) {
				foreach (array_reverse(get_ancestors($cat_id, 'category')) as $ancestor_id) {
					$add(get_cat_name($ancestor_id), get_category_link($ancestor_id));
				}

				$add(get_cat_name($cat_id), get_category_link($cat_id));
			}

			$add(get_the_title($parent), get_permalink($parent));
		}

		$add(get_the_title());
	} elseif (is_page()) {
		global $post;

		$parent_id = $post ? (int) $post->post_parent : 0;

		if ($parent_id > 0) {
			foreach (array_reverse(get_post_ancestors($post->ID)) as $ancestor_id) {
				$add(get_the_title($ancestor_id), get_page_link($ancestor_id));
			}
		}

		$add(get_the_title());
	} elseif (is_tag()) {
		$term = get_queried_object();

		if ($term instanceof WP_Term) {
			if (get_query_var('paged')) {
				$add(get_tag_link($term->term_id), get_tag_link($term->term_id));
				$add(sprintf('Page %s', get_query_var('paged')));
			} else {
				$add(sprintf('Entries tagged "%s"', $term->name));
			}
		}
	} elseif (is_author()) {
		$author = get_userdata((int) get_query_var('author'));
		$name   = $author ? $author->display_name : '';
		$link   = $author ? get_author_posts_url($author->ID) : '';

		if (get_query_var('paged')) {
			$add(sprintf('Articles by "%s"', $name), $link);
			$add(sprintf('Page %s', get_query_var('paged')));
		} else {
			$add(sprintf('Articles by "%s"', $name));
		}
	} elseif (is_404()) {
		$add('Error 404');
	} elseif (has_post_format() && !is_singular()) {
		$add(get_post_format_string(get_post_format()));
	}

	return $items;
}

/**
 * Canonical URL the trail belongs to.
 *
 * @return string
 */
function fixspark_breadcrumb_current_url() {
	if (is_singular()) {
		$permalink = get_permalink((int) get_queried_object_id());

		if ($permalink) {
			return $permalink;
		}
	}

	if (is_category() || is_tag() || is_tax()) {
		$term = get_queried_object();

		if ($term instanceof WP_Term) {
			$link = get_term_link($term);

			if (!is_wp_error($link)) {
				return $link;
			}
		}
	}

	if (is_post_type_archive()) {
		$link = get_post_type_archive_link((string) get_post_type());

		if ($link) {
			return $link;
		}
	}

	if (is_author()) {
		return get_author_posts_url((int) get_queried_object_id());
	}

	return home_url('/');
}

/**
 * Render the breadcrumb navigation.
 *
 * @return string
 */
function breadcrumbs() {
	$items = fixspark_breadcrumb_items();

	if (empty($items)) {
		return '';
	}

	$last = count($items) - 1;
	$html = '<nav class="breadcrumbs" aria-label="Breadcrumb">';

	foreach ($items as $index => $item) {
		if ($index === $last) {
			$html .= '<span class="breadcrumbs__current" aria-current="page">' . esc_html($item['label']) . '</span>';
		} elseif ('' !== $item['url']) {
			$html .= '<a class="breadcrumbs__link" href="' . esc_url($item['url']) . '">' . esc_html($item['label']) . '</a>';
		} else {
			$html .= '<span class="breadcrumbs__current">' . esc_html($item['label']) . '</span>';
		}
	}

	return $html . '</nav>';
}

/**
 * Add the BreadcrumbList node to the Yoast schema graph.
 *
 * A BreadcrumbList added by another component (Yoast breadcrumbs, Local SEO) is
 * replaced rather than duplicated: its own trail can point at post type archives
 * that this site does not publish, while the visible breadcrumbs follow the
 * navigation. The graph must describe the same trail the page shows.
 * Single-item trails (the front page) get no node.
 *
 * @param array $graph Current schema graph.
 * @return array
 */
function fixspark_schema_breadcrumb($graph) {
	if (!is_array($graph)) {
		return $graph;
	}

	$items = fixspark_breadcrumb_items();

	if (count($items) < 2) {
		return $graph;
	}

	$url      = fixspark_breadcrumb_current_url();
	$last     = count($items) - 1;
	$elements = [];

	foreach ($items as $index => $item) {
		$element = [
			'@type'    => 'ListItem',
			'position' => $index + 1,
			'name'     => $item['label'],
		];

		$item_url = '' !== $item['url'] ? $item['url'] : ($index === $last ? $url : '');

		if ('' !== $item_url) {
			$element['item'] = $item_url;
		}

		$elements[] = $element;
	}

	$node = [
		'@type'           => 'BreadcrumbList',
		'@id'             => $url . '#breadcrumb',
		'itemListElement' => $elements,
	];

	foreach ($graph as $index => $piece) {
		if (is_array($piece) && !empty($piece['@type']) && in_array('BreadcrumbList', (array) $piece['@type'], true)) {
			// Keep the @id another component registered, so anything already
			// pointing at that node keeps resolving.
			$node['@id'] = !empty($piece['@id']) ? (string) $piece['@id'] : $node['@id'];

			$graph[$index] = $node;

			return $graph;
		}
	}

	$graph[] = $node;

	return $graph;
}

add_filter('wpseo_schema_graph', 'fixspark_schema_breadcrumb', 20);
