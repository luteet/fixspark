<?php
/**
 * FAQ Page block — render template.
 *
 * Markup is copied from layout/app/faq.html (the full question directory).
 *
 * The directory is built from published `faq` posts and their `faq-category`
 * terms. The three states of the static page are real URLs here, so the block
 * works without JavaScript:
 *
 *  - `faq_topic`  — term slug, printed as the topic tabs;
 *  - `faq_search` — free text, searched across question titles and answers;
 *  - `faq_page`   — page number, with the same page window as the guides list.
 *
 * Tabs are links (styled with the existing `.faq-page__tab` / `[aria-pressed]`
 * CSS) and the search field is a GET form, so each tab and each search is a
 * normal navigation. The theme script js/faq-page.js upgrades them to in-place
 * swaps; it deliberately uses its own `data-faq-*` hooks, so the layout demo
 * module (initFaqPage) never touches the block.
 *
 * The accordion markup is the shared `.faq__item` structure used by the home
 * FAQ block; the home module binds the initial items and the theme script binds
 * the items that arrive with a swap.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly.
 */

$is_editor = !empty($is_preview);

$eyebrow  = get_block_field('faq_page_eyebrow');
$title    = get_block_field('faq_page_title');
$lead     = get_block_field('faq_page_lead');
$per_page = (int) get_block_field('faq_page_per_page');

// Structural default: the layout lists eight questions per page.
if ($per_page < 1) {
	$per_page = 8;
}

$search = isset($_GET['faq_search']) ? trim(sanitize_text_field(wp_unslash($_GET['faq_search']))) : '';
$topic  = isset($_GET['faq_topic']) ? sanitize_title(wp_unslash($_GET['faq_topic'])) : '';
$paged  = isset($_GET['faq_page']) ? max(1, (int) $_GET['faq_page']) : 1;

$terms = get_terms([
	'taxonomy'   => 'faq-category',
	'hide_empty' => true,
	'orderby'    => 'term_id',
	'order'      => 'ASC',
]);

$terms = is_wp_error($terms) ? [] : $terms;

// An unknown topic slug falls back to "All" instead of an empty directory.
if ('' !== $topic) {
	$topic_found = false;

	foreach ($terms as $term) {
		if ($term->slug === $topic) {
			$topic_found = true;
			break;
		}
	}

	if (!$topic_found) {
		$topic = '';
	}
}

$args = [
	'post_type'           => 'faq',
	'post_status'         => 'publish',
	'posts_per_page'      => $per_page,
	'paged'               => $paged,
	'ignore_sticky_posts' => true,
	'orderby'             => ['menu_order' => 'ASC', 'date' => 'ASC', 'ID' => 'ASC'],
];

if ('' !== $search) {
	$args['s'] = $search;
}

if ('' !== $topic) {
	$args['tax_query'] = [
		[
			'taxonomy' => 'faq-category',
			'field'    => 'slug',
			'terms'    => $topic,
		],
	];
}

$faq_query = new WP_Query($args);

// A stale page number falls back to the first page instead of printing an
// empty list while results exist.
if (!$faq_query->have_posts() && $paged > 1) {
	$paged         = 1;
	$args['paged'] = 1;
	$faq_query     = new WP_Query($args);
}

$published_total = (int) wp_count_posts('faq')->publish;

// The directory itself is the content: without any FAQ posts the section is
// hidden, even when a search or topic makes the current page empty.
if ($published_total < 1 || empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'FAQ items and title',
		]);
	}

	return;
}

$total       = (int) $faq_query->found_posts;
$total_pages = (int) $faq_query->max_num_pages;
$topics_count = count($terms);

// Issue line: "36 questions · 6 topics · updated November 2026".
$count_label = $published_total . (1 === $published_total ? ' question' : ' questions') .
	' · ' . $topics_count . (1 === $topics_count ? ' topic' : ' topics');

$latest_ids = get_posts([
	'post_type'     => 'faq',
	'post_status'   => 'publish',
	'numberposts'   => 1,
	'orderby'       => 'modified',
	'order'         => 'DESC',
	'fields'        => 'ids',
	'no_found_rows' => true,
]);

if (!empty($latest_ids)) {
	$count_label .= ' · updated ' . get_the_modified_date('F Y', $latest_ids[0]);
}

$base = get_permalink();

if (!$base) {
	$base = home_url('/');
}

// Page links keep the active topic and search, and drop the page number on the
// first page so the URL stays clean.
$page_url = static function ($page) use ($base, $topic, $search) {
	return add_query_arg([
		'faq_topic'  => '' !== $topic ? $topic : false,
		'faq_search' => '' !== $search ? $search : false,
		'faq_page'   => $page > 1 ? $page : false,
	], $base) . '#faq';
};

