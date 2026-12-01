<?php get_header() ?>

<?php 
	$main_attr = '';

	if(is_singular()) {
		$main_attr = ' data-preselect-service="'.get_the_title().'"';
	}
?>

<main class="main" id="main"<?= $main_attr ?>>
	<?php the_content() ?>
</main>

<?php get_footer() ?>