/* Sammenligningstabell: expandable rows, scroll buttons and the right-edge fade. */
(function () {
	'use strict';

	function init(root) {
		if (root.getAttribute('data-smt-ready')) {
			return;
		}
		root.setAttribute('data-smt-ready', '1');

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
		scroller.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		if (window.ResizeObserver) {
			new ResizeObserver(update).observe(scroller);
		}
		update();
	}

	function scan() {
		var nodes = document.querySelectorAll('[data-smt-table]');
		for (var i = 0; i < nodes.length; i++) {
			init(nodes[i]);
		}
	}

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
