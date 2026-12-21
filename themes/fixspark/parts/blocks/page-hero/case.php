<?php 
	$case = isset($args['id']) ? $args['id'] : null;
	if(!$case) return;

	$location = get_field("location_page", $case);
	$brand = get_field("brand", $case);
	$repair_price = get_field("repair_price", $case) ? "$" . get_field("repair_price", $case) : "";

	$caption_array = [];
	$caption_array[] = get_the_title($location);
	if($brand) $caption_array[] = get_the_title($brand);
	if($repair_price) $caption_array[] = $repair_price;

	$caption = join(" · ", $caption_array);

	// The photo belongs to the case, so the alt repeats what the caption and the
	// visible case data already state.
	$alt = implode(' · ', array_filter($caption_array));
?>

<figure class="page-hero__media">
	<?= get_image(get_post_thumbnail_id($case), 'full', ['alt' => $alt, 'loading' => 'eager', 'fetchpriority' => 'low']) ?>
	<figcaption class="page-hero__caption">
		<?= $caption ?>
	</figcaption>
</figure>