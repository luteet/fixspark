<?php 
	if(!isset($args["data"])) return;

	$title = $args["data"]["title"];
	$list = $args["data"]["list"];
	$note = $args["data"]["note"];

	$list = explode("<br />", $list);

	if(!empty($title) && !empty($list)) {
?>

<div class="page-hero__panel">
	<p class="page-hero__panel-title">
		<?= $title ?>
	</p>

	<ul class="page-hero__facts">
		<?php foreach ($list as $text) { ?>
			<li>
				<svg width="18" height="18" aria-hidden="true" focusable="false">
					<use href="<?= ASSETS_URI ?>img/sprites.svg?v=<?= ASSETS_VERSION ?>#check" />
				</svg>
				<?= $text ?>
			</li>
		<?php } ?>
	</ul>

	<?php if($note) { ?>
		<p class="page-hero__panel-note">
			<?= $note ?>
		</p>
	<?php } ?>
</div>

<?php } ?>