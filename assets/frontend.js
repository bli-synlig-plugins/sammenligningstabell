/* Sammenligningstabell: expandable rows, scroll buttons and the right-edge fade. */
(function () {
	'use strict';

	// UX Builder re-inserts this script with every preview render: run the setup only once.
	if (window.smtFrontendLoaded) {
		if (typeof window.smtScan === 'function') {
			window.smtScan();
		}
		return;
	}
	window.smtFrontendLoaded = true;

	// Smooth open/close. Skipped for people who prefer reduced motion.
	var reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
	function slide(panel, show) {
		if (panel._smtDone) {
			panel._smtDone();
		}
		if (reduce && reduce.matches) {
			panel.hidden = !show;
			return;
		}
		var done = function () {
			panel.removeEventListener('transitionend', onEnd);
			clearTimeout(timer);
			panel._smtDone = null;
			panel.style.height = '';
			panel.style.overflow = '';
			panel.style.transition = '';
			panel.hidden = !show;
		};
		var onEnd = function (e) {
			if (e.target === panel && e.propertyName === 'height') {
				done();
			}
		};
		var timer;
		panel._smtDone = done;
		panel.style.overflow = 'hidden';
		if (show) {
			panel.hidden = false;
			var h = panel.scrollHeight;
			panel.style.height = '0px';
			panel.offsetHeight; // reflow
			panel.style.transition = 'height .25s ease';
			panel.style.height = h + 'px';
		} else {
			panel.style.height = panel.offsetHeight + 'px';
			panel.offsetHeight;
			panel.style.transition = 'height .22s ease';
			panel.style.height = '0px';
		}
		panel.addEventListener('transitionend', onEnd);
		timer = setTimeout(done, 400);
	}

	// Tabs layout: roving tabindex, arrow keys, Home/End, panels switch with a short fade.
	function initTabs(root) {
		var tabs = [].slice.call(root.querySelectorAll('[role="tab"]'));
		var list = root.querySelector('[role="tablist"]');

		function panelOf(tab) {
			return document.getElementById(tab.getAttribute('aria-controls'));
		}

		function select(tab, focus) {
			tabs.forEach(function (t) {
				var on = t === tab;
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.tabIndex = on ? 0 : -1;
				var panel = panelOf(t);
				if (panel) {
					if (on && panel.hidden) {
						panel.hidden = false;
						if (!(reduce && reduce.matches)) {
							panel.classList.remove('is-entering');
							panel.offsetWidth; // restart the animation
							panel.classList.add('is-entering');
						}
					} else if (!on) {
						panel.hidden = true;
						panel.classList.remove('is-entering');
					}
				}
			});
			if (focus) {
				tab.focus();
			}
			// Keep the chosen tab inside the visible part of a scrolling tab list.
			if (list && list.scrollWidth > list.clientWidth) {
				var left = tab.offsetLeft - 8;
				var right = tab.offsetLeft + tab.offsetWidth + 8;
				if (left < list.scrollLeft) {
					list.scrollLeft = left;
				} else if (right > list.scrollLeft + list.clientWidth) {
					list.scrollLeft = right - list.clientWidth;
				}
			}
		}

		tabs.forEach(function (tab, index) {
			tab.addEventListener('click', function () { select(tab, false); });
			tab.addEventListener('keydown', function (event) {
				var target = null;
				if (event.key === 'ArrowRight') { target = tabs[(index + 1) % tabs.length]; }
				else if (event.key === 'ArrowLeft') { target = tabs[(index - 1 + tabs.length) % tabs.length]; }
				else if (event.key === 'Home') { target = tabs[0]; }
				else if (event.key === 'End') { target = tabs[tabs.length - 1]; }
				if (target) {
					event.preventDefault();
					select(target, true);
				}
			});
		});

		root.addEventListener('click', function (event) {
			var toggle = event.target.closest('.smt-tabs__toggle[aria-controls]');
			if (!toggle || !root.contains(toggle)) {
				return;
			}
			var more = document.getElementById(toggle.getAttribute('aria-controls'));
			if (!more) {
				return;
			}
			var open = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
			slide(more, !open);
		});
	}

	function init(root) {
		if (root.getAttribute('data-smt-ready')) {
			return;
		}
		root.setAttribute('data-smt-ready', '1');

		if (root.hasAttribute('data-smt-tabs')) {
			initTabs(root);
			return;
		}

		var scroller = root.querySelector('[data-smt-scroller]');
		var nav = root.querySelector('[data-smt-nav]');
		var prev = root.querySelector('[data-smt-prev]');
		var next = root.querySelector('[data-smt-next]');
		if (!scroller) {
			return;
		}

		// Expand and collapse rows.
		root.addEventListener('click', function (event) {
			var toggle = event.target.closest('.smt__toggle');
			if (!toggle || !root.contains(toggle)) {
				return;
			}
			var panel = document.getElementById(toggle.getAttribute('aria-controls'));
			if (!panel) {
				return;
			}
			var open = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
			slide(panel, !open);
		});



		function columnWidth() {
			var head = scroller.querySelector('.smt__head');
			return head ? head.getBoundingClientRect().width : 120;
		}

		function update() {
			var max = scroller.scrollWidth - scroller.clientWidth;
			var scrollable = max > 2;
			// The explanation panels follow the visible width, not the full grid.
			root.style.setProperty('--smt-view-w', scroller.clientWidth + 'px');
			var head = scroller.querySelector('.smt__corner');
			root.style.setProperty('--smt-head-h', (head ? head.offsetHeight : 0) + 'px');
			// The label column can be wider than its minimum; snapping must stop right after it.
			root.style.setProperty('--smt-label-px', (head ? head.offsetWidth : 0) + 'px');
			if (nav) {
				nav.hidden = !scrollable;
			}
			root.setAttribute('data-more', scrollable && scroller.scrollLeft < max - 2 ? 'true' : 'false');
			if (prev) {
				prev.disabled = scroller.scrollLeft <= 2;
			}
			if (next) {
				next.disabled = scroller.scrollLeft >= max - 2;
			}
		}

		function step(direction) {
			var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			scroller.scrollBy({ left: direction * columnWidth(), behavior: reduce ? 'auto' : 'smooth' });
		}

		if (prev) {
			prev.addEventListener('click', function () { step(-1); });
		}
		if (next) {
			next.addEventListener('click', function () { step(1); });
		}
		// Sticky header (optional): a clone of the header row that follows the viewport.
		var stickySel = root.getAttribute('data-smt-sticky');
		if (stickySel !== null) {
			setupSticky(root, scroller, prev, next, stickySel);
		}

		scroller.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		if (window.ResizeObserver) {
			new ResizeObserver(update).observe(scroller);
		}
		update();
	}

	// Height that is already taken at the top of the screen: admin bar and fixed/sticky theme header.
	function topOffset(selector) {
		var offset = 0;
		var bar = document.getElementById('wpadminbar');
		if (bar && window.getComputedStyle(bar).position === 'fixed') {
			offset = bar.getBoundingClientRect().bottom;
		}
		var header = null;
		if (selector) {
			try { header = document.querySelector(selector); } catch (e) { header = null; }
		}
		if (header) {
			var pos = window.getComputedStyle(header).position;
			var rect = header.getBoundingClientRect();
			if ((pos === 'fixed' || pos === 'sticky') && rect.bottom > 0) {
				offset = Math.max(offset, rect.bottom);
			}
		}
		return Math.max(0, Math.round(offset));
	}

	function setupSticky(root, scroller, prev, next, selector) {
		var headRow = scroller.querySelector('.smt__row--head');
		var frame = root.querySelector('.smt__frame');
		if (!headRow || !frame) {
			return;
		}
		var wrap = document.createElement('div');
		wrap.className = 'smt__frame smt__sticky';
		wrap.setAttribute('aria-hidden', 'true');
		var grid = document.createElement('div');
		grid.className = 'smt__sticky-grid';
		var cells = headRow.children;
		for (var i = 0; i < cells.length; i++) {
			var copy = cells[i].cloneNode(true);
			copy.removeAttribute('role');
			var sr = copy.querySelectorAll('.smt-sr');
			for (var k = 0; k < sr.length; k++) {
				sr[k].parentNode.removeChild(sr[k]);
			}
			var btns = copy.querySelectorAll('button');
			for (var m = 0; m < btns.length; m++) {
				btns[m].tabIndex = -1;
				btns[m].removeAttribute('data-smt-prev');
				btns[m].removeAttribute('data-smt-next');
			}
			grid.appendChild(copy);
		}
		wrap.appendChild(grid);
		root.insertBefore(wrap, frame);

		var arrows = wrap.querySelectorAll('.smt__arrow');
		var cloneNav = wrap.querySelector('[data-smt-nav]');
		if (cloneNav) {
			cloneNav.removeAttribute('data-smt-nav');
		}
		if (arrows[0] && prev) {
			arrows[0].addEventListener('click', function () { prev.click(); });
		}
		if (arrows[1] && next) {
			arrows[1].addEventListener('click', function () { next.click(); });
		}

		var queued = false;
		function sync() {
			queued = false;
			var offset = topOffset(selector);
			var head = scroller.querySelector('.smt__corner');
			var h = head ? head.offsetHeight : 0;
			root.style.setProperty('--smt-sticky-top', offset + 'px');
			wrap.style.marginBottom = (-h) + 'px';
			wrap.style.height = h + 'px';
			// Column widths are set by the widest cell in each column (rows included), so copy the real
			// widths from the table instead of letting the clone size itself from the header alone.
			var widths = [];
			var total = 0;
			for (var c = 0; c < headRow.children.length; c++) {
				var w = headRow.children[c].getBoundingClientRect().width;
				widths.push(w + 'px');
				total += w;
			}
			var tpl = widths.join(' ');
			if (grid.getAttribute('data-tpl') !== tpl) {
				grid.setAttribute('data-tpl', tpl);
				grid.style.gridTemplateColumns = tpl;
			}
			grid.style.width = total + 'px';
			wrap.style.setProperty('--smt-sl', String(scroller.scrollLeft));
			var origNav = root.querySelector('[data-smt-nav]');
			if (cloneNav && origNav) {
				cloneNav.hidden = origNav.hidden;
			}
			if (arrows[0] && prev) { arrows[0].disabled = prev.disabled; }
			if (arrows[1] && next) { arrows[1].disabled = next.disabled; }
			var rect = root.getBoundingClientRect();
			if (rect.top < offset - 1 && rect.bottom > offset + h) {
				root.setAttribute('data-stuck', '');
			} else {
				root.removeAttribute('data-stuck');
			}
		}
		function queue() {
			if (!queued) {
				queued = true;
				window.requestAnimationFrame(sync);
			}
		}
		window.addEventListener('scroll', queue, { passive: true });
		window.addEventListener('resize', queue);
		// Horizontal position is copied at once, so the clone never lags a frame behind the table.
		scroller.addEventListener('scroll', function () {
			wrap.style.setProperty('--smt-sl', String(scroller.scrollLeft));
			queue();
		}, { passive: true });
		if (window.ResizeObserver) {
			var ro = new ResizeObserver(queue);
			ro.observe(scroller);
			ro.observe(scroller.querySelector('.smt__grid'));
		}
		sync();
	}

	function scan() {
		var nodes = document.querySelectorAll('[data-smt-table]');
		for (var i = 0; i < nodes.length; i++) {
			init(nodes[i]);
		}
	}

	window.smtScan = scan;
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', scan);
	} else {
		scan();
	}
	// UX Builder replaces elements in its preview without a page load.
	document.addEventListener('smt:init', scan);
	if (window.MutationObserver) {
		new MutationObserver(function () { scan(); }).observe(document.documentElement, { childList: true, subtree: true });
	}
}());
