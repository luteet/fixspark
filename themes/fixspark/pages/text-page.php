<?php
/*
	Template Name: Text
	Template Post Type: page
*/
?>

<?php get_header() ?>

<?php
// Render the content once so the sidebar TOC and the article come from the same markup.
$article = fixspark_collect_h2_headings(apply_filters('the_content', get_the_content()));

$phone      = trim((string) get_field('contacts_phone', 'option'));
$phone_href = preg_replace('/[^0-9+]/', '', $phone);

?>

<main class="main" id="main">
	<?php 
		$eyebrow = get_field("hero_eyebrow");
		$title = get_field("hero_title") ?: get_the_title();
		$lead = get_field("hero_lead");
		$date = get_field("hero_date");
		$note = get_field("hero_note");
	?>
	<section class="page-hero page-hero--document" id="top" data-theme="dark-surface">
		<div class="page-hero__decor section-background mode-2" aria-hidden="true"></div>

		<div class="container page-hero__inner" data-cue="fade">
			<div class="page-hero__content">
				<?= breadcrumbs() ?>

				<?php if($eyebrow) { ?>
					<p class="eyebrow page-hero__eyebrow">
						<?= $eyebrow ?>
					</p>
				<?php } ?>
				<h1 class="page-hero__title" id="<?= sanitize_title($title) ?>-title">
					<?= $title ?>
				</h1>
				<?php if($lead) { ?>
					<p class="page-hero__lead">
						<?= $lead ?>
					</p>
				<?php } ?>

				<p class="page-hero__meta">
					<?php if($date) { ?>
						<span>Effective <?= $date ?></span>
					<?php } ?>
					<?php if($note) { ?>
						<span>
							<?= $note ?>
						</span>
					<?php } ?>
				</p>
			</div>
		</div>
	</section>

	<?php 
		$intro = get_field("intro");
	?>
	
	<section class="section legal-content">
		<div class="section-background" aria-hidden="true"></div>

		<div class="container legal-content__inner">
			<aside class="legal-content__aside" data-cue="fade">
				<nav class="legal-content__toc" aria-label="On this page">
					<h2 class="legal-content__toc-title">On this page</h2>
					<ol class="legal-content__toc-list">
						<?php foreach ($article['headings'] as $heading) { ?>
							<li><a class="legal-content__toc-link" href="#<?= esc_attr($heading['id']) ?>"><?= esc_html($heading['text']) ?></a></li>
						<?php } ?>
					</ol>
				</nav>

				<div class="legal-content__help">
					<p class="legal-content__help-title">Questions before you book?</p>
					<p class="legal-content__help-text">
						Call <a href="tel:<?= $phone_href ?>"><?= $phone ?></a> or email <a href="mailto:<?php bloginfo("admin_email") ?>"><?php bloginfo("admin_email") ?></a>. 
						We answer <br><?= str_replace(", ", ", ", fixspark_token_value("contacts_hours")) ?>.
					</p>
				</div>
			</aside>

			<article class="legal-content__body" aria-labelledby="<?= sanitize_title($title) ?>-title" data-cue="fade">
				<?php if($intro) { ?>
					<p class="legal-content__intro">
						<?= $intro ?>
					</p>
				<?php } ?>

				<?= $article['content'] ?>
			</article>
		</div>
	</section>
	
</main>

<?php get_footer() ?>