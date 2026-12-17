/* Sammenligningstabell admin: cell editor, status dots, small rich text editor, copy and delete. */
(function () {
	'use strict';

	var cfg = window.SMT_ADMIN || { types: {}, strings: {} };
	var S = cfg.strings;
	var TYPES = ['check', 'cross', 'addon', 'text', 'empty'];

	var seq = 0;
	function uid() {
		seq++;
		return 'l' + Math.random().toString(36).slice(2, 10) + seq;
	}

	function fire(el, name) {
		el.dispatchEvent(new Event(name, { bubbles: true }));
	}

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') {
				node.textContent = attrs[k];
			} else if (attrs[k] !== null && attrs[k] !== undefined) {
				node.setAttribute(k, attrs[k]);
			}
		});
		(children || []).forEach(function (c) {
			node.appendChild(c);
		});
		return node;
	}

	/* ---------- levels ---------- */

	function levelsCard() {
		return document.getElementById('smt-levels');
	}

	function ensureLevelIds() {
		var card = levelsCard();
		if (!card) {
			return;
		}
		var inputs = card.querySelectorAll('.smtui-repeater__list [data-field="id"]');
		for (var i = 0; i < inputs.length; i++) {
			if (!inputs[i].value) {
				inputs[i].value = uid();
				fire(inputs[i], 'input');
			}
		}
	}

	function ensureRowIds() {
		var card = document.getElementById('smt-rows');
		if (!card) {
			return;
		}
		var inputs = card.querySelectorAll('.smtui-repeater__list [data-field="id"]');
		for (var i = 0; i < inputs.length; i++) {
			if (!inputs[i].value) {
				inputs[i].value = 'r' + uid().slice(1);
				fire(inputs[i], 'input');
			}
		}
	}

	function levels() {
		var card = levelsCard();
		var out = [];
		if (!card) {
			return out;
		}
		var rows = card.querySelectorAll('.smtui-repeater__list > [data-field-row]');
		for (var i = 0; i < rows.length; i++) {
			var id = rows[i].querySelector('[data-field="id"]');
			var label = rows[i].querySelector('[data-field="label"]');
			if (id && id.value) {
				out.push({ id: id.value, label: label && label.value ? label.value : (S.newLevel || 'Level') });
			}
		}
		return out;
	}

	/* ---------- cells ---------- */

	function readCells(box) {
		var input = box.querySelector('input[data-field="cells"]');
		try {
			var parsed = JSON.parse(input.value || '{}');
			return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
		} catch (e) {
			return {};
		}
	}

	function writeCells(box, data) {
		var input = box.querySelector('input[data-field="cells"]');
		var next = JSON.stringify(data);
		if (input.value !== next) {
			input.value = next;
			fire(input, 'input');
		}
	}

	var ICON = {
		check: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
		cross: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
		addon: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>',
		text: '<span aria-hidden="true">T</span>',
		empty: '<span aria-hidden="true">–</span>'
	};

	function typeLabel(type) {
		return cfg.types[type] || type;
	}

	function renderRow(row) {
		var box = row.querySelector('[data-smt="cells"]');
		if (!box) {
			return;
		}
		var list = levels();
		var data = readCells(box);

		// Dots in the row head.
		var titles = row.querySelector('.smtui-repeater-row__titles');
		var dots = row.querySelector('.smt-dots');
		if (titles && !dots) {
			dots = el('span', { 'class': 'smt-dots' });
			row.querySelector('.smtui-repeater-row__head').insertBefore(dots, row.querySelector('.smtui-repeater-row__actions'));
		}
		if (dots) {
			dots.textContent = '';
			list.forEach(function (level) {
				var type = data[level.id] && data[level.id].t ? data[level.id].t : 'empty';
				var dot = el('button', {
					type: 'button',
					'class': 'smt-dot',
					'data-type': type,
					'data-level': level.id,
					title: level.label + ': ' + typeLabel(type),
					'aria-label': level.label + ': ' + typeLabel(type)
				});
				dot.innerHTML = ICON[type];
				dots.appendChild(dot);
			});
		}

		// Editor in the panel.
		var old = box.querySelector('.smt-cells__grid');
		if (old) {
			old.remove();
		}
		if (!list.length) {
			box.appendChild(el('p', { 'class': 'smt-muted smt-cells__grid', text: S.noLevels }));
			return;
		}
		var grid = el('div', { 'class': 'smt-cells__grid' });
		grid.appendChild(el('span', { 'class': 'smt-cells__title', text: S.cells }));
		list.forEach(function (level) {
			var cell = data[level.id] || { t: 'empty', v: '' };
			var selectId = 'smt-c-' + uid();
			var line = el('div', { 'class': 'smt-cells__line', 'data-level': level.id });
			line.appendChild(el('label', { 'class': 'smt-cells__level', 'for': selectId, text: level.label }));
			var select = el('select', { 'class': 'smtui-select', id: selectId, 'data-cell-type': '' });
			TYPES.forEach(function (t) {
				var opt = el('option', { value: t, text: typeLabel(t) });
				if (t === cell.t) {
					opt.selected = true;
				}
				select.appendChild(opt);
			});
			var text = el('input', {
				type: 'text',
				'class': 'smtui-input',
				'data-cell-value': '',
				value: cell.v || '',
				placeholder: cell.t === 'addon' ? S.addonHint : S.valueHint,
				'aria-label': level.label + ' – ' + S.value
			});
			text.hidden = !(cell.t === 'text' || cell.t === 'addon');
			line.appendChild(select);
			line.appendChild(text);
			grid.appendChild(line);
		});
		box.appendChild(grid);
	}

	function collectFromGrid(box) {
		var data = readCells(box);
		var lines = box.querySelectorAll('.smt-cells__line');
		for (var i = 0; i < lines.length; i++) {
			var id = lines[i].getAttribute('data-level');
			var type = lines[i].querySelector('[data-cell-type]').value;
			data[id] = { t: type, v: lines[i].querySelector('[data-cell-value]').value };
		}
		return data;
	}

	function renderAll() {
		ensureLevelIds();
		ensureRowIds();
		var rows = document.querySelectorAll('#smt-rows .smtui-repeater__list > [data-field-row]');
		for (var i = 0; i < rows.length; i++) {
			renderRow(rows[i]);
		}
	}

	var pending = false;
	function scheduleRender() {
		if (pending) {
			return;
		}
		pending = true;
		window.requestAnimationFrame(function () {
			pending = false;
			renderAll();
		});
	}

	document.addEventListener('change', function (event) {
		var select = event.target.closest && event.target.closest('[data-cell-type]');
		if (select) {
			var box = select.closest('[data-smt="cells"]');
			var line = select.closest('.smt-cells__line');
			var text = line.querySelector('[data-cell-value]');
			text.hidden = !(select.value === 'text' || select.value === 'addon');
			text.placeholder = select.value === 'addon' ? S.addonHint : S.valueHint;
			writeCells(box, collectFromGrid(box));
			renderRowDots(box.closest('[data-field-row]'));
		}
	});

	document.addEventListener('input', function (event) {
		var target = event.target;
		if (target.closest && target.closest('[data-cell-value]') === target) {
			var box = target.closest('[data-smt="cells"]');
			writeCells(box, collectFromGrid(box));
			return;
		}
		// A level was renamed: refresh names in every row.
		if (target.closest && levelsCard() && levelsCard().contains(target)) {
			scheduleRender();
		}
	});

	function renderRowDots(row) {
		var box = row.querySelector('[data-smt="cells"]');
		var data = readCells(box);
		var dots = row.querySelectorAll('.smt-dot');
		for (var i = 0; i < dots.length; i++) {
			var level = dots[i].getAttribute('data-level');
			var type = data[level] && data[level].t ? data[level].t : 'empty';
			dots[i].setAttribute('data-type', type);
			dots[i].innerHTML = ICON[type];
			var name = dots[i].getAttribute('aria-label').split(':')[0];
			dots[i].setAttribute('aria-label', name + ': ' + typeLabel(type));
			dots[i].setAttribute('title', name + ': ' + typeLabel(type));
		}
	}

	document.addEventListener('click', function (event) {
		var dot = event.target.closest && event.target.closest('.smt-dot');
		if (dot) {
			var row = dot.closest('[data-field-row]');
			var box = row.querySelector('[data-smt="cells"]');
			var data = collectFromGrid(box);
			var id = dot.getAttribute('data-level');
			var cur = data[id] || { t: 'empty', v: '' };
			var next = TYPES[(TYPES.indexOf(cur.t) + 1) % TYPES.length];
			data[id] = { t: next, v: cur.v || '' };
			writeCells(box, data);
			renderRow(row);
			return;
		}

		var copy = event.target.closest && event.target.closest('[data-smt-copy]');
		if (copy) {
			var value = copy.getAttribute('data-smt-copy');
			var done = function () {
				if (window.Smtui && window.Smtui.toast) {
					window.Smtui.toast(S.copied, { type: 'success' });
				}
			};
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(value).then(done);
			} else {
				var area = el('textarea', {});
				area.value = value;
				document.body.appendChild(area);
				area.select();
				document.execCommand('copy');
				area.remove();
				done();
			}
		}
	});

	document.addEventListener('smtui:confirm', function (event) {
		var url = event.target && event.target.getAttribute && event.target.getAttribute('data-smt-delete-url');
		if (url) {
			window.location.href = url;
		}
	});

	/* ---------- rich text ---------- */

	var ALLOWED = { B: 1, STRONG: 1, I: 1, EM: 1, A: 1, UL: 1, OL: 1, LI: 1, P: 1, BR: 1 };

	// Keep only simple formatting. The server runs wp_kses_post() as well.
	function clean(html) {
		var doc = document.implementation.createHTMLDocument('');
		doc.body.innerHTML = html;
		(function walk(node) {
			Array.prototype.slice.call(node.childNodes).forEach(function (child) {
				if (child.nodeType === 8) {
					child.remove();
				} else if (child.nodeType === 1) {
					walk(child);
					if (!ALLOWED[child.tagName]) {
						while (child.firstChild) {
							node.insertBefore(child.firstChild, child);
						}
						child.remove();
					} else {
						Array.prototype.slice.call(child.attributes).forEach(function (attr) {
							var keep = child.tagName === 'A' && (attr.name === 'href' || attr.name === 'target' || attr.name === 'rel');
							if (!keep) {
								child.removeAttribute(attr.name);
							}
						});
						if (child.tagName === 'A' && /^\s*javascript:/i.test(child.getAttribute('href') || '')) {
							child.removeAttribute('href');
						}
					}
				}
			});
		}(doc.body));
		return doc.body.innerHTML;
	}

	function initRich(root) {
		// A JS property, not an attribute: the save bar's reset clones the DOM and clones copy attributes.
		if (root.smtReady) {
			return;
		}
		root.smtReady = true;
		var area = root.querySelector('.smt-rich__area');
		var field = root.querySelector('textarea[data-field="description"]');
		var bar = root.querySelector('.smt-rich__toolbar');
		// Set here: wp_kses in the PHP output strips contenteditable.
		area.setAttribute('contenteditable', 'true');
		area.innerHTML = clean(field.value);
		bar.textContent = '';

		var buttons = [
			{ cmd: 'bold', label: S.bold, html: '<b>B</b>' },
			{ cmd: 'italic', label: S.italic, html: '<i>I</i>' },
			{ cmd: 'insertUnorderedList', label: S.list, html: '&bull;&nbsp;&mdash;' },
			{ cmd: 'link', label: S.link, html: '&#128279;' }
		];
		buttons.forEach(function (b) {
			var btn = el('button', { type: 'button', 'class': 'smt-rich__btn', 'aria-label': b.label, title: b.label });
			btn.innerHTML = b.html;
			btn.addEventListener('mousedown', function (e) {
				e.preventDefault();
			});
			btn.addEventListener('click', function () {
				area.focus();
				if (b.cmd === 'link') {
					var url = window.prompt(S.linkPrompt, 'https://');
					if (url) {
						document.execCommand('createLink', false, url);
					}
				} else {
					document.execCommand(b.cmd, false, null);
				}
				sync();
			});
			bar.appendChild(btn);
		});

		function sync() {
			var value = area.innerHTML;
			if (value === '<br>') {
				value = '';
			}
			if (field.value !== value) {
				field.value = value;
				fire(field, 'input');
			}
		}
		area.addEventListener('input', sync);
		area.addEventListener('blur', function () {
			area.innerHTML = clean(area.innerHTML);
			sync();
		});
		area.addEventListener('paste', function (e) {
			e.preventDefault();
			var html = (e.clipboardData || window.clipboardData).getData('text/html');
			var text = (e.clipboardData || window.clipboardData).getData('text/plain');
			document.execCommand('insertHTML', false, html ? clean(html) : text.replace(/</g, '&lt;'));
		});
		root.addEventListener('smtui:reset', function () {
			area.innerHTML = clean(field.value);
		});
	}

	function scan() {
		var rich = document.querySelectorAll('[data-smt="rich"]');
		for (var i = 0; i < rich.length; i++) {
			initRich(rich[i]);
		}
		renderAll();
	}

	/* ---------- keep the sidebar in step with a saved table ---------- */

	document.addEventListener('smtui:saved', function (event) {
		var editor = document.querySelector('[data-smt="editor"]');
		if (!editor) {
			return;
		}
		var current = document.querySelector('.smtui-nav-menu [aria-current="page"]');
		var title = document.querySelector('input[data-field="title"]');
		if (current && title) {
			var text = current.querySelector('.smtui-nav-menu__text');
			if (text) {
				text.textContent = title.value;
			}
			var badge = current.querySelector('.smtui-badge');
			if (badge) {
				badge.textContent = String(document.querySelectorAll('#smt-rows .smtui-repeater__list > [data-field-row]').length);
			}
		}
	});

	document.addEventListener('smtui:init', function () { setTimeout(scan, 0); });
	document.addEventListener('smtui:reset', function () { setTimeout(scan, 0); });
	document.addEventListener('smtui:change', scheduleRender);
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', scan);
	} else {
		scan();
	}
}());
