<?php

/**
 * Reviews section data.
 *
 * The "Rich Showcase for Google Reviews" plugin stores what it fetched from
 * Google in its own tables (`grp_google_place`, `grp_google_review`,
 * `grp_google_review_text`, `grp_google_stats`). Only those rows are used here:
 * the sections keep their own markup and styling, the plugin's widget markup
 * and assets are not involved.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Prefixed name of a plugin table, or null when the table does not exist.
 *
 * The lookup runs once per request and table, so an inactive or uninstalled
 * plugin costs a single `SHOW TABLES` per name at most.
 *
 * @param string $name Table name without the site prefix.
 * @return string|null
 */
function fixspark_google_reviews_table($name)
{
    static $tables = [];

    if (array_key_exists($name, $tables)) {
        return $tables[$name];
    }

    global $wpdb;

    $table = $wpdb->prefix . $name;
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;

    return $tables[$name] = $exists ? $table : null;
}

/**
 * Places that carry a rating and a review count, most reviewed first.
 *
 * Cached for the request so a page with several spots showing the rating
 * (hero, reviews) queries the table once.
 *
 * @return array<int, object>
 */
function fixspark_google_reviews_places()
{
    static $places = null;

    if (null !== $places) {
        return $places;
    }

    $place_table = fixspark_google_reviews_table('grp_google_place');

    if (!$place_table) {
        return $places = [];
    }

    global $wpdb;

    return $places = (array) $wpdb->get_results(
        "SELECT id, rating, review_count, url
         FROM {$place_table}
         WHERE rating > 0 AND review_count > 0
         ORDER BY review_count DESC, id DESC"
    );
}

/**
 * Rating summary of the connected places.
 *
 * The score is a weighted average: a place with 400 reviews shapes it more
 * than one with 5. An empty result means the plugin has no rated place yet, so
 * callers can leave the rating out instead of printing a made-up one.
 *
 * @return array{rating: string, count: int, url: string}
 */
function fixspark_get_google_rating()
{
    static $rating = null;

    if (null !== $rating) {
        return $rating;
    }

    $places = fixspark_google_reviews_places();
    $count = 0;
    $weighted = 0.0;

    foreach ($places as $place) {
        $count += (int) $place->review_count;
        $weighted += (float) $place->rating * (int) $place->review_count;
    }

    return $rating = [
        'rating' => $count > 0 ? number_format($weighted / $count, 1, '.', '') : '',
        'count'  => $count,
        'url'    => !empty($places[0]->url) ? (string) $places[0]->url : '',
    ];
}

/**
 * Latest reviews of the connected places.
 *
 * Rows are read the way the plugin reads them: hidden reviews are skipped, the
 * text comes from the per-language table (site language first, then the
 * language the review was fetched in, then the legacy column), and reviews of
 * the same author on the same place are collapsed to the newest one.
 *
 * @param int $limit Maximum number of reviews to return.
 * @return array{rating: string, count: int, url: string, reviews: array<int, array{name: string, text: string, rating: int, date: string, time: int}>}
 */
function fixspark_get_google_reviews($limit = 10)
{
    static $cache = [];

    $limit = max(1, (int) $limit);

    if (isset($cache[$limit])) {
        return $cache[$limit];
    }

    $empty = [
        'rating'  => '',
        'count'   => 0,
        'url'     => '',
        'reviews' => [],
    ];

    global $wpdb;

    $summary = fixspark_get_google_rating();
    $places = fixspark_google_reviews_places();
    $review_table = fixspark_google_reviews_table('grp_google_review');
    $text_table = fixspark_google_reviews_table('grp_google_review_text');

    if ($summary['count'] < 1 || empty($places) || !$review_table) {
        return $cache[$limit] = $empty;
    }

    $place_ids = array_map('intval', wp_list_pluck($places, 'id'));
    $place_phs = implode(',', array_fill(0, count($place_ids), '%d'));

    $params = [];
    $lang_join = '';
    $text_select = 'r.text';

    if ($text_table) {
        $lang_join = " LEFT JOIN {$text_table} t_site ON t_site.review_id = r.review_id AND t_site.lang = %s"
            . " LEFT JOIN {$text_table} t_own ON t_own.review_id = r.review_id AND t_own.lang = r.language";
        $text_select = "COALESCE(NULLIF(t_site.text, ''), NULLIF(t_own.text, ''), r.text)";
        $params[] = substr(get_locale(), 0, 2);
    }

    // More rows than cards are fetched because duplicates are dropped afterwards.
    $fetch_limit = min($limit * 10, 300);

    $sql = "SELECT r.google_place_id, r.rating, r.time, r.author_name, r.author_url, {$text_select} AS review_text
            FROM {$review_table} r{$lang_join}
            WHERE r.google_place_id IN ({$place_phs})
              AND r.hide = ''
              AND r.author_url IS NOT NULL
              AND r.author_url <> ''
            ORDER BY r.time DESC, r.id DESC
            LIMIT %d";

    $rows = $wpdb->get_results($wpdb->prepare($sql, array_merge($params, $place_ids, [$fetch_limit])));

    $reviews = [];
    $seen = [];

    foreach ((array) $rows as $row) {
        $text = trim(html_entity_decode((string) $row->review_text, ENT_QUOTES, 'UTF-8'));

        if ('' === $text) {
            continue;
        }

        $key = (int) $row->google_place_id . '|' . strtolower((string) $row->author_url);

        if (isset($seen[$key])) {
            continue;
        }

        $seen[$key] = true;

        $name = trim((string) $row->author_name);
        $time = (int) $row->time;

        $reviews[] = [
            'name'   => '' !== $name ? $name : __('Google user', 'raft'),
            'text'   => $text,
            'rating' => max(0, min(5, (int) $row->rating)),
            'date'   => $time > 0 ? wp_date('M j, Y', $time) : '',
            'time'   => $time,
        ];

        if (count($reviews) >= $limit) {
            break;
        }
    }

    if (empty($reviews)) {
        return $cache[$limit] = $empty;
    }

    return $cache[$limit] = [
        'rating'  => $summary['rating'],
        'count'   => $summary['count'],
        'url'     => $summary['url'],
        'reviews' => $reviews,
    ];
}
