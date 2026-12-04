<?php

/**
 * llms.txt served from the theme.
 *
 * Yoast generates an llms.txt file too, but the generated file starts with a
 * BOM and can contain links without a URL, which fails the llms.txt spec check
 * ("the first line must be an H1") and is useless for crawlers. This file
 * serves the same idea from the site data instead: one H1, a blockquote summary,
 * and lists of real links, always in sync with the published content.
 *
 * The Yoast llms.txt option must be off, otherwise its static file is served
 * first by the web server and this handler never runs.
 *
 * @package FixSpark
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * One `- [title](url): note` line.
 *
 * @param int    $post_id Post or page ID.
 * @param string $note    Optional short description.
 * @return string
 */
function fixspark_llms_txt_line($post_id, $note = '') {
	$url = get_permalink($post_id);

	if (!$url) {
		return '';
	}

	$title = fixspark_plain_text(get_the_title($post_id));
	$note  = fixspark_plain_text($note);

	$line = '- [' . $title . '](' . esc_url_raw($url) . ')';

	return '' !== $note ? $line . ': ' . $note : $line;
}

/**
 * Service pages with their short description.
 *
 * @return string[]
 */
function fixspark_llms_txt_services() {
	$ids = get_posts([
		'post_type'     => 'services',
		'post_status'   => 'publish',
		'numberposts'   => -1,
		'orderby'       => ['menu_order' => 'ASC', 'date' => 'ASC'],
		'fields'        => 'ids',
		'no_found_rows' => true,
	]);

	$lines = [];

	foreach ((array) $ids as $id) {
		$line = fixspark_llms_txt_line($id, (string) get_field('short_description', $id));

		if ('' !== $line) {
			$lines[] = $line;
		}
	}

	return $lines;
}

/**
 * Service area pages.
 *
 * @return string[]
 */
function fixspark_llms_txt_areas() {
	$lines = [];

	foreach (fixspark_area_page_ids() as $id) {
		$line = fixspark_llms_txt_line($id);

		if ('' !== $line) {
			$lines[] = $line;
		}
	}

	return $lines;
}

/**
 * Published guides with their excerpt.
 *
 * @return string[]
 */
function fixspark_llms_txt_posts() {
	$ids = get_posts([
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'numberposts'   => 20,
		'fields'        => 'ids',
		'no_found_rows' => true,
	]);

	$lines = [];

	foreach ((array) $ids as $id) {
		$note  = fixspark_plain_text(get_the_excerpt($id));
		$line  = fixspark_llms_txt_line($id, $note);

		if ('' !== $line) {
			$lines[] = $line;
		}
	}

	return $lines;
}

/**
 * The pages that make up the site structure.
 *
 * @return string[]
 */
function fixspark_llms_txt_pages() {
	$slugs = ['about', 'pricing', 'repairs', 'faq', 'guides', 'privacy-policy', 'terms-of-service'];
	$lines = [];

	foreach ($slugs as $slug) {
		$page = get_page_by_path($slug);

		if (!$page instanceof WP_Post) {
			continue;
		}

		$line = fixspark_llms_txt_line($page->ID);

		if ('' !== $line) {
			$lines[] = $line;
		}
	}

	return $lines;
}

/**
 * Full llms.txt body.
 *
 * @return string
 */
function fixspark_llms_txt_content() {
	$summary = fixspark_tokens(
		'Licensed, insured appliance repair across San Diego County. [[diagnostic]] diagnostic credited toward the repair, 90-day parts and labor warranty.'
	);

	$sections = [
		'Services'      => fixspark_llms_txt_services(),
		'Service areas' => fixspark_llms_txt_areas(),
		'Guides'        => fixspark_llms_txt_posts(),
		'Company'       => fixspark_llms_txt_pages(),
	];

	$lines = [
		'# ' . get_bloginfo('name') . ': appliance repair in San Diego County',
		'',
		'> ' . $summary,
	];

	foreach ($sections as $title => $items) {
		if (empty($items)) {
			continue;
		}

		$lines[] = '';
		$lines[] = '## ' . $title;
		$lines   = array_merge($lines, $items);
	}

	$lines[] = '';
	$lines[] = '## Optional';
	$lines[] = '- [Sitemap](' . esc_url_raw(home_url('/sitemap_index.xml')) . ')';

	return implode("\n", $lines) . "\n";
}

/**
 * Serve /llms.txt.
 *
 * The file does not exist on disk, so WordPress answers with a 404 and this
 * handler replaces that response with the generated text.
 *
 * @return void
 */
function fixspark_maybe_output_llms_txt() {
	if (!is_404()) {
		return;
	}

	$request = wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
	$target  = wp_parse_url(home_url('/llms.txt'), PHP_URL_PATH);

	if (!$request || !$target || rtrim((string) $request, '/') !== rtrim((string) $target, '/')) {
		return;
	}

	status_header(200);
	header('Content-Type: text/plain; charset=UTF-8');
	echo fixspark_llms_txt_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text, built from escaped values.
	exit;
}

add_action('template_redirect', 'fixspark_maybe_output_llms_txt', 1);
