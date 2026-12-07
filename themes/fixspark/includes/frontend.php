<?php 

define("ASSETS_VERSION", "1.0.41");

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

	// Theme-owned scripts: live in `js/`, not in the generated `assets/` copy.
	wp_enqueue_script("guides-pagination", THEME_URI . "/js/guides-pagination.js", [], ASSETS_VERSION, true);
	wp_enqueue_script("faq-page", THEME_URI . "/js/faq-page.js", [], ASSETS_VERSION, true);
	wp_enqueue_script("cases-pagination", THEME_URI . "/js/cases-pagination.js", [], ASSETS_VERSION, true);
}
