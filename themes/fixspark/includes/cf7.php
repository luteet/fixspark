<?php 

add_filter( 'simple_smtp_disable_log_prune', '__return_true' );

// --- CF7: Disable <br> for Feedback form ---

add_filter('wpcf7_autop_or_not', function ($autop) {
    return false;
});

// --- CF7: Set textarea rows to 5 ---

/* add_filter('wpcf7_form_tag', function ($tag) {
    if ($tag['type'] === 'textarea' || $tag['type'] === 'textarea*') {
        $tag['options'][] = 'rows:5';
    }
    return $tag;
}); */

// ============================================================
// CF7: SPAM PROTECTION
//
// Multi-layered server-side spam protection:
//   1. Honeypot — a hidden field that humans never see or fill in,
//      but bots tend to fill in (or leave empty, acting as a form marker).
//   2. Time-based check — bots submit the form instantly (< 3 seconds).
//   3. URL blocking in text fields — spam almost always contains links.
//   4. Rate limiting — max N successful submissions per hour per IP.
//
// Everything is validated on the server inside wpcf7_validate,
// so it cannot be bypassed by client-side (JS/CSS) tricks.
// ============================================================

// Hidden field with the page-load timestamp (added to every form).
add_filter('wpcf7_form_hidden_fields', function ($hidden_fields) {
    $hidden_fields['theme_time'] = time();
    return $hidden_fields;
});

// Honeypot: invisible text field at the end of the form.
// Hidden via inline styles and aria-hidden, so real users never fill it,
// while form-parsing bots often do.
add_filter('wpcf7_form_elements', function ($content) {
    $honeypot = '<span class="theme-hp" aria-hidden="true" '
        . 'style="position:absolute !important;left:-9999px !important;'
        . 'top:auto;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);display:block;">'
        . '<label for="theme-website">Website</label>'
        . '<input type="text" id="theme-website" name="theme_website" value="" '
        . 'tabindex="-1" autocomplete="off" />'
        . '</span>';

    return $content . $honeypot;
});

// Main server-side check — runs on any CF7 submission.
add_filter('wpcf7_validate', 'theme_cf7_spam_check', 10, 2);

function theme_cf7_spam_check($result, $tags) {
    $submission = WPCF7_Submission::get_instance();

    if (!$submission) {
        return $result;
    }

    $posted = $submission->get_posted_data();

    // Tag to attach the error message to (email → message → first).
    $target_tag = theme_cf7_target_tag($tags);

    if (!$target_tag) {
        return $result;
    }

    // --- 1. Honeypot: if the hidden field is filled in, it's a bot. ---
    $honeypot = isset($posted['theme_website']) ? trim((string) $posted['theme_website']) : '';

    if ($honeypot !== '') {
        $result->invalidate($target_tag, theme_cf7_message('Spam detected. Please try again.'));
        return $result;
    }

    // --- 2. Time-based check: faster than 3 seconds means a bot. ---
    $started = isset($posted['theme_time']) ? (int) $posted['theme_time'] : 0;

    if ($started > 0 && (time() - $started) < 3) {
        $result->invalidate($target_tag, theme_cf7_message('Spam detected. Please try again.'));
        return $result;
    }

    // --- 3. Links in text fields (full name / message). ---
    $url_pattern = '/(?:https?:\/\/|www\.)[^\s<]+/i';

    foreach (['fullname', 'message'] as $field_name) {
        $value = isset($posted[$field_name]) ? (string) $posted[$field_name] : '';

        if ($value !== '' && preg_match($url_pattern, $value)) {
            $result->invalidate($target_tag, theme_cf7_message('Links are not allowed in this field.'));
            return $result;
        }
    }

    // --- 4. Rate limiting: max 3 successful submissions per hour per IP. ---
    if (theme_cf7_is_rate_limited()) {
        $result->invalidate($target_tag, theme_cf7_message('Too many submissions. Please try again later.'));
        return $result;
    }

    return $result;
}

/**
 * Pick the tag to attach the error message to.
 *
 * @param array $tags Array of WPCF7_FormTag.
 * @return WPCF7_FormTag|null
 */
