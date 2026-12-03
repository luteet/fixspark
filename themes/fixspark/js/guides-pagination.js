/**
 * Guides block — progressive enhancement for the server-side pagination.
 *
 * The pagination works without JavaScript: every page number is a real link
 * that reloads the guides page with `?guide_page=N`. This script upgrades the
 * links to an in-place swap so the page does not reload and the cards fade like
 * the layout demo:
 *
 *  - fetch the target URL and take the rendered grid and pagination out of it;
 *  - fade the cards, swap the markup, fade back in and scroll to the grid;
 *  - push the URL to history and move focus to the updated list;
 *  - a failed request falls back to a normal navigation.
 *
 * This file lives in the theme (`js/`, outside `assets/`) because `assets/` is
 * a copy of the layout build and is overwritten on every transfer from
 * `layout/dist`. The block markup uses `data-guides-*` hooks of its own, so the
 * layout demo module (initGuidesPagination, which targets `data-guides`) and
 * this script never touch the same elements.
 */
(function () {
	"use strict";

	var FADE_MS = 140;

	if (!("fetch" in window) || !("DOMParser" in window) || !("pushState" in window.history)) {
		return;
	}

	var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

	document.querySelectorAll("[data-guides-block]").forEach(function (root) {
		var grid = root.querySelector("[data-guides-list]");
		var nav = root.querySelector("[data-guides-nav]");
		var live = root.querySelector("[data-guides-live]");

		if (!grid || !nav) {
			return;
		}

		var perPage = parseInt(root.getAttribute("data-guides-per-page"), 10) || 6;
		var totalPages = parseInt(root.getAttribute("data-guides-pages"), 10) || 1;
		var busy = false;

		function totalGuides() {
			var count = root.querySelector(".guides__count");
			var match = count ? count.textContent.match(/\d+/) : null;

			return match ? parseInt(match[0], 10) : 0;
		}

		function announce(page, cards) {
			if (!live) {
				return;
			}

			var start = (page - 1) * perPage + 1;
			var end = start + cards - 1;

			live.textContent = "Showing guides " + start + "–" + end + " of " + totalGuides() +
				". Page " + page + " of " + totalPages + ".";
		}

		function scrollToGrid() {
			grid.scrollIntoView({
				block: "start",
				behavior: reduceMotion ? "auto" : "smooth"
			});
		}

		function reveal() {
			requestAnimationFrame(function () {
				requestAnimationFrame(function () {
					grid.classList.remove("is-loading");
					grid.removeAttribute("aria-busy");
					busy = false;
				});
			});
		}

		// Copy the fetched grid and pagination into the live block. Returns false
		// when the response does not look like the guides page.
		function apply(doc, keepFocus) {
			var nextGrid = doc.querySelector("[data-guides-list]");
			var nextNav = doc.querySelector("[data-guides-nav]");

			if (!nextGrid || !nextNav) {
				return false;
			}

			grid.innerHTML = nextGrid.innerHTML;
			nav.innerHTML = nextNav.innerHTML;

			var current = nav.querySelector("[aria-current=\"page\"]");
			var page = current ? parseInt(current.textContent, 10) : 1;
			var cards = grid.querySelectorAll(".guide-card").length;

			grid.setAttribute("tabindex", "-1");

			if (keepFocus) {
				grid.focus({ preventScroll: true });
			}

			announce(page, cards);

			return true;
		}

		function load(url, push, keepFocus) {
			if (busy) {
				return;
			}

			busy = true;
			grid.setAttribute("aria-busy", "true");

			fetch(url, {
				credentials: "same-origin",
				headers: { "X-Requested-With": "XMLHttpRequest" }
			})
				.then(function (response) {
					if (!response.ok) {
						throw new Error("Guides pagination request failed");
					}

					return response.text();
				})
				.then(function (html) {
					var doc = new DOMParser().parseFromString(html, "text/html");

					function swap() {
						if (!apply(doc, keepFocus)) {
							window.location.assign(url);
							return;
						}

						if (push) {
							window.history.pushState({ guidesPagination: true }, "", url);
						}

						scrollToGrid();
						reveal();
					}

					if (reduceMotion) {
						swap();

						return;
					}

					grid.classList.add("is-loading");
					window.setTimeout(swap, FADE_MS);
				})
				.catch(function () {
					grid.classList.remove("is-loading");
					grid.removeAttribute("aria-busy");
					busy = false;
					window.location.assign(url);
				});
		}

		root.addEventListener("click", function (event) {
			var link = event.target.closest("a");

			if (!link || !nav.contains(link)) {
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

			load(link.href, true, true);
		});

		// Back and forward: re-render the block from the restored URL instead of
		// leaving page 3 of the list next to a page 1 address.
		window.addEventListener("popstate", function () {
			load(window.location.href, false, false);
		});
	});
})();
