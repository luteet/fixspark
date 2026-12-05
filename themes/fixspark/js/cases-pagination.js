/**
 * Cases block — progressive enhancement for the category tabs and pagination.
 *
 * The block works without JavaScript: the category tabs and page numbers are
 * real links that reload the page with `?cases_category=…` / `?cases_page=N`.
 * This script upgrades them to an in-place swap so the page does not reload
 * while the visitor filters:
 *
 *  - fetch the target URL and take the rendered tabs, gallery and pagination
 *    out of it;
 *  - swap them, rescan FsLightbox for the new photo links, move focus to the
 *    gallery and announce the result in the live region;
 *  - push the URL to history and scroll back to the top of the gallery;
 *  - a failed request falls back to a normal navigation.
 *
 * The click listener sits on the block root instead of the document: the
 * category links point at this page plus `#repairs`, and the layout anchor
 * module in main.js would otherwise treat them as plain in-page anchors. This
 * listener runs first, marks the event as handled, and the anchor module sees
 * `defaultPrevented` and leaves the navigation alone.
 *
 * The script lives in the theme (`js/`, outside the generated `assets/` copy).
 * Its `data-cases-*` hooks are separate from the layout demo module
 * (initCasesFilter, which targets `data-cases-filter`), so the two never
 * collide.
 */
(function () {
	"use strict";

	var CAPTION_CLASS = "lightbox-caption";

	if (!("fetch" in window) || !("DOMParser" in window) || !("pushState" in window.history)) {
		return;
	}

	var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

	// FsLightbox collects data-* attributes but never renders them; the theme
	// lightbox module writes the caption into the overlay. It only binds the
	// links that exist on load, so the swapped-in tiles need their own copy.
	function setCaption(text) {
		var container = document.querySelector(".fslightbox-container");

		if (!container) {
			return;
		}

		var existing = container.querySelector("." + CAPTION_CLASS);

		if (!text) {
			if (existing) {
				existing.remove();
			}

			return;
		}

		var caption = existing || document.createElement("div");

		if (!existing) {
			caption.className = CAPTION_CLASS;

			container.appendChild(caption);
		}

		caption.textContent = text;
	}

	document.querySelectorAll("[data-cases-block]").forEach(function (root) {
		var tabs = root.querySelector("[data-cases-tabs]");
		var list = root.querySelector("[data-cases-list]");
		var pagination = root.querySelector("[data-cases-pagination]");
		var live = root.querySelector("[data-cases-live]");

		if (!tabs || !list || !pagination) {
			return;
		}

		var perPage = parseInt(root.getAttribute("data-cases-per-page"), 10) || 9;
		var busy = false;
		var requestId = 0;

		function announce() {
			if (!live) {
				return;
			}

			var found = parseInt(list.getAttribute("data-cases-found"), 10) || 0;
			var pages = parseInt(list.getAttribute("data-cases-pages"), 10) || 1;
			var current = pagination.querySelector("[aria-current=\"page\"]");
			var page = current ? parseInt(current.textContent, 10) : 1;

			if (!found) {
				live.textContent = "No cases in this category.";

				return;
			}

			var start = (page - 1) * perPage + 1;
			var cards = list.querySelectorAll(".case-tile").length;
			var end = start + cards - 1;

			live.textContent = "Showing cases " + start + "–" + end + " of " + found +
				". Page " + page + " of " + pages + ".";
		}

		function scrollToList() {
			list.scrollIntoView({
				block: "start",
				behavior: "instant"
			});
		}

		// FsLightbox has scanned the tiles that were on the page at load; the
		// swapped-in links need a rescan, otherwise a click opens nothing.
		function refreshLightbox() {
			if (typeof window.refreshFsLightbox === "function") {
				window.refreshFsLightbox();
			}
		}

		function apply(doc, keepFocus) {
			var nextList = doc.querySelector("[data-cases-list]");
			var nextTabs = doc.querySelector("[data-cases-tabs]");
			var nextPagination = doc.querySelector("[data-cases-pagination]");

			if (!nextList || !nextTabs || !nextPagination) {
				return false;
			}

			list.innerHTML = nextList.innerHTML;
			list.setAttribute("data-cases-found", nextList.getAttribute("data-cases-found") || "0");
			list.setAttribute("data-cases-pages", nextList.getAttribute("data-cases-pages") || "1");

			tabs.innerHTML = nextTabs.innerHTML;

			pagination.innerHTML = nextPagination.innerHTML;
			pagination.hidden = nextPagination.hasAttribute("hidden");

			refreshLightbox();

			list.setAttribute("tabindex", "-1");

			if (keepFocus) {
				list.focus({ preventScroll: true });
			}

			announce();

			return true;
		}

		function load(url, push, keepFocus) {
			var id = ++requestId;

			busy = true;
			list.setAttribute("aria-busy", "true");

			fetch(url, {
				credentials: "same-origin",
				headers: { "X-Requested-With": "XMLHttpRequest" }
			})
				.then(function (response) {
					if (!response.ok) {
						throw new Error("Cases request failed");
					}

					return response.text();
				})
				.then(function (html) {
					if (id !== requestId) {
						return;
					}

					var doc = new DOMParser().parseFromString(html, "text/html");

					if (!apply(doc, keepFocus)) {
						window.location.assign(url);

						return;
					}

					if (push) {
						window.history.pushState({ casesPage: true }, "", url);
					}

					scrollToList();

					list.removeAttribute("aria-busy");
					busy = false;
				})
				.catch(function () {
					if (id !== requestId) {
						return;
					}

					list.removeAttribute("aria-busy");
					busy = false;
					window.location.assign(url);
				});
		}

		root.addEventListener("click", function (event) {
			var link = event.target.closest("a");

			if (!link || (!tabs.contains(link) && !pagination.contains(link))) {
				return;
			}

			// Keep the browser defaults for modified clicks and new tabs.
			if (event.defaultPrevented || event.button !== 0 || event.metaKey ||
				event.ctrlKey || event.shiftKey || event.altKey) {
				return;
			}

			if (link.target && link.target !== "_self") {
				return;
			}

			if (link.hasAttribute("download")) {
				return;
			}

			event.preventDefault();

			if (busy) {
				return;
			}

			load(link.href, true, true);
		});

		// The new tiles have no lightbox click handler: the theme module binds
		// the links that exist when main.js runs, so the caption is written here
		// through delegation.
		list.addEventListener("click", function (event) {
			var link = event.target.closest("a[data-fslightbox]");

			if (!link) {
				return;
			}

			var text = link.getAttribute("data-caption") || "";

			requestAnimationFrame(function () {
				setCaption(text);
			});
		});

		// Back and forward: re-render the block from the restored URL instead of
		// leaving page 2 of the list next to a page 1 address.
		window.addEventListener("popstate", function () {
			load(window.location.href, false, false);
		});
	});
})();
