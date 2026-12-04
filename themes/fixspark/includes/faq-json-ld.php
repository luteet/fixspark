<?php

/**
 * FAQ structured data, merged into the Yoast schema graph.
 *
 * Nothing is printed here. The WebPage node of the current page gains
 * `FAQPage` in its @type and the questions as `mainEntity`, so the site keeps a
 * single JSON-LD graph from Yoast and every node keeps one @id.
 *
 * Questions are read before the blocks render, which is what allows the markup
 * to sit in the graph at all: block templates run after wp_head(). Two sources
 * are supported and both describe only what the page really outputs:
 *
 *  - `acf/faq` blocks pick FAQ posts through a relationship field stored in the
 *    block attributes;
 *  - `acf/faq-page` renders the paginated directory, so the same query is run
 *    here (fixspark_faq_page_query()) and the block template uses it too. On a
 *    filtered or paginated view (faq_topic / faq_search / faq_page) the
 *    directory questions are left out, because those URLs canonicalise to the
 *    unfiltered page and the markup must match the page that is indexed.
 *
 * @package FixSpark
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * FAQ post ids picked in every acf/faq block of a post.
 *
 * Blocks can be nested (columns, groups), so inner blocks are walked as well.
 * Ids are de-duplicated while keeping the order they appear on the page.
 *
 * @param int $post_id Post whose content is scanned.
 * @return int[] FAQ post ids in display order.
 */
function fixspark_faq_block_ids($post_id) {
	$post = get_post($post_id);

	if (!$post || '' === trim((string) $post->post_content) || !function_exists('parse_blocks')) {
		return [];
	}

	$ids = [];

	$collect = static function ($blocks) use (&$collect, &$ids) {
		foreach ($blocks as $block) {
			if (!is_array($block)) {
				continue;
			}

			if ('acf/faq' === ($block['blockName'] ?? '')) {
				$data  = isset($block['attrs']['data']) && is_array($block['attrs']['data']) ? $block['attrs']['data'] : [];
				$value = $data['faq_items'] ?? [];

				// A relationship field usually returns an array of ids; a JSON
				// string is accepted too so a changed field setting keeps working.
				if (is_string($value)) {
					$decoded = json_decode($value, true);
					$value   = is_array($decoded) ? $decoded : [$value];
				}

				foreach ((array) $value as $item) {
					$item = is_object($item) ? (int) $item->ID : (int) $item;

					if ($item > 0) {
						$ids[] = $item;
					}
				}
			}

			if (!empty($block['innerBlocks'])) {
				$collect($block['innerBlocks']);
			}
		}
	};

	$collect(parse_blocks($post->post_content));

	return array_values(array_unique($ids));
}

/**
 * Questions per page of the acf/faq-page block of a post.
 *
 * Returns null when the post has no FAQ directory block, so the caller can tell
 * "no block" from "block with an empty per-page field".
 *
 * @param int $post_id Post whose content is scanned.
 * @return int|null
 */
function fixspark_faq_page_block_per_page($post_id) {
	$post = get_post($post_id);

	if (!$post || '' === trim((string) $post->post_content) || !function_exists('parse_blocks')) {
		return null;
	}

	$per_page = null;

	$walk = static function ($blocks) use (&$walk, &$per_page) {
		foreach ($blocks as $block) {
			if (!is_array($block)) {
				continue;
			}

			if ('acf/faq-page' === ($block['blockName'] ?? '') && null === $per_page) {
				$data     = isset($block['attrs']['data']) && is_array($block['attrs']['data']) ? $block['attrs']['data'] : [];
				$per_page = isset($data['faq_page_per_page']) ? (int) $data['faq_page_per_page'] : 0;
			}

			if (!empty($block['innerBlocks'])) {
				$walk($block['innerBlocks']);
			}
		}
	};

	$walk(parse_blocks($post->post_content));

	return $per_page;
}

/**
 * Current directory state read from the request.
 *
 * An unknown topic slug falls back to the full directory, exactly like the
 * block does, so the markup and the page can not disagree.
 *
 * @param int $per_page Questions per page; the block default (8) when empty.
 * @return array{per_page: int, search: string, topic: string, paged: int}
 */
function fixspark_faq_page_state($per_page = 0) {
	$per_page = (int) $per_page;

	if ($per_page < 1) {
		$per_page = 8;
	}

	$search = isset($_GET['faq_search']) ? trim(sanitize_text_field(wp_unslash($_GET['faq_search']))) : '';
	$topic  = isset($_GET['faq_topic']) ? sanitize_title(wp_unslash($_GET['faq_topic'])) : '';
	$paged  = isset($_GET['faq_page']) ? max(1, (int) $_GET['faq_page']) : 1;

	if ('' !== $topic) {
		$term = get_term_by('slug', $topic, 'faq-category');

		if (!$term || 0 === (int) $term->count) {
			$topic = '';
		}
	}

	return [
		'per_page' => $per_page,
		'search'   => $search,
		'topic'    => $topic,
		'paged'    => $paged,
	];
}

/**
 * Whether the directory is shown through a filter or a page number.
 *
 * Those URLs canonicalise to the unfiltered page, so they get no FAQ markup.
 *
 * @return bool
 */
