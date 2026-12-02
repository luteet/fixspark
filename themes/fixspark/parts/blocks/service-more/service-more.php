<?php
/**
 * Service More block — render template.
 *
 * Markup is copied from layout/app/service.html (the "Other appliances"
 * section). The grid of links is built from the services selected in the
 * block: every card takes the service title, its "Repairs from" price and the
 * permalink. The service the block is rendered on is skipped, so a service
 * page never links to itself.
 *
 * The heading copy and the note live in the Theme options (`service_more_*`).
 * The block only carries optional eyebrow / title / lead overrides; an empty
 * block field falls back to the matching Theme option via get_block_field().
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow    = get_block_field('service_more_eyebrow');
$title      = get_block_field('service_more_title');
$lead       = get_block_field('service_more_lead');
$services   = get_block_field('service_more_services');
$link_label = get_field('service_more_link_label', 'option');
$note       = get_field('service_more_note', 'option');

// The grid is the main content of the section: without services it stays empty.
if (empty($services)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Services',
		]);
	}

	return;
}

// The block lives on a service page: skip the post it is rendered on.
$current_id = (int) get_the_ID();

$rows = [];

foreach ((array) $services as $service_item) {
	$service = $service_item instanceof WP_Post ? $service_item : get_post((int) $service_item);

	if (!$service || 'publish' !== $service->post_status) {
		continue;
	}

	if ($current_id && (int) $service->ID === $current_id) {
		continue;
	}

	$rows[] = $service;
}

if (empty($rows)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Services other than the current one',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt service-more" id="services"<?= $zoom_attr ?>>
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

		<ul class="service-more__list"<?= $cue_attr ?>>
			<?php foreach ($rows as $service) : ?>
				<?php
					$price_from = trim((string) get_field('price_from', $service->ID));
					$permalink  = get_permalink($service) ?: '#services';
				?>
				<li>
					<a class="service-more__link" href="<?= esc_url($permalink) ?>">
						<span class="service-more__name"><?= esc_html(get_the_title($service)) ?></span>
						<span class="service-more__price">
							<?php if ('' !== $price_from) : ?>
								from ~$<?= esc_html($price_from) ?>
							<?php else : ?>
								$&mdash;
							<?php endif; ?>
						</span>
						<?php if ($link_label) : ?>
							<u class="service-more__link-label"><?= esc_html($link_label) ?></u>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ($note) : ?>
			<p class="price-note">
				<span class="price-note__mark" aria-hidden="true">~</span>
				<span><?= wp_kses_post($note) ?></span>
			</p>
		<?php endif; ?>
	</div>
</section>
