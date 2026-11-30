<!DOCTYPE html>
<html lang="<?php bloginfo("language") ?>">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preload" href="<?= ASSETS_URI ?>fonts/Inter-Regular.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="<?= ASSETS_URI ?>fonts/Inter-Medium.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="<?= ASSETS_URI ?>fonts/PlusJakartaSans-Bold.woff2" as="font" type="font/woff2" crossorigin>
	<?php wp_head() ?>
</head>
<body>

    <div class="wrapper">

        <?php get_template_part("parts/header") ?>