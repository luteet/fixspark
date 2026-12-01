<?php
/**
 * Marquee block — render template.
 *
 * Markup is copied from layout/app/html/marquee.html. The strip has no copy of
 * its own: it repeats the Theme options `advantages` repeater (the same list the
 * hero trust row uses), so the four benefits are edited in one place.
 *
 * Icons are uploaded SVGs printed as <i> with a mask-image, not inline sprite
 * markup, so the shape follows currentColor of the strip (mask + background =
 * currentColor in pages/index/marquee.scss). app/js/modules/marquee.js clones
 * the group to fill the track, so only one group is printed here.
 */

$is_editor = !empty($is_preview);

$advantages = get_field('advantages', 'option');

$items = [];

if (!empty($advantages) && is_array($advantages)) {
	foreach ($advantages as $item) {
		$text = isset($item['advantage_text']) ? trim((string) $item['advantage_text']) : '';

		if ('' === $text) {
			continue;
		}

		$items[] = [
			'icon' => isset($item['advantage_icon']) ? $item['advantage_icon'] : '',
			'text' => $text,
		];
	}
}

// The benefits are the whole content of the block: without them it stays empty.
if (empty($items)) {
	if (!empty($is_preview)) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Advantages',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$track_attr = $is_editor ? " style=\"--marquee-duration: 0s; padding-left: 32px\"" : '';

?>
<div class="marquee"<?= $zoom_attr ?>>
	<div class="marquee__track"<?= $track_attr ?>>
		<ul class="marquee__group">
			<?php foreach ($items as $item) : ?>
				<li class="marquee__item">
					<?php if ($item['icon']) : ?>
						<i style="mask-image: url(<?= esc_url($item['icon']) ?>)" aria-hidden="true"></i>
					<?php endif; ?>
					<?= wp_kses_post($item['text']) ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
