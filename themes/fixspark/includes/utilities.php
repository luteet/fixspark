<?php 


function custom_log($message, $clear_log=false) {
    $log_file = WP_CONTENT_DIR . '/debug.log';

	if (!is_string($message)) {
		$message = print_r($message, true);
	}

	$backtrace = debug_backtrace();
	$caller_file = isset($backtrace[0]['file']) ? basename($backtrace[0]['file']) : 'unknown file';

	$formatted_message = date('Y-m-d H:i:s') . " - " . $caller_file . " - " . $message . PHP_EOL;

	$write_mode = $clear_log ? 0 : FILE_APPEND;

	file_put_contents($log_file, $formatted_message, $write_mode);
}

function tag_wrapper($string, $tag="strong") {
	$result = str_replace("{{", "<$tag>", $string);
	$result = str_replace("}}", "</$tag>", $result);
	
	return $result;
}

function get_file_path($src) {
	$image = $src;
	$format = substr(strrchr($image, "."), 1);
	$image = strstr($image, $format, true); 
	
	return $image;
}

function get_html_link($link, $arguments = false) {

	if($link) {
		if($link["url"] && $link["title"]) {

			$url = $link["url"];
			$text = $link["title"];
			$target = isset($link["target"]) ? ' target="' . $link["target"] . '"' : "";

			$attributes = "";
			$content = "";

			if($arguments) {

				isset($arguments["content"]) && $content = $arguments["content"];
				isset($arguments["class"]) && $attributes .= "class='" . $arguments["class"] . "'";

				if(isset($arguments["attributes"])) {

					foreach ($arguments["attributes"] as $key => $value) {
						$attributes .= ' ' . $key . '="' . $value . '"';
					}
					
				}
			}

			!$content && $content = $text;

			return $link = '<a href="' . $url . '"' . $attributes . $target . '>' . $content . '</a>';
			

		} else return "";
	} else return "";

}

function get_nav_menu($menu_name) {
    $menu_items_array = [];

    $menu = wp_get_nav_menu_object($menu_name);
    if (!$menu) {
        return $menu_items_array;
    }

    $menu_items = wp_get_nav_menu_items($menu->term_id);
    if (!$menu_items) {
        return $menu_items_array;
    }

    foreach ($menu_items as $item) {

		$is_current = ($item->object_id == get_queried_object_id());

        $menu_items_array[] = [
            'title' => $item->title,
            'url' => $item->url,
			"is_current" => $is_current
        ];
    }

    return $menu_items_array;
}

function get_block_field($field) {
	return get_field($field) ?: get_field($field, 'option');
}
