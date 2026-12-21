<?php
/**
 * Home Hero block — render template.
 *
 * Markup is copied from layout/app/index.html (hero section). Fields are
 * registered in the ACF field group "Home Hero". The hero__media panel is
 * intentionally left without fields; the Google rating is filled from the
 * Google Reviews plugin data and is left out while the plugin has none.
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
$video_poster = get_field("hero_video_poster");

$eyebrow = get_field("hero_eyebrow");

$phone_label = get_field("hero_call_label");
$phone = get_field("contacts_phone", "option");
$book_label = get_field("hero_book_label");

$case = get_field("hero_case");
if(get_field("hero_last_case")) {
	$case = $last_post = get_posts([
		'numberposts' => 1,
		'post_type'   => 'cases',
		'post_status' => 'publish',
	])[0]->ID;
}

$advantages = get_field("advantages", "option");

$google_rating = fixspark_get_google_rating();
$google_count  = number_format_i18n($google_rating['count']);

$google_stars = '';
if ($google_rating['count'] > 0) {
	$google_score = (int) round((float) $google_rating['rating']);
	$google_stars = str_repeat('★', $google_score) . str_repeat('☆', max(0, 5 - $google_score));
}

$diagnostic            = get_field('diagnostic', 'option');
$commercial_diagnostic = get_field('commercial_diagnostic', 'option');

?>
<section class="hero" id="top" data-theme="dark-surface"<?= $zoom_attr ?>>
	<div class="hero__decor section-background mode-2" aria-hidden="true"></div>
	<?php if(!empty($video)) { ?>
		<?php // The still is the LCP candidate; the clip is attached by js/modules/hero-video.js after load. ?>
		<?php 
			if($video_poster) {
				echo get_image($video_poster, "full", ["class" => "hero__poster", "aria-hidden" => "true"]);
			} 
		?>
		<video class="hero__background"<?= $cue_attr ?> muted loop playsinline preload="none" aria-hidden="true" tabindex="-1">
			<source data-src="<?= $video ?>" type="video/mp4">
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
					<span class="hero__title-word"><?= $title_words[0]["word"] ?></span> <?= $title_suffix ?>
				<?php else : ?>
					<span class="hero__title-slider swiper swiper-vertical" aria-hidden="true">
						<span class="swiper-wrapper">
							<?php foreach ($title_words as $item) { ?>
								<?php if($item["word"]) { ?>
									<span class="swiper-slide hero__title-word">
										<?= $item["word"] ?>
									</span>
								<?php } ?>
							<?php } ?>
						</span>
					</span>
					<span class="visually-hidden"><?= $title_words[0]["word"] ?></span> <?= $title_suffix ?>
				<?php endif; ?>
			</h1>
			<p class="hero__lead">
				<?= get_field("hero_lead") ?>
			</p>
			<div class="hero__actions">
				<?php if($phone_label) { ?>
					<a class="button button--call" href="tel:+1<?= preg_replace('/\D/', '', $phone); ?>">
						<svg width="18" height="18" aria-hidden="true" focusable="false">
							<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#phone" />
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
			<?php if ($google_rating['count'] > 0) : ?>
				<div class="hero__trust">
					<a href="<?= esc_url($google_rating['url'] ?: '#') ?>" class="google-rating"<?= $google_rating['url'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="<?= esc_attr($google_count . ' Google reviews. View more') ?>">
						<img class="google-rating__logo" src="<?= ASSETS_URI ?>img/google-logo.webp" width="24" height="25" alt="Google">
						<span class="google-rating__body">
							<span class="google-rating__top">
								<span class="google-rating__score"><?= esc_html($google_rating['rating']) ?></span>
								<span class="stars google-rating__stars" aria-hidden="true"><?= esc_html($google_stars) ?></span>
								<span class="visually-hidden">out of 5</span>
							</span>
							<span class="google-rating__meta"><?= esc_html($google_count) ?> Google reviews</span>
						</span>
					</a>
				</div>
			<?php endif; ?>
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
			$repair_price_value = get_field("repair_price", $case);
			$repair_price = $repair_price_value ? "$" . $repair_price_value : "-";

		?>
			<div class="hero__media" role="img" aria-label="Note: <?= $quote ?>; Diagnostic: <?= $diagnostic_price ?>; Repair: <?= $repair_price ?>">
				<div class="hero__media-top">
					<span>Case</span>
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

<?php get_template_part("parts/blocks/trust", "", ["is_editor" => $is_editor]) ?>
