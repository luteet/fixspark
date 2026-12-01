<?php
/**
 * Pricing block — render template.
 *
 * Markup is copied from layout/app/html/pricing.html. Diagnostic rows read the
 * fees from the Theme options (`diagnostic` and `commercial_diagnostic`
 * groups), repair ranges come from the `services` posts: `price_from` +
 * `price_to` print a range, `price_from` alone prints "From ~$X". Services are
 * split into two columns, the first one takes the larger half.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * two-column board fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow          = get_block_field('pricing_eyebrow');
$title            = get_block_field('pricing_title');
$lead             = get_block_field('pricing_lead');
$standard_label   = get_block_field('pricing_standard_label');
$commercial_label = get_block_field('pricing_commercial_label');
$note             = get_block_field('pricing_note');

$services = get_posts([
	'post_type'   => 'services',
	'numberposts' => -1,
	'post_status' => 'publish',
	'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
]);

// The board is the main content of the section: without services it stays empty.
if (empty($title) || empty($services)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and services posts',
		]);
	}

	return;
}

$diagnostic            = get_field('diagnostic', 'option');
$commercial_diagnostic = get_field('commercial_diagnostic', 'option');

$diagnostic_price = is_array($diagnostic) && isset($diagnostic['price']) ? trim((string) $diagnostic['price']) : '';
$diagnostic_old   = is_array($diagnostic) && isset($diagnostic['price_old']) ? trim((string) $diagnostic['price_old']) : '';
$commercial_price = is_array($commercial_diagnostic) && isset($commercial_diagnostic['price']) ? trim((string) $commercial_diagnostic['price']) : '';
$commercial_old   = is_array($commercial_diagnostic) && isset($commercial_diagnostic['price_old']) ? trim((string) $commercial_diagnostic['price_old']) : '';

$has_standard_row   = $standard_label && '' !== $diagnostic_price;
$has_commercial_row = $commercial_label && '' !== $commercial_price;

// First column takes the larger half, like the static layout.
$columns = [[], []];
$half    = (int) ceil(count($services) / 2);

foreach ($services as $index => $service) {
	$columns[$index < $half ? 0 : 1][] = $service;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt pricing" id="pricing"<?= $zoom_attr ?>>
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

		<div class="pricing__shell"<?= $cue_attr ?>>
			<div class="pricing__board">
				<?php if ($has_standard_row) : ?>
					<div class="pricing__diagnostic">
						<span class="pricing__name"><?= esc_html($standard_label) ?></span>
						<span class="pricing__range">$<?= esc_html($diagnostic_price) ?><?php if ('' !== $diagnostic_old) : ?> <s class="price-was">$<?= esc_html($diagnostic_old) ?></s><?php endif; ?></span>
					</div>
				<?php endif; ?>

				<?php if ($has_commercial_row) : ?>
					<div class="pricing__diagnostic pricing__diagnostic--commercial">
						<span class="pricing__name"><?= esc_html($commercial_label) ?></span>
						<span class="pricing__range">$<?= esc_html($commercial_price) ?><?php if ('' !== $commercial_old) : ?> <s class="price-was">$<?= esc_html($commercial_old) ?></s><?php endif; ?></span>
					</div>
				<?php endif; ?>

				<?php foreach ($columns as $column) : ?>
					<div class="pricing__col">
						<?php foreach ($column as $service) : ?>
							<?php
								$price_from = trim((string) get_field('price_from', $service->ID));
								$price_to   = trim((string) get_field('price_to', $service->ID));

								if ('' !== $price_from && '' !== $price_to) {
									$range = '~$' . esc_html($price_from) . '&nbsp;&ndash;&nbsp;' . esc_html($price_to);
								} elseif ('' !== $price_from) {
									$range = 'From&nbsp;~$' . esc_html($price_from);
								} else {
									$range = '$&mdash;';
								}
							?>
							<div class="pricing__row">
								<span class="pricing__name"><?= esc_html(get_the_title($service)) ?></span>
								<span class="pricing__range"><?= $range ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ($note) : ?>
				<p class="price-note">
					<span class="price-note__mark" aria-hidden="true">~</span>
					<span><?= wp_kses_post($note) ?></span>
				</p>
			<?php endif; ?>
		</div>
	</div>
</section>
