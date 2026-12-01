<?php
/**
 * Services block — render template.
 *
 * Markup is copied from layout/app/html/services.html. The list is built from
 * published `services` posts: every row shows the title, the diagnostic fee
 * (residential or commercial, taken from the Theme options) and the repair
 * price stored on the service. The media panel slides through the images set
 * in each service's "Image" field and is synced with the hovered row by
 * initServicesSlider().
 *
 * In the editor the block renders in preview mode ($is_preview): the slider is
 * replaced with the first image and the section is zoomed out slightly so the
 * two-column layout fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow    = get_block_field('services_eyebrow');
$title      = get_block_field('services_title');
$lead       = get_block_field('services_lead');
$view_label = get_block_field('services_view_label');
$note       = get_block_field('services_note');

$services = get_posts([
	'post_type'   => 'services',
	'numberposts' => -1,
	'post_status' => 'publish',
	'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
]);

// The list is the main content of the section: without services it stays empty.
if (empty($services) || empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Services posts and title',
		]);
	}

	return;
}

$diagnostic            = get_field('diagnostic', 'option');
$commercial_diagnostic = get_field('commercial_diagnostic', 'option');

$has_images = false;

foreach ($services as $service) {
	if ((int) get_field('image', $service->ID)) {
		$has_images = true;
		break;
	}
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section services" id="services"<?= $zoom_attr ?>>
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

		<div class="services__layout"<?= $cue_attr ?>>
			<ul class="services__list">
				<?php foreach ($services as $index => $service) : ?>
					<?php
						$is_commercial    = (bool) get_field('commercial', $service->ID);
						$diagnostic_group = $is_commercial ? $commercial_diagnostic : $diagnostic;
						$diagnostic_price = is_array($diagnostic_group) && isset($diagnostic_group['price']) ? trim((string) $diagnostic_group['price']) : '';
						$diagnostic_old   = is_array($diagnostic_group) && isset($diagnostic_group['price_old']) ? trim((string) $diagnostic_group['price_old']) : '';
						$repairs_from     = trim((string) get_field('price_from', $service->ID));
					?>
					<li class="services__item">
						<a class="services__link<?= 0 === $index ? ' is-active' : '' ?>" href="<?= esc_url(get_permalink($service)) ?>">
							<span class="services__num" aria-hidden="true"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
							<span class="services__name"><?= esc_html(get_the_title($service)) ?></span>
							<span class="services__price">
								<?php if ('' !== $diagnostic_price) : ?>
									<span class="services__price-row">
										Diagnostic <b>$<?= esc_html($diagnostic_price) ?></b>
										<?php if ('' !== $diagnostic_old) : ?>
											<s class="price-was">$<?= esc_html($diagnostic_old) ?></s>
										<?php endif; ?>
									</span>
								<?php endif; ?>
								
								<?php if ('' !== $repairs_from) : ?>
									<span class="services__price-row">Repairs from <b>~$<?= esc_html($repairs_from) ?></b></span>
								<?php endif; ?>
							</span>
							<span class="services__arrow" aria-hidden="true">
								<svg width="20" height="20" aria-hidden="true" focusable="false">
									<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
								</svg>
							</span>
							<?php if ($view_label) : ?>
								<span class="services__cta"><?= esc_html($view_label) ?></span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ($has_images) : ?>
				<div class="services__media" aria-hidden="true">
					<?php if ($is_editor) : ?>
						<?php
							$first_image_id = 0;

							foreach ($services as $service) {
								$first_image_id = (int) get_field('image', $service->ID);

								if ($first_image_id) {
									break;
								}
							}
						?>
						<div class="services__frame">
							<figure class="services__slide">
								<?= get_image($first_image_id, 'full', ['alt' => '']) ?>
							</figure>
						</div>
					<?php else : ?>
						<div class="services__frame swiper">
							<div class="swiper-wrapper">
								<?php foreach ($services as $service) : ?>
									<?php $image_id = (int) get_field('image', $service->ID); ?>
									<figure class="services__slide swiper-slide">
										<?php if ($image_id) : ?>
											<?= get_image($image_id, 'full', ['alt' => '']) ?>
										<?php endif; ?>
									</figure>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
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
</section>
