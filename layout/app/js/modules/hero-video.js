/**
 * Hero background video.
 *
 * The clip is heavy (2 MB for 720p, 1.3 MB for 540p), so it must never compete
 * with the first paint: the markup ships `preload="none"`, keeps the real URLs
 * in `data-src`, and renders a static poster (<img class="hero__poster">) as the
 * first thing the browser paints.
 *
 * The video is attached only after the page load event plus a short delay, so
 * the still image stays the LCP candidate and the media request does not eat
 * bandwidth during the critical window. Playback is skipped entirely when the
 * device/browser does not want it (motion allowed, no data saver, fast enough
 * connection) — then the poster simply remains.
 *
 * Each <source> is filled in so the browser can pick the one matching its
 * `media` attribute; the small viewport source comes first in the markup.
 */

const START_DELAY = 3000;
const SLOW_CONNECTIONS = /(^|-)2g$/;

export function initHeroVideo() {
	const video = document.querySelector(".hero__background");

	if (!video) {
		return;
	}

	const sources = video.querySelectorAll("source[data-src]");
	const connection = navigator.connection || {};
	const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
	const isSlow = SLOW_CONNECTIONS.test(connection.effectiveType || "");

	if (!sources.length || prefersReducedMotion || connection.saveData || isSlow) {
		return;
	}

	const start = () => {
		sources.forEach((source) => {
			if (!source.hasAttribute("src")) {
				source.setAttribute("src", source.getAttribute("data-src"));
			}
		});

		video.addEventListener(
			"playing",
			() => {
				const poster = document.querySelector(".hero__poster");

				if (poster) {
					poster.classList.add("is-hidden");
				}
			},
			{ once: true }
		);

		video.load();
		video.setAttribute("autoplay", "");

		const playback = video.play();

		if (playback && typeof playback.catch === "function") {
			playback.catch(() => {
				// Autoplay refused (e.g. power-saving mode) — the poster remains, no error needed.
			});
		}
	};

	window.addEventListener(
		"load",
		() => {
			window.setTimeout(start, START_DELAY);
		},
		{ once: true }
	);
}
