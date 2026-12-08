<?php
/**
 * Areas block — render template.
 *
 * Markup is copied from layout/app/html/areas.html. Only the section copy is
 * edited in the block: eyebrow, title and lead. Everything else lives in the
 * Theme options, because the service area is shared by every page that shows
 * this section.
 *
 * Zones are a Theme repeater: each row picks a page (the card title and URL come
 * from it) and carries its own list of covered spots, which is not tied to that
 * page. A card that points at the page currently being rendered is marked
 * .is-current and aria-current="page", and gets the pin badge in its corner; CSS
 * replaces the "View" label with "Current area" for that card.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the layout
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('areas_eyebrow');
$title   = get_block_field('areas_title');
$lead    = get_block_field('areas_lead');

$base_eyebrow = get_field('areas_base_eyebrow', 'option');
$base_title   = get_field('areas_base_title', 'option');
$base_text    = get_field('areas_base_text', 'option');
$base_list    = get_field('areas_base_list', 'option');
$base_note    = get_field('areas_base_note', 'option');

$zones         = get_field('areas_zones', 'option');
$zone_note     = get_field('areas_zone_note', 'option');
$current_label = get_field('areas_current_label', 'option');
$view_label    = get_field('areas_view_label', 'option');

// Page the block is rendered on. In the editor preview the main query may not be
// the edited post, so fall back to the post the block belongs to.
$current_id = (int) get_queried_object_id();

if (!$current_id) {
	$current_id = (int) get_the_ID();
}

$nearby_label = get_field('areas_nearby_label', 'option');
$nearby_list  = get_field('areas_nearby_list', 'option');

// The title is the main content of the section: without it the block stays empty.
if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt areas" id="areas"<?= $zoom_attr ?>>
	<div class="section-background mode-3" aria-hidden="true"></div>

	<div class="container">
		<?php if ($eyebrow || $title || $lead) : ?>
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
			</div>
		<?php endif; ?>

		<div class="areas__layout"<?= $cue_attr ?>>
			<?php if ($base_title) : ?>
				<article class="area-base">
					<?php if ($base_eyebrow) : ?>
						<p class="area-base__eyebrow">
							<svg width="16" height="16" aria-hidden="true" focusable="false">
								<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#pin" />
							</svg>
							<?= esc_html($base_eyebrow) ?>
						</p>
					<?php endif; ?>

					<h3 class="area-base__title"><?= esc_html($base_title) ?></h3>

					<?php if ($base_text) : ?>
						<p class="area-base__text"><?= wp_kses_post($base_text) ?></p>
					<?php endif; ?>

					<?php if (!empty($base_list)) : ?>
						<ul class="area-base__list">
							<?php foreach ($base_list as $row) : ?>
								<?php $item = isset($row['item']) ? trim((string) $row['item']) : ''; ?>
								<?php if ('' !== $item) : ?>
									<li><?= esc_html($item) ?></li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ($base_note) : ?>
						<div class="area-base__footer">
							<p class="area-base__note"><?= wp_kses_post($base_note) ?></p>
						</div>
					<?php endif; ?>
				</article>
			<?php endif; ?>

			<?php if (!empty($zones)) : ?>
				<div class="areas__zones">
					<?php foreach ($zones as $zone) : ?>
						<?php
							$zone_page_id = isset($zone['page']) ? (int) $zone['page'] : 0;

							if (!$zone_page_id || 'publish' !== get_post_status($zone_page_id)) {
								continue;
							}

							$zone_title = get_the_title($zone_page_id);
							$zone_url   = get_permalink($zone_page_id);
							$zone_slug  = get_post_field('post_name', $zone_page_id);
							$zone_items = isset($zone['items']) && is_array($zone['items']) ? $zone['items'] : [];

							// The card of the page being rendered is the current area.
							$is_current = $current_id && $current_id === $zone_page_id;
						?>
						<a href="<?= esc_url($zone_url) ?>" class="area-card area-card--quiet<?= $is_current ? ' is-current' : '' ?>" data-area="<?= esc_attr($zone_slug) ?>"<?= $is_current ? ' aria-current="page"' : '' ?>>
							<?php if ($is_current) : ?>
								<svg width="24" height="24" class="area-card__current-base" aria-hidden="true" focusable="false">
									<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#pin" />
								</svg>
							<?php endif; ?>
							<h3 class="area-card__title"><?= esc_html($zone_title) ?></h3>
							<?php if (!empty($zone_items)) : ?>
								<ul class="area-card__list">
									<?php foreach ($zone_items as $row) : ?>
										<?php $item = isset($row['item']) ? trim((string) $row['item']) : ''; ?>
										<?php if ('' !== $item) : ?>
											<li><?= esc_html($item) ?></li>
										<?php endif; ?>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
							<div class="area-card__footer">
								<?php if ($zone_note) : ?>
									<p class="area-card__note"><?= wp_kses_post($zone_note) ?></p>
								<?php endif; ?>
								<?php if ($current_label) : ?>
									<span class="area-card__current"><?= esc_html($current_label) ?></span>
								<?php endif; ?>
								<?php if ($view_label) : ?>
									<u class="area-card__view"><?= esc_html($view_label) ?><span class="area-card__view-arrow" aria-hidden="true">&rarr;</span></u>
								<?php endif; ?>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ($nearby_label || !empty($nearby_list)) : ?>
			<div class="areas__nearby"<?= $cue_attr ?>>
				<?php if ($nearby_label) : ?>
					<p class="areas__nearby-label"><?= esc_html($nearby_label) ?></p>
				<?php endif; ?>
				<?php if (!empty($nearby_list)) : ?>
					<ul class="areas__nearby-list">
						<?php foreach ($nearby_list as $row) : ?>
							<?php $item = isset($row['item']) ? trim((string) $row['item']) : ''; ?>
							<?php if ('' !== $item) : ?>
								<li><?= esc_html($item) ?></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
