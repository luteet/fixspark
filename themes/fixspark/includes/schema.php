<?php

/**
 * Structured data added to the Yoast schema graph.
 *
 * Yoast (free) prints one JSON-LD graph with the WebSite, WebPage, Organization
 * and Article pieces. This file does not print a second JSON-LD block: it
 * enriches that same graph, so every node keeps a single @id and can be
 * referenced from the other nodes (WebPage → Service → Organization).
 *
 * What is added:
 *
 *  - the Organization node becomes Organization + LocalBusiness, because
 *    LocalBusiness is the subtype Google uses for the local pack. Contact
 *    details are read from the Theme options the site already publishes in the
 *    footer (`contacts_phone`, `contacts_address`, the service area pages), so
 *    the markup and the visible content share one source of truth;
 *  - every single service page gets a Service node with the published price
 *    range as an AggregateOffer, linked back to the Organization by `provider`
 *    and forward from the WebPage by `about`.
 *
 * Fields are only added when Yoast has not set them, so the Yoast Local SEO
 * add-on (or a manual override) keeps precedence.
 *
 * Filters:
 *  - `fixspark_business_schema`          — key/value business details;
 *  - `fixspark_schema_address`           — PostalAddress node;
 *  - `fixspark_schema_area_served`       — areaServed list;
 *  - `fixspark_schema_opening_hours`     — opening hours specification;
 *  - `fixspark_schema_opening_hours_text` — opening hours text form;
 *  - `fixspark_schema_contact_point`     — ContactPoint node;
 *  - `fixspark_schema_same_as`           — verified external profiles;
 *  - `fixspark_schema_price_range`       — priceRange string;
 *  - `fixspark_service_price_bounds`     — low/high repair prices;
 *  - `fixspark_service_schema`           — Service node of a service page;
 *  - `fixspark_schema_page_type`         — WebPage subtype per page template.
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

	foreach (fixspark_area_page_ids() as $page_id) {
		$add('City', get_the_title($page_id));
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
	$hours_values = get_field("contacts_hours", "option");
	$days 		  = get_field("contacts_days", "option");

	$days_schemas = [
		"Mo" => "https://schema.org/Monday",
		"Tu" => "https://schema.org/Tuesday",
		"We" => "https://schema.org/Wednesday",
		"Th" => "https://schema.org/Thursday",
		"Fr" => "https://schema.org/Friday",
		"Sa" => "https://schema.org/Saturday",
		"Su" => "https://schema.org/Sunday"
	];

	$days_data = [];
	$go = false;
	foreach ($days_schemas as $day => $value) {
		if($day == $days["from"]["value"]) $go = true;
		if($go) {
			$days_data[] = $value;
		}
		if($day == $days["to"]["value"]) $go = false;
	}

	$hours = [
		[
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $days_data,
			'opens'     => $hours_values["from"],
			'closes'    => $hours_values["to"],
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
 * Opening hours in the compact text form validators expect.
 *
 * `openingHours` (text) and `openingHoursSpecification` (structured) describe
 * the same schedule; schema.org recommends the text form and some crawlers
 * only read that one. Keep both values in sync through the filters.
 *
 * @return string
 */
function fixspark_schema_opening_hours_text() {
	$hours = get_field("contacts_hours", "option");
	$days  = get_field("contacts_days", "option");

	return (string) apply_filters('fixspark_schema_opening_hours_text', $days["from"]["value"] . '-' . $days["to"]["value"] . ' ' . $hours["from"] . '-' . $hours["to"]);
}

/**
 * Verified external profiles of the business (`sameAs`).
 *
 * Only real, live profiles belong here, so the list stays empty until the links
 * are known. Fill it through the `fixspark_schema_same_as` filter.
 *
 * @return string[]
 */
function fixspark_schema_same_as() {
	return (array) apply_filters('fixspark_schema_same_as', []);
}

/**
 * ContactPoint built from the published phone and email.
 *
 * The email is the one the site already prints in the footer, so the markup
 * never exposes an address that is not visible on the page.
 *
 * @return array
 */
