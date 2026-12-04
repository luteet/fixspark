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

/**
 * Get a navigation menu as a tree of items.
 *
 * Top-level items are returned as a flat list, each with a `children` array
 * holding its submenu items (recursively). Every item keeps the shape
 * `title` / `url` / `is_current` / `children`.
 *
 * @param string $menu_name Menu name or slug.
 * @return array
 */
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

	$current_object_id = (int) get_queried_object_id();

	$items_by_id = [];

	foreach ($menu_items as $item) {
		$item_id = (int) $item->ID;

		$items_by_id[$item_id] = [
			'title'      => $item->title,
			'url'        => $item->url,
			'anchor'     => get_field("anchor", $item),
			'is_current' => ((int) $item->object_id === $current_object_id),
			'parent_id'  => (int) $item->menu_item_parent,
			'children'   => [],
		];
	}

	// Group items by parent, keeping the menu order. Items pointing to a parent
	// that is not part of this menu are treated as top-level.
	$children_by_parent = [];

	foreach ($items_by_id as $item_id => $item) {
		$parent_id = $item['parent_id'];

		if (0 !== $parent_id && isset($items_by_id[$parent_id])) {
			$children_by_parent[$parent_id][] = $item_id;
		} else {
			$children_by_parent[0][] = $item_id;
		}
	}

	// Recursively attach children, so nested levels resolve in any depth.
	$build_tree = function ($parent_id) use (&$build_tree, $children_by_parent, &$items_by_id) {
		$branch = [];

		foreach ($children_by_parent[$parent_id] ?? [] as $item_id) {
			$items_by_id[$item_id]['children'] = $build_tree($item_id);
			unset($items_by_id[$item_id]['parent_id']);
			$branch[] = $items_by_id[$item_id];
		}

		return $branch;
	};

	return $build_tree(0);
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

		// A picked post can be trashed or unpublished later; a draft link in
		// "Keep reading" would lead to a 404, so only published posts are kept.
		if ($guide_id > 0 && $guide_id !== $post_id && 'publish' === get_post_status($guide_id)) {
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

/**
 * Strip stored HTML down to a single line of plain text.
 *
 * Block delimiters, comments and script/style bodies are removed first, then
 * tags are stripped, entities are decoded and whitespace is collapsed. Used
 * where stored content has to become a plain string: schema fields, meta
 * descriptions and other machine-readable text.
 *
 * @param string $html    Stored content.
 * @param string $charset Charset for entity decoding; site charset by default.
 * @return string
 */
function fixspark_plain_text($html, $charset = '') {
	$text = (string) $html;

	if ('' === $charset) {
		$charset = (string) get_bloginfo('charset');
	}

	$text = (string) preg_replace('/<!--.*?-->/s', ' ', $text);
	$text = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $text);
	$text = wp_strip_all_tags($text, true);
	$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, $charset);
	$text = (string) preg_replace('/\s+/u', ' ', $text);

	return trim($text);
}

/**
	* Attributes data of the first block of a type inside a post.
	*
	* ACF stores block field values in the block attributes, which makes them
	* readable before the block renders — that is how the schema is built for
	* blocks whose templates run after wp_head(). Returns null when the post does
	* not contain the block.
	*
	* @param int    $post_id    Post whose content is scanned.
	* @param string $block_name Block name, e.g. "acf/guides".
	* @return array|null Block attributes `data`, or null when the block is absent.
	*/
function fixspark_block_data($post_id, $block_name) {
	$post = get_post($post_id);

	if (!$post || '' === trim((string) $post->post_content) || !function_exists('parse_blocks')) {
		return null;
	}

	$data = null;

	$walk = static function ($blocks) use (&$walk, &$data, $block_name) {
		foreach ($blocks as $block) {
			if (!is_array($block)) {
				continue;
			}

			if (null === $data && $block_name === ($block['blockName'] ?? '')) {
				$data = isset($block['attrs']['data']) && is_array($block['attrs']['data']) ? $block['attrs']['data'] : [];
			}

			if (!empty($block['innerBlocks'])) {
				$walk($block['innerBlocks']);
			}
		}
	};

	$walk(parse_blocks($post->post_content));

	return $data;
}

/**
	* IDs of the service area pages picked in the Theme options.
	*
	* The same list feeds the "Service area" section, the LocalBusiness
	* `areaServed` and the city titles, so an added area page is picked up
	* everywhere at once.
	*
	* @return int[]
	*/
function fixspark_area_page_ids() {
	$ids = [];

	foreach ((array) get_field('areas_zones', 'option') as $zone) {
		$page    = is_array($zone) && isset($zone['page']) ? $zone['page'] : $zone;
		$page_id = $page instanceof WP_Post ? (int) $page->ID : (int) $page;

		if ($page_id > 0) {
			$ids[] = $page_id;
		}
	}

	return array_values(array_unique($ids));
}
