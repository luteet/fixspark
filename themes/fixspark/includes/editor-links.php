<?php

/**
 * Block editor links.
 *
 * Block previews render the same markup as the site, links included. In the
 * editor canvas a click on such a link would replace the post with the target
 * page, so a small script opens canvas links in a new browser tab instead. The
 * markup stays untouched and the site is unaffected.
 *
 * Post types listed in FIXSPARK_EDITOR_DEFAULT_POST_TYPES keep the plain editor
 * and do not get the script.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('enqueue_block_editor_assets', 'fixspark_enqueue_editor_links');

/**
 * Load the canvas link opener script.
 *
 * @return void
 */
function fixspark_enqueue_editor_links()
{
    if (!current_user_can('edit_posts')) {
        return;
    }

    $screen = get_current_screen();

    if ($screen && in_array($screen->post_type, FIXSPARK_EDITOR_DEFAULT_POST_TYPES, true)) {
        return;
    }

    wp_enqueue_script(
        'fixspark-editor-links',
        THEME_URI . '/admin/editor-link-opener.js',
        [],
        '1.0',
        true
    );
}
