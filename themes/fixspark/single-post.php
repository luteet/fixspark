<?php get_header() ?>

<?php
// Render the post once so the headings and the sidebar TOC come from the same markup.
$article = fixspark_collect_h2_headings(apply_filters('the_content', get_the_content()));
$article_anchors = wp_list_pluck($article['headings'], 'id');

// "Keep reading" posts: the editor's selection, or the latest posts as a fallback.
$more_guides = fixspark_get_more_guides();
$phone      = trim((string) get_field('contacts_phone', 'option'));
$phone_href = preg_replace('/[^0-9+]/', '', $phone);

$case = get_field("case");
if(empty($case)) {
	$last_post = get_posts([
		'numberposts' => 1,
		'post_type'   => 'cases',
		'post_status' => 'publish',
	])[0];

	if($last_post) {
		$case = $last_post->ID;
	}
}

?>

<main class="main" id="main">
	<section class="page-hero" id="top" data-theme="dark-surface">
		<div class="page-hero__decor section-background mode-2" aria-hidden="true"></div>

		<div class="container page-hero__inner" data-cue="fade">
			<div class="page-hero__content">
				<?= breadcrumbs() ?>

				<?php
					// Category labels, joined into one eyebrow line. The untouched
					// default "Uncategorized" term is not a subject and is skipped.
					$categories = [];

					foreach (get_the_category() as $category) {
						if ('uncategorized' === $category->slug) {
							continue;
						}

						$categories[] = $category->name;
					}
				?>
				<?php if ($categories) { ?>
					<p class="eyebrow page-hero__eyebrow"><?= esc_html(implode(' · ', $categories)) ?></p>
				<?php } ?>
				<h1 class="page-hero__title" id="guide-title">
					<?php the_title() ?>
				</h1>
				<?php $lead = get_field("hero_lead") ?>
				<?php if($lead) { ?>
					<p class="page-hero__lead">
						<?= $lead ?>
					</p>
				<?php } ?>

				<p class="page-hero__meta">
					<?php $modified_label = get_the_modified_date('F j, Y') ?>
					<?php if ($modified_label) { ?>
						<span>Updated <time datetime="<?= esc_attr(get_the_modified_date(DATE_W3C)) ?>"><?= esc_html($modified_label) ?></time></span>
					<?php } ?>

					<?php $reading_time = fixspark_reading_time_label() ?>
					<?php if ($reading_time) { ?>
						<span><?= esc_html($reading_time) ?></span>
					<?php } ?>
				</p>
			</div>

			<?php if($case) { ?>
			<?php 
				$location = get_field("location_page", $case);
				$brand = get_field("brand", $case);
				$repair_price = "$" . get_field("repair_price", $case) ?: "0";

				$caption = join(" · ", [get_the_title($location), get_the_title($brand), $repair_price]);
			?>
				<figure class="page-hero__media">
					<?= get_image(get_post_thumbnail_id($case), 'full', ['alt' => $caption]) ?>
					<figcaption class="page-hero__caption">
						<?= $caption ?>
					</figcaption>
				</figure>
			<?php } ?>
		</div>
	</section>

	<section class="section">
		<div class="section-background" aria-hidden="true"></div>

		<div class="container article__inner">
			<aside class="article__aside" data-cue="fade">
				<nav class="article__toc" aria-label="On this page">
					<h2 class="article__toc-title">On this page</h2>
					<ol class="article__toc-list">
						<?php foreach ($article['headings'] as $heading) { ?>
							<li><a class="article__toc-link" href="#<?= esc_attr($heading['id']) ?>"><?= esc_html($heading['text']) ?></a></li>
						<?php } ?>

						<?php if ($more_guides && !in_array('keep-reading', $article_anchors, true)) { ?>
							<li><a class="article__toc-link" href="#keep-reading">Keep reading</a></li>
						<?php } ?>
					</ol>
				</nav>

				<?php $card = get_field("guide_card", "option") ?>
				<?php if($card["title"]) { ?>
					<div class="article__card">
						<p class="article__card-title">
							<?= $card["title"] ?>
						</p>
						<?php if($card["text"]) { ?>
							<p class="article__card-text">
								<?= $card["text"] ?>
							</p>
						<?php } ?>
						<a class="button button--call article__card-call" href="tel:+1<?= $phone_href ?>">
							<svg width="18" height="18" aria-hidden="true" focusable="false">
								<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#phone" />
							</svg>
							<?= $phone ?>
						</a>
						<a class="article__card-link" href="<?= get_permalink(566) ?>">
							See the published ranges
						</a>
					</div>
				<?php } ?>
			</aside>

			<article aria-labelledby="guide-title" data-cue="fade">
				<?= $article['content'] ?>

				<?php $aside = get_field("guide_action", "option") ?>
				<?php if($aside) { ?>
					<aside>
						<?= $aside ?>
					</aside>
				<?php } ?>

				<?php if ($more_guides) { ?>
					<h2 id="keep-reading">Keep reading</h2>
					<ul>
						<?php foreach ($more_guides as $guide_id) { ?>
							<?php $guide_time = fixspark_reading_time_label($guide_id) ?>
							<li>
								<a href="<?= esc_url(get_permalink($guide_id)) ?>"><?= esc_html(get_the_title($guide_id)) ?></a><?php if ($guide_time) { ?> — <?= esc_html($guide_time) ?><?php } ?>
							</li>
						<?php } ?>
					</ul>
				<?php } ?>

				<?php $footer = get_field("guide_footer", "option") ?>
				<?php if($footer) { ?>
					<p>
						<?= $footer ?>
					</p>
				<?php } ?>
			</article>
		</div>
	</section>

	<?php 
		$eyebrow = get_field("more_guides_eyebrow", "option");
		$title = get_field("more_guides_title", "option");
		$lead = get_field("more_guides_lead", "option");
	?>
	<?php if($title && $more_guides) { ?>
		<section class="section section--alt guides">
			<div class="section-background mode-3" aria-hidden="true"></div>

			<div class="container">
				<div class="section-head" data-cue="fade">
					<div class="section-head__text">
						<?php if($eyebrow) { ?>
							<p class="eyebrow">
								<?= $eyebrow ?>
							</p>
						<?php } ?>
						<h2 class="section-head__title">
							<?= $title ?>
						</h2>
						<?php if($lead) { ?>
							<p class="section-lead">
								<?= $lead ?>
							</p>
						<?php } ?>
					</div>
				</div>

				<ul class="guides__grid" data-cue="fade">
					<?php foreach ($more_guides as $guide_id) { ?>
					<?php 
						$image = get_post_thumbnail_id($guide_id);
						$guide_time = fixspark_reading_time_label($guide_id);

						$categories = [];

						foreach (get_the_category($guide_id) as $category) {
							if ('uncategorized' === $category->slug) {
								continue;
							}

							$categories[] = $category->name;
						}
					?>
						<li class="guide-card">
							<a class="guide-card__link" href="<?= get_permalink($guide_id) ?>">
								<span class="guide-card__media">
									<?= get_image($image, '1536x1536', ['alt' => get_the_title($guide_id)]) ?>
								</span>
								<span class="guide-card__body">
									<?php if($categories) { ?>
										<span class="guide-card__topic">
											<?= $categories[0] ?>
										</span>
									<?php } ?>
									<span class="guide-card__title">
										<?= get_the_title($guide_id) ?>
									</span>
									<span class="guide-card__text">
										<?= get_the_excerpt($guide_id) ?>
									</span>
									<?php 
										$modified_label = get_the_modified_date('F j, Y', $guide_id);
										$reading_time = fixspark_reading_time_label($guide_id);
									?>
									<span class="guide-card__meta">
										<span><?= $modified_label ?></span>
										<span aria-hidden="true">·</span>
										<span><?= $reading_time ?></span>
									</span>
									<span class="guide-card__more">
										Read the guide
										<svg width="14" height="14" aria-hidden="true" focusable="false">
											<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#arrow-right" />
										</svg>
									</span>
								</span>
							</a>
						</li>
					<?php } ?>
				</ul>

				<a class="guides__all" href="<?= get_permalink(677) ?>">
					All guides
					<svg width="14" height="14" aria-hidden="true" focusable="false">
						<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#arrow-right" />
					</svg>
				</a>
			</div>
		</section>
	<?php } ?>

	<?php get_template_part("parts/blocks/booking/booking") ?>
</main>

<?php get_footer() ?>