<?php

/**
 * Content tokens.
 *
 * A content field keeps a token, the theme replaces it with a stored value:
 *
 *     Diagnostic [[diagnostic]] was [[diagnostic_old]]
 *
 * renders as `Diagnostic $70 was $89`, so the number lives in one place only.
 *
 * Syntax: [[path]] or [[path|filter|filter]]
 *
 *   Price groups are shortened to the field name: `[[diagnostic]]` prints `$70`,
 *   `[[diagnostic_old]]` prints the previous price `$89`.
 *
 *   Anything else is an ACF field name on the Theme options page. Dots dive into
 *   values: `[[advantages.0.advantage_text]]`. Short aliases: `[[phone]]`,
 *   `[[address]]`, `[[hours]]`. Virtual tokens: `[[year]]`, `[[site_name]]`,
 *   `[[site_url]]`, `[[phone_tel]]` (a ready-to-use `tel:` link for `[[phone]]`),
 *   `[[google_rating]]` and `[[google_reviews]]` (rating and review count from
 *   the Google Reviews plugin data; both stay as tokens until it has any).
 *
 *   Filters: money, tel, upper, lower, br, raw.
 *
 * Curly braces are NOT used on purpose: tag_wrapper() in utilities.php turns
 * `{{ ... }}` into <strong>, so tokens must not collide.
 */

if (!defined('ABSPATH')) {
    exit;
}

// [[path]] + optional pipe filters.
const FS_TOKEN_PATTERN = '/\[\[\s*([a-zA-Z0-9_.\-]+)\s*((?:\|\s*[a-zA-Z_]+)*)\s*\]\]/';

// Short aliases for verbose field names.
const FS_TOKEN_ALIASES = [
    'phone' => 'contacts_phone',
    'address' => 'contacts_address',
    'full_address' => 'contacts_full_address',
];

/**
 * Read a Theme options field, null when it has no value.
 *
 * @param string $name ACF field name.
 * @return mixed
 */
function fixspark_token_option($name)
{
    if (!function_exists('get_field')) {
        return null;
    }

    $value = get_field($name, 'option');

    if (null === $value || '' === $value || false === $value) {
        return null;
    }

    return $value;
}

/**
 * Format a price, empty string when there is nothing to show.
 *
 * @param mixed $price Raw stored price.
 * @return string|null Null when empty, so the token stays visible.
 */
function fixspark_token_price($price)
{
    if (null === $price || '' === (string) $price) {
        return null;
    }

    return '$' . trim((string) $price);
}

/**
 * Build a dialable `tel:` URI from a stored phone number.
 *
 * Digits only, with the US country code prepended: `(619) 555-0142` becomes
 * `tel:+16195550142`. A number that already starts with the country code is
 * not prefixed twice.
 *
 * @param mixed $phone Raw stored phone value.
 * @return string|null Null when the number has no digits, so the token stays visible.
 */
function fixspark_token_tel($phone)
{
    if (!is_scalar($phone)) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', (string) $phone);

    if ('' === $digits) {
        return null;
    }

    if (11 === strlen($digits) && '1' === $digits[0]) {
        $digits = substr($digits, 1);
    }

    return '+1' . $digits;
}

/**
 * Rating summary from the Google Reviews plugin data.
 *
 * The plugin is optional: without its tables the summary is empty and the
 * tokens stay visible instead of printing an unverified rating.
 *
 * @return array{rating: string, count: int}
 */
function fixspark_token_google_summary()
{
    if (!function_exists('fixspark_get_google_rating')) {
        return ['rating' => '', 'count' => 0];
    }

    return fixspark_get_google_rating();
}

/**
 * Resolve a token path to its raw value.
 *
 * @param string $path Token path, e.g. `diagnostic`, `diagnostic_old`, `advantages.0.advantage_text`.
 * @return mixed Null when the path does not exist.
 */
