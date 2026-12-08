	<?php 
		$custom_logo_url = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );

		$nav = get_nav_menu("Header");

		$phone      = trim((string) get_field('contacts_phone', 'option'));
		$phone_href = fixspark_token_tel($phone);

		$services = get_posts([
			'post_type'   => 'services',
			'numberposts' => -1,
			'post_status' => 'publish',
			'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
		]);

		$brands = get_posts([
			'post_type'   => 'brands',
			'numberposts' => -1,
			'post_status' => 'publish',
			'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
		]);

		$diagnostic            = get_field('diagnostic', 'option');
		$commercial_diagnostic = get_field('commercial_diagnostic', 'option');
	?>

		<header class="header" id="site-header">
			<div class="container header__inner">
				<a class="brand header__logo" href="<?= home_url() ?>" aria-label="<?php bloginfo("name") ?> home">
					<?php if($custom_logo_url) { ?>
						<span class="brand__mark" style="mask-image: url(<?= $custom_logo_url[0] ?>);" aria-hidden="true"></span>
					<?php } ?>
					<span class="brand__text">
						<span class="brand__name">
							<?php bloginfo("name") ?>
						</span>
						<span class="brand__subtitle">
							<?php bloginfo("description") ?>
						</span>
					</span>
				</a>

				<nav class="header__nav" id="site-nav" aria-label="Primary">
					<div class="header__nav-body">
						<ul class="header__nav-list">
							<?php if(!empty($services)) { ?>
								<li class="header__nav-item--has-dropdown">
									<button class="header__dropdown-toggle" type="button" aria-expanded="false" aria-controls="services-menu">
										Services
										<svg width="12" height="12" aria-hidden="true" focusable="false">
											<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
										</svg>
									</button>

									<div class="header__dropdown" id="services-menu">
										<div class="header__dropdown-inner">
											<ul class="header__dropdown-list">
												<?php foreach ($services as $index => $service) { ?>
												<?php $title = get_the_title($service) ?>
													<li>
														<a class="header__dropdown-link" href="<?= get_permalink($service) ?>" data-service="<?= $title ?>">
															<span class="header__dropdown-text">
																<span class="header__dropdown-name">
																	<?= $title ?>
																</span>
															</span>
															<span class="header__dropdown-arrow" aria-hidden="true">
																<svg width="16" height="16" aria-hidden="true" focusable="false">
																	<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
																</svg>
															</span>
														</a>
													</li>
												<?php } ?>
											</ul>

											<div class="header__dropdown-footer">
												<span class="header__dropdown-note">Diagnostic <b>$<?= $diagnostic["price"] ?></b> <s class="price-was">$<?= $diagnostic["price_old"] ?></s> · Commercial <b>$<?= $commercial_diagnostic["price"] ?></b> <s class="price-was">$<?= $commercial_diagnostic["price_old"] ?></s>, both credited toward the repair</span>
												<a class="header__dropdown-more" href="<?= get_permalink(566) ?>">All services and ranges</a>
											</div>
										</div>
									</div>
								</li>
							<?php } ?>
							<?php if(!empty($brands)) { ?>
								<li class="header__nav-item--has-dropdown">
									<button class="header__dropdown-toggle" type="button" aria-expanded="false" aria-controls="brands-menu">
										Brands
										<svg width="12" height="12" aria-hidden="true" focusable="false">
											<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
										</svg>
									</button>

									<div class="header__dropdown header__dropdown--brands" id="brands-menu">
										<div class="header__dropdown-inner">
											<ul class="header__dropdown-list header__dropdown-list--brands">
												<?php foreach ($brands as $index => $brand) { ?>
													<li>
														<a class="header__dropdown-link" href="<?= get_permalink($brand) ?>">
															<span class="header__dropdown-name">
																<?= get_the_title($brand) ?>
															</span>
															<span class="header__dropdown-arrow" aria-hidden="true">
																<svg width="16" height="16" aria-hidden="true" focusable="false">
																	<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
																</svg>
															</span>
														</a>
													</li>
												<?php } ?>
											</ul>

											<div class="header__dropdown-footer">
												<span class="header__dropdown-note"><?= wp_count_posts('brands')->publish ?> brands · factory parts matched to the model</span>
												<a class="header__dropdown-more" href="<?= home_url() ?>/#brands">All brands we repair</a>
											</div>
										</div>
									</div>
								</li>
							<?php } ?>
							<?php foreach ($nav as $item) { ?>
								<?php if(empty($item["children"])) { ?>
									<li>
										<a 
											href="<?= $item["url"] ?><?= $item["anchor"] ? "#".$item["anchor"] : "" ?>"
											<?= $item["is_current"] ? " aria-current=\"page\"" : "" ?>
										>
											<?= $item["title"] ?>
										</a>
									</li>
								<?php } else { ?>
									<li class="header__nav-item--has-dropdown">
										<button class="header__dropdown-toggle" type="button" aria-expanded="false" aria-controls="<?= sanitize_title($item["title"]) ?>-menu">
											<?= $item["title"] ?>
											<svg width="12" height="12" aria-hidden="true" focusable="false">
												<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#chevron-right" />
											</svg>
										</button>

										<div class="header__dropdown header__dropdown--compact" id="<?= sanitize_title($item["title"]) ?>-menu">
											<div class="header__dropdown-inner">
												<ul class="header__dropdown-list header__dropdown-list--compact">
													<?php foreach ($item["children"] as $sub_item) { ?>
														<li>
															<a 
																class="header__dropdown-link" 
																href="<?= $sub_item["url"] ?><?= $sub_item["anchor"] ? "#".$sub_item["anchor"] : "" ?>"
																<?= $sub_item["is_current"] ? " aria-current=\"page\"" : "" ?>
															>
																<span class="header__dropdown-name">
																	<?= $sub_item["title"] ?>
																</span>
															</a>
														</li>
													<?php } ?>
												</ul>
											</div>
										</div>
									</li>
								<?php } ?>
							<?php } ?>
							
							<li class="header__nav-item--mobile"><a href="tel:<?= $phone_href ?>">Call <?= $phone ?></a></li>
							<li class="header__nav-item--mobile"><a href="#book">Book a visit</a></li>
						</ul>
					</div>
				</nav>

				<div class="header__actions">
					<a class="header__phone" href="tel:<?= $phone_href ?>">
						<?= $phone ?>
					</a>
					<a class="button button--call button--header" href="tel:<?= $phone_href ?>">Call now</a>
					<button class="header__burger" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu">
						<span></span>
					</button>
				</div>
			</div>
		</header>