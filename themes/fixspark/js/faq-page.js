/**
 * FAQ Page block — progressive enhancement for topics, search and pagination.
 *
 * Everything works without JavaScript: the topic tabs are links, the search
 * field is a GET form and the pagination is real links. This script upgrades
 * the three controls to in-place swaps so the page does not reload while the
 * visitor filters:
 *
 *  - fetch the target URL and take the rendered list, tabs, pagination and
 *    empty state out of it;
 *  - swap them, re-bind the accordion on the new questions, move focus to the
 *    list and announce the result in the live region;
 *  - keep the address bar in sync (pushState for tabs/pages, replaceState while
 *    typing so every keystroke does not fill the history);
 *  - a failed request falls back to a normal navigation.
 *
 * The script lives in the theme (`js/`, outside the generated `assets/` copy).
 * Its `data-faq-*` hooks are separate from the layout demo module
 * (initFaqPage, which targets `data-faq-page`), so the two never collide.
 */
(function () {
	"use strict";

	var SEARCH_DELAY = 300;

	if (!("fetch" in window) || !("DOMParser" in window) || !("URL" in window) || !("pushState" in window.history)) {
		return;
	}

	var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

	document.querySelectorAll("[data-faq-block]").forEach(function (root) {
		var form = root.querySelector("[data-faq-form]");
		var search = root.querySelector("[data-faq-search]");
		var tabs = root.querySelector("[data-faq-tabs]");
		var list = root.querySelector("[data-faq-list]");
		var empty = root.querySelector("[data-faq-empty]");
		var pagination = root.querySelector("[data-faq-pagination]");
		var live = root.querySelector("[data-faq-live]");

		if (!tabs || !list || !pagination) {
			return;
		}

		var busy = false;
		var requestId = 0;
		var searchTimer = 0;

		function announce() {
			if (!live) {
				return;
			}

			var found = parseInt(list.getAttribute("data-faq-found"), 10) || 0;
			var pages = parseInt(list.getAttribute("data-faq-pages"), 10) || 1;
			var current = pagination.querySelector("[aria-current=\"page\"]");
			var page = current ? parseInt(current.textContent, 10) : 1;

			live.textContent = found
				? found + (found === 1 ? " question shown" : " questions shown") +
					", page " + page + " of " + pages + "."
				: "No questions match the search.";
		}

		function scrollToList() {
			tabs.scrollIntoView({
				block: "start",
				behavior: "instant"
			});
		}

		// The home FAQ module binds the questions that exist on page load; the
		// questions that arrive with a swap need their own handler. One answer
		// stays open, matching the module behaviour.
		function bindAccordion(scope) {
			scope.querySelectorAll(".faq__question").forEach(function (question) {
				if (question.hasAttribute("data-faq-bound")) {
					return;
				}

				question.setAttribute("data-faq-bound", "1");

				question.addEventListener("click", function () {
					var item = question.closest(".faq__item");

					if (!item) {
						return;
					}

					var isOpen = !item.classList.contains("is-open");

					list.querySelectorAll(".faq__item.is-open").forEach(function (other) {
						if (other === item) {
							return;
						}

						other.classList.remove("is-open");

						var otherQuestion = other.querySelector(".faq__question");

						if (otherQuestion) {
							otherQuestion.setAttribute("aria-expanded", "false");
						}
					});

					item.classList.toggle("is-open", isOpen);
					question.setAttribute("aria-expanded", isOpen ? "true" : "false");
				});
			});
		}

		function apply(doc) {
			var nextList = doc.querySelector("[data-faq-list]");
			var nextTabs = doc.querySelector("[data-faq-tabs]");
			var nextPagination = doc.querySelector("[data-faq-pagination]");
			var nextEmpty = doc.querySelector("[data-faq-empty]");

			if (!nextList || !nextTabs || !nextPagination) {
				return false;
			}

			list.innerHTML = nextList.innerHTML;
			list.setAttribute("data-faq-found", nextList.getAttribute("data-faq-found") || "0");
			list.setAttribute("data-faq-pages", nextList.getAttribute("data-faq-pages") || "1");

			tabs.innerHTML = nextTabs.innerHTML;

			pagination.innerHTML = nextPagination.innerHTML;
			pagination.hidden = nextPagination.hasAttribute("hidden");

			if (empty && nextEmpty) {
				if (nextEmpty.hasAttribute("hidden")) {
					empty.setAttribute("hidden", "");
				} else {
					empty.removeAttribute("hidden");
				}
			}

			bindAccordion(list);

			list.setAttribute("tabindex", "-1");

			return true;
		}

		// Keep the hidden topic field of the search form in sync with the URL, so
		// submitting the form by hand after a topic swap filters the right term.
		function syncTopicField() {
			if (!form) {
				return;
			}

			var topic = new URL(window.location.href).searchParams.get("faq_topic");
			var hidden = form.querySelector("input[name=\"faq_topic\"]");

			if (topic) {
				if (!hidden) {
					hidden = document.createElement("input");
					hidden.type = "hidden";
					hidden.name = "faq_topic";
					form.append(hidden);
				}

				hidden.value = topic;
			} else if (hidden) {
				hidden.remove();
			}
		}

		// The search field is not swapped, so it is synced from the URL after a
		// history move (back/forward) or a successful search request.
		function syncSearchInput() {
			if (!search) {
				return;
			}

			var value = new URL(window.location.href).searchParams.get("faq_search") || "";

			if (search.value !== value) {
				search.value = value;
			}
		}

		// URL of the current list with the search field applied and pagination reset.
		function searchUrl() {
			var url = new URL(window.location.href);
			var value = search ? search.value.trim() : "";

			if (value) {
				url.searchParams.set("faq_search", value);
			} else {
				url.searchParams.delete("faq_search");
			}

			url.searchParams.delete("faq_page");
			url.hash = "faq";

			return url.toString();
		}

		function load(url, options) {
			options = options || {};

			var id = ++requestId;

			busy = true;
			list.setAttribute("aria-busy", "true");

			fetch(url, {
				credentials: "same-origin",
				headers: { "X-Requested-With": "XMLHttpRequest" }
			})
				.then(function (response) {
					if (!response.ok) {
						throw new Error("FAQ request failed");
					}

					return response.text();
				})
				.then(function (html) {
					if (id !== requestId) {
						return;
					}

					var doc = new DOMParser().parseFromString(html, "text/html");

					if (!apply(doc)) {
						window.location.assign(url);
						return;
					}

					if (options.push) {
						window.history.pushState({ faqPage: true }, "", url);
					} else if (options.replace) {
						window.history.replaceState({ faqPage: true }, "", url);
					}

					syncTopicField();
					syncSearchInput();

					if (options.keepFocus) {
						list.focus({ preventScroll: true });
					}

					if (options.scroll !== false) {
						scrollToList();
					}

					announce();
					busy = false;
				})
				.catch(function () {
					if (id !== requestId) {
						return;
					}

					busy = false;
					window.location.assign(url);
				})
				.finally(() => {
					list.removeAttribute("aria-busy");
				});
		}

		root.addEventListener("click", function (event) {
			var link = event.target.closest("a");

			if (!link || (!tabs.contains(link) && !pagination.contains(link))) {
				return;
			}

			if (event.defaultPrevented || event.button !== 0 || event.metaKey ||
				event.ctrlKey || event.shiftKey || event.altKey) {
				return;
			}

			if (link.target && link.target !== "_self") {
				return;
			}

			event.preventDefault();

			if (busy) {
				return;
			}

			load(link.href, { push: true, keepFocus: true });
		});

		if (search && form) {
			search.addEventListener("input", function () {
				window.clearTimeout(searchTimer);
				searchTimer = window.setTimeout(function () {
					load(searchUrl(), { replace: true, keepFocus: false, scroll: false });
				}, SEARCH_DELAY);
			});

			// Enter in the field keeps the in-place behaviour instead of reloading.
			form.addEventListener("submit", function (event) {
				event.preventDefault();
				window.clearTimeout(searchTimer);
				load(searchUrl(), { replace: true, keepFocus: false, scroll: false });
			});
		}

		// Back and forward: re-render from the restored URL instead of leaving the
		// previous results under a new address.
		window.addEventListener("popstate", function () {
			load(window.location.href, {});
		});
	});
})();
