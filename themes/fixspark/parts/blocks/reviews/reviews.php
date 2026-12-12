<?php
/**
 * Reviews block — render template.
 *
 * Markup is copied from layout/app/html/reviews.html. The section heading stays
 * editable; the review cards and the Google rating summary are filled with the
 * data the Google Reviews plugin fetched (see `includes/reviews.php`). The
 * plugin itself is used for data only — its widget markup and assets are not.
 *
 * Reviews are the content of the section: without them nothing is rendered, so
 * the site never shows sample or made-up reviews. In the editor a status note
 * explains why the section is empty.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out, so nothing stays hidden in the canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('reviews_eyebrow');
$title   = get_block_field('reviews_title');
$lead    = get_block_field('reviews_lead');

// The title is the main content of the section: without it the block stays empty.
if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

$google  = fixspark_get_google_reviews(10);
$reviews = $google['reviews'];

// No fetched reviews yet (plugin inactive, place not connected, nothing pulled):
// render nothing on the site and say so in the editor.
if (empty($reviews)) {
	if ($is_editor) {
		?>
		<div class="acf-block-empty" role="status">
			<p class="acf-block-empty__title">No Google reviews yet</p>
			<p class="acf-block-empty__text">The section appears on the site once the Google Reviews plugin has fetched reviews for a connected place.</p>
		</div>
		<?php
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr = $is_editor ? '' : ' data-cue="fade"';

$rating_text = $google['rating'];
$count_text  = number_format_i18n($google['count']);
$reviews_url = $google['url'];

$summary_rating = (int) round((float) $rating_text);
$summary_stars  = str_repeat('★', $summary_rating) . str_repeat('☆', max(0, 5 - $summary_rating));
$summary_label  = $count_text . ' Google reviews. View more';
?>
<section class="section section--alt reviews" id="reviews"<?= $zoom_attr ?>>
	<div class="section-background mode-3" aria-hidden="true"></div>

	<div class="container">
		<div class="section-head"<?= $cue_attr ?>>
			<div class="section-head__text">
				<?php if ($eyebrow) : ?>
					<p class="eyebrow"><?= esc_html($eyebrow) ?></p>
				<?php endif; ?>
				<?php if ($title) : ?>
					<h2 class="section-head__title"><?= wp_kses_post($title) ?></h2>
				<?php endif; ?>
				<?php if ($lead) : ?>
					<p class="section-lead"><?= esc_html($count_text) ?> reviews, <?= esc_html($rating_text) ?> average. <?= wp_kses_post($lead) ?></p>
				<?php endif; ?>
			</div>
			<a href="<?= esc_url($reviews_url ?: '#') ?>" class="reviews__summary"<?= $reviews_url ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="<?= esc_attr($summary_label) ?>">
				<div class="reviews__score"><?= esc_html($rating_text) ?></div>
				<div>
					<span class="stars" aria-hidden="true"><?= esc_html($summary_stars) ?></span>
					<p class="reviews__meta"><?= esc_html($count_text) ?> Google reviews</p>
				</div>
			</a>
		</div>

		<div class="swiper reviews__swiper"<?= $cue_attr ?>>
			<div class="swiper-wrapper">
				<?php foreach ($reviews as $review) : ?>
					<?php $review_rating = max(0, min(5, (int) $review['rating'])); ?>
					<?php // The slide itself must stay a generic element: Swiper puts role="group" on it, and that role is not allowed on <article>. ?>
					<div class="swiper-slide">
						<article class="review-card">
							<span class="stars" aria-label="<?= esc_attr('Rated ' . $review_rating . ' out of 5') ?>"><?= str_repeat('★', $review_rating) . str_repeat('☆', 5 - $review_rating) ?></span>
							<blockquote class="review-card__text">“<?= esc_html($review['text']) ?>”</blockquote>
							<p class="review-card__meta"><strong><?= esc_html($review['name']) ?></strong><?php if (!empty($review['date'])) : ?> · <?= esc_html($review['date']) ?><?php endif; ?></p>
						</article>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="reviews__controls"<?= $cue_attr ?>>
			<button type="button" class="reviews__nav reviews__prev" aria-label="Previous reviews">
				<svg width="18" height="18" aria-hidden="true" focusable="false">
					<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-left" />
				</svg>
			</button>
			<div class="swiper-pagination reviews__pagination">
				<?php if($is_editor) { ?>
					<?php for ($index = 0; $index < count($reviews); $index++) { ?>
						<span class="swiper-pagination-bullet<?= $index == 0 ? " swiper-pagination-bullet-active" : "" ?>"></span>
					<?php } ?>
				<?php } ?>
			</div>
			<button type="button" class="reviews__nav reviews__next" aria-label="Next reviews">
				<svg width="18" height="18" aria-hidden="true" focusable="false">
					<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
				</svg>
			</button>
		</div>
	</div>
</section>
