<?php

/**
 * Editor token reference.
 *
 * Adds a "Tokens" button to the block editor header. The button opens a panel
 * listing every content token the site understands, with the current value as a
 * preview; clicking an entry copies `[[path]]` to the clipboard.
 *
 * The list is built from the ACF field group attached to the Theme options page,
 * so a new option field shows up in the editor without editing this file. Aliases
 * and virtual tokens are appended on top of the field list.
 *
 * @see includes/tokens.php for the resolution rules this list mirrors.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Field types whose stored value is usable inside content as text.
const FS_EDITOR_TOKEN_TYPES = [
    'text',
    'textarea',
    'wysiwyg',
    'number',
    'range',
    'email',
    'url',
    'select',
    'radio',
    'true_false',
    'checkbox',
    'link',
    'date_picker',
    'color_picker',
];

add_action('enqueue_block_editor_assets', 'fixspark_enqueue_editor_tokens');

/**
 * Load the editor button script and hand it the token list.
 *
 * @return void
 */
function fixspark_enqueue_editor_tokens()
{
    if (!current_user_can('edit_posts')) {
        return;
    }

    wp_enqueue_style(
        'fixspark-editor-tokens',
        THEME_URI . '/admin/editor-tokens.css',
        [],
        '1.0'
    );

    wp_enqueue_script(
        'fixspark-editor-tokens',
        THEME_URI . '/admin/editor-tokens.js',
        [],
        '1.0',
        true
    );

    wp_localize_script('fixspark-editor-tokens', 'fixsparkTokens', fixspark_editor_tokens_data());
}

/**
 * Payload for the editor button script.
 *
 * @return array
 */
function fixspark_editor_tokens_data()
{
    return [
        'button' => [
            'label' => __('Tokens', 'raft'),
            'title' => __('Content tokens from the Theme options page', 'raft'),
        ],
        'panel' => [
            'title' => __('Content tokens', 'raft'),
            'search' => __('Search tokens…', 'raft'),
            'empty' => __('No tokens found.', 'raft'),
            'copied' => __('Copied', 'raft'),
            'failed' => __('Copy failed', 'raft'),
            'hint' => __('Click a token to copy it. Add a filter with a pipe: [[path|money]], [[path|tel]], [[path|upper]], [[path|lower]], [[path|br]], [[path|raw]].', 'raft'),
        ],
        'groups' => fixspark_editor_token_groups(),
    ];
}

/**
 * Grouped token list: one entry per options tab, then aliases and system tokens.
 *
 * @return array[]
 */
function fixspark_editor_token_groups()
{
    $groups = [];
    $current_group = __('Theme', 'raft');

    foreach (fixspark_editor_option_fields() as $field) {
        $type = (string) ($field['type'] ?? '');
        $label = trim((string) ($field['label'] ?? ''));
        $name = trim((string) ($field['name'] ?? ''));

        // A tab starts the next group of the options page.
        if ('tab' === $type || 'acfe_tab' === $type) {
            $current_group = '' !== $label ? $label : $current_group;
            continue;
        }

        if ('' === $name) {
            continue;
        }

        $items = fixspark_editor_token_field_items($field);

        if (empty($items)) {
            continue;
        }

        if (!isset($groups[$current_group])) {
            $groups[$current_group] = [];
        }

        $groups[$current_group] = array_merge($groups[$current_group], $items);
    }

    $output = [];

    foreach ($groups as $label => $items) {
        $output[] = [
            'label' => $label,
            'items' => $items,
        ];
    }

    $output[] = [
        'label' => __('Aliases', 'raft'),
        'items' => fixspark_editor_token_alias_items(),
    ];

    $output[] = [
        'label' => __('System', 'raft'),
        'items' => fixspark_editor_token_system_items(),
    ];

    return $output;
}

/**
 * Fields of the field group(s) located on the Theme options page.
 *
 * @return array[]
 */
function fixspark_editor_option_fields()
{
    static $fields = null;

    if (null !== $fields) {
        return $fields;
    }

    $fields = [];

    if (!function_exists('acf_get_field_groups') || !function_exists('acf_get_fields')) {
        return $fields;
    }

    $field_groups = acf_get_field_groups(['options_page' => 'theme']);

    foreach ($field_groups as $field_group) {
        $group_fields = acf_get_fields($field_group['key']);

        if (!empty($group_fields)) {
            $fields = array_merge($fields, $group_fields);
        }
    }

    return $fields;
}

/**
 * Token entries produced by a single options field.
 *
 * @param array $field ACF field.
 * @return array[]
 */
function fixspark_editor_token_field_items(array $field)
{
    $type = (string) ($field['type'] ?? '');
    $name = trim((string) ($field['name'] ?? ''));
    $label = trim((string) ($field['label'] ?? ''));

    if ('' === $label) {
        $label = $name;
    }

    if ('group' === $type) {
        return fixspark_editor_token_group_items($field, $label);
    }

    if ('repeater' === $type) {
        return fixspark_editor_token_repeater_items($field, $label);
    }

    if (!in_array($type, FS_EDITOR_TOKEN_TYPES, true)) {
        return [];
    }

    return [fixspark_editor_token_item($name, $label, $type)];
}

