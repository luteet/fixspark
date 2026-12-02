<?php
/**
 * Visit Steps block — render template.
 *
 * Markup is copied from layout/app/service.html (the "How the visit works"
 * section). The step list is not editable per block: it lives in the Theme
 * options (`visit_steps_items`), so every page shares the same process copy.
 * The block only carries optional eyebrow / title / lead overrides; an empty
 * block field falls back to the matching Theme option via get_block_field().
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * stepped list fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('visit_steps_eyebrow');
$title   = get_block_field('visit_steps_title');
$lead    = get_block_field('visit_steps_lead');
$steps   = get_field('visit_steps_items', 'option');

// The list is the main content of the section: without it the block stays empty.
if (empty($steps)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Visit steps in the Theme options',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section visit-steps" id="how-it-works"<?= $zoom_attr ?>>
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

		<ol class="visit-steps__list"<?= $cue_attr ?>>
			<?php foreach ($steps as $step) : ?>
				<?php
					$step_title = isset($step['title']) ? (string) $step['title'] : '';
					$step_text  = isset($step['text']) ? (string) $step['text'] : '';

					if ('' === $step_title && '' === $step_text) {
						continue;
					}
				?>
				<li class="visit-steps__item">
					<div class="visit-steps__item-line"></div>
					<div class="visit-steps__item-inner">
						<?php if ($step_title) : ?>
							<h3 class="visit-steps__title"><?= esc_html($step_title) ?></h3>
						<?php endif; ?>
						<?php if ($step_text) : ?>
							<p class="visit-steps__text"><?= wp_kses_post($step_text) ?></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
