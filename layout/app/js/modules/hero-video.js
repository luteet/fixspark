/**
 * Hero background video.
 *
 * The clip is heavy (2 MB for 720p, 1.3 MB for 540p), so it must never compete
 * with the first paint: the markup ships `preload="none"` and keeps the real
 * URLs in `data-src`. Sources are attached and playback starts only after the
 * page load event, and only when the device/browser actually wants it (motion
 * allowed, no data saver, fast enough connection). The poster stays visible
 * otherwise.
 *
 * Each <source> is filled in so the browser can pick the one matching its
 * `media` attribute; the small viewport source comes first in the markup.
 */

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

		video.load();
		video.setAttribute("autoplay", "");

		const playback = video.play();

		if (playback && typeof playback.catch === "function") {
			playback.catch(() => {
				// Autoplay refused (e.g. power-saving mode) — the poster remains, no error needed.
			});
		}
	};

	if (document.readyState === "complete") {
		start();
	} else {
		window.addEventListener("load", start, { once: true });
	}
}
