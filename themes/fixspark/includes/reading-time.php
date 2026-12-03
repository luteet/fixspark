<?php

/**
 * Estimated reading time for posts.
 *
 * The value is calculated from the post content on save and stored in the
 * `reading_time` meta field (whole minutes). The template reads the meta field
 * instead of measuring on every request, so the number changes only when the
 * text changing it changes.
 */

/**
 * Meta key holding the reading time in minutes.
 */
const FIXSPARK_READING_TIME_META = 'reading_time';

/**
 * Words read per minute. Technical, non-native-oriented copy runs slower than
 * the usual 250 wpm figure.
 */
const FIXSPARK_READING_WORDS_PER_MINUTE = 200;

/**
 * Register the meta field so it is exposed to the editor and REST API.
 *
 * @return void
 */
function fixspark_register_reading_time_meta()
{
	register_post_meta('post', FIXSPARK_READING_TIME_META, [
		'type' => 'integer',
		'single' => true,
		'show_in_rest' => true,
		'auth_callback' => static function () {
			return current_user_can('edit_posts');
		},
	]);
}

add_action('init', 'fixspark_register_reading_time_meta');

/**
 * Count the readable words stored in the editor.
 *
 * Shortcodes and block markup are not prose: shortcodes are dropped, blocks are
 * rendered so their comments and attributes do not count as words, and the
 * remaining markup is stripped.
 *
 * @param string $content Raw `post_content`.
 * @return int
 */
function fixspark_count_reading_words($content)
{
	$content = is_string($content) ? $content : '';

	if ('' === trim($content)) {
		return 0;
	}

	$html = strip_shortcodes($content);

	if (function_exists('do_blocks')) {
		$html = do_blocks($html);
	}

	$text = wp_strip_all_tags($html);

	// `\s` does not match a non-breaking space without the Unicode flag.
	$words = preg_split('/[\s\x{00A0}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

	return is_array($words) ? count($words) : 0;
}

/**
 * Convert content into a whole number of minutes, never below one.
 *
 * @param string $content Raw `post_content`.
 * @return int
 */
function fixspark_calculate_reading_time($content)
{
	$words = fixspark_count_reading_words($content);

	if ($words < 1) {
		return 0;
	}

	return max(1, (int) ceil($words / FIXSPARK_READING_WORDS_PER_MINUTE));
}

/**
 * Recalculate the meta field whenever a post is saved.
 *
 * Runs on `save_post_post` after the editor and ACF have written their data,
 * and skips revisions, autosaves and statuses that carry no published text.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @return void
 */
function fixspark_save_reading_time($post_id, $post)
{
	if (! $post instanceof WP_Post || 'post' !== $post->post_type) {
		return;
	}

	if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
		return;
	}

	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}

	if (in_array($post->post_status, ['auto-draft', 'inherit', 'trash'], true)) {
		return;
	}

	$minutes = fixspark_calculate_reading_time($post->post_content);

	if ($minutes > 0) {
		update_post_meta($post_id, FIXSPARK_READING_TIME_META, $minutes);
	} else {
		delete_post_meta($post_id, FIXSPARK_READING_TIME_META);
	}
}

add_action('save_post_post', 'fixspark_save_reading_time', 20, 2);

/**
 * Reading time in minutes for a post.
 *
 * Falls back to calculating the value when the meta field is missing, which
 * covers posts saved before the field existed. The fallback does not write.
 *
 * @param int $post_id Post ID; defaults to the current post.
 * @return int
 */
function fixspark_get_reading_time($post_id = 0)
{
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();

	if ($post_id < 1) {
		return 0;
	}

	$minutes = (int) get_post_meta($post_id, FIXSPARK_READING_TIME_META, true);

	if ($minutes > 0) {
		return $minutes;
	}

	$content = get_post_field('post_content', $post_id);

	return is_string($content) ? fixspark_calculate_reading_time($content) : 0;
}

/**
 * Human label for the reading time, e.g. "8 min read".
 *
 * @param int $post_id Post ID; defaults to the current post.
 * @return string Empty string when the post has no readable content.
 */
function fixspark_reading_time_label($post_id = 0)
{
	$minutes = fixspark_get_reading_time($post_id);

	if ($minutes < 1) {
		return '';
	}

	return sprintf('%d min read', $minutes);
}
