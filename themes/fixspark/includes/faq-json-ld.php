<?php

/**
 * FAQ structured data (JSON-LD).
 *
 * ACF block field values live in the block attributes, so the FAQ items can be
 * read before the block renders. That is what allows the FAQPage schema to be
 * printed in <head>: the block template itself runs after wp_head(), so it
 * cannot output there.
 *
 * Only the acf/faq block is inspected. Its picked questions are the same
 * relationship values the block renders and they are filtered to published FAQ
 * posts, so the markup never describes content that is not on the page.
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('wp_head', 'fixspark_print_faq_json_ld', 20);

/**
 * Collect the FAQ post ids picked in every acf/faq block of a post.
 *
 * Blocks can be nested (columns, groups), so inner blocks are walked as well.
 * Ids are de-duplicated while keeping the order they appear on the page.
 *
 * @param int $post_id Post whose content is scanned.
 * @return int[] FAQ post ids in display order.
 */
function fixspark_faq_json_ld_block_items($post_id) {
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
 * Turn stored HTML into the plain text schema expects.
 *
 * Block delimiters, comments and script/style bodies are removed before tags
 * are stripped; entities are decoded and whitespace is collapsed.
 *
 * @param string $html Stored post content.
 * @return string
 */
function fixspark_faq_json_ld_text($html) {
	$text = (string) $html;

	$text = (string) preg_replace('/<!--.*?-->/s', ' ', $text);
	$text = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $text);
	$text = wp_strip_all_tags($text, true);
	$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, (string) get_bloginfo('charset'));
	$text = (string) preg_replace('/\s+/u', ' ', $text);

	return trim($text);
}

/**
 * Build a FAQPage schema for the given FAQ posts.
 *
 * Items without a published post, title or answer are skipped, so the markup
 * only ever describes questions that actually render.
 *
 * @param int[] $faq_ids FAQ post ids.
 * @param int   $post_id Page the block is shown on.
 * @return array Schema object, or an empty array when there is nothing to output.
 */
function fixspark_faq_json_ld_schema(array $faq_ids, $post_id) {
	$entities = [];

	foreach ($faq_ids as $faq_id) {
		if ('publish' !== get_post_status($faq_id)) {
			continue;
		}

		$question = fixspark_faq_json_ld_text(get_the_title($faq_id));
		$answer   = fixspark_faq_json_ld_text((string) get_post_field('post_content', $faq_id));

		if ('' === $question || '' === $answer) {
			continue;
		}

		$entities[] = [
			'@type'          => 'Question',
			'name'           => $question,
			'acceptedAnswer' => [
				'@type' => 'Answer',
				'text'  => $answer,
			],
		];
	}

	if (empty($entities)) {
		return [];
	}

	$url = get_permalink($post_id);

	$schema = [
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	];

	// The anchor matches the section id used by the block (#faq).
	if ($url) {
		$schema['@id'] = $url . '#faq';
		$schema['url'] = $url;
	}

	return $schema;
}

/**
 * Print the FAQPage JSON-LD into <head>.
 *
 * Runs on the page that actually contains an acf/faq block; other views are
 * left untouched.
 *
 * @return void
 */
function fixspark_print_faq_json_ld() {
	if (is_admin() || is_feed() || is_embed() || is_preview()) {
		return;
	}

	if (!is_singular() && !is_front_page()) {
		return;
	}

	$post_id = (int) get_queried_object_id();

	if ($post_id < 1) {
		return;
	}

	$faq_ids = fixspark_faq_json_ld_block_items($post_id);

	if (empty($faq_ids)) {
		return;
	}

	$schema = fixspark_faq_json_ld_schema($faq_ids, $post_id);

	if (empty($schema)) {
		return;
	}

	$json = wp_json_encode(
		$schema,
		JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);

	if (!$json) {
		return;
	}

	echo "\n" . '<script type="application/ld+json">' . $json . '</script>' . "\n";
}
