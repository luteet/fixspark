<?php
/**
 * Booking block — render template.
 *
 * Markup is copied from layout/app/html/booking.html. Only the panel copy is
 * edited in the block: eyebrow, title and text. The phone number, the
 * credentials list and the form note come from Theme options, because they are
 * shared with the header, footer and other sections.
 *
 * The form itself stays static: the fields, the service and brand lists and the
 * demo submit handler in app/js/modules/booking-form.js rely on the fixed
 * #booking-form, #form-status, #service and #brand ids. Only the note under the
 * button is editable (Theme option `booking_note`).
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the
 * two-column grid fits the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('booking_eyebrow');
$title   = get_block_field('booking_title');
$text    = get_block_field('booking_text');

$advantages = get_field('booking_advantages', 'option');
$note       = get_field('booking_note', 'option');

$phone      = trim((string) get_field('contacts_phone', 'option'));
$phone_href = preg_replace('/[^0-9+]/', '', $phone);

// The title is the main content of the section: without it the block stays empty.
if (empty($title)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Title',
		]);
	}

	return;
}

$services = get_posts([
	'post_type'   => 'services',
	'numberposts' => -1,
	'post_status' => 'publish',
	'orderby'     => ['menu_order' => 'ASC', 'date' => 'ASC'],
]);

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section section--alt booking" id="book"<?= $zoom_attr ?>>
	<div class="section-background mode-3" aria-hidden="true"></div>

	<div class="container">
		<div class="booking__grid">
			<div class="booking__panel"<?= $cue_attr ?> data-theme="dark-surface">
				<?php if ($eyebrow) : ?>
					<p class="eyebrow"><?= esc_html($eyebrow) ?></p>
				<?php endif; ?>

				<h2 class="booking__title"><?= wp_kses_post($title) ?></h2>

				<?php if ($text) : ?>
					<p class="booking__text"><?= wp_kses_post($text) ?></p>
				<?php endif; ?>

				<?php if ($phone) : ?>
					<a class="button button--call booking__call" href="tel:<?= esc_attr($phone_href) ?>">
						<svg width="18" height="18" aria-hidden="true" focusable="false">
							<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#phone" />
						</svg>
						<?= esc_html($phone) ?>
					</a>
				<?php endif; ?>

				<?php if (!empty($advantages)) : ?>
					<ul class="booking__credentials">
						<?php foreach ($advantages as $item) : ?>
							<?php $credential = isset($item['advantage_text']) ? $item['advantage_text'] : ''; ?>
							<?php if ('' !== trim((string) $credential)) : ?>
								<li>
									<svg width="18" height="18" aria-hidden="true" focusable="false">
										<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#check" />
									</svg>
									<span><?= wp_kses_post($credential) ?></span>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php if($is_editor) { ?>
				<div class="form-card booking__form"<?= $cue_attr ?> id="booking-form">
					<div class="form-card__field">
						<span class="form-card__label" for="name">Name</span>
						<span class="form-card__input">Alex Rivera</span>
					</div>
					<div class="form-card__field">
						<span class="form-card__label" for="phone">Phone</span>
						<span class="form-card__input">(619) 555-0142</span>
					</div>
					<div class="form-card__field">
						<span class="form-card__label" for="zip">ZIP code</span>
						<span class="form-card__input">92104</span>
					</div>
					<div class="form-card__field">
						<span class="form-card__label" for="service">Service</span>
						<span class="form-card__input">Choose an appliance</span>
					</div>
					<div class="form-card__field">
						<span class="form-card__label" for="brand">Brand</span>
						<span class="form-card__input">Choose a brand</span>
					</div>
					<button class="button button--book form-card__button" type="button">Book service</button>
					<?php if ($note) : ?>
						<p class="form-card__note"><?= wp_kses_post($note) ?></p>
					<?php endif; ?>
				</div>
			<?php } else { ?>
				<div class="form-card booking__form" id="booking-form"<?= $cue_attr ?>>
					<?= do_shortcode('[contact-form-7 id="df33a54" title="Book Service"]') ?>
					<?php if ($note) : ?>
						<p class="form-card__note"><?= wp_kses_post($note) ?></p>
					<?php endif; ?>
				</div>
			<?php } ?>
		</div>
	</div>
</section>
