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
