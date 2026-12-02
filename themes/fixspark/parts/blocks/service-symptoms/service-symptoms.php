<?php
/**
 * Service Symptoms block — render template.
 *
 * Markup is copied from layout/app/service.html (the "Common faults" section).
 * The photo on the left is masked with a silhouette shape so it reads as part
 * of the section instead of a rectangular card; on tablet and mobile the photo
 * is hidden by CSS and the list takes the full width.
 *
 * The fault list is a repeater: every row has a title and a short description.
 * The icon tile from the static markup is not editable and is left out of the
 * block.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the list
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow  = get_block_field('service_symptoms_eyebrow');
$title    = get_block_field('service_symptoms_title');
$lead     = get_block_field('service_symptoms_lead');
$image_id = (int) get_block_field('service_symptoms_image');
$mask_url = (string) get_block_field('service_symptoms_mask');
$symptoms = get_block_field('service_symptoms_items');

// The list is the main content of the section: without it the block stays empty.
if (empty($title) || empty($symptoms)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and at least one symptom',
		]);
	}

	return;
}

// Only SVG and PNG work as a CSS mask; anything else is ignored, so an
// unexpected attachment never breaks the section.
$mask_ext = strtolower((string) pathinfo((string) wp_parse_url($mask_url, PHP_URL_PATH), PATHINFO_EXTENSION));

$mask_style = $mask_url && in_array($mask_ext, ['svg', 'png'], true)
	? ' style="mask-image: url(' . esc_url($mask_url) . ');"'
	: '';

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt service-symptoms" id="symptoms"<?= $zoom_attr ?>>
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

		<div class="service-symptoms__inner"<?= $cue_attr ?>>
			<?php if ($image_id) : ?>
				<div class="service-symptoms__image"<?= $mask_style ?>>
					<?= get_image($image_id, 'large', ['alt' => ''], false) ?>
				</div>
			<?php endif; ?>

			<ul class="service-symptoms__grid">
				<?php foreach ($symptoms as $symptom) : ?>
					<?php
						$item_title = isset($symptom['title']) ? (string) $symptom['title'] : '';
						$item_text  = isset($symptom['text']) ? (string) $symptom['text'] : '';

						if ('' === $item_title && '' === $item_text) {
							continue;
						}
					?>
					<li class="service-symptoms__item">
						<?php if ($item_title) : ?>
							<h3 class="service-symptoms__title"><?= esc_html($item_title) ?></h3>
						<?php endif; ?>
						<?php if ($item_text) : ?>
							<p class="service-symptoms__text"><?= wp_kses_post($item_text) ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
