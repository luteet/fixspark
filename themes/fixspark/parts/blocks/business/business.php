<?php
/**
 * Business block — render template.
 *
 * Markup is copied from layout/app/html/business.html. Only the band copy is
 * editable: the heading, the supporting text, a repeater of benefits (icon +
 * text) and the button label. The button always points to the booking form
 * anchor (#book), so its destination is not configurable.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the band
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$title        = get_block_field('business_title');
$text         = get_block_field('business_text');
$benefits     = get_block_field('business_benefits');
$button_label = get_block_field('business_button_label');

// The title is the main content of the section: without it the block stays empty.
if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr = $is_editor ? '' : ' data-cue="fade"';

?>
<section class="section business"<?= $zoom_attr ?>>
	<div class="container"<?= $cue_attr ?>>
		<div class="business__band">
			<div class="business__band-background section-background" aria-hidden="true"></div>
			<div>
				<h2 class="business__title">
					<?= $title ?>
				</h2>
				<?php if($text) { ?>
					<p class="business__text">
						<?= $text ?>
					</p>
				<?php } ?>
			</div>
			<div class="business__action">
				<?php if(!empty($benefits)) { ?>
					<ul class="business__benefits">
						<?php foreach ($benefits as $item) {
							$icon = $item["icon"];
							$text = $item["text"];
						?>
							<?php if($icon && $text) { ?>
								<li class="business__benefit">
									<i class="business__benefit-icon" style="mask-image: url(<?= $icon ?>)" aria-hidden="true"></i>
									<span>
										<?= $text ?>
									</span>
								</li>
							<?php } ?>
						<?php } ?>
					</ul>
				<?php } ?>
				<?php if($button_label) { ?>
					<a class="button button--inverted" href="#book">
						<?= $button_label ?>
					</a>
				<?php } ?>
			</div>
		</div>
	</div>
</section>
