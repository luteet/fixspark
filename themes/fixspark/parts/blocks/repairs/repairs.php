<?php
/**
 * Repairs block — render template.
 *
 * Markup is copied from layout/app/html/repairs.html. Cards are built from the
 * `cases` posts: title, quote, invoice price, location page, brand, completion
 * date and the featured image. The "View more" button under the grid points to
 * the cases archive URL, because cases themselves have no public URLs.
 *
 * On a single brand page the cards start with the cases repaired for that brand
 * (`brand` meta matches the current post). When a brand has fewer than three
 * cases, the grid is filled up with the latest other cases, so the row is never
 * half empty. A brand with no cases of its own simply shows the three latest
 * cases.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * three-column grid fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow    = get_block_field('repairs_eyebrow');
$title      = get_block_field('repairs_title');
$lead       = get_block_field('repairs_lead');

$read_label = get_block_field('repairs_read_label') ?: 'View more';
$read_url   = get_permalink(284);

$brand_id = 0;

if (is_singular('brands')) {
	$brand_id = (int) get_queried_object_id();
} elseif ('brands' === get_post_type(get_the_ID())) {
	// Block editor preview: the main query is not the brand page, but the block
	// still renders inside the brand post being edited.
	$brand_id = (int) get_the_ID();
}

$limit = 3;

// The brand's own repairs come first, newest first.
$brand_cases = $brand_id ? get_posts([
	'post_type'   => 'cases',
	'numberposts' => $limit,
	'post_status' => 'publish',
	'orderby'     => 'date',
	'order'       => 'DESC',
	'meta_query'  => [
		[
			'key'     => 'brand',
			'value'   => $brand_id,
			'compare' => '=',
			'type'    => 'NUMERIC',
		],
	],
]) : [];

// The grid is filled up with the latest other cases, so a brand with one or two
// repairs still shows three cards. With no brand cases this is just the latest
// three cases.
$fill_count = $limit - count($brand_cases);

$filler_cases = $fill_count > 0 ? get_posts([
	'post_type'    => 'cases',
	'numberposts'  => $fill_count,
	'post_status'  => 'publish',
	'orderby'      => 'date',
	'order'        => 'DESC',
	'post__not_in' => $brand_cases ? wp_list_pluck($brand_cases, 'ID') : [],
]) : [];

$cases = array_merge($brand_cases, $filler_cases);

// The cards are the main content of the section: without cases it stays empty.
if (empty($title) || empty($cases)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and cases posts',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section repairs" id="repairs"<?= $zoom_attr ?>>
	<div class="section-background" aria-hidden="true"></div>

	<div class="container">
		<?php if ($eyebrow || $title || $lead) : ?>
			<div class="section-head"<?= $cue_attr ?>>
				<div class="section-head__text">
					<?php if ($eyebrow) : ?>
						<p class="eyebrow">
							<?= esc_html($eyebrow) ?>
						</p>
					<?php endif; ?>
					<?php if ($title) : ?>
						<h2 class="section-head__title">
							<?= wp_kses_post($title) ?>
						</h2>
					<?php endif; ?>
					<?php if ($lead) : ?>
						<p class="section-lead">
							<?= wp_kses_post($lead) ?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="repairs__grid"<?= $cue_attr ?>>
			<?php foreach ($cases as $index => $case) : ?>
				<?php
					$number     = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
					$case_title = get_the_title($case);

					$location_id = (int) get_field('location_page', $case->ID);
					$brand_id    = (int) get_field('brand', $case->ID);
					$date        = get_field('date', $case->ID);
					$price       = trim((string) get_field('repair_price', $case->ID));
					$quote       = get_field('quote', $case->ID);

					$location_title = $location_id ? get_the_title($location_id) : '';
					$brand_title    = $brand_id ? get_the_title($brand_id) : '';

					$meta_parts = array_filter([
						$location_title,
						$brand_title,
						$date ? date_i18n('M Y', strtotime($date)) : '',
					]);

					$media_label = sprintf('Case %s: %s', $number, $case_title);

					if ($location_title) {
						$media_label .= ', ' . $location_title;
					}

					$image_id = (int) get_post_thumbnail_id($case);
				?>
				<article class="case-card">
					<div class="case-card__media" aria-label="<?= esc_attr($media_label) ?>.">
						<?php if ($image_id) : ?>
							<?= get_image($image_id, 'medium_large', ['alt' => '']) ?>
						<?php endif; ?>
					</div>
					<div class="case-card__body">
						<?php if (!empty($meta_parts)) : ?>
							<p class="case-card__meta"><?= implode(' &middot; ', array_map('esc_html', $meta_parts)) ?></p>
						<?php endif; ?>
						<h3 class="case-card__title"><?= esc_html($case_title) ?></h3>
						<?php if ($quote) : ?>
							<p class="case-card__text"><?= wp_kses_post($quote) ?></p>
						<?php endif; ?>
						<div class="case-card__footer">
							<span class="case-card__price"><?= '' !== $price ? '$' . esc_html($price) : '$&mdash;' ?></span>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<?php if ($read_label && $read_url) : ?>
			<div class="repairs__more"<?= $cue_attr ?>>
				<a 
					class="button button--inverted" 
					href="<?= esc_url($read_url) ?>"
					aria-label="View more cases"
				>
					<?= esc_html($read_label) ?>
					<svg width="18" height="18" aria-hidden="true" focusable="false">
						<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg?v=' . ASSETS_VERSION . '#chevron-right') ?>" />
					</svg>
				</a>
			</div>
		<?php endif; ?>
	</div>
</section>
