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

/**
 * Convert a duration stored in "H:i" format into a compact label.
 *
 * Cases keep the arrival estimate as a time value ("02:30"), while the frontend
 * shows it as "2 hrs 30 mins". Zero minutes are dropped, so "02:00" becomes
 * "2 hrs". Invalid or empty values return an empty string.
 *
 * @param string $value Duration in "H:i" format.
 * @return string
 */
function fixspark_duration_label($value) {
	if (!is_string($value) || '' === trim($value)) {
		return '';
	}

	$parts = explode(':', trim($value));

	if (count($parts) < 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
		return '';
	}

	$hours = (int) $parts[0];
	$minutes = (int) $parts[1];
	$labels = [];

	if ($hours > 0) {
		$labels[] = $hours . ' ' . (1 === $hours ? 'hr' : 'hrs');
	}

	if ($minutes > 0) {
		$labels[] = $minutes . ' ' . (1 === $minutes ? 'min' : 'mins');
	}

	return implode(' ', $labels);
}

/**
 * Posts listed under "Keep reading".
 *
 * The editor picks them in the `more_guides` relationship field and the field
 * order is kept. An empty field falls back to the latest published posts so the
 * block is never blank. The post being viewed is always excluded.
 *
 * @param int $post_id Current post ID; defaults to the queried one.
 * @return int[] Post IDs in display order.
 */
function fixspark_get_more_guides($post_id = 0) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();

	$guides = [];

	foreach ((array) get_field('more_guides', $post_id) as $guide) {
		$guide_id = $guide instanceof WP_Post ? (int) $guide->ID : (int) $guide;

		if ($guide_id > 0 && $guide_id !== $post_id) {
			$guides[] = $guide_id;
		}
	}

	$guides = array_values(array_unique($guides));

	if ($guides) {
		return $guides;
	}

	return get_posts([
		'post_type' => 'post',
		'post_status' => 'publish',
		'posts_per_page' => 3,
		'post__not_in' => [$post_id],
		'fields' => 'ids',
		'ignore_sticky_posts' => true,
		'no_found_rows' => true,
	]);
}

/**
	* Format how long a case took to complete.
	*
	* The case field stores the number of days; an empty value or 0 means the job
	* was finished the same day.
	*
	* @param mixed $days Value of the "completion_days" case field.
	* @return string
	*/
function fixspark_completion_label($days) {
	$days = (int) $days;

	if ($days < 1) {
		return 'Same day';
	}

	return $days . ' ' . (1 === $days ? 'day' : 'days');
}
