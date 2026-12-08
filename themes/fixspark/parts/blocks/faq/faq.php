<?php
/**
 * FAQ block — render template.
 *
 * Markup is copied from layout/app/html/faq.html. The block only picks which
 * FAQ posts to show (relationship field, order follows the picked order); the
 * question is the post title and the answer is the post content. The section
 * eyebrow, heading and the link to the full question directory come from Theme
 * options, because they are the same on every page that shows this section.
 *
 * The same picked items also drive the FAQPage JSON-LD printed in the document
 * <head> (includes/faq-json-ld.php). The relationship is stored in the block
 * attributes, so the schema is built before this template runs.
 *
 * Items are split into two independent columns: the first one takes the larger
 * half, so opening an answer never shifts the neighbouring column. The
 * accordion behaviour is handled by app/js/modules/faq-accordion.js and relies
 * on the .faq__item / .faq__question / .faq__answer structure and the
 * aria-controls ids built from the FAQ post id.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * two-column list fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$items = get_field('faq_items');

$eyebrow   = get_field('faq_eyebrow', 'option');
$title     = get_block_field('faq_title');
//get_field('faq_all_label', 'option');
$all_page  = (int) get_field('faq_all_page', 'option');

// The picked FAQ posts are the content of the section: without them it stays empty.
if (empty($items) || !is_array($items)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Items',
		]);
	}

	return;
}

$faq_posts = [];
$faq_count = wp_count_posts('faq')->publish;
$all_label = "All {$faq_count} questions and answers";

foreach ($items as $item) {
	$faq_id = is_object($item) ? (int) $item->ID : (int) $item;

	if (!$faq_id || 'publish' !== get_post_status($faq_id)) {
		continue;
	}

	$faq_posts[] = $faq_id;
}

if (empty($faq_posts)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'FAQ items',
		]);
	}

	return;
}

// First column takes the larger half, like the static layout.
$columns = [[], []];
$half    = (int) ceil(count($faq_posts) / 2);

foreach ($faq_posts as $index => $faq_id) {
	$columns[$index < $half ? 0 : 1][] = $faq_id;
}

$all_url = $all_page && 'publish' === get_post_status($all_page) ? get_permalink($all_page) : '';

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section faq" id="faq"<?= $zoom_attr ?>>
	<div class="section-background" aria-hidden="true"></div>

	<div class="container">
		<?php if ($eyebrow || $title) : ?>
			<div class="section-head"<?= $cue_attr ?>>
				<div class="section-head__text">
					<?php if ($eyebrow) : ?>
						<p class="eyebrow"><?= esc_html($eyebrow) ?></p>
					<?php endif; ?>
					<?php if ($title) : ?>
						<h2 class="section-head__title"><?= wp_kses_post($title) ?></h2>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="faq__list"<?= $cue_attr ?>>
			<?php foreach ($columns as $column) : ?>
				<div class="faq__column">
					<?php foreach ($column as $faq_id) : ?>
						<?php
							$question = get_the_title($faq_id);
							$answer   = wp_kses_post((string) get_post_field('post_content', $faq_id));
						?>
						<div class="faq__item">
							<h3 class="faq__heading">
								<button class="faq__question" id="faq-question-<?= (int) $faq_id ?>" type="button" aria-expanded="false" aria-controls="faq-answer-<?= (int) $faq_id ?>">
									<?= esc_html($question) ?>
									<span class="faq__icon" aria-hidden="true"></span>
								</button>
							</h3>
							<div class="faq__answer" id="faq-answer-<?= (int) $faq_id ?>" role="region" aria-labelledby="faq-question-<?= (int) $faq_id ?>">
								<div class="faq__answer-inner"><?= $answer ?></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ($all_label && $all_url) : ?>
			<a class="faq__all" href="<?= esc_url($all_url) ?>">
				<?= esc_html($all_label) ?>
				<svg width="14" height="14" aria-hidden="true" focusable="false">
					<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#arrow-right" />
				</svg>
			</a>
		<?php endif; ?>
	</div>
</section>
