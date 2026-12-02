<?php
/**
 * Price Board block — render template.
 *
 * Markup is copied from layout/app/pricing.html (the "rate card" section).
 * The board mixes two sources:
 *
 *  - the diagnostic rows read their price and old price from the Theme options
 *    (`diagnostic` and `commercial_diagnostic` groups); the labels and the
 *    notes are block fields;
 *  - the service grid is built from every published `services` post, ordered
 *    by menu_order: the title, the "Short description" field and the price
 *    range (`price_from` + `price_to` print a range, `price_from` alone prints
 *    "From ~$X").
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow          = get_block_field('price_board_eyebrow');
$title            = get_block_field('price_board_title');
$lead             = get_block_field('price_board_lead');
$diagnostic_label = get_block_field('price_board_diagnostic_label');
$diagnostic_note  = get_block_field('price_board_diagnostic_note');
$commercial_label = get_block_field('price_board_commercial_label');
$commercial_note  = get_block_field('price_board_commercial_note');
$note             = get_block_field('price_board_note');
$guarantee        = get_block_field('price_board_guarantee');

$services = get_posts([
	'post_type'   => 'services',
	'numberposts' => -1,
	'post_status' => 'publish',
	'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
]);

// The board is the main content of the section: without title or services it stays empty.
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

$has_diagnostic_row = $diagnostic_label && '' !== $diagnostic_price;
$has_commercial_row = $commercial_label && '' !== $commercial_price;

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section price-board" id="pricing"<?= $zoom_attr ?>>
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

		<div class="price-board__shell"<?= $cue_attr ?>>
			<?php if ($has_diagnostic_row) : ?>
				<div class="price-board__diagnostic">
					<div class="price-board__diagnostic-text">
						<span class="price-board__diagnostic-name"><?= esc_html($diagnostic_label) ?></span>
						<?php if ($diagnostic_note) : ?>
							<span class="price-board__diagnostic-note"><?= wp_kses_post($diagnostic_note) ?></span>
						<?php endif; ?>
					</div>
					<span class="price-board__diagnostic-value">$<?= esc_html($diagnostic_price) ?><?php if ('' !== $diagnostic_old) : ?> <s class="price-was">$<?= esc_html($diagnostic_old) ?></s><?php endif; ?></span>
				</div>
			<?php endif; ?>

			<?php if ($has_commercial_row) : ?>
				<div class="price-board__diagnostic price-board__diagnostic--commercial">
					<div class="price-board__diagnostic-text">
						<span class="price-board__diagnostic-name"><?= esc_html($commercial_label) ?></span>
						<?php if ($commercial_note) : ?>
							<span class="price-board__diagnostic-note"><?= wp_kses_post($commercial_note) ?></span>
						<?php endif; ?>
					</div>
					<span class="price-board__diagnostic-value">$<?= esc_html($commercial_price) ?><?php if ('' !== $commercial_old) : ?> <s class="price-was">$<?= esc_html($commercial_old) ?></s><?php endif; ?></span>
				</div>
			<?php endif; ?>

			<div class="price-board__grid">
				<?php foreach ($services as $service) : ?>
					<?php
						$short_description = trim((string) get_field('short_description', $service->ID));
						$price_from        = trim((string) get_field('price_from', $service->ID));
						$price_to          = trim((string) get_field('price_to', $service->ID));

						if ('' !== $price_from && '' !== $price_to) {
							$range = '~$' . esc_html($price_from) . '&nbsp;&ndash;&nbsp;' . esc_html($price_to);
						} elseif ('' !== $price_from) {
							$range = 'From&nbsp;~$' . esc_html($price_from);
						} else {
							$range = '$&mdash;';
						}
					?>
					<article class="price-board__item">
						<h3 class="price-board__item-title"><?= esc_html(get_the_title($service)) ?></h3>
						<?php if ('' !== $short_description) : ?>
							<p class="price-board__item-text"><?= wp_kses_post($short_description) ?></p>
						<?php endif; ?>
						<span class="price-board__item-value"><?= $range ?></span>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ($note) : ?>
				<p class="price-note">
					<span class="price-note__mark" aria-hidden="true">~</span>
					<span><?= wp_kses_post($note) ?></span>
				</p>
			<?php endif; ?>

			<?php if ($guarantee) : ?>
				<div class="price-board__guarantee">
					<svg width="22" height="22" aria-hidden="true" focusable="false">
						<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg#shield-check') ?>" />
					</svg>
					<p><?= wp_kses_post($guarantee) ?></p>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
