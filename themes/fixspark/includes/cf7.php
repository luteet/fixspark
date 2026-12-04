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

    $use_id   = 'id' === $tag->get_option('value', '', true);
    $services = theme_cf7_get_services($use_id);

    $wrapper = '<span class="wpcf7-form-control-wrap" data-name="' . esc_attr($tag->name) . '">';

    // Nothing to choose from: a readable placeholder is better than an
    // empty control, so the broken state is obvious on the page.
    if (empty($services)) {
        return $wrapper . '<span class="form-card__input">No services available.</span></span>';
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
        $placeholder = theme_cf7_message('Choose an appliance');
    }

    // Keep the submitted choice after a failed submission (non-Ajax re-render).
    $hangover = wpcf7_get_hangover($tag->name);
    $hangover = is_array($hangover) ? reset($hangover) : $hangover;
    $selected = isset($services[(string) $hangover]) ? (string) $hangover : '';

    $options = sprintf(
        '<option value=""%s disabled data-placeholder="true">%s</option>',
        '' === $selected ? ' selected' : '',
        esc_html($placeholder)
    );

    foreach ($services as $value => $label) {
        $options .= sprintf(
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
        $options,
        $validation_error
    );
}

/**
 * Services available for booking.
 *
 * Published `services` posts in menu order: the value is the post title
 * unless $use_id is true. Polylang limits the query to the current language.
 *
 * @param bool $use_id Use the post ID as the option value.
 * @return array<string,string> Option value => label.
 */
function theme_cf7_get_services($use_id = false) {
    static $cache = [];

    $key = $use_id ? 'id' : 'title';

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $options = [];

    $services = get_posts([
        'post_type'   => 'services',
        'numberposts' => -1,
        'post_status' => 'publish',
        'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
    ]);

    foreach ($services as $service) {
        $label = trim(wp_strip_all_tags(get_the_title($service)));

        if ('' === $label) {
            continue;
        }

        $options[$use_id ? (string) $service->ID : $label] = $label;
    }

    $cache[$key] = $options;

    return $options;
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