function theme_cf7_target_tag($tags) {
    foreach ($tags as $tag) {
        if (strpos((string) $tag['type'], 'email') !== false) {
            return $tag;
        }
    }

    foreach ($tags as $tag) {
        if (strpos((string) $tag['type'], 'textarea') !== false) {
            return $tag;
        }
    }

    return isset($tags[0]) ? $tags[0] : null;
}

/**
 * Check the submission limit for the current IP.
 *
 * @return bool
 */
function theme_cf7_is_rate_limited() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $key = 'theme_cf7_' . md5($ip);

    $times = get_transient($key);

    if (!is_array($times)) {
        $times = [];
    }

    return count($times) >= 3;
}

/**
 * Record a successful submission after all checks pass,
 * so the number of emails per hour per IP stays limited.
 */
add_action('wpcf7_before_send_mail', 'theme_cf7_record_submission');

function theme_cf7_record_submission() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $key = 'theme_cf7_' . md5($ip);
    $window = HOUR_IN_SECONDS;

    $times = get_transient($key);

    if (!is_array($times)) {
        $times = [];
    }

    // Keep only submissions from the last hour.
    $times = array_values(array_filter($times, function ($t) use ($window) {
        return (time() - (int) $t) < $window;
    }));

    $times[] = time();

    set_transient($key, $times, $window);
}

/**
 * Localized error message (Polylang) with an English fallback.
 *
 * @param string $string Original string.
 * @return string
 */
function theme_cf7_message($string) {
    if (function_exists('pll_translate_string') && function_exists('pll_current_language')) {
        $lang = pll_current_language();

        if ($lang) {
            $translated = pll_translate_string($string, $lang);

            if (is_string($translated) && $translated !== '') {
                return $translated;
            }
        }
    }

    return $string;
}

// ============================================================
// CF7: POST-TYPE SELECT HELPERS
//
// Shared plumbing for the custom select form-tags below. Both the appliance
// (`services_select`) and the brand (`brands_select`) drop-downs are filled
// from a post type and share the same control, so the classes, the placeholder
// handling and the hangover logic live in one place.
// ============================================================

/**
 * Markup of a custom select form-tag filled from a post type.
 *
 * The rendered <select> mirrors the core CF7 select: a disabled placeholder as
 * the first option, `.form-card__select` as the base class (the booking JS
 * turns it into a SlimSelect control) and the submitted choice kept after a
 * failed submission.
 *
 * @param WPCF7_FormTag        $tag                 Form-tag data.
 * @param array<string,string> $options             Option value => label.
 * @param string               $default_placeholder Placeholder used when the tag has none.
 * @param string               $empty_message       Shown when there is nothing to choose from.
 * @return string
 */
function theme_cf7_post_select_markup($tag, $options, $default_placeholder, $empty_message) {
    $wrapper = '<span class="wpcf7-form-control-wrap" data-name="' . esc_attr($tag->name) . '">';

    // Nothing to choose from: a readable placeholder is better than an
    // empty control, so the broken state is obvious on the page.
    if (empty($options)) {
        return $wrapper . '<span class="form-card__input">' . esc_html($empty_message) . '</span></span>';
    }

    $validation_error = wpcf7_get_validation_error($tag->name);

    $class = wpcf7_form_controls_class($tag->type, 'wpcf7-select form-card__select');

    if ($validation_error) {
        $class .= ' wpcf7-not-valid';
    }

    $atts = [];

    $atts['class'] = $tag->get_class_option($class);
    $atts['id']    = $tag->get_id_option();

    if ($tag->is_required()) {
        $atts['aria-required'] = 'true';
    }

    if ($validation_error) {
        $atts['aria-invalid']     = 'true';
        $atts['aria-describedby'] = wpcf7_get_validation_error_reference($tag->name);
    } else {
        $atts['aria-invalid'] = 'false';
    }

    $placeholder = $tag->get_option('placeholder', '', true);

    if ('' === $placeholder) {
        $placeholder = theme_cf7_message($default_placeholder);
    }

    // Keep the submitted choice after a failed submission (non-Ajax re-render).
    $hangover = wpcf7_get_hangover($tag->name);
    $hangover = is_array($hangover) ? reset($hangover) : $hangover;
    $selected = isset($options[(string) $hangover]) ? (string) $hangover : '';

    $options_markup = sprintf(
        '<option value=""%s disabled data-placeholder="true">%s</option>',
        '' === $selected ? ' selected' : '',
        esc_html($placeholder)
    );

    foreach ($options as $value => $label) {
        $options_markup .= sprintf(
            '<option %1$s>%2$s</option>',
            wpcf7_format_atts([
                'value'    => $value,
                'selected' => $selected === (string) $value,
            ]),
            esc_html($label)
        );
    }

    $atts['name'] = $tag->name;

    return sprintf(
        '<span class="wpcf7-form-control-wrap" data-name="%1$s"><select %2$s>%3$s</select>%4$s</span>',
        esc_attr($tag->name),
        wpcf7_format_atts($atts),
        $options_markup,
        $validation_error
    );
}

