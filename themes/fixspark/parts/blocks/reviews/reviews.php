<?php
/**
 * Reviews block — render template.
 *
 * Markup is copied from layout/app/html/reviews.html. Only the section heading
 * is editable: the review cards, the Google rating summary and the slider
 * controls stay static until the Google account is connected and real reviews
 * are pulled in. "187 reviews, 4.9 average." is part of the static copy, so the
 * Lead field holds only the sentence that follows it.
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

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr = $is_editor ? '' : ' data-cue="fade"';

$reviews = [
	[
		'name'     => 'Maria K.',
		'location' => 'Chula Vista',
		'text'     => 'Told me the diagnostic price on the phone, showed up in two hours and had the part on the van. The invoice matched the range they quoted.',
	],
	[
		'name'     => 'Devon R.',
		'location' => 'North Park',
		'text'     => 'He showed me the burnt element before replacing it and explained the final price. No upsell, no surprise line items.',
	],
	[
		'name'     => 'Priya S.',
		'location' => 'Property manager, Mission Valley',
		'text'     => 'We manage six rental units. One call, one invoice per property, and the office dishwasher was back the same afternoon.',
	],
	[
		'name'     => 'Andre T.',
		'location' => 'Encinitas',
		'text'     => 'Booked at 8am, technician was here before noon. Replaced the drain pump, cleaned up after himself, and the final bill sat at the low end of the repair range.',
	],
	[
		'name'     => 'Lena M.',
		'location' => 'La Mesa',
		'text'     => 'The dryer stopped mid-cycle. They found the thermal fuse and a blocked vent, showed me both, and the flat rate held. No call-out surprises.',
	],
];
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
					<p class="section-lead">187 reviews, 4.9 average. <?= wp_kses_post($lead) ?></p>
				<?php endif; ?>
			</div>
			<a href="#" class="reviews__summary" aria-label="187 Google reviews. View more">
				<div class="reviews__score">4.9</div>
				<div>
					<span class="stars" aria-hidden="true">★★★★★</span>
					<p class="reviews__meta">187 Google reviews</p>
				</div>
			</a>
		</div>

		<div class="swiper reviews__swiper"<?= $cue_attr ?>>
			<div class="swiper-wrapper">
				<?php foreach ($reviews as $review) : ?>
					<?php // The slide itself must stay a generic element: Swiper puts role="group" on it, and that role is not allowed on <article>. ?>
					<div class="swiper-slide">
						<article class="review-card">
							<span class="stars" aria-label="Rated 5 out of 5">★★★★★</span>
							<blockquote class="review-card__text">“<?= esc_html($review['text']) ?>”</blockquote>
							<p class="review-card__meta"><strong><?= esc_html($review['name']) ?></strong> · <?= esc_html($review['location']) ?></p>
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
