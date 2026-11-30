/**
 * Block editor link opener.
 *
 * Links inside block previews must keep working, but following them inside the
 * editor canvas would replace the post with the target page. The script opens
 * canvas links in a new browser tab instead of navigating the iframe. It never
 * changes the rendered markup.
 *
 * The block editor renders the canvas in a same-origin iframe, so listeners are
 * attached to every canvas document and re-attached when the iframe reloads or
 * is replaced (device type and resolution switches). Non-iframed editors are
 * covered by a listener on the block list.
 */
(function () {
	'use strict';

	if (!window.wp || !window.wp.domReady) {
		return;
	}

	var BOUND_FLAG = '__fixsparkLinksBound';
	var CANVAS_SELECTOR = '.block-editor-block-list__layout';

	function openLink(event) {
		var target = event.target;
		var link = null;
		var href = '';

		if (!target || !target.closest) {
			return;
		}

		link = target.closest('a[href]');

		if (!link) {
			return;
		}

		href = link.getAttribute('href') || '';

		// In-page anchors only scroll the canvas, keep them as they are.
		if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
			return;
		}

		event.preventDefault();

		window.open(link.href, '_blank', 'noopener,noreferrer');
	}

	function onKeyDown(event) {
		if (event.key !== 'Enter') {
			return;
		}

		openLink(event);
	}

	function bindDocument(doc) {
		if (!doc || doc[BOUND_FLAG]) {
			return;
		}

		doc[BOUND_FLAG] = true;

		doc.addEventListener('click', openLink, true);
		doc.addEventListener('auxclick', openLink, true);
		doc.addEventListener('keydown', onKeyDown, true);
	}

	function isCanvasDocument(doc) {
		if (!doc || !doc.body) {
			return false;
		}

		return !!(
			doc.querySelector(CANVAS_SELECTOR) ||
			doc.querySelector('.is-root-container, [data-block]')
		);
	}

	function bindFrameDocument(iframe) {
		var doc = null;

		try {
			doc = iframe.contentDocument;
		} catch (error) {
			return; // Cross-origin iframe, nothing to bind.
		}

		if (isCanvasDocument(doc)) {
			bindDocument(doc);
		}
	}

	function bindFrame(iframe) {
		// The document may still be empty when the iframe is inserted, so the
		// load listener is bound no matter what it contains right now.
		bindFrameDocument(iframe);

		if (iframe.fixsparkLinksBound) {
			return;
		}

		iframe.fixsparkLinksBound = true;
		iframe.addEventListener('load', function () {
			bindFrameDocument(iframe);
		});
	}

	function bindFrames() {
		Array.prototype.forEach.call(document.querySelectorAll('iframe'), bindFrame);
	}

	function observeFrames() {
		var observer = new MutationObserver(bindFrames);

		observer.observe(document.body, {
			childList: true,
			subtree: true
		});
	}

	window.wp.domReady(function () {
		// Non-iframed editor: only links inside the block list are affected.
		document.addEventListener('click', function (event) {
			var target = event.target;

			if (!target || !target.closest || !target.closest(CANVAS_SELECTOR + ' a[href]')) {
				return;
			}

			openLink(event);
		}, true);

		bindFrames();
		observeFrames();
	});
})();
