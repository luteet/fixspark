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

if(get_field("hero_last_case")) {
	$last_post = get_posts([
		'numberposts' => 1,
		'post_type'   => 'cases',
		'post_status' => 'publish',
	])[0];

	if($last_post) {
		$case = $last_post->ID;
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

			$caption = join(" · ", [get_the_title($location), get_the_title($brand), $repair_price]);
		?>
			<figure class="page-hero__media">
				<?= get_image(get_post_thumbnail_id( $case )) ?>
				<figcaption class="page-hero__caption">
					<?= $caption ?>
				</figcaption>
			</figure>
		<?php } ?>
	</div>
</section>

<?php get_template_part("parts/blocks/trust", "", ["is_editor" => $is_editor]) ?>
