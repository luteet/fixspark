<?php

define('THEME_PATH', get_template_directory());
define('THEME_URI', get_template_directory_uri());

define('ASSETS_PATH', THEME_PATH . '/assets/');
define('ASSETS_URI', THEME_URI . '/assets/');



// --- FRONTEND ---

require_once ("includes/frontend.php");

// --- /FRONTEND ---



// --- THEME ---

add_theme_support('custom-logo');
add_theme_support('post-thumbnails');
add_theme_support('title-tag');
add_filter( 'excerpt_more', fn() => '...' );

// Load the built frontend stylesheet into the editor canvas so block previews match the site.
add_theme_support('editor-styles');

// Block editor only: the stylesheet is passed through the editor settings instead of
// add_editor_style(), which would also inject it into the classic editor.
add_filter('block_editor_settings_all', 'fixspark_editor_canvas_styles');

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
 * Add the compiled frontend stylesheet to the block editor canvas.
 *
 * The stylesheet goes first in the settings list so its `@import` stays at the top
 * of the editor stylesheet and the styles below it can still override it.
 *
 * @param array $settings Block editor settings.
 * @return array
 */
function fixspark_editor_canvas_styles($settings)
{
	array_unshift($settings['styles'], [
		'css' => sprintf('@import url("%s");', ASSETS_URI . 'css/style.min.css?v=' . ASSETS_VERSION),
	]);

	return $settings;
}


// --- /THEME ---



// --- UTILITIES ---

require_once ("includes/utilities.php");
require_once ("includes/images.php");

// --- /UTILITIES ---



// --- CONTENT TOKENS ---

require_once ("includes/tokens.php");
require_once ("includes/editor-tokens.php");

// --- /CONTENT TOKENS ---



// --- MENU ---

register_nav_menus( array( 'primary' => esc_html__( 'Primary Menu', 'raft' ) ) );

// --- /MENU ---



// --- CUSTOM POST TYPES ---

require_once ("includes/custom-post-types.php");

// --- /CUSTOM POST TYPES ---



// --- ACF BLOCKS ---

require_once ("includes/blocks.php");

// --- /ACF BLOCKS ---



// --- EDITOR ---

require_once ("includes/editor-links.php");

// --- /EDITOR ---



// --- DISABLING GUTENBERG CSS ---

function remove_wp_block_library_css(){
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
}

add_action( 'wp_enqueue_scripts', 'remove_wp_block_library_css', 100 );

// --- /DISABLING GUTENBERG CSS ---



// --- BREADCRUMBS ---

// require_once ("includes/breadcrumbs.php");

// --- /BREADCRUMBS ---


// --- 404 LOGGER ---

require_once ("includes/404-logger.php");

// --- /404 LOGGER ---



// --- UPDATE EMAILS ---

// Silence "plugins were updated" and related core update notification emails.
require_once ("includes/update-emails.php");

// --- /UPDATE EMAILS ---
