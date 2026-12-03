<?php
/**
 * About Scope block — render template.
 *
 * Markup is copied from layout/app/about.html (the "What we repair" section).
 *
 * The cards are a repeater: every row is one card with a fixed intro (eyebrow,
 * title, text) and a flexible list of content blocks after it. The flexible
 * layouts mirror the static markup:
 *
 *  - list_services: names of services picked in a relationship field;
 *  - list_items: rows typed in a repeater, printed with the same list markup;
 *  - segments: two-column checklist with the check sprite;
 *  - note: the price note paragraph;
 *  - link: the call-to-action under the card.
 *
 * The static eyebrow, title and text are plain repeater sub fields, so the
 * first three elements of every card never depend on the flexible content
 * order. The editor decides how many cards the grid holds.
 *
 * In the editor the block renders in preview mode ($is_preview): scroll-cue
 * attributes are left out and the section is zoomed out slightly so the two
 * cards fit the editor canvas.
 */

$is_editor = !empty($is_preview);

$eyebrow = get_block_field('about_scope_eyebrow');
$title   = get_block_field('about_scope_title');
$lead    = get_block_field('about_scope_lead');

// Cards live in a repeater: every row is one card with a fixed intro and a
// flexible list of content blocks.
$cards = get_block_field('about_scope_cards');
$cards = is_array($cards) ? $cards : [];

// Rows the editor added but left completely empty are not printed.
$cards = array_values(array_filter($cards, static function ($card) {
	return !empty($card['eyebrow']) || !empty($card['title']) || !empty($card['text']) || !empty($card['content']);
}));

if (empty($cards)) {
	if ($is_editor) {
		get_template_part('parts/blocks/empty-state', null, [
			'fields' => 'Card titles and content',
		]);
	}

	return;
}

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
			case 'list_services':
				$services = isset($row['services']) ? (array) $row['services'] : [];
				$names    = [];

				foreach ($services as $service) {
					$service_post = $service instanceof WP_Post ? $service : get_post((int) $service);

					if ($service_post && 'publish' === $service_post->post_status) {
						$names[] = get_the_title($service_post);
					}
				}

				if (empty($names)) {
					break;
				}
				?>
				<ul class="about-scope__list">
					<?php foreach ($names as $name) : ?>
						<li class="about-scope__item">
							<span class="about-scope__name"><?= esc_html($name) ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php
				break;

			case 'list_items':
			case 'segments':
				$items = isset($row['items']) ? (array) $row['items'] : [];
				$texts = [];

				foreach ($items as $item) {
					$item_text = isset($item['text']) ? trim((string) $item['text']) : '';

					if ('' !== $item_text) {
						$texts[] = $item_text;
					}
				}

				if (empty($texts)) {
					break;
				}

				if ('segments' === $layout) :
					?>
					<ul class="about-scope__segments">
						<?php foreach ($texts as $item_text) : ?>
							<li>
								<svg width="16" height="16" aria-hidden="true" focusable="false">
									<use href="<?= esc_url(ASSETS_URI . 'img/sprites.svg#check') ?>" />
								</svg>
								<?= esc_html($item_text) ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php
				else :
					?>
					<ul class="about-scope__list">
						<?php foreach ($texts as $item_text) : ?>
							<li class="about-scope__item">
								<span class="about-scope__name"><?= esc_html($item_text) ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php
				endif;
				break;

			case 'note':
				$note = isset($row['text']) ? trim((string) $row['text']) : '';

				if ('' === $note) {
					break;
				}
				?>
				<p class="price-note">
					<span><?= wp_kses_post($note) ?></span>
				</p>
				<?php
				break;

			case 'link':
				$link = isset($row['link']) && is_array($row['link']) ? $row['link'] : [];

				if (empty($link['url']) || empty($link['title'])) {
					break;
				}

				echo get_html_link($link, ['attributes' => ['class' => 'about-scope__link']]);
				break;
		}
	}
};

$zoom_attr = $is_editor ? ' style="zoom: 0.8"' : '';
$cue_attr  = $is_editor ? '' : ' data-cue="fade"';
?>
<section class="section about-scope" id="what-we-do"<?= $zoom_attr ?>>
	<div class="section-background" aria-hidden="true"></div>

	<div class="container">
		<?php if ($eyebrow || $title || $lead) : ?>
			<div class="section-head"<?= $cue_attr ?>>
				<div class="section-head__text">
					<?php if ($eyebrow) : ?>
						<p class="eyebrow"><?= esc_html($eyebrow) ?></p>
					<?php endif; ?>
					<?php if ($title) : ?>
						<h2 class="section-head__title"><?= wp_kses_post($title) ?></h2>
					<?php endif; ?>
					<?php if ($lead) : ?>
						<p class="section-lead"><?= wp_kses_post($lead) ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="about-scope__grid"<?= $cue_attr ?>>
			<?php foreach ($cards as $card) : ?>
				<?php if (!$card['eyebrow'] && !$card['title'] && !$card['text'] && empty($card['content'])) : ?>
					<?php continue; ?>
				<?php endif; ?>

				<article class="about-scope__card">
					<?php if ($card['eyebrow']) : ?>
						<p class="eyebrow"><?= esc_html($card['eyebrow']) ?></p>
					<?php endif; ?>
					<?php if ($card['title']) : ?>
						<h3 class="about-scope__title"><?= wp_kses_post($card['title']) ?></h3>
					<?php endif; ?>
					<?php if ($card['text']) : ?>
						<p class="about-scope__text"><?= wp_kses_post($card['text']) ?></p>
					<?php endif; ?>

					<?php $render_flex($card['content']); ?>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
