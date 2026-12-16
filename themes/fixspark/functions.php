<?php

define('THEME_PATH', get_template_directory());
define('THEME_URI', get_template_directory_uri());

define('ASSETS_PATH', THEME_PATH . '/assets/');
define('ASSETS_URI', THEME_URI . '/assets/');



// --- FRONTEND ---

require_once ("includes/frontend.php");

// --- /FRONTEND ---



// --- THEME ---

require_once ("includes/theme-setup.php");

// --- /THEME ---



// --- UTILITIES ---

require_once ("includes/utilities.php");
require_once ("includes/images.php");

// --- /UTILITIES ---



// --- GOOGLE REVIEWS ---

// Reviews section data: rows of the Google Reviews plugin tables.
require_once ("includes/reviews.php");

// --- /GOOGLE REVIEWS ---



// --- PRICE NOTE ---

require_once ("includes/price-note.php");

// --- /PRICE NOTE ---



// --- ARTICLE TOC ---

require_once ("includes/article-toc.php");

// --- /ARTICLE TOC ---



// --- READING TIME ---

require_once ("includes/reading-time.php");

// --- /READING TIME ---



// --- CONTENT TOKENS ---

require_once ("includes/tokens.php");
require_once ("includes/editor-tokens.php");

// --- /CONTENT TOKENS ---



// --- SHORTCODES ---

require_once ("includes/shortcodes.php");

// --- /SHORTCODES ---



// --- MENU ---

register_nav_menus( array( 'primary' => esc_html__( 'Primary Menu', 'raft' ) ) );

// --- /MENU ---



// --- CUSTOM POST TYPES ---

require_once ("includes/custom-post-types.php");

// --- /CUSTOM POST TYPES ---



// --- ARCHIVES ---

// Empty archive views are redirected to the Guides hub; rewrite cache is flushed once.
require_once ("includes/archives.php");

// --- /ARCHIVES ---



// --- LLMS.TXT ---

// /llms.txt generated from the published content (the Yoast option must be off).
require_once ("includes/llms-txt.php");

// --- /LLMS.TXT ---



// --- ACF BLOCKS ---

require_once ("includes/blocks.php");

// --- /ACF BLOCKS ---



// --- FAQ JSON-LD ---

require_once ("includes/faq-json-ld.php");

// --- /FAQ JSON-LD ---



// --- EDITOR ---

require_once ("includes/editor-links.php");

// --- /EDITOR ---



// --- DISABLING GUTENBERG CSS ---

/**
 * Remove the block editor styles from the frontend.
 *
 * This is a classic theme: markup and styles come from the compiled `layout`
 * bundle, so the default block stylesheets only fight with it. Core block styles
 * are enqueued on `wp_enqueue_scripts`, while global (theme.json) styles can also
 * be enqueued late on `wp_footer`, hence the second pass.
 *
 * @return void
 */
function fixspark_remove_block_styles()
{
	$handles = [
		'wp-block-library',
		'wp-block-library-theme',
		'classic-theme-styles',
		'global-styles',
		'core-block-supports',
	];

	foreach ($handles as $handle) {
		wp_dequeue_style($handle);
	}

	// Per-block stylesheets (`wp-block-paragraph`, `wp-block-navigation`, ...) are
	// enqueued only when the matching block renders, so they are matched by prefix.
	foreach ((array) wp_styles()->queue as $handle) {
		if (0 === strpos($handle, 'wp-block-')) {
			wp_dequeue_style($handle);
		}
	}
}

add_action('wp_enqueue_scripts', 'fixspark_remove_block_styles', 100);
add_action('wp_footer', 'fixspark_remove_block_styles', 10);

// --- /DISABLING GUTENBERG CSS ---



// --- BREADCRUMBS ---

require_once ("includes/breadcrumbs.php");

// --- /BREADCRUMBS ---


// --- 404 LOGGER ---

require_once ("includes/404-logger.php");

// --- /404 LOGGER ---



// --- UPDATE EMAILS ---

// Silence "plugins were updated" and related core update notification emails.
require_once ("includes/update-emails.php");

// --- /UPDATE EMAILS ---


// --- CF7 ---

require_once ("includes/cf7.php");

// --- /CF7 ---


// --- YOAST SEO ---

// Remove the author sitemap from the Yoast sitemap index.
require_once ("includes/yoast.php");

// Structured data: LocalBusiness details added to the Yoast schema graph.
require_once ("includes/schema.php");

// --- /YOAST SEO ---


// --- CACHE ---

require_once ("includes/wpfc-cache.php");

// --- /CACHE ---
