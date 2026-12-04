<?php

/**
 * Structured data: LocalBusiness details inside the Yoast schema graph.
 *
 * Yoast (free) prints one JSON-LD graph with the WebSite, WebPage, Organization
 * and Article pieces. This file does not print a second JSON-LD block: it
 * enriches the Organization piece of that same graph, so every node keeps a
 * single @id and can be referenced from the other nodes (Service, Article,
 * WebPage).
 *
 * The Organization node is turned into Organization + LocalBusiness, because
 * LocalBusiness is the subtype Google uses for the local pack. Contact details
 * are read from the Theme options the site already publishes in the footer
 * (`contacts_phone`, `contacts_address`, the service area pages), so there is
 * one source of truth for the visible content and the markup.
 *
 * Fields are only added when Yoast has not set them, so the Yoast Local SEO
 * add-on (or a manual override) keeps precedence.
 *
 * Filters:
 *  - `fixspark_business_schema`          — key/value business details;
 *  - `fixspark_schema_address`           — PostalAddress node;
 *  - `fixspark_schema_area_served`       — areaServed list;
 *  - `fixspark_schema_opening_hours`     — opening hours specification;
 *  - `fixspark_schema_price_range`       — priceRange string;
 *  - `fixspark_service_price_bounds`     — low/high repair prices.
 *
 * @package FixSpark
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Business phone in international format, or an empty string.
 *
 * Theme options keep the number as it is printed ("(619) 555-0142"), so it is
 * reduced to digits and the US country code is added for the 10-digit form.
 *
 * @return string
 */
function fixspark_schema_phone() {
	$phone  = trim((string) get_field('contacts_phone', 'option'));
	$digits = (string) preg_replace('/\D+/', '', $phone);

	if ('' === $digits) {
		return '';
	}

	if (10 === strlen($digits)) {
		$digits = '1' . $digits;
	}

	return '+' . $digits;
}

/**
 * Two-letter region code for a US state name.
 *
 * @param string $region State name or code.
 * @return string
 */
function fixspark_schema_region_code($region) {
	$map = [
		'california' => 'CA',
	];

	$key = strtolower(trim((string) $region));

	return $map[$key] ?? strtoupper(trim((string) $region));
}

/**
 * PostalAddress built from the published contact address.
 *
 * The business is a service-area business without a storefront, so only the
 * locality, the region and the country are published. "San Diego County,
 * California" becomes locality "San Diego" and region "CA".
 *
 * @return array
 */
function fixspark_schema_address() {
	$raw   = trim((string) get_field('contacts_address', 'option'));
	$parts = '' !== $raw ? array_map('trim', explode(',', $raw)) : [];

	$locality = isset($parts[0]) ? (string) preg_replace('/\s+County$/i', '', $parts[0]) : '';

	if ('' === $locality) {
		$locality = 'San Diego';
	}

	$region = isset($parts[1]) && '' !== $parts[1] ? fixspark_schema_region_code($parts[1]) : 'CA';

	$address = [
		'@type'           => 'PostalAddress',
		'addressLocality' => $locality,
		'addressRegion'   => $region,
		'addressCountry'  => 'US',
	];

	return apply_filters('fixspark_schema_address', $address);
}

/**
 * Cities and the county the business serves.
 *
 * The list is taken from the same Theme options that feed the "Service area"
 * section: the home base plus every area page picked in `areas_zones`. Names
 * follow the page titles, so renaming an area page updates the markup too.
 *
 * @return array
 */
function fixspark_schema_area_served() {
	$areas  = [];
	$seen   = [];
	$county = trim((string) get_field('contacts_address', 'option'));
	$county = '' !== $county ? trim((string) strtok($county, ',')) : 'San Diego County';

	$add = static function ($type, $name) use (&$areas, &$seen) {
		$name = trim((string) $name);

		if ('' === $name || isset($seen[$name])) {
			return;
		}

		$seen[$name] = true;
		$areas[]     = [
			'@type' => $type,
			'name'  => $name,
		];
	};

	$add('AdministrativeArea', $county);
	$add('City', get_field('areas_base_title', 'option'));

	foreach ((array) get_field('areas_zones', 'option') as $zone) {
		$page = is_array($zone) && isset($zone['page']) ? $zone['page'] : $zone;

		if ($page instanceof WP_Post) {
			$page_id = (int) $page->ID;
		} else {
			$page_id = (int) $page;
		}

		if ($page_id > 0) {
			$add('City', get_the_title($page_id));
		}
	}

	return apply_filters('fixspark_schema_area_served', $areas);
}

