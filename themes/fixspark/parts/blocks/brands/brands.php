<?php
/**
 * Brands block — render template.
 *
 * Markup is copied from layout/app/html/brands.html. The grid is built from the
 * published `brands` posts, so a brand appears here as soon as it is published:
 * the name is the post title, the link is the brand permalink.
 *
 * The section copy is read through get_block_field(), so the eyebrow, title and
 * lead can be overridden per block and otherwise come from the Theme options.
 * The note under the grid lives in Theme options only: it carries a call link
 * with the [[phone|tel]] / [[phone]] tokens, so the number is kept in one place.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the grid
 * fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow  = get_block_field('brands_eyebrow');
$title    = get_block_field('brands_title');
$lead     = get_block_field('brands_lead');
$selected = get_field('brands_selected');

$note = get_field('brands_note', 'option');

$brands = get_posts([
	'post_type'   => 'brands',
	'numberposts' => -1,
	'post_status' => 'publish',
	'include' 	  => $selected,
	'orderby'     => !empty($selected) ? 'post__in' : ['menu_order' => 'ASC', 'date' => 'ASC'],
]);

// The grid is the main content of the section: without title or brands it stays empty.
if (empty($title) || empty($brands)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title and brands posts',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt brands" id="brands"<?= $zoom_attr ?>>
	<div class="section-background mode-3" aria-hidden="true"></div>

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

		<ul class="brands__grid"<?= $cue_attr ?>>
			<?php foreach ($brands as $brand) : ?>
				<li class="brands__item">
					<a class="brands__link" href="<?= esc_url(get_permalink($brand)) ?>">
						<span class="brands__name"><?= esc_html(get_the_title($brand)) ?></span>
						<span class="brands__arrow" aria-hidden="true">
							<svg width="24" height="24" aria-hidden="true" focusable="false">
								<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
							</svg>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ($note) : ?>
			<p class="brands__note"<?= $cue_attr ?>><?= wp_kses_post($note) ?></p>
		<?php endif; ?>
	</div>
</section>
