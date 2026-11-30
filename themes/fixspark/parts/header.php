	<?php 
		$custom_logo_url = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );
	?>

		<header class="header" id="site-header">
			<div class="container header__inner">
				<a class="brand header__logo" href="./" aria-label="<?php bloginfo("name") ?>">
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
							<li class="header__nav-item--has-dropdown">
								<button class="header__dropdown-toggle" type="button" aria-expanded="false" aria-controls="services-menu">
									Services
									<svg width="12" height="12" aria-hidden="true" focusable="false">
										<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
									</svg>
								</button>

								<div class="header__dropdown" id="services-menu">
									<div class="header__dropdown-inner">
										<ul class="header__dropdown-list">
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Refrigerator repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#refrigerator" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Refrigerator repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Washer repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#washer" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Washer repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Dryer repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#dryer" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Dryer repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Oven repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#oven" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Oven repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Stove & cooktop repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#stove" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Stove & cooktop repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Dishwasher repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#dishwasher" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Dishwasher repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Ice maker repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#ice-maker" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Ice maker repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Freezer repair">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#freezer" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Freezer repair</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./service.html" data-service="Commercial kitchen equipment">
													<span class="header__dropdown-icon" aria-hidden="true">
														<svg width="18" height="18" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#commercial-kitchen" />
														</svg>
													</span>
													<span class="header__dropdown-text">
														<span class="header__dropdown-name">Commercial kitchen equipment</span>
													</span>
													<span class="header__dropdown-arrow" aria-hidden="true">
														<svg width="16" height="16" aria-hidden="true" focusable="false">
															<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
														</svg>
													</span>
												</a>
											</li>
										</ul>

										<div class="header__dropdown-footer">
											<span class="header__dropdown-note">Diagnostic <b>$70</b> <s class="price-was">$89</s> · Commercial <b>$119</b> <s class="price-was">$149</s>, both credited toward the repair</span>
											<a class="header__dropdown-more" href="./pricing.html">All services and ranges</a>
										</div>
									</div>
								</div>
							</li>
							<li class="header__nav-item--has-dropdown">
								<button class="header__dropdown-toggle" type="button" aria-expanded="false" aria-controls="brands-menu">
									Brands
									<svg width="12" height="12" aria-hidden="true" focusable="false">
										<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
									</svg>
								</button>

								<div class="header__dropdown header__dropdown--brands" id="brands-menu">
									<div class="header__dropdown-inner">
										<ul class="header__dropdown-list header__dropdown-list--brands">
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Sub-Zero</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Wolf</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Thermador</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Viking</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Miele</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Gaggenau</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Dacor</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">JennAir</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Bosch</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Cove</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">LG</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Samsung</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">GE</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Whirlpool</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">KitchenAid</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Maytag</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Frigidaire</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Kenmore</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">ASKO</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Fisher & Paykel</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Bertazzoni</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">BlueStar</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Monogram</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">DCS</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">U-Line</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="brand.html">
													<span class="header__dropdown-name">Café</span>
												</a>
											</li>
										</ul>

										<div class="header__dropdown-footer">
											<span class="header__dropdown-note">26 brands · factory parts matched to the model</span>
											<a class="header__dropdown-more" href="./#brands">All brands we repair</a>
										</div>
									</div>
								</div>
							</li>
							<li><a href="./pricing.html">Pricing</a></li>
							<li><a href="./repairs.html">Repairs</a></li>
							<li><a href="./guides.html">Guides</a></li>
							<li><a href="./#areas">Areas</a></li>
							<li class="header__nav-item--has-dropdown">
								<button class="header__dropdown-toggle" type="button" aria-expanded="false" aria-controls="about-menu">
									About
									<svg width="12" height="12" aria-hidden="true" focusable="false">
										<use href="<?= ASSETS_URI ?>img/sprites.svg#chevron-right" />
									</svg>
								</button>

								<div class="header__dropdown header__dropdown--compact" id="about-menu">
									<div class="header__dropdown-inner">
										<ul class="header__dropdown-list header__dropdown-list--compact">
											<li>
												<a class="header__dropdown-link" href="./about.html">
													<span class="header__dropdown-name">About Us</span>
												</a>
											</li>
											<li>
												<a class="header__dropdown-link" href="./faq.html">
													<span class="header__dropdown-name">FAQ</span>
												</a>
											</li>
										</ul>
									</div>
								</div>
							</li>
							<li class="header__nav-item--mobile"><a href="tel:+16195550142">Call (619) 555-0142</a></li>
							<li class="header__nav-item--mobile"><a href="#book">Book a visit</a></li>
						</ul>
					</div>
				</nav>

				<div class="header__actions">
					<a class="header__phone" href="tel:+16195550142">(619) 555-0142</a>
					<a class="button button--call button--header" href="tel:+16195550142">Call now</a>
					<button class="header__burger" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Open menu">
						<span></span>
					</button>
				</div>
			</div>
		</header>