// Topic tabs reset the page number but keep the current search.
$topic_url = static function ($slug) use ($base, $search) {
	return add_query_arg([
		'faq_topic'  => '' !== $slug ? $slug : false,
		'faq_search' => '' !== $search ? $search : false,
		'faq_page'   => false,
	], $base) . '#faq';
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

$phone = trim((string) get_field('contacts_phone', 'option'));
$phone_tel = '' !== $phone ? preg_replace('/[^0-9+]/', '', $phone) : '';

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section faq-page" id="faq"<?= $zoom_attr ?> data-faq-block data-faq-per-page="<?= (int) $per_page ?>">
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

			<p class="faq-page__count"><?= esc_html($count_label) ?></p>
		</div>

		<div class="faq-page__toolbar"<?= $cue_attr ?>>
			<form class="faq-page__search" role="search" method="get" action="<?= esc_url($base) ?>" data-faq-form>
				<label class="visually-hidden" for="faq-search">Search questions</label>
				<input class="faq-page__search-input" id="faq-search" type="search" name="faq_search" value="<?= esc_attr($search) ?>" placeholder="Search — warranty, parts, ZIP, same day" autocomplete="off" data-faq-search>
				<?php if ('' !== $topic) : ?>
					<input type="hidden" name="faq_topic" value="<?= esc_attr($topic) ?>">
				<?php endif; ?>
			</form>

			<div class="faq-page__tabs" role="group" aria-label="Filter questions by topic" data-faq-tabs>
				<a class="faq-page__tab" href="<?= esc_url($topic_url('')) ?>" data-faq-tab aria-pressed="<?= '' === $topic ? 'true' : 'false' ?>">
					All
					<span class="faq-page__tab-count"><?= $published_total ?></span>
				</a>
				<?php foreach ($terms as $term) : ?>
					<a class="faq-page__tab" href="<?= esc_url($topic_url($term->slug)) ?>" data-faq-tab aria-pressed="<?= $topic === $term->slug ? 'true' : 'false' ?>">
						<?= esc_html($term->name) ?>
						<span class="faq-page__tab-count"><?= (int) $term->count ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="faq-page__list" data-faq-list data-faq-found="<?= $total ?>" data-faq-pages="<?= max(1, $total_pages) ?>"<?= $cue_attr ?>>
			<?php foreach ($faq_query->posts as $faq_post) : ?>
				<?php
					$faq_id    = (int) $faq_post->ID;
					$question  = get_the_title($faq_post);
					$answer    = wp_kses_post((string) get_post_field('post_content', $faq_id));
					$faq_terms = get_the_terms($faq_post, 'faq-category');
					$faq_slug  = (!empty($faq_terms) && !is_wp_error($faq_terms)) ? $faq_terms[0]->slug : '';
				?>
				<div class="faq__item" data-faq-item data-faq-category="<?= esc_attr($faq_slug) ?>">
					<h3 class="faq__heading">
						<button class="faq__question" id="faq-question-<?= $faq_id ?>" type="button" aria-expanded="false" aria-controls="faq-answer-<?= $faq_id ?>">
							<?= esc_html($question) ?>
							<span class="faq__icon" aria-hidden="true"></span>
						</button>
					</h3>
					<div class="faq__answer" id="faq-answer-<?= $faq_id ?>" role="region" aria-labelledby="faq-question-<?= $faq_id ?>">
						<div class="faq__answer-inner"><?= $answer ?></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if(!$is_editor) { ?>
			<p class="faq-page__empty" data-faq-empty<?= $total > 0 ? ' hidden' : '' ?>>
				No questions match that search. Try a shorter word<?php if ('' !== $phone) : ?>, or call <a href="tel:<?= esc_attr($phone_tel) ?>"><?= esc_html($phone) ?></a><?php endif; ?>.
			</p>
		<?php } ?>

		<nav class="faq-page__pagination" aria-label="Question pages" data-faq-pagination<?= $total_pages > 1 ? '' : ' hidden' ?>>
			<?php if ($total_pages > 1) : ?>
				<?php if ($paged > 1) : ?>
					<a class="faq-page__page" href="<?= esc_url($page_url($paged - 1)) ?>" rel="prev">Previous</a>
				<?php else : ?>
					<button class="faq-page__page" type="button" disabled>Previous</button>
				<?php endif; ?>

				<?php foreach ($pagination_pages as $page) : ?>
					<?php if ('gap' === $page) : ?>
						<span class="faq-page__page" aria-hidden="true">&hellip;</span>
					<?php elseif ((int) $page === $paged) : ?>
						<span class="faq-page__page" aria-current="page"><?= (int) $page ?></span>
					<?php else : ?>
						<a class="faq-page__page" href="<?= esc_url($page_url((int) $page)) ?>" aria-label="Page <?= (int) $page ?>"><?= (int) $page ?></a>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php if ($paged < $total_pages) : ?>
					<a class="faq-page__page" href="<?= esc_url($page_url($paged + 1)) ?>" rel="next">Next</a>
				<?php else : ?>
					<button class="faq-page__page" type="button" disabled>Next</button>
				<?php endif; ?>
			<?php endif; ?>
		</nav>

		<p class="visually-hidden" role="status" aria-live="polite" data-faq-live></p>
	</div>
</section>
<?php wp_reset_postdata(); ?>
