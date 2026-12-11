/**
 * Decorative noise texture.
 *
 * The tile is a raster image (noise.avif/webp/png), so a plain background-image
 * would be requested as soon as the stylesheet applies — inside the critical
 * window, competing with the hero media and fonts. Instead the CSS keeps the
 * texture hidden until <html> receives `is-noise-loaded`; this module warms the
 * cache after the load event and only then reveals it, so the background paints
 * from an already decoded image.
 *
 * The preload chain mirrors the image-set() in the stylesheet (avif → webp →
 * png). Whichever format the browser accepts is the same URL the CSS will pick,
 * so adding the class never triggers a second request. If everything fails, the
 * class is still added — the CSS may succeed on its own, and a missing texture
 * must not leave decorative layers blank forever.
 */

const READY_CLASS = "is-noise-loaded";

// Relative to this module (…/js/modules/), so it resolves in both the static
// layout build (dist/js/modules/) and the WordPress copy (assets/js/modules/).
const SOURCES = ["../../img/noise.avif", "../../img/noise.webp", "../../img/noise.png"];

function reveal() {
	document.documentElement.classList.add(READY_CLASS);
}

function trySource(index) {
	if (index >= SOURCES.length) {
		reveal();
		return;
	}

	const image = new Image();

	image.decoding = "async";
	image.onload = reveal;
	image.onerror = () => trySource(index + 1);
	image.src = new URL(SOURCES[index], import.meta.url).href;
}

export function initNoiseTexture() {
	if (document.documentElement.classList.contains(READY_CLASS)) {
		return;
	}

	window.addEventListener(
		"load",
		() => {
			const idle = window.requestIdleCallback || ((callback) => window.setTimeout(callback, 200));

			idle(() => trySource(0));
		},
		{ once: true }
	);
}