/**
 * Options for a drop-down filled from a post type.
 *
 * Published posts in menu order: the value is the post title unless $use_id is
 * true. Polylang limits the query to the current language.
 *
 * @param string $post_type Post type slug.
 * @param bool   $use_id    Use the post ID as the option value.
 * @return array<string,string> Option value => label.
 */
function theme_cf7_get_posts_options($post_type, $use_id = false) {
    static $cache = [];

    $key = $post_type . ':' . ($use_id ? 'id' : 'title');

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $options = [];

    $posts = get_posts([
        'post_type'   => $post_type,
        'numberposts' => -1,
        'post_status' => 'publish',
        'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
    ]);

    foreach ($posts as $post) {
        $label = trim(wp_strip_all_tags(get_the_title($post)));

        if ('' === $label) {
            continue;
        }

        $options[$use_id ? (string) $post->ID : $label] = $label;
    }

    $cache[$key] = $options;

    return $options;
}

// ============================================================
// CF7: SERVICES SELECT FORM TAG
//
// Custom form-tag that renders the booking <select> with the appliance
// list taken from the `services` post type, so the list is edited in WP
// instead of being hard-coded in the form template.
//
// Usage in the CF7 form template:
//   [services_select* service id:service placeholder:"Choose an appliance"]
//
// The tag is also available in the form editor's "Generate Tag" list
// ("services drop-down"), registered on `wpcf7_admin_init`.
//
// Options:
//   *                  required field (type `services_select*`)
//   placeholder:"..."  label of the first, disabled option
//   id:service         id attribute of the <select>
//   class:"..."        extra classes (base classes are always kept)
//   value:id           send the post ID instead of the title
//
// The value is the service title by default: the booking JS preselects
// services by option label (`data-preselect-service`).
// ============================================================

add_action('init', 'theme_cf7_register_services_select_tag', 20);

/**
 * Register the `services_select` form-tag once CF7 is loaded.
 */
function theme_cf7_register_services_select_tag() {
    if (!function_exists('wpcf7_add_form_tag')) {
        return;
    }

    wpcf7_add_form_tag(
        ['services_select', 'services_select*'],
        'theme_cf7_services_select_tag',
        [
            'name-attr'         => true,
            'selectable-values' => true,
        ]
    );
}

/**
 * Render the `services_select` form-tag.
 *
 * @param WPCF7_FormTag $tag Form-tag data.
 * @return string
 */
function theme_cf7_services_select_tag($tag) {
    if (!class_exists('WPCF7_FormTag') || !($tag instanceof WPCF7_FormTag)) {
        return '';
    }

    return theme_cf7_post_select_markup(
        $tag,
        theme_cf7_get_services('id' === $tag->get_option('value', '', true)),
        'Choose an appliance',
        'No services available.'
    );
}

/**
 * Services available for booking.
 *
 * @param bool $use_id Use the post ID as the option value.
 * @return array<string,string> Option value => label.
 */
function theme_cf7_get_services($use_id = false) {
    return theme_cf7_get_posts_options('services', $use_id);
}

// --- Validation: the value must not be empty and must be listed. ---

