<?php
/**
 * Booking block — render template.
 *
 * Markup is copied from layout/app/html/booking.html. Only the panel copy is
 * edited in the block: eyebrow, title and text. The phone number, the
 * credentials list and the form note come from Theme options, because they are
 * shared with the header, footer and other sections.
 *
 * The form itself stays static: the fields, the service list and the demo submit
 * handler in app/js/modules/booking-form.js rely on the fixed #booking-form,
 * #form-status and #service ids. Only the note under the button is editable
 * (Theme option `booking_note`).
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
							<use href="<?= ASSETS_URI ?>img/sprites.svg#phone" />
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
										<use href="<?= ASSETS_URI ?>img/sprites.svg#check" />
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
					<button class="button button--book form-card__button" type="button">Book service</button>
					<?php if ($note) : ?>
						<p class="form-card__note"><?= wp_kses_post($note) ?></p>
					<?php endif; ?>
				</div>
			<?php } else { ?>
				<form class="form-card booking__form"<?= $cue_attr ?> id="booking-form">
					<div class="form-card__field">
						<label class="form-card__label" for="name">Name</label>
						<input class="form-card__input" id="name" name="name" type="text" autocomplete="name" placeholder="Alex Rivera" required>
					</div>
					<div class="form-card__field">
						<label class="form-card__label" for="phone">Phone</label>
						<input class="form-card__input" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="(619) 555-0142" required>
					</div>
					<div class="form-card__field">
						<label class="form-card__label" for="zip">ZIP code</label>
						<input class="form-card__input" id="zip" name="zip" type="text" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{5}" placeholder="92104" required>
					</div>
					<div class="form-card__field">
						<label class="form-card__label" for="service">Service</label>
						<select class="form-card__select" id="service" name="service" required>
							<option value="" selected disabled data-placeholder="true">Choose an appliance</option>
							<option>Refrigerator repair</option>
							<option>Washer repair</option>
							<option>Dryer repair</option>
							<option>Oven repair</option>
							<option>Stove & cooktop repair</option>
							<option>Dishwasher repair</option>
							<option>Ice maker repair</option>
							<option>Freezer repair</option>
							<option>Commercial kitchen equipment</option>
						</select>
					</div>
					<button class="button button--book form-card__button" type="submit">Book service</button>
					<?php if ($note) : ?>
						<p class="form-card__note"><?= wp_kses_post($note) ?></p>
					<?php endif; ?>
					<p class="form-card__status" id="form-status" role="status" aria-live="polite" tabindex="-1" hidden></p>
				</form>
			<?php } ?>
		</div>
	</div>
</section>
