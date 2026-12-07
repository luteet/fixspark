<?php
/**
 * Guides block — render template.
 *
 * Markup is copied from layout/app/guides.html (the "All guides" section).
 * The grid is a server-side listing of published posts:
 *
 *  - the topic is the first category, "Uncategorized" skipped;
 *  - the title, text and photo are the post title, excerpt and featured image;
 *  - the meta line is the last-modified date and the reading time;
 *  - the issue line counts the listed guides and the latest updated month.
 *
 * Pagination is real and server-side: the links carry the `guide_page`
 * argument, so the block does not touch WordPress's own `paged` handling on a
 * static page. The layout demo script that fakes the page switch client-side
 * (initGuidesPagination) is deliberately not used — the markup has no
 * `data-guides` hooks, so that script leaves the block alone. The theme script
 * js/guides-pagination.js upgrades the links to an in-place swap; without it
 * every link is a normal page reload.
 *
 * Only posts with a featured image are listed, because every card leads with a
 * photo. The meta query keeps the total and the page count in sync with that
 * filter, so the last page never comes up short.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow  = get_block_field('guides_eyebrow');
$title    = get_block_field('guides_title');
$lead     = get_block_field('guides_lead');
$per_page = (int) get_block_field('guides_per_page');

if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

// Structural default: the layout lists six guides per page.
if ($per_page < 1) {
	$per_page = 6;
}

// The block paginates itself; the page number is sanitised to a positive int.
$paged = isset($_GET['guide_page']) ? max(1, (int) $_GET['guide_page']) : 1;

$args = [
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => $per_page,
	'paged'               => $paged,
	'ignore_sticky_posts' => true,
	'meta_query'          => [
		[
			'key'     => '_thumbnail_id',
			'compare' => 'EXISTS',
		],
	],
];

$guides = new WP_Query($args);

// A stale page number (deleted posts, changed per-page value) falls back to
// the first page instead of printing an empty list.
if (!$guides->have_posts() && $paged > 1) {
	$paged         = 1;
	$args['paged'] = 1;
	$guides        = new WP_Query($args);
}

if (!$guides->have_posts()) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and published posts with a featured image',
		]);
	}

	wp_reset_postdata();

	return;
}

$total       = (int) $guides->found_posts;
$total_pages = (int) $guides->max_num_pages;

// Issue line: "12 guides · updated November 2026".
$count_label = $total . (1 === $total ? ' guide' : ' guides');

$latest_ids = get_posts([
	'post_type'     => 'post',
	'post_status'   => 'publish',
	'numberposts'   => 1,
	'orderby'       => 'modified',
	'order'         => 'DESC',
	'fields'        => 'ids',
	'no_found_rows' => true,
	'meta_query'    => [
		[
			'key'     => '_thumbnail_id',
			'compare' => 'EXISTS',
		],
	],
]);

if (!empty($latest_ids)) {
	$count_label .= ' · updated ' . get_the_modified_date('F Y', $latest_ids[0]);
}

// Page links keep the guides page URL and add the `guide_page` argument; the
// first page drops it so the base URL stays clean.
$page_url = static function ($page) {
	$base = get_permalink();

	if (!$base) {
		$base = home_url('/');
	}

	return add_query_arg('guide_page', $page > 1 ? $page : false, $base) . '#guides';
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

// The in-place pagination script is only needed by the rendered block and only
// when there is a second page to switch to; the editor preview never uses it.
if (!$is_editor && $total_pages > 1) {
	fixspark_enqueue_theme_script('guides-pagination');
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section guides" id="guides"<?= $zoom_attr ?> data-guides-block data-guides-per-page="<?= (int) $per_page ?>" data-guides-pages="<?= (int) $total_pages ?>">
	<div class="section-background" aria-hidden="true"></div>

	<div class="container">
		<div class="section-head"<?= $cue_attr ?>>
			<div class="section-head__text">
				<?php if ($eyebrow) : ?>
					<p class="eyebrow"><?= esc_html($eyebrow) ?></p>
				<?php endif; ?>
				<?php if ($title) : ?>
					<h2 class="section-head__title"><?= wp_kses_post($title) ?></h2>
				<?php endif; ?>
				<?php if ($lead) : ?>
					<p class="section-lead"><?= wp_kses_post($lead) ?></p>
				<?php endif; ?>
			</div>

			<p class="guides__count"><?= esc_html($count_label) ?></p>
		</div>

		<ul class="guides__grid" data-guides-list<?= $cue_attr ?>>
			<?php foreach ($guides->posts as $guide) : ?>
				<?php get_template_part('parts/blocks/guides/guide-card', null, ['guide' => $guide]); ?>
			<?php endforeach; ?>
		</ul>

		<?php if ($total_pages > 1) : ?>
			<nav class="guides__pagination" aria-label="Guide pages" data-guides-nav>
				<?php if ($paged > 1) : ?>
					<a class="guides__page" href="<?= esc_url($page_url($paged - 1)) ?>" rel="prev">Previous</a>
				<?php else : ?>
					<button class="guides__page" type="button" disabled>Previous</button>
				<?php endif; ?>

				<?php foreach ($pagination_pages as $page) : ?>
					<?php if ('gap' === $page) : ?>
						<span class="guides__page" aria-hidden="true">&hellip;</span>
					<?php elseif ((int) $page === $paged) : ?>
						<span class="guides__page" aria-current="page"><?= (int) $page ?></span>
					<?php else : ?>
						<a class="guides__page" href="<?= esc_url($page_url((int) $page)) ?>" aria-label="Page <?= (int) $page ?>"><?= (int) $page ?></a>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php if ($paged < $total_pages) : ?>
					<a class="guides__page" href="<?= esc_url($page_url($paged + 1)) ?>" rel="next">Next</a>
				<?php else : ?>
					<button class="guides__page" type="button" disabled>Next</button>
				<?php endif; ?>
			</nav>
		<?php endif; ?>

		<p class="visually-hidden" role="status" aria-live="polite" data-guides-live></p>
	</div>
</section>
<?php wp_reset_postdata(); ?>
