<?php
/**
 * Service Price block — render template.
 *
 * Markup is copied from layout/app/service.html (the "Published pricing"
 * section). The board is assembled from data instead of the static rows:
 *
 *  - the diagnostic row prints the label set in the block and reads the fee
 *    from the Theme options — the commercial diagnostic group is used when the
 *    current service is marked as commercial;
 *  - the current service row appears when the block is rendered on a `services`
 *    post and takes its title and price range from that post;
 *  - extra rows come from the "Additional services" relationship field and sit
 *    between the current service and the commercial row;
 *  - the commercial row is always printed last and takes its price from the
 *    current service's "Commercial repairs from" field.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * two-column layout fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow          = get_block_field('service_price_eyebrow');
$title            = get_block_field('service_price_title');
$lead             = get_block_field('service_price_lead');
$diagnostic_label = get_block_field('service_price_diagnostic_label');
$extra_services   = get_block_field('service_price_services');
$commercial_label = get_block_field('service_price_commercial_label');
$image_id         = (int) get_block_field('service_price_image');
$note             = get_block_field('service_price_note');

// The title is the main content of the section: without it the block stays empty.
if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

// The block lives on a service page, so the current service is the post it is
// rendered on. On any other post type the row is simply skipped.
$current_id      = (int) get_the_ID();
$current_service = $current_id && 'services' === get_post_type($current_id) ? get_post($current_id) : null;

$diagnostic_group = $current_service && get_field('commercial', $current_service->ID)
	? get_field('commercial_diagnostic', 'option')
	: get_field('diagnostic', 'option');

$diagnostic_price = is_array($diagnostic_group) && isset($diagnostic_group['price']) ? trim((string) $diagnostic_group['price']) : '';
$diagnostic_old   = is_array($diagnostic_group) && isset($diagnostic_group['price_old']) ? trim((string) $diagnostic_group['price_old']) : '';

/**
 * Build the price cell of a service row: "~$149 – 420" for a range,
 * "From ~$189" when only the starting price is set, "$—" otherwise.
 *
 * @param int $service_id Service post ID.
 * @return string
 */
$service_range = static function ($service_id) {
	$price_from = trim((string) get_field('price_from', $service_id));
	$price_to   = trim((string) get_field('price_to', $service_id));

	if ('' !== $price_from && '' !== $price_to) {
		return '~$' . esc_html($price_from) . '&nbsp;&ndash;&nbsp;' . esc_html($price_to);
	}

	if ('' !== $price_from) {
		return 'From&nbsp;~$' . esc_html($price_from);
	}

	return '$&mdash;';
};

// Extra rows, in the order the editor picked them. The current service and
// unpublished posts are skipped so the board never repeats a row.
$extra_rows = [];

foreach ((array) $extra_services as $extra_item) {
	$extra_service = $extra_item instanceof WP_Post ? $extra_item : get_post((int) $extra_item);

	if (!$extra_service || 'publish' !== $extra_service->post_status) {
		continue;
	}

	if ($current_service && (int) $extra_service->ID === (int) $current_service->ID) {
		continue;
	}

	$extra_rows[] = $extra_service;
}

$commercial_price   = $current_service ? trim((string) get_field('commercial_repairs_from', $current_service->ID)) : '';
$has_commercial_row = $commercial_label && '' !== $commercial_price;

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section service-price" id="pricing"<?= $zoom_attr ?>>
	<div class="section-background" aria-hidden="true"></div>

	<div class="container">
		<div class="service-price__layout"<?= $cue_attr ?>>
			<div class="service-price__main">
				<div class="section-head">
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

				<div class="service-price__board">
					<?php if ($diagnostic_label && '' !== $diagnostic_price) : ?>
						<div class="service-price__row service-price__row--diagnostic">
							<span class="service-price__name"><?= esc_html($diagnostic_label) ?></span>
							<span class="service-price__value">$<?= esc_html($diagnostic_price) ?><?php if ('' !== $diagnostic_old) : ?> <s class="price-was">$<?= esc_html($diagnostic_old) ?></s><?php endif; ?></span>
						</div>
					<?php endif; ?>

					<?php if ($current_service) : ?>
						<div class="service-price__row">
							<span class="service-price__name"><?= esc_html(get_the_title($current_service)) ?></span>
							<span class="service-price__value"><?= $service_range($current_service->ID) ?></span>
						</div>
					<?php endif; ?>

					<?php foreach ($extra_rows as $extra_service) : ?>
						<div class="service-price__row">
							<span class="service-price__name"><?= esc_html(get_the_title($extra_service)) ?></span>
							<span class="service-price__value"><?= $service_range($extra_service->ID) ?></span>
						</div>
					<?php endforeach; ?>

					<?php if ($has_commercial_row) : ?>
						<div class="service-price__row">
							<span class="service-price__name"><?= esc_html($commercial_label) ?></span>
							<span class="service-price__value">From&nbsp;~$<?= esc_html($commercial_price) ?></span>
						</div>
					<?php endif; ?>
				</div>

				<?php if ($note) : ?>
					<p class="price-note">
						<span class="price-note__mark" aria-hidden="true">~</span>
						<span><?= wp_kses_post($note) ?></span>
					</p>
				<?php endif; ?>
			</div>

			<?php if ($image_id) : ?>
				<figure class="service-price__media">
					<?= get_image($image_id, 'large', [], false) ?>
				</figure>
			<?php endif; ?>
		</div>
	</div>
</section>
