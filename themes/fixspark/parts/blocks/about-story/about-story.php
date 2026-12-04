<?php
/**
 * About Story block — render template.
 *
 * Markup is copied from layout/app/about.html (the "Who we are" section).
 *
 *  - the photo on the left is an image field, with an optional caption;
 *  - the narrative is a repeater, so the editor can add or remove paragraphs;
 *  - the numbers under the text are a repeater of value + label pairs. The
 *    value accepts basic inline HTML, which is how the crossed-out old price
 *    (`<s class="price-was">$89</s>`) is kept in the static markup.
 *
 * The photo and at least one paragraph are required: the layout is a two-column
 * grid, so a missing column would leave the section lopsided.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow    = get_block_field('about_story_eyebrow');
$title      = get_block_field('about_story_title');
$lead       = get_block_field('about_story_lead');
$image_id   = (int) get_block_field('about_story_image');
$caption    = get_block_field('about_story_caption');
$content 	= get_block_field('about_story_content');
$stats      = get_block_field('about_story_stats');

if (!$image_id || empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Image and title',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section about-story" id="story"<?= $zoom_attr ?>>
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

		<div class="about-story__layout"<?= $cue_attr ?>>
			<figure class="about-story__media">
				<?= get_image($image_id, 'large', [
					'alt' => $caption ? $caption : wp_strip_all_tags((string) $title),
				]) ?>
				<?php if ($caption) : ?>
					<figcaption class="about-story__caption"><?= esc_html($caption) ?></figcaption>
				<?php endif; ?>
			</figure>

			<div class="about-story__body">
				<div class="about-story__text">
					<?= $content ?>
				</div>

				<?php if (!empty($stats)) : ?>
					<ul class="about-story__stats">
						<?php foreach ($stats as $stat) : ?>
							<?php
								$value = isset($stat['value']) ? trim((string) $stat['value']) : '';
								$label = isset($stat['label']) ? trim((string) $stat['label']) : '';
							?>
							<?php if ('' !== $value || '' !== $label) : ?>
								<li class="about-story__stat">
									<?php if ('' !== $value) : ?>
										<span class="about-story__stat-value"><?= wp_kses_post($value) ?></span>
									<?php endif; ?>
									<?php if ('' !== $label) : ?>
										<span class="about-story__stat-label"><?= esc_html($label) ?></span>
									<?php endif; ?>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
