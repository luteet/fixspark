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

$case = get_field("hero_case");

$advantages = get_field("advantages", "option");

$diagnostic            = get_field('diagnostic', 'option');
$commercial_diagnostic = get_field('commercial_diagnostic', 'option');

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
		
		<?php if($case) { ?>
		<?php 
			$location = get_field("location_page", $case);
			$location_name = $location ? get_the_title($location) : "-";
			$date_value = get_field("date", $case);
			$date_year = wp_date( "Y", strtotime($date_value) );
			$quote = get_field("quote", $case);
			$arrival_label = fixspark_duration_label(get_field("arrival", $case));
			$completion_label = fixspark_completion_label(get_field("completion_days", $case));
			
			$is_commercial = get_field("commercial", $case);
			$diagnostic_price = $is_commercial ? "$" . $commercial_diagnostic["price"] : "$" . $diagnostic["price"];
			$diagnostic_price_old = $is_commercial ? "$" . $commercial_diagnostic["price_old"] : "$" . $diagnostic["price_old"];
			$repair_price = "$" . get_field("repair_price", $case) ?: "0";

		?>
			<div class="hero__media" role="img" aria-label="Note: <?= $quote ?>; Diagnostic: <?= $diagnostic_price ?>; Repair: <?= $repair_price ?>">
				<div class="hero__media-top">
					<span>CUSTOMER SERVICE STORY</span>
					<span class="hero__tag"><?= $location_name ?> · <?= $date_year ?></span>
					<span class="hero__tag"><?= $completion_label ?></span>
				</div>
				<div class="hero__quote">
					<?php if($quote) { ?>
						<p>“<?= $quote ?>”</p>
					<?php } ?>
				</div>
				<span class="hero__tag"><?= $completion_label ?></span>
				<div class="hero__media-bottom">
					<div class="hero__metrics">
						<span>Diagnostic <span><b><?= $diagnostic_price ?></b> <s class="price-was"><?= $diagnostic_price_old ?></s></span></span>
						<span>Repair <b><?= $repair_price ?></b></span>
						<span>Arrival <b><?= $arrival_label ?: "—" ?></b></span>
					</div>
				</div>
			</div>
		<?php } ?>
		
	</div>
</section>

<?php if(!empty($advantages)) { ?>
<?php 
	$hours = get_field("contacts_hours", "option");
	$address = get_field("contacts_address", "option");
?>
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
			<span class="trust__note">
				<?= str_replace(" ", "&nbsp;", $hours) ?> <span> · </span><br> <?= $address ?>
			</span>
		</div>
	</div>
<?php } ?>