function fixspark_faq_page_is_filtered() {
	foreach (['faq_search', 'faq_topic', 'faq_page'] as $key) {
		if (isset($_GET[$key]) && '' !== trim((string) wp_unslash($_GET[$key]))) {
			return true;
		}
	}

	return false;
}

/**
 * Query args of the FAQ directory.
 *
 * @param array $state Result of fixspark_faq_page_state().
 * @return array
 */
function fixspark_faq_page_query_args(array $state) {
	$args = [
		'post_type'           => 'faq',
		'post_status'         => 'publish',
		'posts_per_page'      => (int) $state['per_page'],
		'paged'               => max(1, (int) $state['paged']),
		'ignore_sticky_posts' => true,
		'orderby'             => ['menu_order' => 'ASC', 'date' => 'ASC', 'ID' => 'ASC'],
	];

	if ('' !== $state['search']) {
		$args['s'] = $state['search'];
	}

	if ('' !== $state['topic']) {
		$args['tax_query'] = [
			[
				'taxonomy' => 'faq-category',
				'field'    => 'slug',
				'terms'    => $state['topic'],
			],
		];
	}

	return $args;
}

/**
 * The FAQ directory query for the current request.
 *
 * Shared by the block template and the schema, so both always show the same
 * questions. A stale page number falls back to the first page while results
 * exist. The result is cached per request, so the block reuses the query the
 * schema already ran.
 *
 * @param int $per_page Questions per page.
 * @return array{state: array, query: WP_Query}
 */
function fixspark_faq_page_query($per_page = 0) {
	static $cache = [];

	$state = fixspark_faq_page_state($per_page);
	$key   = implode('|', [$state['per_page'], $state['search'], $state['topic'], $state['paged']]);

	if (isset($cache[$key])) {
		return $cache[$key];
	}

	$query = new WP_Query(fixspark_faq_page_query_args($state));

	if (!$query->have_posts() && $state['paged'] > 1) {
		$state['paged'] = 1;
		$query          = new WP_Query(fixspark_faq_page_query_args($state));
	}

	$cache[$key] = [
		'state' => $state,
		'query' => $query,
	];

	return $cache[$key];
}

/**
 * FAQ post ids that render on the current view.
 *
 * @param int $post_id Page being rendered; the queried object by default.
 * @return int[]
 */
function fixspark_faq_view_ids($post_id = 0) {
	$post_id = $post_id > 0 ? (int) $post_id : (int) get_queried_object_id();

	if ($post_id < 1) {
		return [];
	}

	$ids      = fixspark_faq_block_ids($post_id);
	$per_page = fixspark_faq_page_block_per_page($post_id);

	if (null !== $per_page && !fixspark_faq_page_is_filtered()) {
		$directory = fixspark_faq_page_query($per_page);

		foreach ($directory['query']->posts as $faq_post) {
			$ids[] = (int) $faq_post->ID;
		}
	}

	return array_values(array_unique($ids));
}

/**
 * Turn FAQ posts into Question entities.
 *
 * Items without a published post, title or answer are skipped, so the markup
 * only ever describes questions that actually render.
 *
 * @param int[] $faq_ids FAQ post ids.
 * @return array<int, array<string, mixed>>
 */
function fixspark_faq_questions(array $faq_ids) {
	$charset   = (string) get_bloginfo('charset');
	$questions = [];

	foreach ($faq_ids as $faq_id) {
		if ('publish' !== get_post_status($faq_id)) {
			continue;
		}

		$question = fixspark_plain_text(get_the_title($faq_id), $charset);
		$answer   = fixspark_plain_text((string) get_post_field('post_content', $faq_id), $charset);

		if ('' === $question || '' === $answer) {
			continue;
		}

		$questions[] = [
			'@type'          => 'Question',
			'name'           => $question,
			'acceptedAnswer' => [
				'@type' => 'Answer',
				'text'  => $answer,
			],
		];
	}

	return $questions;
}

/**
 * Add the questions to the WebPage node of the current page.
 *
 * Runs after the service `about` filter, so both links can coexist:
 * WebPage → about → Service and WebPage → mainEntity → Question[].
 *
 * @param array $data WebPage schema piece.
 * @return array
 */
function fixspark_schema_webpage_faq($data) {
	if (!is_array($data) || !empty($data['mainEntity'])) {
		return $data;
	}

	if (is_admin() || is_feed() || is_embed() || is_preview()) {
		return $data;
	}

	if (!is_singular() && !is_front_page()) {
		return $data;
	}

	$questions = fixspark_faq_questions(fixspark_faq_view_ids());

	if (empty($questions)) {
		return $data;
	}

	$types = isset($data['@type']) ? (array) $data['@type'] : ['WebPage'];

	if (!in_array('FAQPage', $types, true)) {
		$types[] = 'FAQPage';
	}

	$data['@type']      = array_values(array_unique($types));
	$data['mainEntity'] = $questions;

	return $data;
}

add_filter('wpseo_schema_webpage', 'fixspark_schema_webpage_faq', 20);
