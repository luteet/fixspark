<?php 

define("ASSETS_VERSION", "1.0.53");

function add_type_attribute($tag, $handle, $src) {

    if ( 'main' !== $handle ) {
        return $tag;
    }

    $tag = '<script type="module" src="' . esc_url( $src ) . '"></script>';
    return $tag;
}

add_filter('script_loader_tag', 'add_type_attribute' , 10, 3); 

add_action('wp_enqueue_scripts', 'theme_add_scripts');
function theme_add_scripts()
{

	wp_enqueue_style("style", ASSETS_URI . "css/style.min.css", [], ASSETS_VERSION);
	wp_enqueue_script("libs", ASSETS_URI . "js/libs.min.js", [], ASSETS_VERSION, true);
	wp_enqueue_script("main", ASSETS_URI . "js/main.js", [], ASSETS_VERSION, true);
}

/**
 * Theme-owned scripts: live in `js/`, not in the generated `assets/` copy.
 *
 * They are not enqueued globally: each one is attached to the block that needs
 * it through fixspark_enqueue_theme_script(), so a page without the block never
 * downloads the file.
 *
 * @return array<string, string> Handle => path relative to the theme root.
 */
function fixspark_theme_scripts()
{
	return [
		'guides-pagination' => 'js/guides-pagination.js',
		'faq-page'          => 'js/faq-page.js',
		'cases-pagination'  => 'js/cases-pagination.js',
	];
}

/**
 * Enqueue one theme-owned script by its handle from fixspark_theme_scripts().
 *
 * Called from a block render template, which runs before wp_footer(), so the
 * script is printed together with the other footer scripts. Unknown handles are
 * ignored.
 *
 * @param string $handle Script handle.
 * @return void
 */
function fixspark_enqueue_theme_script($handle)
{
	$scripts = fixspark_theme_scripts();

	if (!isset($scripts[$handle])) {
		return;
	}

	if (!wp_script_is($handle, 'registered')) {
		wp_register_script($handle, THEME_URI . '/' . $scripts[$handle], [], ASSETS_VERSION, true);
	}

	wp_enqueue_script($handle);
}