add_filter('wpcf7_validate_services_select', 'theme_cf7_services_select_validation', 10, 2);
add_filter('wpcf7_validate_services_select*', 'theme_cf7_services_select_validation', 10, 2);

/**
 * Validate the submitted services value.
 *
 * @param WPCF7_Validation $result Validation result.
 * @param WPCF7_FormTag    $tag    Form-tag data.
 * @return WPCF7_Validation
 */
function theme_cf7_services_select_validation($result, $tag) {
    $tag = new WPCF7_FormTag($tag);

    $value = isset($_POST[$tag->name]) ? wp_unslash($_POST[$tag->name]) : '';
    $value = is_array($value) ? reset($value) : $value;
    $value = trim((string) $value);

    $services = theme_cf7_get_services('id' === $tag->get_option('value', '', true));

    if ('' === $value) {
        $result->invalidate($tag, theme_cf7_message('Please choose an appliance.'));
    } elseif (!isset($services[$value])) {
        $result->invalidate($tag, theme_cf7_message('Please choose an appliance from the list.'));
    }

    return $result;
}

// --- Client-side schema validation (SWV), mirrors the built-in select. ---

add_action('wpcf7_swv_create_schema', 'theme_cf7_services_select_schema', 10, 2);

/**
 * Add SWV rules for the `services_select` tags of a contact form.
 *
 * @param WPCF7_SWV_SchemaHolder $schema       Schema holder.
 * @param WPCF7_ContactForm      $contact_form Contact form being validated.
 */
function theme_cf7_services_select_schema($schema, $contact_form) {
    $tags = $contact_form->scan_form_tags([
        'basetype' => ['services_select'],
    ]);

    foreach ($tags as $tag) {
        if ($tag->is_required()) {
            $schema->addRule(wpcf7_swv_create_rule('required', [
                'field' => $tag->name,
                'error' => wpcf7_get_message('invalid_required'),
            ]));
        }

        $services = theme_cf7_get_services('id' === $tag->get_option('value', '', true));

        if (empty($services)) {
            continue;
        }

        $schema->addRule(wpcf7_swv_create_rule('enum', [
            'field'  => $tag->name,
            'accept' => array_map('strval', array_keys($services)),
            'error'  => $contact_form->filter_message(
                theme_cf7_message('Please choose an appliance from the list.')
            ),
        ]));
    }
}

// ============================================================
// CF7: BRANDS SELECT FORM TAG
//
// Custom form-tag that renders the booking brand <select> with the list taken
// from the `brands` post type, so the list is edited in WP instead of being
// hard-coded in the form template. It mirrors `services_select` in markup,
// validation and editor support.
//
// Usage in the CF7 form template:
//   [brands_select* brand id:brand placeholder:"Choose a brand" other:"Not sure / other brand"]
//
// Options:
//   *                  required field (type `brands_select*`)
//   placeholder:"..."  label of the first, disabled option
//   id:brand           id attribute of the <select>
//   class:"..."        extra classes (base classes are always kept)
//   value:id           send the post ID instead of the title
//   other:"..."        extra option appended after the brand list, for the
//                      customers who do not know their brand
//
// The value is the brand title by default, so the booking JS can preselect a
// brand by option label the same way it preselects services.
// ============================================================

add_action('init', 'theme_cf7_register_brands_select_tag', 20);

/**
 * Register the `brands_select` form-tag once CF7 is loaded.
 */
function theme_cf7_register_brands_select_tag() {
    if (!function_exists('wpcf7_add_form_tag')) {
        return;
    }

    wpcf7_add_form_tag(
        ['brands_select', 'brands_select*'],
        'theme_cf7_brands_select_tag',
        [
            'name-attr'         => true,
            'selectable-values' => true,
        ]
    );
}

/**
 * Render the `brands_select` form-tag.
 *
 * @param WPCF7_FormTag $tag Form-tag data.
 * @return string
 */
function theme_cf7_brands_select_tag($tag) {
    if (!class_exists('WPCF7_FormTag') || !($tag instanceof WPCF7_FormTag)) {
        return '';
    }

    return theme_cf7_post_select_markup(
        $tag,
        theme_cf7_get_brands_options($tag, 'id' === $tag->get_option('value', '', true)),
        'Choose a brand',
        'No brands available.'
    );
}

