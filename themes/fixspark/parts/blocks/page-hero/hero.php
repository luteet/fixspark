<?php

$is_editor    = !empty($is_preview);
$title  = get_field('hero_title') ?: get_the_title();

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
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';

$eyebrow = get_field("hero_eyebrow");
$lead  = get_field('hero_lead');
$table = get_field("hero_table");

$phone_label = "Call";
$phone = get_field("contacts_phone", "option");
$book_label = "Book service";
$price_note = get_field("services_note", "option");

$case = get_field("hero_case");
$guide = get_field("hero_guide");
$last_item = get_field("hero_last_item");

if($last_item == "Case") {
	$last_post = get_posts([
		'numberposts' => 1,
		'post_type'   => 'cases',
		'post_status' => 'publish',
	])[0];

	if($last_post) {
		$case = $last_post->ID;
	}
}

if($last_item == "Guide") {
	$last_post = get_posts([
		'numberposts' => 1,
		'post_type'   => 'post',
		'post_status' => 'publish',
	])[0];

	if($last_post) {
		$guide = $last_post->ID;
	}
}

$diagnostic            = get_field('diagnostic', 'option');
$commercial_diagnostic = get_field('commercial_diagnostic', 'option');

?>

<section class="page-hero" id="top" data-theme="dark-surface"<?= $zoom_attr ?>>
	<div class="page-hero__decor section-background mode-2" aria-hidden="true"></div>

	<div class="container page-hero__inner"<?= $cue_attr ?>>
		<div class="page-hero__content">
			<?= !$is_editor ? breadcrumbs() : "" ?>
			
			<?php if($eyebrow) { ?>
				<p class="eyebrow page-hero__eyebrow">
					<?= $eyebrow ?>
				</p>
			<?php } ?>
			<h1 class="page-hero__title">
				<?= $title ?>
			</h1>
			<?php if($lead) { ?>
				<p class="page-hero__lead">
					<?= $lead ?>
				</p>
			<?php } ?>

			<?php if(!empty($table)) { ?>
				<div class="page-hero__price">
					<?php foreach ($table as $row) { ?>
						<?php if($row["name"] && $row["value"]) { ?>
							<span class="page-hero__price-row">
								<?= $row["name"] ?> <?= $row["value"] ?>
							</span>
						<?php } ?>
					<?php } ?>
				</div>
				<p class="price-note price-note--hero">
					<span class="price-note__mark" aria-hidden="true">~</span>
					<span>
						<?= $price_note ?>
					</span>
				</p>
			<?php } ?>

			<div class="page-hero__actions">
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
		</div>

		<?php if($case) { ?>
		<?php 
			$location = get_field("location_page", $case);
			$brand = get_field("brand", $case);
			$repair_price = "$" . get_field("repair_price", $case) ?: "0";

			$caption_array = [];
			$caption_array[] = get_the_title($location);
			if($brand) $caption_array[] = get_the_title($brand);
			$caption_array[] = $repair_price;

			$caption = join(" · ", $caption_array);
		?>
			<figure class="page-hero__media">
				<?= get_image(get_post_thumbnail_id( $case )) ?>
				<figcaption class="page-hero__caption">
					<?= $caption ?>
				</figcaption>
			</figure>
		<?php } elseif($guide) { ?>
		<?php 
			$categories = [];

			foreach (get_the_category($guide) as $category) {
				if ('uncategorized' === $category->slug) {
					continue;
				}

				$categories[] = $category->name;
			}
		?>
			<a class="page-hero__feature" href="<?= get_permalink($guide) ?>">
				<span class="page-hero__feature-media">
					<?= get_image(get_post_thumbnail_id($guide), "1536x1536") ?>
				</span>
				<span class="page-hero__feature-body">
					<span class="page-hero__feature-label">Featured guide</span>
					<span class="page-hero__feature-title">
						<?= get_the_title($guide) ?>
					</span>
					<span class="page-hero__feature-text">
						<?= get_the_excerpt($guide) ?>
					</span>
					<?php 
						$reading_time = fixspark_reading_time_label($guide);
					?>
					<span class="page-hero__feature-meta">
						<?php if($categories) { ?>
							<span>
								<?= $categories[0] ?>
							</span>
							<span aria-hidden="true">·</span>
						<?php } ?>
						<span><?= $reading_time ?></span>
					</span>
				</span>
			</a>
		<?php } ?>
	</div>
</section>

<?php get_template_part("parts/blocks/trust", "", ["is_editor" => $is_editor]) ?>
