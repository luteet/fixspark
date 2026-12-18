<?php

/**
 * Shortcodes.
 *
 * Shared content blocks that have to be pasted into Gutenberg content live
 * here, so the markup and the values exist in one place instead of being
 * duplicated in every page template.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Contact details block: company, address, phone, email and hours.
 *
 * Usage: `[fixspark_contact]`. Every line can be overridden with an attribute,
 * e.g. `[fixspark_contact email="dispatch@example.com"]`. Defaults come from
 * the Theme options, so the phone, address and hours stay in sync with the
 * rest of the site.
 *
 * @param array|string $atts    Shortcode attributes.
 * @param string|null  $content Enclosed content (unused).
 * @return string
 */
function fixspark_contact_shortcode($atts = [], $content = null)
{
    $atts = shortcode_atts(
        [
            // The site name is "Fixspark", the legal line is the full company name.
            'name'    => get_bloginfo("name") . ' ' . get_bloginfo("description"),
            'address' => fixspark_option('contacts_address'),
            'phone'   => fixspark_option('contacts_phone'),
            'email'   => get_bloginfo("admin_email"),
            'licence' => get_field("licence", "option"),
            'hours'   => fixspark_token_value('contacts_hours'),
        ],
        $atts,
        'fixspark_contact'
    );

    $lines = [];

    if ($atts['name']) {
        $lines[] = esc_html($atts['name']);
    }

    if ($atts['address']) {
        $lines[] = esc_html($atts['address']);
    }

    if ($atts['licence']) {
        $lines[] = 'Licence: ' . esc_html($atts['licence']);
    }

    if ($atts['phone']) {
        $tel = fixspark_token_tel($atts['phone']);

        $lines[] = 'Phone: ' . ($tel
            ? sprintf('<a href="%s">%s</a>', esc_url('tel:' . $tel), esc_html($atts['phone']))
            : esc_html($atts['phone']));
    }

    if ($atts['email']) {
        $lines[] = sprintf(
            'Email: <a href="%s">%s</a>',
            esc_url('mailto:' . $atts['email']),
            esc_html($atts['email'])
        );
    }

    if ($atts['hours']) {
        $lines[] = 'Hours: ' . esc_html($atts['hours']);
    }

    if (empty($lines)) {
        return '';
    }

    return '<p>' . implode("<br>\n", $lines) . '</p>';
}

add_shortcode('fixspark_contact', 'fixspark_contact_shortcode');