/**
 * Brands available for booking.
 *
 * Same rules as `theme_cf7_get_services()`: published `brands` posts in menu
 * order, the title (or the post ID) as the value.
 *
 * @param bool $use_id Use the post ID as the option value.
 * @return array<string,string> Option value => label.
 */
function theme_cf7_get_brands($use_id = false) {
    return theme_cf7_get_posts_options('brands', $use_id);
}

/**
 * Brand options of a `brands_select` tag, including its optional `other` entry.
 *
 * The `other` option always sits last: it is a catch-all for the customers who
 * do not know their brand, not a real brand from the list.
 *
 * @param WPCF7_FormTag $tag    Form-tag data.
 * @param bool          $use_id Use the post ID as the option value.
 * @return array<string,string> Option value => label.
 */
function theme_cf7_get_brands_options($tag, $use_id = false) {
    $brands = theme_cf7_get_brands($use_id);

    $other = trim((string) $tag->get_option('other', '', true));

    if ('' !== $other && !isset($brands[$other])) {
        $brands[$other] = $other;
    }

    return $brands;
}

// --- Validation: the value must not be empty and must be listed. ---

add_filter('wpcf7_validate_brands_select', 'theme_cf7_brands_select_validation', 10, 2);
add_filter('wpcf7_validate_brands_select*', 'theme_cf7_brands_select_validation', 10, 2);

/**
 * Validate the submitted brand value.
 *
 * @param WPCF7_Validation $result Validation result.
 * @param WPCF7_FormTag    $tag    Form-tag data.
 * @return WPCF7_Validation
 */
function theme_cf7_brands_select_validation($result, $tag) {
    $tag = new WPCF7_FormTag($tag);

    $value = isset($_POST[$tag->name]) ? wp_unslash($_POST[$tag->name]) : '';
    $value = is_array($value) ? reset($value) : $value;
    $value = trim((string) $value);

    $brands = theme_cf7_get_brands_options($tag, 'id' === $tag->get_option('value', '', true));

    if ('' === $value) {
        $result->invalidate($tag, theme_cf7_message('Please choose a brand.'));
    } elseif (!isset($brands[$value])) {
        $result->invalidate($tag, theme_cf7_message('Please choose a brand from the list.'));
    }

    return $result;
}

// --- Client-side schema validation (SWV), mirrors the built-in select. ---

add_action('wpcf7_swv_create_schema', 'theme_cf7_brands_select_schema', 10, 2);

/**
 * Add SWV rules for the `brands_select` tags of a contact form.
 *
 * @param WPCF7_SWV_SchemaHolder $schema       Schema holder.
 * @param WPCF7_ContactForm      $contact_form Contact form being validated.
 */
function theme_cf7_brands_select_schema($schema, $contact_form) {
    $tags = $contact_form->scan_form_tags([
        'basetype' => ['brands_select'],
    ]);

    foreach ($tags as $tag) {
        if ($tag->is_required()) {
            $schema->addRule(wpcf7_swv_create_rule('required', [
                'field' => $tag->name,
                'error' => wpcf7_get_message('invalid_required'),
            ]));
        }

        $brands = theme_cf7_get_brands_options($tag, 'id' === $tag->get_option('value', '', true));

        if (empty($brands)) {
            continue;
        }

        $schema->addRule(wpcf7_swv_create_rule('enum', [
            'field'  => $tag->name,
            'accept' => array_map('strval', array_keys($brands)),
            'error'  => $contact_form->filter_message(
                theme_cf7_message('Please choose a brand from the list.')
            ),
        ]));
    }
}

// --- Form-tag generator for the CF7 form editor. ---

add_action('wpcf7_admin_init', 'theme_cf7_add_tag_generator_services_select', 25);

/**
 * Register the `services_select` panel in the form editor's tag generator.
 */
function theme_cf7_add_tag_generator_services_select() {
    if (!class_exists('WPCF7_TagGenerator')) {
        return;
    }

    WPCF7_TagGenerator::get_instance()->add(
        'services_select',
        'services drop-down',
        'theme_cf7_tag_generator_services_select',
        ['version' => '2']
    );
}

