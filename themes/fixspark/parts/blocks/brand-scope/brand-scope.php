<?php
/**
 * Brand Scope block — render template.
 *
 * Markup is copied from layout/app/brand.html (the "What we repair" section).
 * The two-card grid is split by ownership:
 *
 *  - the left card is brand-specific: eyebrow, title, text, the appliance list
 *    and the link are block fields;
 *  - the right "The visit" card is shared by every brand page and comes from
 *    the Theme options (`brand_scope_visit_*`), so its checklist stays in sync.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * two-column grid fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('brand_scope_eyebrow');
$title   = get_block_field('brand_scope_title');
$lead    = get_block_field('brand_scope_lead');

$card_eyebrow = get_block_field('brand_scope_card_eyebrow');
$card_title   = get_block_field('brand_scope_card_title');
$card_text    = get_block_field('brand_scope_card_text');
$card_items   = get_block_field('brand_scope_card_items');
$card_link    = get_block_field('brand_scope_card_link');

$visit_eyebrow = get_field('brand_scope_visit_eyebrow', 'option');
$visit_title   = get_field('brand_scope_visit_title', 'option');
$visit_text    = get_field('brand_scope_visit_text', 'option');
$visit_items   = get_field('brand_scope_visit_items', 'option');
$visit_note    = get_field('brand_scope_visit_note', 'option');
$visit_label   = get_field('brand_scope_visit_link_label', 'option');

// Without any card there is nothing to show; the section head alone is not enough.
if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

// Without any card there is nothing to show; the section head alone is not enough.
if (empty($card_title) && empty($card_text) && empty($card_items) && empty($visit_title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'The brand card and the visit card in the Theme options',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section brand-scope" id="appliances"<?= $zoom_attr ?>>
	<div class="section-background" aria-hidden="true"></div>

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

		<div class="brand-scope__grid"<?= $cue_attr ?>>
			<?php if ($card_title || $card_text || $card_items || $card_link) : ?>
				<article class="brand-scope__card">
					<?php if ($card_eyebrow) : ?>
						<p class="eyebrow"><?= esc_html($card_eyebrow) ?></p>
					<?php endif; ?>
					<?php if ($card_title) : ?>
						<h3 class="brand-scope__title"><?= esc_html($card_title) ?></h3>
					<?php endif; ?>
					<?php if ($card_text) : ?>
						<p class="brand-scope__text"><?= wp_kses_post($card_text) ?></p>
					<?php endif; ?>

					<?php if (!empty($card_items)) : ?>
						<ul class="brand-scope__list">
							<?php foreach ($card_items as $item) : ?>
								<?php $item_name = isset($item['name']) ? (string) $item['name'] : ''; ?>
								<?php if ('' !== $item_name) : ?>
									<li class="brand-scope__item">
										<span class="brand-scope__name"><?= esc_html($item_name) ?></span>
									</li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ($card_link) : ?>
						<?= get_html_link($card_link, ['class' => 'brand-scope__link']) ?>
					<?php endif; ?>
				</article>
			<?php endif; ?>

			<?php if ($visit_title || $visit_text || !empty($visit_items)) : ?>
				<article class="brand-scope__card">
					<?php if ($visit_eyebrow) : ?>
						<p class="eyebrow"><?= esc_html($visit_eyebrow) ?></p>
					<?php endif; ?>
					<?php if ($visit_title) : ?>
						<h3 class="brand-scope__title"><?= wp_kses_post($visit_title) ?></h3>
					<?php endif; ?>
					<?php if ($visit_text) : ?>
						<p class="brand-scope__text"><?= wp_kses_post($visit_text) ?></p>
					<?php endif; ?>

					<?php if (!empty($visit_items)) : ?>
						<ul class="brand-scope__checks">
							<?php foreach ($visit_items as $visit_item) : ?>
								<?php $visit_item_text = isset($visit_item['text']) ? (string) $visit_item['text'] : ''; ?>
								<?php if ('' !== $visit_item_text) : ?>
									<li>
										<svg width="16" height="16" aria-hidden="true" focusable="false">
											<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg?v=' . ASSETS_VERSION . '#check') ?>" />
										</svg>
										<?= wp_kses_post($visit_item_text) ?>
									</li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ($visit_note) : ?>
						<p class="brand-scope__note"><?= wp_kses_post($visit_note) ?></p>
					<?php endif; ?>

					<?php if ($visit_label) : ?>
						<a class="brand-scope__link" href="#book"><?= esc_html($visit_label) ?></a>
					<?php endif; ?>
				</article>
			<?php endif; ?>
		</div>
	</div>
</section>