/**
 * Opening hours specification.
 *
 * Mirrors the `contacts_hours` Theme option ("Mon – Sat, 7 AM – 7 PM"). The
 * option is free text, so the machine-readable form lives here and changes
 * through the `fixspark_schema_opening_hours` filter.
 *
 * @return array
 */
function fixspark_schema_opening_hours() {
	$hours = [
		[
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => [
				'https://schema.org/Monday',
				'https://schema.org/Tuesday',
				'https://schema.org/Wednesday',
				'https://schema.org/Thursday',
				'https://schema.org/Friday',
				'https://schema.org/Saturday',
			],
			'opens'     => '07:00',
			'closes'    => '19:00',
		],
	];

	return apply_filters('fixspark_schema_opening_hours', $hours);
}

/**
 * Lowest and highest published repair price across the service pages.
 *
 * Reads the same `price_from` / `price_to` fields the price board renders, so
 * the range can never drift from the visible prices. Cached for the request.
 *
 * @return array{low: float, high: float}
 */
function fixspark_service_price_bounds() {
	static $bounds = null;

	if (null !== $bounds) {
		return $bounds;
	}

	$bounds = [
		'low'  => 0.0,
		'high' => 0.0,
	];

	$ids = get_posts([
		'post_type'     => 'services',
		'post_status'   => 'publish',
		'numberposts'   => -1,
		'fields'        => 'ids',
		'no_found_rows' => true,
	]);

	if (!empty($ids)) {
		update_meta_cache('post', $ids);
	}

	foreach ((array) $ids as $id) {
		$from = (float) get_field('price_from', $id);
		$to   = (float) get_field('price_to', $id);

		if ($from <= 0) {
			continue;
		}

		if ($to <= 0) {
			$to = $from;
		}

		$bounds['low']  = $bounds['low'] > 0 ? min($bounds['low'], $from) : $from;
		$bounds['high'] = max($bounds['high'], $to);
	}

	return apply_filters('fixspark_service_price_bounds', $bounds);
}

/**
 * Short human-readable price range for the LocalBusiness node.
 *
 * @return string
 */
function fixspark_schema_price_range() {
	$parts      = [];
	$bounds     = fixspark_service_price_bounds();
	$diagnostic = get_field('diagnostic', 'option');
	$diagnostic = is_array($diagnostic) && isset($diagnostic['price']) ? (int) $diagnostic['price'] : 0;

	if ($diagnostic > 0) {
		$parts[] = '$' . $diagnostic . ' diagnostic';
	}

	if ($bounds['low'] > 0) {
		$parts[] = '$' . (int) $bounds['low'] . '–$' . (int) $bounds['high'] . ' repairs';
	}

	return apply_filters('fixspark_schema_price_range', implode(', ', $parts));
}

/**
 * Business details added to the Organization node.
 *
 * Empty values are dropped, so a missing option never prints an empty string
 * into the graph.
 *
 * @return array
 */
function fixspark_business_schema() {
	$details = [
		'telephone'                 => fixspark_schema_phone(),
		'address'                   => fixspark_schema_address(),
		'areaServed'                => fixspark_schema_area_served(),
		'openingHoursSpecification' => fixspark_schema_opening_hours(),
		'priceRange'                => fixspark_schema_price_range(),
		'currenciesAccepted'        => 'USD',
	];

	return array_filter((array) apply_filters('fixspark_business_schema', $details));
}

/**
 * Turn Yoast's Organization piece into Organization + LocalBusiness.
 *
 * LocalBusiness extends Organization, so the node keeps working as the site
 * representation and gains the local fields Google reads for the local pack.
 * Existing values are never overwritten.
 *
 * @param array $data Organization schema piece.
 * @return array
 */
function fixspark_schema_organization($data) {
	if (!is_array($data)) {
		return $data;
	}

	$types = isset($data['@type']) ? (array) $data['@type'] : ['Organization'];
	$types = array_values(array_unique(array_merge($types, ['LocalBusiness'])));

	$data['@type'] = $types;

	foreach (fixspark_business_schema() as $key => $value) {
		if (empty($data[$key])) {
			$data[$key] = $value;
		}
	}

	return $data;
}

add_filter('wpseo_schema_organization', 'fixspark_schema_organization');
