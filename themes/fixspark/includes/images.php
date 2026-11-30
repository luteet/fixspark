<?php 

function get_image_aspect_ratio($image) {
	$image_data = wp_get_attachment_image_src( $image, "full" );
	return "--aspect-ratio: " . $image_data[1] . "/" . $image_data[2];
}

function get_image( $attachment_id, $size = "full", $attr = [], $aspect_ratio_mode = true ) {

	if(empty($attachment_id) || !is_numeric($attachment_id)) {
		return '';
	}

	$attributes = $attr;
	if($aspect_ratio_mode) {
		$attributes["class"] = trim(($attributes["class"] ?? "") . " image-aspect-ratio");
	}

	if(!isset($attributes["loading"])) {
		$attributes["loading"] = "lazy";
	}

	$html = wp_get_attachment_image( $attachment_id, $size, false, $attributes );

	if ( ! $html ) return '';

	$width = isset($attr["width"]) ? (int) $attr["width"] : wp_get_attachment_image_src( $attachment_id, $size )[1];
	$height = isset($attr["height"]) ? (int) $attr["height"] : wp_get_attachment_image_src( $attachment_id, $size )[2];

	if($aspect_ratio_mode) {
		$style = 'style="--aspect-ratio: ' . $width . '/' . $height . '"';
		$html = preg_replace('/<img\s/', '<img ' . $style . ' ', $html);
	}

	if ( isset($attr["width"]) ) {
		$html = preg_replace(
			'/\swidth=["\']\d+["\']/i',
			' width="' . $width . '"',
			$html
		);
	}

	if ( isset($attr["height"]) ) {
		$html = preg_replace(
			'/\sheight=["\']\d+["\']/i',
			' height="' . $height . '"',
			$html
		);
	}

	return $html;
}

add_filter('wp_get_attachment_image', function($html, $attachment_id, $size){

    $mime_type = get_post_mime_type($attachment_id);

    if ($mime_type === 'image/svg+xml') {
        return $html;
    }

    $srcset = wp_get_attachment_image_srcset($attachment_id, $size);
    $sizes = wp_get_attachment_image_sizes($attachment_id, $size);

    $webp_srcset = $srcset 
        ? preg_replace('/\.(jpg|jpeg|png)/i', '.webp', $srcset) 
        : '';

    $avif_source = $srcset && (strpos($srcset, '.webp') === false) 
        ? '<source srcset="' . preg_replace('/\.(jpg|jpeg|png)/i', '.avif', $srcset) . '" sizes="' . $sizes . '" type="image/avif">' 
        : '';

    return "
    <picture>
        $avif_source
        <source srcset='$webp_srcset' sizes='$sizes' type='image/webp'>
        $html
    </picture>";

}, 10, 3);
