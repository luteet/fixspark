<?php 
	$is_editor = $args["is_editor"];

	$advantages = get_field("advantages", "option"); 
?>
<?php if(!empty($advantages)) { ?>
<?php 
	$hours = get_field("contacts_hours", "option");
	$address = get_field("contacts_address", "option");
?>
	<div class="trust"<?= $is_editor ? " style=\"margin-top: 16px; zoom: 0.8\"" : "" ?>>
		<div class="container trust__inner">
			<div class="trust__benefits">
				<?php foreach ($advantages as $item) { ?>
					<span class="trust__item">
						<?php if($item["advantage_icon"]) { ?>
							<i style="mask-image: url(<?= $item["advantage_icon"] ?>)"></i>
						<?php } ?>
						<?= $item["advantage_text"] ?>
					</span>
				<?php } ?>
			</div>
			<span class="trust__note">
				<?= str_replace(" ", "&nbsp;", $hours) ?> <span> · </span><br> <?= $address ?>
			</span>
		</div>
	</div>
<?php } ?>