<?php

// --- SERVICES ---

add_action( 'init', 'register_services_post_type' );

function register_services_post_type() {

	register_post_type( 'services', [
		'labels' => [
			'name'               => 'Services',
			'singular_name'      => 'Service',
			'menu_name'          => 'Services',
			'add_new'            => 'Add New',
			'add_new_item'       => 'Add New Service',
			'edit_item'          => 'Edit Service',
			'new_item'           => 'New Service',
			'view_item'          => 'View Service',
			'view_items'         => 'View Services',
			'search_items'       => 'Search Services',
			'not_found'          => 'No services found',
			'not_found_in_trash' => 'No services found in Trash',
			'all_items'          => 'All Services',
		],
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => true,
		'show_in_rest'       => true,
		// No archive: the theme has no archive template, so /services/ would be
		// an empty page. Services are listed and linked from the home page.
		'has_archive'        => false,
		'query_var'          => true,
		'capability_type'    => 'post',
		'hierarchical'       => true,
		'menu_icon'          => 'dashicons-admin-tools',
		'menu_position'      => 20,
		'rewrite'            => [ 'slug' => 'services', 'with_front' => false ],
		'supports'           => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
	] );

}

// --- /SERVICES ---


// --- BRANDS ---

add_action( 'init', 'register_brands_post_type' );

function register_brands_post_type() {

	register_post_type( 'brands', [
		'labels' => [
			'name'               => 'Brands',
			'singular_name'      => 'Brand',
			'menu_name'          => 'Brands',
			'add_new'            => 'Add New',
			'add_new_item'       => 'Add New Brand',
			'edit_item'          => 'Edit Brand',
			'new_item'           => 'New Brand',
			'view_item'          => 'View Brand',
			'view_items'         => 'View Brands',
			'search_items'       => 'Search Brands',
			'not_found'          => 'No brands found',
			'not_found_in_trash' => 'No brands found in Trash',
			'all_items'          => 'All Brands',
		],
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => true,
		'show_in_rest'       => true,
		// No archive for the same reason as services: there is no template that
		// would print the list, and the brands block on the home page is the hub.
		'has_archive'        => false,
		'query_var'          => true,
		'capability_type'    => 'post',
		'hierarchical'       => false,
		'menu_icon'          => 'dashicons-tag',
		'menu_position'      => 21,
		'rewrite'            => [ 'slug' => 'brands', 'with_front' => false ],
		'supports'           => [ 'title', 'editor', 'thumbnail', 'custom-fields' ],
	] );

}

// --- /BRANDS ---


// --- CASES ---

// Card-only content: no public URLs, no archive, not indexed by search.
// Items are edited in admin and output as cards on other templates.

add_action( 'init', 'register_cases_post_type' );

function register_cases_post_type() {

	register_taxonomy( 'cases-category', [ 'cases' ], [
		'labels' => [
			'name'              => 'Case Categories',
			'singular_name'     => 'Case Category',
			'menu_name'         => 'Categories',
			'all_items'         => 'All Case Categories',
			'edit_item'         => 'Edit Case Category',
			'view_item'         => 'View Case Category',
			'update_item'       => 'Update Case Category',
			'add_new_item'      => 'Add New Case Category',
			'new_item_name'     => 'New Case Category Name',
			'parent_item'       => 'Parent Case Category',
			'parent_item_colon' => 'Parent Case Category:',
			'search_items'      => 'Search Case Categories',
			'not_found'         => 'No case categories found',
			'back_to_items'     => '← Back to Case Categories',
		],
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => false,
		'show_in_rest'       => true,
		'show_admin_column'  => true,
		'hierarchical'       => true,
		'query_var'          => false,
		'rewrite'            => false,
	] );

	register_post_type( 'cases', [
		'labels' => [
			'name'               => 'Cases',
			'singular_name'      => 'Case',
			'menu_name'          => 'Cases',
			'add_new'            => 'Add New',
			'add_new_item'       => 'Add New Case',
			'edit_item'          => 'Edit Case',
			'new_item'           => 'New Case',
			'view_item'          => 'View Case',
			'view_items'         => 'View Cases',
			'search_items'       => 'Search Cases',
			'not_found'          => 'No cases found',
			'not_found_in_trash' => 'No cases found in Trash',
			'all_items'          => 'All Cases',
		],
		'public'              => false,
		'publicly_queryable'  => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'show_in_rest'        => true,
		'has_archive'         => false,
		'exclude_from_search' => true,
		'query_var'           => false,
		'capability_type'     => 'post',
		'hierarchical'        => false,
		'menu_icon'           => 'dashicons-portfolio',
		'menu_position'       => 22,
		'taxonomies'          => [ 'cases-category' ],
		'rewrite'             => false,
		'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ],
	] );

}

// --- /CASES ---


// --- FAQ ---

// Content-only entries: FAQ items are rendered as accordions grouped by category,
// they have no public URLs, no archive and are not indexed by search.

add_action( 'init', 'register_faq_post_type' );

function register_faq_post_type() {

	register_taxonomy( 'faq-category', [ 'faq' ], [
		'labels' => [
			'name'              => 'FAQ Categories',
			'singular_name'     => 'FAQ Category',
			'menu_name'         => 'Categories',
			'all_items'         => 'All FAQ Categories',
			'edit_item'         => 'Edit FAQ Category',
			'view_item'         => 'View FAQ Category',
			'update_item'       => 'Update FAQ Category',
			'add_new_item'      => 'Add New FAQ Category',
			'new_item_name'     => 'New FAQ Category Name',
			'parent_item'       => 'Parent FAQ Category',
			'parent_item_colon' => 'Parent FAQ Category:',
			'search_items'      => 'Search FAQ Categories',
			'not_found'         => 'No FAQ categories found',
			'back_to_items'     => '← Back to FAQ Categories',
		],
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_nav_menus'  => false,
		'show_in_rest'       => true,
		'show_admin_column'  => true,
		'hierarchical'       => true,
		'query_var'          => false,
		'rewrite'            => false,
	] );

	register_post_type( 'faq', [
		'labels' => [
			'name'               => 'FAQ',
			'singular_name'      => 'FAQ Item',
			'menu_name'          => 'FAQ',
			'add_new'            => 'Add New',
			'add_new_item'       => 'Add New FAQ Item',
			'edit_item'          => 'Edit FAQ Item',
			'new_item'           => 'New FAQ Item',
			'view_item'          => 'View FAQ Item',
			'view_items'         => 'View FAQ Items',
			'search_items'       => 'Search FAQ Items',
			'not_found'          => 'No FAQ items found',
			'not_found_in_trash' => 'No FAQ items found in Trash',
			'all_items'          => 'All FAQ Items',
		],
		'public'              => false,
		'publicly_queryable'  => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_nav_menus'   => false,
		'show_in_rest'        => true,
		'has_archive'         => false,
		'exclude_from_search' => true,
		'query_var'           => false,
		'capability_type'     => 'post',
		'hierarchical'        => false,
		'menu_icon'           => 'dashicons-editor-help',
		'menu_position'       => 23,
		'taxonomies'          => [ 'faq-category' ],
		'rewrite'             => false,
		'supports'            => [ 'title', 'editor', 'custom-fields' ],
	] );

}

// --- /FAQ ---
