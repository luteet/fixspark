<?php
/**
 * Shared empty state for ACF blocks.
 *
 * Rendered in the editor when a block has no required content, so editors see
 * why the section does not appear on the site. Reusable by every block:
 *
 *     get_template_part('parts/blocks/empty-state', null, [
 *         'fields' => '“Title” and “Text”',
 *     ]);
 *
 * @var array $args Template part arguments.
 */

$fields = isset($args['fields']) ? $args['fields'] : '';
?>
<div class="acf-block-empty" role="status">
	<p class="acf-block-empty__title">Section has no content</p>
	<p class="acf-block-empty__text">
		This section is hidden on the site until the required content is filled in.
		<?php if ($fields) : ?>
			Fill in <?= esc_html($fields) ?> in the block settings panel on the right.
		<?php else : ?>
			Fill in the fields in the block settings panel on the right.
		<?php endif; ?>
	</p>
</div>
