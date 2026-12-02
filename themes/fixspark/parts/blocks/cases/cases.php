<?php
/**
 * Cases block — render template.
 *
 * Markup is copied from layout/app/repairs.html (the "Cases by appliance"
 * section). The gallery is built from published `cases` posts ordered by
 * menu_order:
 *
 *  - the tile title is the case title plus the invoice price;
 *  - the tile text is the case "Quote" (brand, area, what was done);
 *  - the photo is the featured image, opened in FsLightbox by initLightbox();
 *  - the filter tabs are generated from the `cases-category` terms that have at
 *    least one case, with live counts; initCasesFilter() handles the toggling.
 *
 * Only cases with a featured image are printed, because every tile is a photo.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('cases_eyebrow');
$title   = get_block_field('cases_title');
$lead    = get_block_field('cases_lead');

$cases = get_posts([
	'post_type'   => 'cases',
	'numberposts' => -1,
	'post_status' => 'publish',
	'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
]);

// Every tile is a photo, so cases without a featured image are skipped.
$cases = array_values(array_filter($cases, static function ($case) {
	return (bool) get_post_thumbnail_id($case);
}));

// The gallery is the main content of the section: without cases it stays empty.
if (empty($title) || empty($cases)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and cases with a featured image',
		]);
	}

	return;
}

// Tabs: only categories that actually have a case, in term order.
$terms          = get_terms([
	'taxonomy'   => 'cases-category',
	'hide_empty' => false,
	'orderby'    => 'term_id',
	'order'      => 'ASC',
]);
$category_counts = [];

foreach ($cases as $case) {
	$case_terms = get_the_terms($case, 'cases-category');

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

$total = count($cases);

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section cases" id="repairs"<?= $zoom_attr ?>>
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

		<div class="cases__tabs"<?= $cue_attr ?>>
			<div class="cases__nav" role="group" aria-label="Filter cases by appliance">
				<button class="cases__tab" type="button" data-cases-filter="all" aria-pressed="true">
					All
					<span class="cases__tab-count"><?= $total ?></span>
				</button>
				<?php foreach ($categories as $category) : ?>
					<button class="cases__tab" type="button" data-cases-filter="<?= esc_attr($category['slug']) ?>" aria-pressed="false">
						<?= esc_html($category['name']) ?>
						<span class="cases__tab-count"><?= (int) $category['count'] ?></span>
					</button>
				<?php endforeach; ?>
			</div>

			<ul class="cases__gallery">
				<?php foreach ($cases as $case) : ?>
					<?php
						$thumb_id  = (int) get_post_thumbnail_id($case);
						$price     = trim((string) get_field('repair_price', $case->ID));
						$quote     = trim((string) get_field('quote', $case->ID));
						$location  = get_field('location_page', $case->ID);
						$area_name = $location ? get_the_title($location) : '';
						$case_terms = get_the_terms($case, 'cases-category');
						$slug       = (!empty($case_terms) && !is_wp_error($case_terms)) ? $case_terms[0]->slug : '';
						$full_url   = wp_get_attachment_image_url($thumb_id, 'full');

						$tile_title = esc_html(get_the_title($case));

						if ('' !== $price) {
							$tile_title .= ' &middot; $' . esc_html($price);
						}

						$alt = trim(get_the_title($case) . ($area_name ? ' — ' . $area_name : ''));
						$caption    = wp_strip_all_tags($quote);
					?>
					<li class="case-tile" data-cases-category="<?= esc_attr($slug) ?>">
						<a class="case-tile__link" href="<?= esc_url($full_url) ?>" data-fslightbox="case-<?= (int) $case->ID ?>" data-type="image" data-caption="<?= esc_attr($caption) ?>" target="_blank" rel="noopener">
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
										<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg#arrow-right') ?>" />
									</svg>
								</span>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>

			<p class="visually-hidden" role="status" aria-live="polite" data-cases-status></p>
		</div>
	</div>
</section>