function fixspark_schema_contact_point() {
	$phone   = fixspark_schema_phone();
	$email   = sanitize_email((string) get_option('admin_email'));
	$areas   = fixspark_schema_area_served();
	$hours   = fixspark_schema_opening_hours();
	$contact = [
		'@type'             => 'ContactPoint',
		'contactType'       => 'customer service',
		'availableLanguage' => ['English'],
	];

	if ('' !== $phone) {
		$contact['telephone'] = $phone;
	}

	if ('' !== $email) {
		$contact['email'] = $email;
	}

	if (!empty($hours)) {
		$contact['hoursAvailable'] = $hours;
	}

	if (!empty($areas)) {
		$contact['areaServed'] = $areas[0];
	}

	return apply_filters('fixspark_schema_contact_point', $contact);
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
		'openingHours'              => fixspark_schema_opening_hours_text(),
		'openingHoursSpecification' => fixspark_schema_opening_hours(),
		'contactPoint'              => fixspark_schema_contact_point(),
		'sameAs'                    => fixspark_schema_same_as(),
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

// --- SERVICE PAGES ---

/**
 * Image URL for an ACF image value stored as an ID, an array or a URL.
 *
 * @param mixed  $value    ACF image value.
 * @param string $size     Image size name.
 * @return string
 */
function fixspark_schema_image_url($value, $size = 'full') {
	if (is_array($value)) {
		$value = $value['url'] ?? ($value['ID'] ?? 0);
	}

	if (is_numeric($value)) {
		return (string) wp_get_attachment_image_url((int) $value, $size);
	}

	return is_string($value) ? $value : '';
}

/**
 * @id of the Organization node in the current graph.
 *
 * The Service node points at the site representation by reference. Reading the
 * id from the graph keeps the link intact when Yoast or the Local SEO add-on
 * changes it. Falls back to the default `#organization` fragment.
 *
 * @param array $graph Current schema graph.
 * @return string
 */
function fixspark_schema_organization_id($graph) {
	foreach ((array) $graph as $piece) {
		if (!is_array($piece) || empty($piece['@id']) || empty($piece['@type'])) {
			continue;
		}

		$types = (array) $piece['@type'];

		if (in_array('Organization', $types, true) || in_array('LocalBusiness', $types, true)) {
			return (string) $piece['@id'];
		}
	}

	return home_url('/') . '#organization';
}

/**
 * Service node for a single service page.
 *
 * The prices come from the same `price_from` / `price_to` fields the price board
 * renders, so the markup never advertises a range the page does not show. A
 * range is published as an AggregateOffer (lowPrice/highPrice), a single
 * starting price as a plain Offer.
 *
 * @param int $post_id Service post ID.
 * @return array Service piece, or an empty array when there is nothing to print.
 */
function fixspark_service_schema($post_id) {
	$post = get_post($post_id);

	if (!$post || 'publish' !== $post->post_status) {
		return [];
	}

	$url   = get_permalink($post_id);
	$title = fixspark_plain_text(get_the_title($post));

	if (!$url || '' === $title) {
		return [];
	}

	$description = fixspark_plain_text(get_field('short_description', $post_id));

	if ('' === $description) {
		$description = fixspark_plain_text(get_field('hero_lead', $post_id));
	}

	$low  = (float) get_field('price_from', $post_id);
	$high = (float) get_field('price_to', $post_id);

	$offers = [];

	if ($low > 0 && $high > $low) {
		$offers = [
			'@type'         => 'AggregateOffer',
			'priceCurrency' => 'USD',
			'lowPrice'      => (string) (int) $low,
			'highPrice'     => (string) (int) $high,
			'offerCount'    => 2,
			'availability'  => 'https://schema.org/InStock',
			'url'           => $url,
		];
	} elseif ($low > 0) {
		$offers = [
			'@type'         => 'Offer',
			'priceCurrency' => 'USD',
			'price'         => (string) (int) $low,
			'availability'  => 'https://schema.org/InStock',
			'url'           => $url,
		];
	}

	$schema = [
		'@type'       => 'Service',
		'@id'         => $url . '#service',
		'name'        => $title,
		'serviceType' => $title,
		'category'    => 'Appliance repair',
		'url'         => $url,
		'areaServed'  => fixspark_schema_area_served(),
	];

	if ('' !== $description) {
		$schema['description'] = $description;
	}

	$image = fixspark_schema_image_url(get_field('image', $post_id));

	if ('' !== $image) {
		$schema['image'] = $image;
	}

	if (!empty($offers)) {
		$schema['offers'] = $offers;
	}

	return apply_filters('fixspark_service_schema', $schema, $post_id);
}

/**
 * Attach the Service node to the graph on a single service page.
 *
 * @param array $graph Current schema graph.
 * @return array
 */
function fixspark_schema_add_service_node($graph) {
	if (!is_array($graph) || !is_singular('services')) {
		return $graph;
	}

	$post_id = (int) get_queried_object_id();
	$service = fixspark_service_schema($post_id);

	if (empty($service['@id'])) {
		return $graph;
	}

	// The provider is resolved against the graph, so it survives a changed
	// Organization @id. A provider set by the filter above is left alone.
	if (empty($service['provider'])) {
		$service['provider'] = ['@id' => fixspark_schema_organization_id($graph)];
	}

	$graph[] = $service;

	return $graph;
}

add_filter('wpseo_schema_graph', 'fixspark_schema_add_service_node');

/**
 * Point the WebPage of a service page at its Service node.
 *
 * `about` is used instead of `mainEntity`, because the FAQ markup (see
 * includes/faq-json-ld.php) owns `mainEntity` on those pages.
 *
 * @param array $data WebPage schema piece.
 * @return array
 */
function fixspark_schema_webpage_about_service($data) {
	if (!is_array($data) || !is_singular('services')) {
		return $data;
	}

	$url = get_permalink((int) get_queried_object_id());

	if ($url && empty($data['about'])) {
		$data['about'] = ['@id' => $url . '#service'];
	}

	return $data;
}

add_filter('wpseo_schema_webpage', 'fixspark_schema_webpage_about_service');

// --- /SERVICE PAGES ---

// --- PAGE TYPES ---

/**
 * ItemList of the guides listed on the guides page.
 *
 * Mirrors the guides block query (published posts with a featured image, the
 * block per-page value), so the list describes the cards that actually render.
 * A paginated view (`?guide_page=2`) canonicalises to the hub and gets no list.
 *
 * @param int $post_id Page ID.
 * @return array ItemList piece, or an empty array when there is nothing to list.
 */
function fixspark_schema_guides_list($post_id) {
	$data = fixspark_block_data($post_id, 'acf/guides');

	if (null === $data) {
		return [];
	}

	if (isset($_GET['guide_page']) && (int) $_GET['guide_page'] > 1) {
		return [];
	}

	$per_page = isset($data['guides_per_page']) ? (int) $data['guides_per_page'] : 0;

	if ($per_page < 1) {
		$per_page = 6;
	}

	$ids = get_posts([
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'numberposts'         => $per_page,
		'ignore_sticky_posts' => true,
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'meta_query'          => [
			[
				'key'     => '_thumbnail_id',
				'compare' => 'EXISTS',
			],
		],
	]);

	$elements = [];

	foreach ((array) $ids as $id) {
		$url = get_permalink($id);

		if (!$url) {
			continue;
		}

		$elements[] = [
			'@type'    => 'ListItem',
			'position' => count($elements) + 1,
			'url'      => $url,
			'name'     => fixspark_plain_text(get_the_title($id)),
		];
	}

	if (empty($elements)) {
		return [];
	}

	return [
		'@type'           => 'ItemList',
		'numberOfItems'   => count($elements),
		'itemListElement' => $elements,
	];
}

/**
 * More specific WebPage type for the company and the guides hub.
 *
 * `FAQPage` is not handled here: includes/faq-json-ld.php adds it together with
 * the questions, so the type never appears without its `mainEntity`.
 *
 * @param array $data WebPage schema piece.
 * @return array
 */
function fixspark_schema_webpage_type($data) {
	if (!is_array($data) || is_admin() || is_feed() || is_embed() || is_preview()) {
		return $data;
	}

	$type = '';
	$list = [];

	if (is_page('about')) {
		$type = 'AboutPage';
	} elseif (is_page('guides')) {
		$type = 'CollectionPage';
		$list = fixspark_schema_guides_list((int) get_queried_object_id());
	}

	$type = (string) apply_filters('fixspark_schema_page_type', $type, $data);

	if ('' === $type) {
		return $data;
	}

	$types = isset($data['@type']) ? (array) $data['@type'] : ['WebPage'];

	if (!in_array($type, $types, true)) {
		$types[] = $type;
	}

	$data['@type'] = array_values(array_unique($types));

	if (!empty($list) && empty($data['mainEntity'])) {
		$data['mainEntity'] = $list;
	}

	return $data;
}

add_filter('wpseo_schema_webpage', 'fixspark_schema_webpage_type', 5);

// --- /PAGE TYPES ---