/**
 * Tokens of a group field.
 *
 * A price group prints the current price as `[[name]]` and the previous one as
 * `[[name_old]]`; any other group is listed through its text sub fields.
 *
 * @param array  $field ACF group field.
 * @param string $label Group label.
 * @return array[]
 */
function fixspark_editor_token_group_items(array $field, $label)
{
    $name = (string) ($field['name'] ?? '');
    $sub_fields = (array) ($field['sub_fields'] ?? []);
    $sub_names = array_map(static fn($sub) => (string) ($sub['name'] ?? ''), $sub_fields);

    if (in_array('price', $sub_names, true)) {
        $items = [fixspark_editor_token_item($name, $label, 'price')];

        if (in_array('price_old', $sub_names, true)) {
            $items[] = fixspark_editor_token_item(
                $name . '_old',
                $label . ' ' . __('(old price)', 'raft'),
                'price'
            );
        }

        return $items;
    }

    $items = [];

    foreach ($sub_fields as $sub_field) {
        $sub_name = (string) ($sub_field['name'] ?? '');

        if ('' === $sub_name || !in_array($sub_field['type'] ?? '', FS_EDITOR_TOKEN_TYPES, true)) {
            continue;
        }

        $sub_label = trim((string) ($sub_field['label'] ?? ''));

        if ('' === $sub_label) {
            $sub_label = $sub_name;
        }

        $items[] = fixspark_editor_token_item(
            $name . '.' . $sub_name,
            $label . ' → ' . $sub_label,
            (string) $sub_field['type']
        );
    }

    return $items;
}

/**
 * Tokens of a repeater field, pointing at the first row.
 *
 * @param array  $field ACF repeater field.
 * @param string $label Repeater label.
 * @return array[]
 */
function fixspark_editor_token_repeater_items(array $field, $label)
{
    $name = (string) ($field['name'] ?? '');
    $items = [];

    foreach ((array) ($field['sub_fields'] ?? []) as $sub_field) {
        $sub_name = (string) ($sub_field['name'] ?? '');

        if ('' === $sub_name || !in_array($sub_field['type'] ?? '', FS_EDITOR_TOKEN_TYPES, true)) {
            continue;
        }

        $sub_label = trim((string) ($sub_field['label'] ?? ''));

        if ('' === $sub_label) {
            $sub_label = $sub_name;
        }

        $items[] = fixspark_editor_token_item(
            $name . '.0.' . $sub_name,
            $label . ' → ' . $sub_label . ' ' . __('(row 1)', 'raft'),
            (string) $sub_field['type']
        );
    }

    return $items;
}

/**
 * Short aliases declared in tokens.php.
 *
 * @return array[]
 */
function fixspark_editor_token_alias_items()
{
    $aliases = defined('FS_TOKEN_ALIASES') ? (array) FS_TOKEN_ALIASES : [];
    $items = [];

    foreach ($aliases as $alias => $field_name) {
        $items[] = fixspark_editor_token_item(
            (string) $alias,
            ucfirst((string) $alias) . ' (' . $field_name . ')',
            'alias'
        );
    }

    return $items;
}

/**
 * Virtual tokens resolved without an options field.
 *
 * @return array[]
 */
function fixspark_editor_token_system_items()
{
    return [
        fixspark_editor_token_item('year', __('Current year', 'raft'), 'system'),
        fixspark_editor_token_item('site_name', __('Site name', 'raft'), 'system'),
        fixspark_editor_token_item('site_url', __('Site URL', 'raft'), 'system'),
        fixspark_editor_token_item('google_rating', __('Google rating', 'raft'), 'system'),
        fixspark_editor_token_item('google_reviews', __('Google reviews count', 'raft'), 'system'),
    ];
}

/**
 * Build one clipboard entry.
 *
 * @param string $path  Token path without brackets.
 * @param string $label Human readable name.
 * @param string $type  Field type or a pseudo type (alias, system, price).
 * @return array
 */
function fixspark_editor_token_item($path, $label, $type)
{
    return [
        'token' => '[[' . $path . ']]',
        'label' => $label,
        'type' => $type,
        'value' => fixspark_editor_token_preview($path),
    ];
}

/**
 * Current value of a token, flattened to plain text for the list preview.
 *
 * @param string $path Token path without brackets.
 * @return string Empty when the token has no value yet.
 */
function fixspark_editor_token_preview($path)
{
    $token = '[[' . $path . ']]';
    $value = fixspark_tokens($token);

    // Unknown or empty tokens are returned as is; there is nothing to preview.
    if (!is_string($value) || $value === $token) {
        return '';
    }

    $value = trim(wp_strip_all_tags($value));

    if ('' === $value) {
        return '';
    }

    if (mb_strlen($value) > 90) {
        $value = mb_substr($value, 0, 90) . '…';
    }

    return $value;
}
