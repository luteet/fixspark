<?php
/**
 * Yoast SEO adjustments.
 *
 * The site does not need some of the sitemap sub-indexes Yoast generates by
 * default. Authors are not a browsable entity here (`author-sitemap.xml` only
 * adds noise for crawlers) and the blog taxonomy is not part of the site
 * structure (`category-sitemap.xml`), so both are removed from the index.
 *
 * Because the list is shared, removing an extra sitemap later is a one-line
 * change in {@see fixspark_excluded_sitemap_slugs()}.
 *
 * @package FixSpark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Slugs of the Yoast sitemap files that must not be exposed.
 *
 * Yoast uses `author-sitemap.xml`, `category-sitemap.xml`, `post-sitemap.xml`
 * and so on; the slug is matched as a substring of the `<loc>` value.
 *
 * @return string[]
 */
function fixspark_excluded_sitemap_slugs() {
	return array(
		'author-sitemap',
		'category-sitemap',
	);
}

/**
 * Remove the excluded sitemaps from the sitemap index (array API).
 *
 * Yoast builds the index from entries shaped as `[ 'loc' => ..., 'lastmod' => ... ]`.
 *
 * @param array<int, array<string, string>> $links Sitemap index entries.
 * @return array<int, array<string, string>>
 */
function fixspark_drop_excluded_sitemap_index_links( $links ) {
	if ( ! is_array( $links ) ) {
		return $links;
	}

	$excluded = fixspark_excluded_sitemap_slugs();
	$filtered = array();

	foreach ( $links as $link ) {
		$loc = is_array( $link ) && isset( $link['loc'] ) ? (string) $link['loc'] : '';

		foreach ( $excluded as $slug ) {
			if ( false !== strpos( $loc, $slug ) ) {
				continue 2;
			}
		}

		$filtered[] = $link;
	}

	return $filtered;
}

add_filter( 'wpseo_sitemap_index_links', 'fixspark_drop_excluded_sitemap_index_links' );

/**
 * Remove the excluded sitemaps from the rendered index XML (string API).
 *
 * Fallback for Yoast versions that filter the index as a raw XML string:
 * whole `<sitemap>` blocks pointing at an excluded sitemap are cut out.
 *
 * @param string $xml Sitemap index XML.
 * @return string
 */
function fixspark_drop_excluded_sitemap_index_xml( $xml ) {
	if ( ! is_string( $xml ) ) {
		return $xml;
	}

	$found = false;

	foreach ( fixspark_excluded_sitemap_slugs() as $slug ) {
		if ( false !== strpos( $xml, $slug ) ) {
			$found = true;
			break;
		}
	}

	if ( ! $found ) {
		return $xml;
	}

	$pattern = '#<sitemap>\s*<loc>[^<]*(?:' . implode( '|', array_map( 'preg_quote', fixspark_excluded_sitemap_slugs() ) ) . ')[^<]*</loc>.*?</sitemap>\s*#s';

	$cleaned = preg_replace( $pattern, '', $xml );

	return is_string( $cleaned ) ? $cleaned : $xml;
}

add_filter( 'wpseo_sitemap_index', 'fixspark_drop_excluded_sitemap_index_xml' );

/**
 * Exclude every author from the author sitemap.
 *
 * @param \WP_User[] $users Authors Yoast would list in `author-sitemap.xml`.
 * @return \WP_User[]
 */
function fixspark_exclude_authors_from_sitemap( $users ) {
	return array();
}

add_filter( 'wpseo_sitemap_exclude_author', 'fixspark_exclude_authors_from_sitemap' );

/**
 * Exclude the category taxonomy from the sitemap.
 *
 * Stops Yoast from building `category-sitemap.xml` at all, so the file has no
 * entries left even if it is requested directly by URL.
 *
 * @param bool   $excluded   Whether the taxonomy is already excluded.
 * @param string $taxonomy   Taxonomy slug being evaluated.
 * @return bool
 */
function fixspark_exclude_sitemap_taxonomy( $excluded, $taxonomy ) {
	if ( 'category' === $taxonomy ) {
		return true;
	}

	return (bool) $excluded;
}

add_filter( 'wpseo_sitemap_exclude_taxonomy', 'fixspark_exclude_sitemap_taxonomy', 10, 2 );
