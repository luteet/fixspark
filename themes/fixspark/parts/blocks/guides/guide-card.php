<?php
/**
 * Guides block — single guide card.
 *
 * Markup matches layout/app/html/guide-card.html. Included by guides.php for
 * every post in the listing through get_template_part():
 *
 *     get_template_part('parts/blocks/guides/guide-card', null, ['guide' => $guide]);
 *
 * The card resolves its own content from the post: the first category (the
 * "Uncategorized" term is skipped) as the topic, the excerpt as the text, the
 * featured image as the photo, the last-modified date and the reading time as
 * the meta line.
 *
 * @var array $args Template part arguments.
 */

$guide = isset($args['guide']) ? $args['guide'] : null;

if (!$guide instanceof WP_Post) {
	return;
}

$topic    = '';
$category = get_the_category($guide->ID);

foreach ($category as $item) {
	if ('uncategorized' !== $item->slug) {
		$topic = $item->name;
		break;
	}
}

$date_label    = get_the_modified_date('F j, Y', $guide);
$reading_label = fixspark_reading_time_label($guide->ID);
?>
<li class="guide-card">
	<a class="guide-card__link" href="<?= esc_url(get_permalink($guide)) ?>">
		<span class="guide-card__media">
			<?= get_image((int) get_post_thumbnail_id($guide), '1536x1536', ['alt' => get_the_title($guide)]) ?>
		</span>
		<span class="guide-card__body">
			<?php if ($topic) : ?>
				<span class="guide-card__topic"><?= esc_html($topic) ?></span>
			<?php endif; ?>
			<span class="guide-card__title"><?= esc_html(get_the_title($guide)) ?></span>
			<span class="guide-card__text"><?= wp_kses_post(get_the_excerpt($guide)) ?></span>
			<?php if ($date_label || $reading_label) : ?>
				<span class="guide-card__meta">
					<?php if ($date_label) : ?>
						<span><?= esc_html($date_label) ?></span>
					<?php endif; ?>
					<?php if ($date_label && $reading_label) : ?>
						<span aria-hidden="true">·</span>
					<?php endif; ?>
					<?php if ($reading_label) : ?>
						<span><?= esc_html($reading_label) ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
			<span class="guide-card__more">
				Read the guide
				<svg width="14" height="14" aria-hidden="true" focusable="false">
					<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg?v=' . ASSETS_VERSION . '#arrow-right') ?>" />
				</svg>
			</span>
		</span>
	</a>
</li>
