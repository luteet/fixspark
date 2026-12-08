<?php 
	$guide = isset($args['id']) ? $args['id'] : null;
	if(!$guide) return;

	$categories = [];

	foreach (get_the_category($guide) as $category) {
		if ('uncategorized' === $category->slug) {
			continue;
		}

		$categories[] = $category->name;
	}
?>
<a class="page-hero__feature" href="<?= get_permalink($guide) ?>">
	<span class="page-hero__feature-media">
		<?= get_image(get_post_thumbnail_id($guide), '1536x1536', ['alt' => get_the_title($guide), 'loading' => 'eager', 'fetchpriority' => 'low']) ?>
	</span>
	<span class="page-hero__feature-body">
		<span class="page-hero__feature-label">Featured guide</span>
		<span class="page-hero__feature-title">
			<?= get_the_title($guide) ?>
		</span>
		<span class="page-hero__feature-text">
			<?= get_the_excerpt($guide) ?>
		</span>
		<?php 
			$reading_time = fixspark_reading_time_label($guide);
		?>
		<span class="page-hero__feature-meta">
			<?php if($categories) { ?>
				<span>
					<?= $categories[0] ?>
				</span>
				<span aria-hidden="true">·</span>
			<?php } ?>
			<span><?= $reading_time ?></span>
		</span>
	</span>
</a>