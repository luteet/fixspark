<?php 

function get_image_aspect_ratio($image) {
	$image_data = wp_get_attachment_image_src( $image, "full" );
	return "--aspect-ratio: " . $image_data[1] . "/" . $image_data[2];
}

/**
 * Alt text for an image, derived from its context instead of its pixels.
 *
 * The media library here is filled with generated file names and no alt values,
 * so the stored alt is normally empty. The rule is: the alt names the object the
 * photo illustrates (a service, a case, a brand, a guide), passed by the block
 * that prints it. A context the caller deliberately sets to an empty string marks
 * a decorative image, and that value is kept.
 *
 * A filled-in alt in the media library always wins, so editors can override any
 * image by hand without touching the templates.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $context       Object label, e.g. the service title.
 * @return string
 */
function fixspark_image_alt($attachment_id, $context = '') {
	$stored = get_post_meta((int) $attachment_id, '_wp_attachment_image_alt', true);

	if (is_string($stored) && '' !== trim($stored)) {
		return trim($stored);
	}

	$context = trim((string) $context);

	if ('' !== $context) {
		return $context;
	}

	$title = function_exists('fixspark_plain_text')
		? fixspark_plain_text(get_the_title())
		: trim(wp_strip_all_tags((string) get_the_title()));

	return '' !== $title ? $title : (string) get_bloginfo('name');
}

function get_image( $attachment_id, $size = "full", $attr = [], $aspect_ratio_mode = true ) {

	if(empty($attachment_id) || !is_numeric($attachment_id)) {
		return '';
	}

	$attributes = $attr;

	// A block may pass its own alt (or alt="" for a decorative image); when it
	// does not, the attachment context fills the gap.
	if (!isset($attributes['alt'])) {
		$attributes['alt'] = fixspark_image_alt($attachment_id);
	}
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

    return "
    <picture>
        <source srcset='$webp_srcset' sizes='$sizes' type='image/webp'>
        $html
    </picture>";

}, 10, 3);
