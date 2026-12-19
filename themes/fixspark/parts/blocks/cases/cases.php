<?php
/**
 * Cases block — render template.
 *
 * Markup is copied from layout/app/repairs.html (the "Cases by appliance"
 * section). The gallery is a server-side listing of published `cases` posts
 * ordered by menu_order:
 *
 *  - the tile title is the case title plus the invoice price;
 *  - the tile text is the case "Quote" (brand, area, what was done);
 *  - the photo is the featured image, opened in FsLightbox by initLightbox();
 *  - the filter tabs are generated from the `cases-category` terms that have at
 *    least one case, with live counts.
 *
 * Filtering and pagination are real URLs, so both work without JavaScript:
 *
 *  - `cases_category` — term slug, printed as the filter tabs;
 *  - `cases_page`     — page number, with the same page window as the guides
 *    and FAQ lists.
 *
 * The tabs are links styled with the existing `.cases__tab` / `[aria-pressed]`
 * CSS. The layout demo module initCasesFilter() targets `.cases__tabs`, which
 * this markup deliberately does not use: the server already filtered the
 * gallery, so the tiles must not be hidden client-side.
 *
 * Only cases with a featured image are listed, because every tile is a photo.
 * The meta query keeps the total and the page count in sync with that filter,
 * so the last page never comes up short.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow  = get_block_field('cases_eyebrow');
$title    = get_block_field('cases_title');
$lead     = get_block_field('cases_lead');
$per_page = (int) get_block_field('cases_per_page');

// Structural default: nine tiles, three full rows on the desktop grid.
if ($per_page < 1) {
	$per_page = 9;
}

// Every tile is a photo, so cases without a featured image are skipped. The
// full id list also drives the tab counts and the "no cases" check.
$case_ids = get_posts([
	'post_type'   => 'cases',
	'post_status' => 'publish',
	'numberposts' => -1,
	'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
	'fields'      => 'ids',
	'meta_query'  => [
		[
			'key'     => '_thumbnail_id',
			'compare' => 'EXISTS',
		],
	],
]);

// The gallery is the main content of the section: without cases it stays empty.
if (empty($title) || empty($case_ids)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and cases with a featured image',
		]);
	}

	return;
}

$total = count($case_ids);

// Tabs: only categories that actually have a case, in term order.
$terms = get_terms([
	'taxonomy'   => 'cases-category',
	'hide_empty' => false,
	'orderby'    => 'term_id',
	'order'      => 'ASC',
]);

$category_counts = [];

foreach ($case_ids as $case_id) {
	$case_terms = get_the_terms($case_id, 'cases-category');

	if (empty($case_terms) || is_wp_error($case_terms)) {
		continue;
	}

	$category_counts[$case_terms[0]->slug] = ($category_counts[$case_terms[0]->slug] ?? 0) + 1;
}

$categories = [];

if (!is_wp_error($terms)) {
	foreach ($terms as $term) {
		if (!empty($category_counts[$term->slug])) {
			$categories[] = [
				'slug'  => $term->slug,
				'name'  => $term->name,
				'count' => $category_counts[$term->slug],
			];
		}
	}
}

$category_slugs = array_column($categories, 'slug');

// The block paginates itself; the request state is sanitised and the unknown
// category falls back to "All" instead of printing an empty gallery.
$category = isset($_GET['cases_category']) && is_scalar($_GET['cases_category'])
	? sanitize_title(wp_unslash((string) $_GET['cases_category']))
	: '';

if ('' !== $category && !in_array($category, $category_slugs, true)) {
	$category = '';
}

$paged = isset($_GET['cases_page']) && is_scalar($_GET['cases_page'])
	? max(1, (int) $_GET['cases_page'])
	: 1;

$args = [
	'post_type'           => 'cases',
	'post_status'         => 'publish',
	'posts_per_page'      => $per_page,
	'paged'               => $paged,
	'orderby'             => ['menu_order' => 'ASC', 'date' => 'ASC'],
	'ignore_sticky_posts' => true,
	'meta_query'          => [
		[
			'key'     => '_thumbnail_id',
			'compare' => 'EXISTS',
		],
	],
];

if ('' !== $category) {
	$args['tax_query'] = [
		[
			'taxonomy' => 'cases-category',
			'field'    => 'slug',
			'terms'    => $category,
		],
	];
}

$cases_query = new WP_Query($args);

// A stale page number (deleted cases, changed per-page value) falls back to
// the first page instead of printing an empty gallery.
if (!$cases_query->have_posts() && $paged > 1) {
	$paged         = 1;
	$args['paged'] = 1;
	$cases_query   = new WP_Query($args);
}

$found       = (int) $cases_query->found_posts;
$total_pages = max(1, (int) $cases_query->max_num_pages);

$base = get_permalink();

if (!$base) {
	$base = home_url('/');
}

// Page links keep the active category and drop the page number on the first
// page so the URL stays clean.
$page_url = static function ($page) use ($base, $category) {
	return add_query_arg([
		'cases_category' => '' !== $category ? $category : false,
		'cases_page'     => $page > 1 ? $page : false,
	], $base) . '#repairs';
};

// Category tabs reset the page number.
$category_url = static function ($slug) use ($base) {
	return add_query_arg([
		'cases_category' => '' !== $slug ? $slug : false,
		'cases_page'     => false,
	], $base) . '#repairs';
};

// Page numbers with a gap marker around the current page.
$pagination_pages = [];

for ($page = 1; $page <= $total_pages; $page++) {
	if (1 === $page || $total_pages === $page || abs($page - $paged) <= 1) {
		$pagination_pages[] = $page;
	} elseif ('gap' !== end($pagination_pages)) {
		$pagination_pages[] = 'gap';
	}
}

// The tabs/pagination script is enqueued by the block itself, so pages without
// the gallery do not load it; the editor preview never uses it.
if (!$is_editor) {
	fixspark_enqueue_theme_script('cases-pagination');
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section cases" id="repairs"<?= $zoom_attr ?> data-cases-block data-cases-per-page="<?= (int) $per_page ?>">
	<div class="section-background" aria-hidden="true"></div>

	<div class="container">
		<?php if ($eyebrow || $title || $lead) : ?>
			<div class="section-head"<?= $cue_attr ?>>
				<div class="section-head__text">
					<?php if ($eyebrow) : ?>
						<p class="eyebrow"><?= esc_html($eyebrow) ?></p>
					<?php endif; ?>
					<h2 class="section-head__title"><?= wp_kses_post($title) ?></h2>
					<?php if ($lead) : ?>
						<p class="section-lead"><?= wp_kses_post($lead) ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="cases__nav" role="group" aria-label="Filter cases by appliance" data-cases-tabs<?= $cue_attr ?>>
			<a class="cases__tab" href="<?= esc_url($category_url('')) ?>" aria-pressed="<?= '' === $category ? 'true' : 'false' ?>">
				All
				<span class="cases__tab-count"><?= $total ?></span>
			</a>
			<?php foreach ($categories as $category_item) : ?>
				<a class="cases__tab" href="<?= esc_url($category_url($category_item['slug'])) ?>" aria-pressed="<?= $category === $category_item['slug'] ? 'true' : 'false' ?>">
					<?= esc_html($category_item['name']) ?>
					<span class="cases__tab-count"><?= (int) $category_item['count'] ?></span>
				</a>
			<?php endforeach; ?>
		</div>

		<ul class="cases__gallery" data-cases-list data-cases-found="<?= $found ?>" data-cases-pages="<?= $total_pages ?>"<?= $cue_attr ?>>
			<?php foreach ($cases_query->posts as $case) : ?>
				<?php
					$thumb_id     = (int) get_post_thumbnail_id($case);
					$gallery      = get_field("gallery", $case->ID) ?: "";
					$price        = trim((string) get_field('repair_price', $case->ID));
					$quote        = trim((string) get_field('quote', $case->ID));
					$location     = get_field('location_page', $case->ID);
					$area_name    = $location ? get_the_title($location) : '';
					$case_terms   = get_the_terms($case, 'cases-category');
					$slug         = (!empty($case_terms) && !is_wp_error($case_terms)) ? $case_terms[0]->slug : '';
					$full_url     = wp_get_attachment_image_url($thumb_id, 'full');

					$tile_title = esc_html(get_the_title($case));

					if ('' !== $price) {
						$tile_title .= ' &middot; $' . esc_html($price);
					}

					$alt = trim(get_the_title($case) . ($area_name ? ' — ' . $area_name : ''));
					$caption    = wp_strip_all_tags($quote);
				?>
				<li class="case-tile" data-cases-category="<?= esc_attr($slug) ?>">
					<a class="case-tile__link" 
						href="<?= esc_url($full_url) ?>" 
						data-fslightbox="case-<?= (int) $case->ID ?>" 
						data-type="image" 
						data-caption="<?= esc_attr($caption) ?>" 
						<?= !empty($gallery) ? 'data-sources="' . implode(", ", $gallery) . '"' : '' ?>
						target="_blank" 
						rel="noopener"
					>
						<?= get_image($thumb_id, 'large', [
							'class' => 'case-tile__image',
							'alt'   => $alt,
						], false) ?>
						<span class="case-tile__body">
							<span class="case-tile__title"><?= $tile_title ?></span>
							<?php if ('' !== $quote) : ?>
								<span class="case-tile__text"><?= wp_kses_post($quote) ?></span>
							<?php endif; ?>
							<span class="case-tile__hint">
								Open photo
								<svg width="14" height="14" aria-hidden="true" focusable="false">
									<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg?v=' . ASSETS_VERSION . '#arrow-right') ?>" />
								</svg>
							</span>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<nav class="cases__pagination" aria-label="Case pages" data-cases-pagination<?= $total_pages > 1 ? '' : ' hidden' ?>>
			<?php if ($total_pages > 1) : ?>
				<?php if ($paged > 1) : ?>
					<a class="cases__page" href="<?= esc_url($page_url($paged - 1)) ?>" rel="prev">Previous</a>
				<?php else : ?>
					<button class="cases__page" type="button" disabled>Previous</button>
				<?php endif; ?>

				<?php foreach ($pagination_pages as $page) : ?>
					<?php if ('gap' === $page) : ?>
						<span class="cases__page" aria-hidden="true">&hellip;</span>
					<?php elseif ((int) $page === $paged) : ?>
						<span class="cases__page" aria-current="page"><?= (int) $page ?></span>
					<?php else : ?>
						<a class="cases__page" href="<?= esc_url($page_url((int) $page)) ?>" aria-label="Page <?= (int) $page ?>"><?= (int) $page ?></a>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php if ($paged < $total_pages) : ?>
					<a class="cases__page" href="<?= esc_url($page_url($paged + 1)) ?>" rel="next">Next</a>
				<?php else : ?>
					<button class="cases__page" type="button" disabled>Next</button>
				<?php endif; ?>
			<?php endif; ?>
		</nav>

		<p class="visually-hidden" role="status" aria-live="polite" data-cases-live></p>
	</div>
</section>
<?php wp_reset_postdata(); ?>
