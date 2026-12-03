<?php 
	$case = isset($args['id']) ? $args['id'] : null;
	if(!$case) return;

	$location = get_field("location_page", $case);
	$brand = get_field("brand", $case);
	$repair_price = "$" . get_field("repair_price", $case) ?: "0";

	$caption_array = [];
	$caption_array[] = get_the_title($location);
	if($brand) $caption_array[] = get_the_title($brand);
	$caption_array[] = $repair_price;

	$caption = join(" · ", $caption_array);
?>

<figure class="page-hero__media">
	<?= get_image(get_post_thumbnail_id( $case )) ?>
	<figcaption class="page-hero__caption">
		<?= $caption ?>
	</figcaption>
</figure>