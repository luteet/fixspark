<?php 
	$phone      = trim((string) get_field('contacts_phone', 'option'));
	$phone_href = preg_replace('/[^0-9+]/', '', $phone);

	$nav = get_nav_menu("404");
?>
<section class="page-hero page-hero--error" id="top" data-theme="dark-surface">
	<div class="page-hero__decor section-background mode-2" aria-hidden="true"></div>

	<div class="container page-hero__inner" data-cue="fade">
		<p class="eyebrow page-hero__eyebrow">Error 404 · Page not found</p>
		<p class="page-hero__code" aria-hidden="true">404</p>

		<h1 class="page-hero__title">This page isn't <br> on the schedule.</h1>
		<p class="page-hero__lead">The address may have changed, or the link may be out of date. The repair service is still running: call, book a visit, or jump to one of the pages below.</p>

		<div class="page-hero__actions">
			<a class="button button--call" href="tel:<?= $phone_href ?>">
				<svg width="18" height="18" aria-hidden="true" focusable="false">
					<use href="<?= ASSETS_URI ?>img/sprites.svg#phone" />
				</svg>
				Call <?= $phone ?>
			</a>
			<a class="button button--book" href="#book">Book service</a>
		</div>

		<?php if($nav) { ?>
			<nav class="page-hero__nav" aria-label="Popular pages">
				<ul class="page-hero__nav-list">
					<?php foreach ($nav as $item) { ?>
						<li>
							<a 
								class="page-hero__link" 
								href="<?= $item["url"] ?><?= $item["anchor"] ? "#" . $item["anchor"] : "" ?>"
								<?= $item["is_current"] ? ' aria-current="page"' : '' ?>
							>
								<?= $item["title"] ?>
							</a>
						</li>
					<?php } ?>
				</ul>
			</nav>
		<?php } ?>
	</div>
</section>