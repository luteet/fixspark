/**
 * Editor token reference.
 *
 * Mounts a "Tokens" button into the block editor header settings area and opens
 * a searchable list of content tokens. Clicking an entry copies the token.
 *
 * The header is rendered by React, so the button is re-mounted whenever the
 * header is replaced. Data comes from fixsparkTokens (includes/editor-tokens.php).
 */
(function () {
	'use strict';

	var config = window.fixsparkTokens;

	if (!config || !Array.isArray(config.groups)) {
		return;
	}

	var HEADER_SELECTOR = '.editor-header__settings';
	var BUTTON_SELECTOR = '.fstk-tokens__button';
	var buttonStrings = config.button || {};
	var strings = config.panel || {};

	var button = null;
	var panel = null;
	var searchInput = null;
	var emptyNote = null;
	var observer = null;
	var frame = null;
	var outsideHandler = null;
	var escapeHandler = null;

	function requestFrame(callback) {
		if (typeof window.requestAnimationFrame === 'function') {
			return window.requestAnimationFrame(callback);
		}

		return window.setTimeout(callback, 16);
	}

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}

		return new Promise(function (resolve, reject) {
			var field = document.createElement('textarea');

			field.value = text;
			field.setAttribute('readonly', '');
			field.style.position = 'fixed';
			field.style.top = '-1000px';
			field.style.opacity = '0';

			document.body.appendChild(field);
			field.select();

			var copied = false;

			try {
				copied = document.execCommand('copy');
			} catch (error) {
				copied = false;
			}

			document.body.removeChild(field);

			if (copied) {
				resolve();
			} else {
				reject(new Error('Copy failed'));
			}
		});
	}

	function flashStatus(node, className) {
		node.classList.add(className);

		window.clearTimeout(node.fstkTimer);
		node.fstkTimer = window.setTimeout(function () {
			node.classList.remove(className);
		}, 1200);
	}

	function createRow(item) {
		var row = document.createElement('li');
		row.className = 'fstk-tokens__row';

		var entry = document.createElement('button');
		entry.type = 'button';
		entry.className = 'fstk-tokens__item';
		entry.title = item.token;

		var code = document.createElement('code');
		code.className = 'fstk-tokens__code';
		code.textContent = item.token;
		entry.appendChild(code);

		var meta = document.createElement('span');
		meta.className = 'fstk-tokens__meta';

		var label = document.createElement('span');
		label.className = 'fstk-tokens__label';
		label.textContent = item.label || '';
		meta.appendChild(label);

		if (item.value) {
			var value = document.createElement('span');
			value.className = 'fstk-tokens__value';
			value.textContent = item.value;
			meta.appendChild(value);
		}

		entry.appendChild(meta);

		var status = document.createElement('span');
		status.className = 'fstk-tokens__status';
		entry.appendChild(status);

		entry.addEventListener('click', function () {
			copyText(item.token).then(function () {
				status.textContent = strings.copied || 'Copied';
				flashStatus(entry, 'is-copied');
			}, function () {
				status.textContent = strings.failed || 'Copy failed';
				flashStatus(entry, 'is-error');
			});
		});

		row.appendChild(entry);

		return row;
	}

	function filterRows() {
		if (!panel || !searchInput) {
			return;
		}

		var query = searchInput.value.trim().toLowerCase();
		var sections = panel.querySelectorAll('.fstk-tokens__group');
		var visible = 0;

		Array.prototype.forEach.call(sections, function (section) {
			var rows = section.querySelectorAll('.fstk-tokens__row');
			var matches = 0;

			Array.prototype.forEach.call(rows, function (row) {
				var hit = query === '' || row.textContent.toLowerCase().indexOf(query) !== -1;

				row.hidden = !hit;

				if (hit) {
					matches += 1;
				}
			});

			section.hidden = matches === 0;
			visible += matches;
		});

		if (emptyNote) {
			emptyNote.hidden = visible > 0;
		}
	}

	function positionPanel() {
		if (!panel || panel.hidden || !button) {
			return;
		}

		var anchor = button.getBoundingClientRect();

		panel.style.top = '0px';
		panel.style.right = '0px';

		var size = panel.getBoundingClientRect();
		var top = anchor.bottom + 8;

		if (top + size.height > window.innerHeight - 8) {
			top = Math.max(8, anchor.top - size.height - 8);
		}

		panel.style.top = top + 'px';
		panel.style.right = Math.max(8, window.innerWidth - anchor.right) + 'px';
	}

	function closePanel() {
		if (!panel || panel.hidden) {
			return;
		}

		panel.hidden = true;

		if (button) {
			button.setAttribute('aria-expanded', 'false');
		}

		document.removeEventListener('mousedown', outsideHandler, true);
		document.removeEventListener('keydown', escapeHandler, true);
		window.removeEventListener('resize', positionPanel);
		window.removeEventListener('scroll', positionPanel, true);
	}

	function openPanel() {
		if (!panel) {
			panel = createPanel();
			positionPanel();

			outsideHandler = function (event) {
				if (panel.contains(event.target)) {
					return;
				}

				if (button && button.contains(event.target)) {
					return;
				}

				closePanel();
			};

			escapeHandler = function (event) {
				if (event.key !== 'Escape') {
					return;
				}

				event.stopPropagation();
				closePanel();

				if (button) {
					button.focus();
				}
			};
		}

		panel.hidden = false;

		if (button) {
			button.setAttribute('aria-expanded', 'true');
		}

		if (searchInput) {
			searchInput.value = '';
		}

		filterRows();
		positionPanel();

		document.addEventListener('mousedown', outsideHandler, true);
		document.addEventListener('keydown', escapeHandler, true);
		window.addEventListener('resize', positionPanel);
		window.addEventListener('scroll', positionPanel, true);

		if (searchInput) {
			searchInput.focus();
		}
	}

	function createPanel() {
		var root = document.createElement('div');
		root.className = 'fstk-tokens__panel';
		root.setAttribute('role', 'dialog');
		root.setAttribute('aria-label', strings.title || 'Content tokens');
		root.hidden = true;

		var head = document.createElement('div');
		head.className = 'fstk-tokens__head';

		var title = document.createElement('span');
		title.className = 'fstk-tokens__title';
		title.textContent = strings.title || 'Content tokens';
		head.appendChild(title);

		var close = document.createElement('button');
		close.type = 'button';
		close.className = 'fstk-tokens__close';
		close.setAttribute('aria-label', strings.title || 'Close');
		close.innerHTML = '<span aria-hidden="true">&times;</span>';
		close.addEventListener('click', closePanel);
		head.appendChild(close);

		root.appendChild(head);

		searchInput = document.createElement('input');
		searchInput.type = 'search';
		searchInput.className = 'fstk-tokens__search';
		searchInput.placeholder = strings.search || 'Search tokens…';
		searchInput.setAttribute('aria-label', strings.search || 'Search tokens');
		searchInput.addEventListener('input', filterRows);
		root.appendChild(searchInput);

		var body = document.createElement('div');
		body.className = 'fstk-tokens__body';

		config.groups.forEach(function (group) {
			if (!group || !group.items || !group.items.length) {
				return;
			}

			var section = document.createElement('div');
			section.className = 'fstk-tokens__group';

			var heading = document.createElement('div');
			heading.className = 'fstk-tokens__group-title';
			heading.textContent = group.label || '';
			section.appendChild(heading);

			var list = document.createElement('ul');
			list.className = 'fstk-tokens__list';

			group.items.forEach(function (item) {
				list.appendChild(createRow(item));
			});

			section.appendChild(list);
			body.appendChild(section);
		});

		emptyNote = document.createElement('p');
		emptyNote.className = 'fstk-tokens__empty';
		emptyNote.textContent = strings.empty || 'No tokens found.';
		emptyNote.hidden = true;
		body.appendChild(emptyNote);

		root.appendChild(body);

		if (strings.hint) {
			var hint = document.createElement('p');
			hint.className = 'fstk-tokens__hint';
			hint.textContent = strings.hint;
			root.appendChild(hint);
		}

		document.body.appendChild(root);

		return root;
	}

	function createButton() {
		var node = document.createElement('button');

		node.type = 'button';
		node.className = 'components-button is-secondary is-compact fstk-tokens__button';
		node.setAttribute('aria-label', buttonStrings.title || buttonStrings.label || 'Tokens');
		node.setAttribute('aria-expanded', 'false');
		node.title = buttonStrings.title || '';

		var icon = document.createElement('span');
		icon.className = 'fstk-tokens__button-icon';
		icon.setAttribute('aria-hidden', 'true');
		icon.textContent = '[[ ]]';
		node.appendChild(icon);

		var label = document.createElement('span');
		label.className = 'fstk-tokens__button-text';
		label.textContent = buttonStrings.label || 'Tokens';
		node.appendChild(label);

		node.addEventListener('click', function (event) {
			event.preventDefault();

			if (panel && !panel.hidden) {
				closePanel();
			} else {
				openPanel();
			}
		});

		return node;
	}

	function mountButton() {
		var header = document.querySelector(HEADER_SELECTOR);

		if (!header) {
			return;
		}

		var existing = header.querySelector(BUTTON_SELECTOR);

		if (existing) {
			button = existing;
			return;
		}

		button = createButton();

		// Keep the button next to the options menu instead of past it.
		if (header.lastElementChild) {
			header.insertBefore(button, header.lastElementChild);
		} else {
			header.appendChild(button);
		}

		if (panel && !panel.hidden) {
			positionPanel();
		}
	}

	function boot() {
		mountButton();

		if (observer) {
			return;
		}

		observer = new MutationObserver(function () {
			if (frame) {
				return;
			}

			frame = requestFrame(function () {
				frame = null;
				mountButton();
			});
		});

		observer.observe(document.body, {
			childList: true,
			subtree: true,
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
