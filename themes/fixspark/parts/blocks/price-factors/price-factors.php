<?php
/**
 * Price Factors block — render template.
 *
 * Markup is copied from layout/app/pricing.html (the "What moves the price"
 * section). The icons are not inline SVG paths: every card stores an SVG or
 * PNG in the media library, and the template prints it as a masked <i> inside
 * the icon tile, so the icon follows the tile colour (--icon) from the CSS.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * four-column grid fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('price_factors_eyebrow');
$title   = get_block_field('price_factors_title');
$lead    = get_block_field('price_factors_lead');
$items   = get_block_field('price_factors_items');

// The card grid is the main content of the section: without it the block stays empty.
if (empty($title) || empty($items)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and at least one factor',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt price-factors" id="what-moves-price"<?= $zoom_attr ?>>
	<div class="section-background mode-3" aria-hidden="true"></div>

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

		<div class="price-factors__grid"<?= $cue_attr ?>>
			<?php foreach ($items as $item) : ?>
				<?php
					$icon_url  = isset($item['icon']) ? (string) $item['icon'] : '';
					$item_title = isset($item['title']) ? (string) $item['title'] : '';
					$item_text  = isset($item['text']) ? (string) $item['text'] : '';

					if ('' === $item_title && '' === $item_text && '' === $icon_url) {
						continue;
					}
				?>
				<article class="price-factors__card">
					<?php if ('' !== $icon_url) : ?>
						<span class="price-factors__icon" aria-hidden="true">
							<i style="mask-image: url('<?= esc_url($icon_url) ?>')"></i>
						</span>
					<?php endif; ?>
					<?php if ($item_title) : ?>
						<h3 class="price-factors__title"><?= esc_html($item_title) ?></h3>
					<?php endif; ?>
					<?php if ($item_text) : ?>
						<p class="price-factors__text"><?= wp_kses_post($item_text) ?></p>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
