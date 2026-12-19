// FsLightbox (libs.min.js) scans the document on its own and groups every
// anchor with a data-fslightbox value into a gallery named by that value.
// A tile opens one photo from its href; when it also carries a data-sources list
// (several photo URLs, the cover first), the module swaps that list into the
// tile's instance so the same link opens a slider.
//
// While a photo is open the plug-in hides the page scrollbar by adding a class
// to <html>, so the viewport gets wider and every centred block moves. Its own
// compensation — a margin on <body> — cannot work here: <body> is width:100%
// in the reset, so the margin is clipped away, and fixed elements (header,
// mobile sticky bar) ignore body margins anyway. The module therefore tracks
// open and close itself, publishes the real scrollbar width, and
// components/lightbox.scss reserves the gutter from that value.

const PLUGIN_OPEN_CLASS = "fslightbox-open";
const OPEN_CLASS = "is-lightbox-open";
const CAPTION_CLASS = "lightbox-caption";

// The plug-in has no caption of its own: it collects every extra data-* value
// into customAttributes but never renders it. The module therefore reads the
// description from the link that opened the photo and puts it inside the
// overlay, so the text belongs to the same dialog and leaves with it on close.
function setCaption(text) {
	const container = document.querySelector(".fslightbox-container");

	if (!container) return;

	const existing = container.querySelector("." + CAPTION_CLASS);

	if (!text) {
		if (existing) existing.remove();

		return;
	}

	const caption = existing || document.createElement("div");

	if (!existing) {
		caption.className = CAPTION_CLASS;

		container.appendChild(caption);
	}

	caption.textContent = text;
}

// data-sources carries the photo list of a gallery: comma separated URLs or a
// JSON array of strings.
function parseSources(value) {
	if (!value) return [];

	const trimmed = value.trim();

	if (trimmed.charAt(0) === "[") {
		try {
			const parsed = JSON.parse(trimmed);

			if (Array.isArray(parsed)) {
				return parsed
					.filter(function (item) {
						return typeof item === "string" && item.trim() !== "";
					})
					.map(function (item) {
						return item.trim();
					});
			}
		} catch (error) {
			// Not valid JSON — fall through to the comma separated list.
		}
	}

	return trimmed
		.split(",")
		.map(function (item) {
			return item.trim();
		})
		.filter(Boolean);
}

// Measured with a probe, not from the document: by the time the state class
// appears the root scrollbar is already hidden and clientWidth is misleading.
function getScrollbarWidth() {
	const probe = document.createElement("div");

	probe.style.cssText = "position:absolute;top:-9999px;width:100px;overflow:scroll";

	document.body.appendChild(probe);

	const width = probe.offsetWidth - probe.clientWidth;

	probe.remove();

	return width;
}

export function initLightbox() {
	if (typeof window.refreshFsLightbox !== "function") return;

	const links = Array.from(document.querySelectorAll("[data-fslightbox]"));

	if (!links.length) return;

	// A shared key would turn the tiles into a slider: give each tile its own.
	const groups = {};

	links.forEach(function (link, index) {
		const key = link.getAttribute("data-fslightbox") || "case";

		groups[key] = (groups[key] || 0) + 1;

		if (groups[key] > 1) link.setAttribute("data-fslightbox", key + "-" + index);
	});

	window.refreshFsLightbox();

	// FsLightbox builds its slides lazily on the first open, so the gallery
	// list can be written into the refreshed instance before any click. The
	// link href stays the cover if the list does not start with it.
	const instances = window.fsLightboxInstances || {};

	links.forEach(function (link) {
		const sources = parseSources(link.getAttribute("data-sources"));
		const instance = instances[link.getAttribute("data-fslightbox")];

		if (!sources.length || !instance) return;

		const href = link.getAttribute("href");

		if (href && sources.indexOf(href) === -1) sources.unshift(href);

		instance.props.sources = sources;
		instance.props.types = sources.map(function () {
			return "image";
		});
	});

	// The plug-in opens the photo from its own click handler, so the caption is
	// written on the next frame, when the overlay already exists in the DOM.
	links.forEach(function (link) {
		link.addEventListener("click", function () {
			const text = link.getAttribute("data-caption") || "";

			requestAnimationFrame(function () {
				setCaption(text);
			});
		});
	});

	const root = document.documentElement;
	let isOpen = false;

	function syncLightboxState() {
		const nextIsOpen = root.classList.contains(PLUGIN_OPEN_CLASS);

		if (nextIsOpen === isOpen) return;

		isOpen = nextIsOpen;

		root.classList.toggle(OPEN_CLASS, isOpen);

		if (!isOpen) {
			root.style.removeProperty("--scrollbar-width");

			return;
		}

		root.style.setProperty("--scrollbar-width", getScrollbarWidth() + "px");
	}

	// The plug-in toggles its class only when a photo is opened or closed, so the
	// observer stays idle the rest of the time.
	new MutationObserver(syncLightboxState).observe(root, {
		attributes: true,
		attributeFilter: ["class"]
	});

	// A page restored from the back/forward cache can come back already open.
	syncLightboxState();
}
