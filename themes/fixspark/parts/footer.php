<?php 
	$nav = get_nav_menu("Footer");

	$services = get_posts([
		'post_type'   => 'services',
		'numberposts' => -1,
		'post_status' => 'publish',
		'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
	]);

	$phone      = trim((string) get_field('contacts_phone', 'option'));
	$phone_href = fixspark_token_tel($phone);

	$advantages = explode("<br />", get_field("footer_advantages", "option"));
	$advantages = implode(" · ", $advantages);

	$legal = get_field("footer_legal", "option");
?>

<footer class="footer">
	<div class="section-background mode-4" aria-hidden="true"></div>

	<div class="container footer__inner">
		<div class="footer__grid">
			<div class="footer__col footer__col--brand">
				<a class="brand footer__logo" href="<?= home_url() ?>" aria-label="<?php bloginfo("name") ?> home">
					<span class="brand__mark" aria-hidden="true"></span>
					<span class="brand__text">
						<span class="brand__name">
							<?php bloginfo("name") ?>
						</span>
						<span class="brand__subtitle">
							<?php bloginfo("description") ?>
						</span>
					</span>
				</a>
				<p class="footer__about">
					<?= get_field("footer_about", "option") ?>
				</p>
			</div>

			<?php if(!empty($services)) { ?>
				<nav class="footer__col" aria-label="Services">
					<p class="footer__title">Services</p>
					<ul class="footer__list">
						<?php foreach ($services as $index => $service) { ?>
							<li>
								<a class="footer__link" href="<?= get_permalink($service) ?>">
									<?= get_the_title($service) ?>
								</a>
							</li>
						<?php } ?>
					</ul>
				</nav>
			<?php } ?>

			<?php if(!empty($nav)) { ?>
				<nav class="footer__col" aria-label="Company">
					<p class="footer__title">Company</p>
					<ul class="footer__list">
						<?php foreach ($nav as $item) { ?>
							<li>
								<a 
									class="footer__link" 
									href="<?= $item["url"] ?><?= $item["anchor"] ? "#".$item["anchor"] : "" ?>"
									<?= $item["is_current"] ? " aria-current=\"page\"" : "" ?>
								>
									<?= $item["title"] ?>
								</a>
							</li>
						<?php } ?>
					</ul>
				</nav>
			<?php } ?>

			<div class="footer__col">
				<p class="footer__title">Contact</p>
				<div class="footer__contact">
					<a class="footer__phone" href="tel:<?= $phone_href ?>">
						<?= $phone ?>
					</a>
					<a class="footer__link" href="mailto:<?php bloginfo("admin_email") ?>"><?php bloginfo("admin_email") ?></a>
					<span class="footer__muted"><?= fixspark_token_value("contacts_hours") ?></span>
					<?php 
						$license = get_field("licence", "option");
						if($license) {
					?>
						<span class="footer__muted">License: <?= $license ?></span>
					<?php } ?>
					<span class="footer__muted"><?= get_field("contacts_full_address", "option") ?> <br> <?= get_field("contacts_address", "option") ?></span>
				</div>
			</div>
		</div>

		<div class="footer__bottom">
			<span><?= get_field("footer_copyright", "option") ?></span>
			<?php if(!empty($legal)) { ?>
				<nav class="footer__legal" aria-label="Legal">
					<?php foreach ($legal as $item) { ?>
						<?php $link = $item["link"] ?>
						<?php if($link) { ?>
							<?= get_html_link($link, ["class" => "footer__legal-link"]) ?>
						<?php } ?>
					<?php } ?>
				</nav>
			<?php } ?>
			<span>
				<?= $advantages ?>
			</span>
		</div>
	</div>
</footer>

<div class="sticky-bar">
	<a class="button button--call" href="tel:<?= $phone_href ?>">Call now</a>
	<a class="button button--book" href="#book">Book service</a>
</div>