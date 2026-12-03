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

$card = get_field("hero_card");

/**
 * Print the flexible content rows of one card.
 *
 * @param array $content Flexible content rows.
 * @return void
 */
$render_flex = static function ($content) {
	if (empty($content) || !is_array($content)) {
		return;
	}

	foreach ($content as $row) {
		$layout = isset($row['acf_fc_layout']) ? (string) $row['acf_fc_layout'] : '';

		switch ($layout) {
			case 'last_item':

				$last_item = $row["last_item"];
				$last_post = get_posts([
					'numberposts' => 1,
					'post_type'   => $last_item == "Case" ? 'cases' : 'post',
					'post_status' => 'publish',
				])[0];

				if($last_post) {
					get_template_part("parts/blocks/page-hero/" . ($last_item == "Case" ? "case" : "guide"), "", ["id" => $last_post->ID]);
				}
			
				break;

			case 'case':
				get_template_part("parts/blocks/page-hero/case", "", ["id" => $row['id']]);
			
				break;

			case 'guide':
				get_template_part("parts/blocks/page-hero/guide", "", ["id" => $row['id']]);
			
				break;
			
			case 'article':
				get_template_part("parts/blocks/page-hero/article", "", ["data" => $row]);

				break;
		}
	}
};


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

		<?= $card ? $render_flex($card) : "" ?>
		
	</div>
</section>

<?php get_template_part("parts/blocks/trust", "", ["is_editor" => $is_editor]) ?>