/**
 * Render the `services_select` tag generator panel.
 *
 * @param WPCF7_ContactForm $contact_form Contact form being edited.
 * @param array             $options      Panel options: id, title, content, version.
 */
function theme_cf7_tag_generator_services_select($contact_form, $options) {
    if (!class_exists('WPCF7_TagGeneratorGenerator') || !class_exists('WPCF7_HTMLFormatter')) {
        return;
    }

    $tgg = new WPCF7_TagGeneratorGenerator($options['content']);

    $formatter = new WPCF7_HTMLFormatter();

    $formatter->append_start_tag('header', ['class' => 'description-box']);
    $formatter->append_start_tag('h3');
    $formatter->append_preformatted(esc_html('Services drop-down form-tag generator'));
    $formatter->end_tag('h3');
    $formatter->append_start_tag('p');
    $formatter->append_preformatted(
        esc_html('Generates a form-tag for an appliance drop-down filled from the Services post type.')
    );
    $formatter->end_tag('header');

    $formatter->append_start_tag('div', ['class' => 'control-box']);

    $formatter->call_user_func(static function () use ($tgg) {
        $tgg->print('field_type', [
            'with_required'  => true,
            'select_options' => [
                'services_select' => 'Services drop-down',
            ],
        ]);

        $tgg->print('field_name');
        $tgg->print('id_attr');
        $tgg->print('class_attr');
    });

    $formatter->end_tag('div');

    $formatter->append_start_tag('footer', ['class' => 'insert-box']);

    $formatter->call_user_func(static function () use ($tgg) {
        $tgg->print('insert_box_content');
        $tgg->print('mail_tag_tip');
    });

    $formatter->end_tag('footer');

    $formatter->print();
}

add_action('wpcf7_admin_init', 'theme_cf7_add_tag_generator_brands_select', 26);

/**
 * Register the `brands_select` panel in the form editor's tag generator.
 */
function theme_cf7_add_tag_generator_brands_select() {
    if (!class_exists('WPCF7_TagGenerator')) {
        return;
    }

    WPCF7_TagGenerator::get_instance()->add(
        'brands_select',
        'brands drop-down',
        'theme_cf7_tag_generator_brands_select',
        ['version' => '2']
    );
}

/**
 * Render the `brands_select` tag generator panel.
 *
 * @param WPCF7_ContactForm $contact_form Contact form being edited.
 * @param array             $options      Panel options: id, title, content, version.
 */
function theme_cf7_tag_generator_brands_select($contact_form, $options) {
    if (!class_exists('WPCF7_TagGeneratorGenerator') || !class_exists('WPCF7_HTMLFormatter')) {
        return;
    }

    $tgg = new WPCF7_TagGeneratorGenerator($options['content']);

    $formatter = new WPCF7_HTMLFormatter();

    $formatter->append_start_tag('header', ['class' => 'description-box']);
    $formatter->append_start_tag('h3');
    $formatter->append_preformatted(esc_html('Brands drop-down form-tag generator'));
    $formatter->end_tag('h3');
    $formatter->append_start_tag('p');
    $formatter->append_preformatted(
        esc_html('Generates a form-tag for a brand drop-down filled from the Brands post type.')
    );
    $formatter->end_tag('header');

    $formatter->append_start_tag('div', ['class' => 'control-box']);

    $formatter->call_user_func(static function () use ($tgg) {
        $tgg->print('field_type', [
            'with_required'  => true,
            'select_options' => [
                'brands_select' => 'Brands drop-down',
            ],
        ]);

        $tgg->print('field_name');
        $tgg->print('id_attr');
        $tgg->print('class_attr');
    });

    $formatter->end_tag('div');

    $formatter->append_start_tag('footer', ['class' => 'insert-box']);

    $formatter->call_user_func(static function () use ($tgg) {
        $tgg->print('insert_box_content');
        $tgg->print('mail_tag_tip');
    });

    $formatter->end_tag('footer');

    $formatter->print();
}
