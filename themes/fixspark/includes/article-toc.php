<?php

/**
 * Article table of contents.
 *
 * The TOC in `single-post.php` is generated from the rendered post content so
 * the sidebar never drifts away from the headings an editor actually wrote.
 * Every `<h2>` receives a stable slug as its `id` (authors may set their own),
 * and the same list feeds the anchor links.
 */

/**
 * Add an `id` to every H2 in the content and collect the headings.
 *
 * Headings keep an `id` they already have; missing ones are derived from the
 * heading text. Duplicated slugs get a numeric suffix so anchors stay unique.
 *
 * @param string $content Rendered post content.
 * @return array{content: string, headings: array<int, array{id: string, text: string}>}
 */
function fixspark_collect_h2_headings($content)
{
	$headings = [];
	$used_ids = [];

	if (!is_string($content) || '' === trim($content)) {
		return ['content' => '', 'headings' => $headings];
	}

	$content = preg_replace_callback(
		'/<h2\b([^>]*)>(.*?)<\/h2>/is',
		static function (array $matches) use (&$headings, &$used_ids) {
			$attributes = $matches[1];
			$inner_html = $matches[2];

			// Link label: inline markup dropped, entities decoded, spaces collapsed.
			$text = wp_strip_all_tags($inner_html);
			$text = trim(preg_replace('/\s+/u', ' ', $text));

			if ('' === $text) {
				return $matches[0];
			}

			$id = '';

			if (preg_match('/\bid=(["\'])(.*?)\1/i', $attributes, $id_match)) {
				$id = $id_match[2];
			}

			if ('' === $id) {
				$id = sanitize_title($text);
			}

			if ('' === $id) {
				return $matches[0];
			}

			// `five-checks`, `five-checks-2`, `five-checks-3`, ...
			$base_id = $id;
			$suffix = 2;

			while (isset($used_ids[$id])) {
				$id = $base_id . '-' . $suffix;
				$suffix++;
			}

			$used_ids[$id] = true;

			$attributes = preg_replace('/\s*\bid=(["\'])(.*?)\1/i', '', $attributes);
			$attributes .= ' id="' . esc_attr($id) . '"';

			$headings[] = [
				'id' => $id,
				'text' => $text,
			];

			return '<h2' . $attributes . '>' . $inner_html . '</h2>';
		},
		$content
	);

	return [
		'content' => $content,
		'headings' => $headings,
	];
}
