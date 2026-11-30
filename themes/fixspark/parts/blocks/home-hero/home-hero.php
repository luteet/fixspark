<?php
/**
 * Home Hero block — render template.
 *
 * Markup is copied from layout/app/index.html (hero section) and stays static
 * for now. Fields are registered in the ACF field group "Home Hero" and will
 * be wired into the template later. The hero__media panel and the Google
 * rating are intentionally left without fields.
 *
 * In the editor the block always renders in preview mode ($is_preview) and no
 * frontend scripts run in the canvas. So the scroll-cue attributes are left
 * out (they keep content hidden until JS reveals it), the title is printed
 * statically instead of the Swiper slider, and the section is zoomed out
 * slightly so the two-column layout fits the editor canvas.
 */

$is_editor    = !empty($is_preview);
$title_words  = get_field('hero_title_words');
$title_suffix = get_field('hero_title_suffix');

// The title is the main content of the section: without it the block stays empty.
if (empty($title_words) && empty($title_suffix)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => '“Title Slider Words” and “Title Suffix”',
		]);
	}

	return;
}

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';

$video = get_field("hero_video");
$eyebrow = get_field("hero_eyebrow");

$phone_label = get_field("hero_call_label");
$phone = get_field("contacts_phone", "option");
$book_label = get_field("hero_book_label");

$advantages = get_field("advantages", "option");

?>
<section class="hero" id="top" data-theme="dark-surface"<?= $zoom_attr ?>>
	<div class="hero__decor section-background mode-2" aria-hidden="true"></div>
	<?php if(!empty($video)) { ?>
		<video class="hero__background"<?= $cue_attr ?> autoplay muted loop playsinline preload="auto" aria-hidden="true" tabindex="-1">
			<source src="<?= $video ?>" type="video/mp4">
		</video>
	<?php } ?>
	<div class="hero__scrim" aria-hidden="true"></div>
	<div class="container hero__inner"<?= $cue_attr ?>>
		<div class="hero__content">
			<?php if($eyebrow) { ?>
				<p class="hero__eyebrow eyebrow">
					<?= $eyebrow ?>
				</p>
			<?php } ?>
			<h1 class="hero__title">
				<?php if ($is_editor) : ?>
					<span class="hero__title-word">Refrigerator repair,</span> priced before you call.
				<?php else : ?>
					<span class="hero__title-slider swiper swiper-vertical" aria-hidden="true">
						<span class="swiper-wrapper">
							<span class="swiper-slide hero__title-word">Refrigerator repair,</span>
							<span class="swiper-slide hero__title-word">Washer repair,</span>
							<span class="swiper-slide hero__title-word">Dryer repair,</span>
							<span class="swiper-slide hero__title-word">Dishwasher repair,</span>
							<span class="swiper-slide hero__title-word">Oven repair,</span>
							<span class="swiper-slide hero__title-word">Stove repair,</span>
							<span class="swiper-slide hero__title-word">Freezer repair,</span>
						</span>
					</span>
					<span class="visually-hidden">Refrigerator repair,</span> priced before you call.
				<?php endif; ?>
			</h1>
			<p class="hero__lead">
				<?= get_field("hero_lead") ?>
			</p>
			<div class="hero__actions">
				<?php if($phone_label) { ?>
					<a class="button button--call" href="tel:+1<?= preg_replace('/\D/', '', $phone); ?>">
						<svg width="18" height="18" aria-hidden="true" focusable="false">
							<use href="<?= ASSETS_URI ?>img/sprites.svg#phone" />
						</svg>
						<?= $phone_label ?> <?= $phone ?>
					</a>
				<?php } ?>
				<?php if($book_label) { ?>
					<a class="button button--book" href="#book">
						<?= $book_label ?>
					</a>
				<?php } ?>
			</div>
			<div class="hero__trust">
				<a href="#" class="google-rating" aria-label="187 Google reviews. View more">
					<img class="google-rating__logo" src="<?= ASSETS_URI ?>img/google-logo.webp" width="24" height="25" alt="Google">
					<span class="google-rating__body">
						<span class="google-rating__top">
							<span class="google-rating__score">4.9</span>
							<span class="stars google-rating__stars" aria-hidden="true">★★★★★</span>
							<span class="visually-hidden">out of 5</span>
						</span>
						<span class="google-rating__meta">187 Google reviews</span>
					</span>
				</a>
			</div>
		</div>

		<div class="hero__media" role="img" aria-label="Field note: a Sub-Zero refrigerator in North Park was not cooling; the defrost heater was replaced in one visit for $310 after a $70 diagnostic.">
			<div class="hero__media-top">
				<span>CUSTOMER SERVICE STORY</span>
				<span class="hero__tag">NORTH PARK · 2026</span>
				<span class="hero__tag">Same day</span>
			</div>
			<div class="hero__quote">
				<p>“Sub-Zero not cooling. Defrost heater replaced in one visit.”</p>
			</div>
			<span class="hero__tag">Same day</span>
			<div class="hero__media-bottom">
				<div class="hero__metrics">
					<span>Diagnostic <span><b>$70</b> <s class="price-was">$89</s></span></span>
					<span>Repair <b>$310</b></span>
					<span>Arrival <b>2 hrs</b></span>
				</div>
			</div>
		</div>
	</div>
</section>

<?php if(!empty($advantages)) { ?>
	<div class="trust"<?= $is_editor ? " style=\"margin-top: 16px;\"" : "" ?>>
		<div class="container trust__inner">
			<div class="trust__benefits">
				<?php foreach ($advantages as $item) { ?>
					<span class="trust__item">
						<?php if($item["advantage_icon"]) { ?>
							<i style="mask-image: url(<?= $item["advantage_icon"] ?>)"></i>
						<?php } ?>
						<?= $item["advantage_text"] ?>
					</span>
				<?php } ?>
			</div>
			<span class="trust__note">Mon – Sat, 7 AM – 7 PM · San Diego County</span>
		</div>
	</div>
<?php } ?>
