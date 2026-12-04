<?php

/**
 * Theme setup and block editor canvas.
 *
 * Base theme supports plus the styles that make the block editor canvas match
 * the frontend: the compiled bundle is injected through the editor settings and
 * the post title gets its own rules. Post types listed in
 * FIXSPARK_EDITOR_DEFAULT_POST_TYPES and pages using a template listed in
 * FIXSPARK_EDITOR_DEFAULT_PAGE_TEMPLATES keep the plain WordPress editor: they
 * get a narrower canvas and load neither the frontend stylesheet nor the editor
 * helper scripts (see includes/editor-links.php).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_theme_support('custom-logo');
add_theme_support('post-thumbnails');
add_theme_support('title-tag');
add_filter( 'excerpt_more', fn() => '...' );

// Load the built frontend stylesheet into the editor canvas so block previews match the site.
add_theme_support('editor-styles');

// Block editor only: the stylesheet is passed through the editor settings instead of
// add_editor_style(), which would also inject it into the classic editor.
add_filter('block_editor_settings_all', 'fixspark_editor_canvas_styles', 10, 2);

// The frontend bundle normalizes headings, so the post title needs its own editor styles.
add_filter('block_editor_settings_all', 'fixspark_editor_title_styles');

function fixspark_editor_title_styles($settings)
{
	$settings['styles'][] = [
		'css' => '
			.wp-block-post-title {
				font-family: var(--font-display, "Plus Jakarta Sans", sans-serif);
				font-size: clamp(32px, 3.4vw, 48px);
				font-weight: var(--weight-bold, 700);
				line-height: 1.1;
				letter-spacing: -0.02em;

				margin: 24px 0 28px;
			}

			.acf-block-component:not(:first-child) {
				margin-top: 16px;
			}

			.acf-block-component:last-of-type {
				margin-bottom: 32px;
			}

			.acf-block-empty {
				padding: 24px;

				background: var(--surface-alt);
				border: 1px dashed var(--border-strong);
				border-radius: var(--radius-md);

				text-align: center;
			}

			.acf-block-empty__title {
				margin: 0 0 8px;

				font-family: var(--font-display, "Plus Jakarta Sans", sans-serif);
				font-size: 18px;
				font-weight: 600;

				color: var(--fg);
			}

			.acf-block-empty__text {
				max-width: 60ch;
				margin: 0 auto;

				font-size: var(--text-xs, 13px);
				line-height: 1.5;

				color: var(--fg-2);
			}
		',
	];

	return $settings;
}

/**
 * Post types that keep the plain WordPress editor.
 *
 * For these the editor canvas gets a narrower layout than the theme.json defaults
 * and loads neither the frontend stylesheet nor the theme's editor helper scripts.
 */
const FIXSPARK_EDITOR_DEFAULT_POST_TYPES = ['post'];

/**
 * Page templates that keep the plain WordPress editor, like the post types above.
 *
 * The value matches `_wp_page_template`, i.e. the path relative to the theme root.
 */
const FIXSPARK_EDITOR_DEFAULT_PAGE_TEMPLATES = ['pages/text-page.php'];

/**
 * Canvas widths applied to the narrow post types, overriding the theme.json values.
 */
const FIXSPARK_EDITOR_NARROW_CONTENT_SIZE = '760px';
const FIXSPARK_EDITOR_NARROW_WIDE_SIZE = '1000px';

/**
 * True when a post keeps the plain editor: a listed post type or a page that
 * uses one of the listed templates.
 *
 * @param int|WP_Post|null $post Post object, post ID or the current post.
 * @return bool
 */
function fixspark_is_editor_default_post($post = null)
{
	$post = get_post($post);

	if (!$post) {
		return false;
	}

	if (in_array($post->post_type, FIXSPARK_EDITOR_DEFAULT_POST_TYPES, true)) {
		return true;
	}

	return 'page' === $post->post_type
		&& in_array(get_page_template_slug($post), FIXSPARK_EDITOR_DEFAULT_PAGE_TEMPLATES, true);
}

/**
 * Narrow the editor canvas for the configured post types.
 *
 * The theme.json layout sizes are shared by every post type, so they are overridden
 * here instead: both in the editor settings and via the CSS variables the block
 * editor derives from them.
 *
 * @param array $settings Block editor settings.
 * @return array
 */
function fixspark_editor_narrow_canvas($settings)
{
	$layout = $settings['__experimentalFeatures']['layout'] ?? [];

	$layout['contentSize'] = FIXSPARK_EDITOR_NARROW_CONTENT_SIZE;
	$layout['wideSize'] = FIXSPARK_EDITOR_NARROW_WIDE_SIZE;

	$settings['__experimentalFeatures']['layout'] = $layout;

	$settings['styles'][] = [
		'css' => sprintf(
			'.is-root-container { --wp--style--global--content-size: %1$s; --wp--style--global--wide-size: %2$s; }',
			FIXSPARK_EDITOR_NARROW_CONTENT_SIZE,
			FIXSPARK_EDITOR_NARROW_WIDE_SIZE
		),
	];

	return $settings;
}

/**
 * Add the compiled frontend stylesheet to the block editor canvas.
 *
 * The stylesheet goes first in the settings list so its `@import` stays at the top
 * of the editor stylesheet and the styles below it can still override it.
 *
 * @param array                   $settings Block editor settings.
 * @param WP_Block_Editor_Context $context  Block editor context.
 * @return array
 */
function fixspark_editor_canvas_styles($settings, $context = null)
{
	if (fixspark_is_editor_default_post($context->post ?? null)) {
		return fixspark_editor_narrow_canvas($settings);
	}

	array_unshift($settings['styles'], [
		'css' => sprintf('@import url("%s");', ASSETS_URI . 'css/style.min.css?v=' . ASSETS_VERSION),
	]);

	return $settings;
}
