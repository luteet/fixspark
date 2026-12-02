import { reduceMotion } from "./utils.js";

// Guides list pagination — a layout demo. The markup carries every card, so
// without JS the full list stays readable. In WordPress the page switch will be
// server-side; until then this script fakes it: the cards fade out, the next
// set is swapped in, the list jumps back to its top and the cards fade in.

const GUIDES_PER_PAGE = 6;
const FADE_MS = 140; // slightly longer than the 120ms CSS fade

export function initGuidesPagination() {
	document.querySelectorAll("[data-guides]").forEach(function (root) {
		const grid = root.querySelector("[data-guides-grid]");
		const pagination = root.querySelector("[data-guides-pagination]");
		const status = root.querySelector("[data-guides-status]");

		if (!grid || !pagination) return;

		const cards = Array.from(grid.children).filter(function (card) {
			return card.classList.contains("guide-card");
		});

		if (!cards.length) return;

		const perPage = parseInt(root.getAttribute("data-guides-per-page"), 10) || GUIDES_PER_PAGE;
		const totalPages = Math.max(1, Math.ceil(cards.length / perPage));
		const state = { page: 1, isLoading: false };

		function renderPagination() {
			pagination.textContent = "";
			pagination.hidden = totalPages < 2;

			if (totalPages < 2) return;

			const previous = document.createElement("button");

			previous.type = "button";
			previous.className = "guides__page";
			previous.textContent = "Previous";
			previous.setAttribute("data-guides-step", "-1");
			previous.disabled = state.page === 1;
			pagination.append(previous);

			for (let pageNumber = 1; pageNumber <= totalPages; pageNumber++) {
				const button = document.createElement("button");

				button.type = "button";
				button.className = "guides__page";
				button.textContent = String(pageNumber);
				button.setAttribute("data-guides-page", String(pageNumber));
				button.setAttribute("aria-label", "Page " + pageNumber);

				if (pageNumber === state.page) button.setAttribute("aria-current", "page");

				pagination.append(button);
			}

			const next = document.createElement("button");

			next.type = "button";
			next.className = "guides__page";
			next.textContent = "Next";
			next.setAttribute("data-guides-step", "1");
			next.disabled = state.page === totalPages;
			pagination.append(next);
		}

		function announcePage() {
			if (!status) return;

			const start = (state.page - 1) * perPage + 1;
			const end = Math.min(state.page * perPage, cards.length);

			status.textContent = "Showing guides " + start + "–" + end + " of " + cards.length +
				". Page " + state.page + " of " + totalPages + ".";
		}

		function applyPage(page) {
			state.page = page;

			const start = (page - 1) * perPage;

			cards.forEach(function (card, index) {
				card.hidden = index < start || index >= start + perPage;
			});

			renderPagination();
			announcePage();
		}

		function scrollToGrid() {
			grid.scrollIntoView({ block: "start", behavior: "auto" });
		}

		function focusCurrentPage() {
			const current = pagination.querySelector("[aria-current=\"page\"]");

			if (current) current.focus({ preventScroll: true });
		}

		function goToPage(page, keepFocus) {
			if (state.isLoading || page === state.page || page < 1 || page > totalPages) return;

			// reduced motion: skip the fade and the fake delay, swap and jump now
			if (reduceMotion) {
				applyPage(page);
				scrollToGrid();

				if (keepFocus) focusCurrentPage();

				return;
			}

			state.isLoading = true;
			grid.classList.add("is-loading");
			grid.setAttribute("aria-busy", "true");

			window.setTimeout(function () {
				applyPage(page);
				scrollToGrid();

				// paint the new cards while still transparent, then fade them in
				requestAnimationFrame(function () {
					requestAnimationFrame(function () {
						grid.classList.remove("is-loading");
						grid.removeAttribute("aria-busy");
						state.isLoading = false;

						if (keepFocus) focusCurrentPage();
					});
				});
			}, FADE_MS);
		}

		pagination.addEventListener("click", function (event) {
			const button = event.target.closest("button");

			if (!button || button.disabled) return;

			const step = button.getAttribute("data-guides-step");
			const pageTo = button.getAttribute("data-guides-page");
			const keepFocus = pagination.contains(document.activeElement);

			if (step) {
				goToPage(state.page + parseInt(step, 10), keepFocus);
			} else if (pageTo) {
				goToPage(parseInt(pageTo, 10), keepFocus);
			}
		});

		applyPage(1);
	});
}
