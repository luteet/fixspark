<?php

/**
 * Price notes.
 *
 * A price note explains the "~" prefix that marks approximate repair prices.
 * Long notes make a section look text-heavy, so the note is analysed by
 * sentence count: the first sentence stays visible, the remaining ones move
 * into a tooltip behind an info icon.
 *
 * Markup and behaviour live in the layout build: `components/price-note.scss`
 * and `modules/price-note.js` (tippy.js). This file only decides where to cut.
 */

/**
 * Split a note into the visible part and the tooltip part.
 *
 * Notes with a single sentence are rendered as-is, so null is returned.
 *
 * @param string $note Note text or HTML.
 * @return array|null [visible, tooltip] or null when there is nothing to hide.
 */
function fixspark_split_price_note($note) {

	$note = trim((string) $note);

	if ('' === $note) {
		return null;
	}

	// Paragraph markup: the first paragraph stays visible, the rest goes to the tooltip.
	if (preg_match('/^(<(p|div|ul|ol)[^>]*>.*?<\/\2>)\s*(.+)$/is', $note, $matches)) {
		return [trim($matches[1]), trim($matches[3])];
	}

	// Sentence count is taken from plain text, with <br> treated as whitespace.
	$plain = str_replace(['<br>', '<br/>', '<br />'], ' ', $note);
	$plain = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($plain)));

	if ('' === $plain) {
		return null;
	}

	$sentences = preg_split('/(?<=[.!?])\s+/u', $plain);

	// preg_split() returns false on malformed UTF-8, the note then prints in full.
	if (!is_array($sentences) || count($sentences) < 2) {
		return null;
	}

	// Cut the original markup at the same place, keeping tags intact.
	// A <br> or &nbsp; right after the full stop works as the sentence break too.
	$parts = preg_split('/(?<=[.!?])(?:\s|&nbsp;|<br\s*\/?>)+/iu', $note, 2);

	if (!is_array($parts) || empty($parts[1]) || '' === trim($parts[1])) {
		return null;
	}

	return [trim($parts[0]), trim($parts[1])];
}

/**
 * Render a .price-note paragraph.
 *
 * Notes of two or more sentences keep the first sentence visible and expose
 * the rest through the info-icon tooltip; shorter notes print in full.
 *
 * @param string $note Note text or HTML.
 * @param array  $args {
 *     @type string $class Extra class names for the paragraph.
 *     @type bool   $mark  Whether to print the "~" mark. Default true.
 * }
 * @return void
 */
function fixspark_price_note($note, $args = []) {

	$note = trim((string) $note);

	if ('' === $note) {
		return;
	}

	$args = wp_parse_args($args, [
		'class' => '',
		'mark'  => true,
	]);

	$classes = trim('price-note ' . $args['class']);
	$split   = fixspark_split_price_note($note);

	echo '<p class="' . esc_attr($classes) . '">';

	if ($args['mark']) {
		echo '<span class="price-note__mark" aria-hidden="true">~</span>';
	}

	if ($split) {
		echo '<span class="price-note__text">' . wp_kses_post($split[0]) . ' <button type="button" class="price-note__more" aria-label="More on how repair prices are set">'
			. '<svg width="14" height="14" aria-hidden="true" focusable="false"><use href="' . esc_url(ASSETS_URI . 'img/sprites.svg?v=' . ASSETS_VERSION . '#info') . '" /></svg>'
			. '</button></span>'
			. '<span class="price-note__tip" hidden>' . wp_kses_post($split[1]) . '</span>';
	} else {
		echo '<span>' . wp_kses_post($note) . '</span>';
	}

	echo '</p>';
}