function fixspark_token_value($path)
{
    switch ($path) {
        case 'year':
            return date_i18n('Y');
        case 'site_name':
            return get_bloginfo('name');
        case 'admin_email':
            return get_bloginfo('admin_email');
        case 'site_url':
            return home_url('/');
        case 'google_rating':
            $google = fixspark_token_google_summary();

            return '' !== $google['rating'] ? $google['rating'] : null;
        case 'google_reviews':
        case 'google_review_count':
            $google = fixspark_token_google_summary();

            return $google['count'] > 0 ? number_format_i18n($google['count']) : null;
        case 'contacts_hours':
        case 'hours':
            $hours = get_field("contacts_hours", "option");
            $days = get_field("contacts_days", "option");

            return $days["from"]["label"] . " – " . $days["to"]["label"] . ", " . date('g A', strtotime($hours["from"])) . " – " . date('g A', strtotime($hours["to"]));
        case 'phone_full':
            return fixspark_token_tel(fixspark_token_option('contacts_phone'));
    }

    $path = FS_TOKEN_ALIASES[$path] ?? $path;

    // `diagnostic_old` reads the previous price of the `diagnostic` group.
    if (substr($path, -4) === '_old') {
        $group = fixspark_token_option(substr($path, 0, -4));

        if (is_array($group) && array_key_exists('price_old', $group)) {
            return fixspark_token_price($group['price_old']);
        }
    }

    // Flat field name: a price group prints its current price.
    if (false === strpos($path, '.')) {
        $value = fixspark_token_option($path);

        if (is_array($value) && array_key_exists('price', $value)) {
            return fixspark_token_price($value['price']);
        }

        return $value;
    }

    // Dotted path: dive into the value of the first field.
    $parts = explode('.', $path);
    $value = fixspark_token_option(array_shift($parts));

    foreach ($parts as $key) {
        if (!is_array($value) || !array_key_exists($key, $value)) {
            return null;
        }

        $value = $value[$key];
    }

    return $value;
}

/**
 * Turn a raw token value into a string, applying pipe filters.
 *
 * @param mixed    $value   Raw value from fixspark_token_value().
 * @param string[] $filters Filter names in call order.
 * @return string
 */
function fixspark_token_format($value, array $filters = [])
{
    if (is_array($value)) {
        $value = implode(', ', array_filter(array_map(
            static fn($item) => is_scalar($item) ? (string) $item : '',
            $value
        ), 'strlen'));
    }

    $value = (string) $value;

    // Escape first, so `br` can add real markup afterwards and stay safe.
    if (!in_array('raw', $filters, true)) {
        $value = esc_html($value);
    }

    foreach ($filters as $filter) {
        switch ($filter) {
            case 'money':
                // Price tokens are already formatted, do not double the sign.
                if (0 !== strpos($value, '$')) {
                    $value = '$' . trim($value);
                }
                break;
            case 'tel':
                $value = 'tel:' . preg_replace('/[^0-9+]/', '', $value);
                break;
            case 'upper':
                $value = mb_strtoupper($value);
                break;
            case 'lower':
                $value = mb_strtolower($value);
                break;
            case 'br':
                $value = nl2br($value, false);
                break;
        }
    }

    return $value;
}

/**
 * Replace every [[token]] in a string.
 *
 * Unknown or empty tokens are left untouched, so a typo is visible in the
 * markup instead of silently printing nothing.
 *
 * @param string $text Content with tokens.
 * @return string
 */
function fixspark_tokens($text)
{
    if (!is_string($text) || false === strpos($text, '[[')) {
        return $text;
    }

    return preg_replace_callback(FS_TOKEN_PATTERN, static function (array $matches) {
        $value = fixspark_token_value($matches[1]);

        if (null === $value || false === $value || '' === $value) {
            return $matches[0];
        }

        $filters = array_filter(array_map(
            'trim',
            explode('|', ltrim($matches[2], '|'))
        ), 'strlen');

        return fixspark_token_format($value, $filters);
    }, $text);
}

/**
 * Read an ACF option field with tokens already replaced.
 *
 * Use where get_field() result does not go through the filters below
 * (REST responses, custom queries, attribute values).
 *
 * @param string $name ACF field name on the Theme options page.
 * @param string $default Returned when the field is empty.
 * @return string
 */
