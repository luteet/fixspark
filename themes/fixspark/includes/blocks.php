<?php

/**
 * ACF blocks.
 *
 * Every block lives in its own folder under `parts/blocks/<block>/` together
 * with a `block.json` and its render template. Field groups are stored in the
 * ACF admin (location: block == acf/<block>).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('acf/init', 'fixspark_register_acf_blocks');

add_filter('block_categories_all', 'fixspark_register_block_category', 10, 2);
add_filter('block_categories', 'fixspark_register_block_category', 10, 2);

/**
 * Register the theme block category and put it at the top of the inserter list.
 *
 * `block_categories_all` is used on WP 5.8+, `block_categories` is the legacy
 * filter kept as a fallback. The loop guards against double registration when
 * both filters fire.
 *
 * @param array $categories        Block categories.
 * @param mixed $editor_context    Editor context (unused).
 * @return array
 */
function fixspark_register_block_category($categories, $editor_context = null)
{
    foreach ($categories as $category) {
        if ('fixspark' === $category['slug']) {
            return $categories;
        }
    }

    return array_merge(
        [
            [
                'slug' => 'fixspark',
                'title' => __('Fix Spark', 'raft'),
            ],
        ],
        $categories
    );
}

/**
 * Register ACF blocks declared with a `block.json` file.
 *
 * ACF reads the `acf` key of the metadata (mode, render template) when the
 * block is registered, so registration happens on `acf/init`.
 *
 * @return void
 */
function fixspark_register_acf_blocks()
{
    if (!function_exists('acf_register_block_type')) {
        return;
    }

    $block_files = glob(THEME_PATH . '/parts/blocks/*/block.json');

    if (empty($block_files)) {
        return;
    }

    foreach ($block_files as $block_file) {
        register_block_type(dirname($block_file));
    }
}