function fixspark_option($name, $default = '')
{
    $value = fixspark_token_option($name);

    if (null === $value) {
        return $default;
    }

    return fixspark_tokens(is_string($value) ? $value : '');
}

/**
 * True when ACF is printing a value into an editable form field.
 *
 * A field value is loaded into an input only on a plain admin page request
 * (options page, field group editor, block form). Anything served over AJAX or
 * REST is output: the block editor canvas, front-end responses. Resolving there
 * is what keeps the editor preview in sync with the site, and the form still
 * shows the raw token for editing.
 *
 * ACF also renders every block preview during the edit screen request itself and
 * passes that HTML to the editor as `preloadedBlocks`, before `render_block` is
 * applied. That render is content, not a form load: ACF flags it with
 * `acf_doing_block_preview`, and without this check the preloaded preview would
 * keep the raw token until the block is refreshed over AJAX.
 *
 * @return bool
 */
function fixspark_is_token_form_load()
{
    if (function_exists('acf_get_data') && acf_get_data('acf_doing_block_preview')) {
        return false;
    }

    return is_admin() && !wp_doing_ajax();
}

/**
 * Resolve tokens for SEO output.
 *
 * Same as fixspark_tokens(), but a token that can not be resolved (an empty
 * option, a renamed field) is dropped instead of printed: a search result must
 * never show `[[diagnostic]]`. The surrounding whitespace is collapsed so the
 * sentence stays readable.
 *
 * @param string $text Stored title or description.
 * @return string
 */
function fixspark_tokens_seo($text)
{
    $text = fixspark_tokens($text);

    if (!is_string($text) || false === strpos($text, '[[')) {
        return $text;
    }

    $text = (string) preg_replace(FS_TOKEN_PATTERN, '', $text);
    $text = (string) preg_replace('/\s{2,}/u', ' ', $text);
    $text = (string) preg_replace('/\s+([,.;:])/u', '$1', $text);

    return trim($text);
}

/**
 * Resolve tokens in every string of a nested structure.
 *
 * Used on the whole Yoast schema graph: Yoast copies the stored meta
 * description into the WebPage node, so a token has to be resolved there too.
 *
 * @param mixed $value Graph or any nested value.
 * @return mixed
 */
function fixspark_tokens_deep($value)
{
    if (is_array($value)) {
        foreach ($value as $key => $item) {
            $value[$key] = fixspark_tokens_deep($item);
        }

        return $value;
    }

    if (is_string($value) && false !== strpos($value, '[[')) {
        return fixspark_tokens_seo($value);
    }

    return $value;
}

// --- TOKEN HOOKS ---

// Classic editor and ACF values outside the admin form.
add_filter('the_content', 'fixspark_tokens', 20);

// ACF field values. Form loads keep the raw token, everything else is resolved.
add_filter('acf/format_value', static function ($value) {
    if (fixspark_is_token_form_load()) {
        return $value;
    }

    return fixspark_tokens($value);
}, 20);

// Rendered block markup (editor preview and front end). Field values inside a
// block template are read through get_field(), so this is a second safety net
// for previews rendered outside the acf/format_value path.
add_filter('render_block', 'fixspark_tokens', 20);

// Yoast SEO fields. The title and description are stored values, not content,
// so a price written as `[[diagnostic]]` is resolved on output and the number
// keeps living in the Theme options only.
add_filter('wpseo_title', 'fixspark_tokens_seo', 20);
add_filter('wpseo_metadesc', 'fixspark_tokens_seo', 20);
add_filter('wpseo_opengraph_title', 'fixspark_tokens_seo', 20);
add_filter('wpseo_opengraph_desc', 'fixspark_tokens_seo', 20);
add_filter('wpseo_twitter_title', 'fixspark_tokens_seo', 20);
add_filter('wpseo_twitter_description', 'fixspark_tokens_seo', 20);

// Yoast copies the stored description into the schema graph, so the whole graph
// is resolved as well. Runs after the nodes this theme adds (priority 20).
add_filter('wpseo_schema_graph', 'fixspark_tokens_deep', 30);

// --- /TOKEN HOOKS ---
