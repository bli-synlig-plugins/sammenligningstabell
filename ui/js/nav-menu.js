/* wpui nav-menu@1.1.0 */
(function () {
	'use strict';

	if (!window.Smtui || !window.Smtui.register) {
		return;
	}

	var reduced = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

	function samePage(link) {
		var href = link.getAttribute('href') || '';
		if (href.charAt(0) === '#') {
			return true;
		}
		return link.hash !== '' && link.origin === window.location.origin && link.pathname === window.location.pathname && link.search === window.location.search;
	}

	function initNavbar(root) {
		var list = root.querySelector('.smtui-nav-menu__list');
		if (!list) {
			return;
		}

		// Marks which edges of the row are cut off; the CSS fades those edges.
		function overflow() {
			var max = list.scrollWidth - list.clientWidth;
			var x = Math.abs(list.scrollLeft);
			var state = [];
			if (max > 2) {
				if (x > 2) {
					state.push('start');
				}
				if (x < max - 2) {
					state.push('end');
				}
			}
			if (state.length) {
				root.setAttribute('data-overflow', state.join(' '));
			} else {
				root.removeAttribute('data-overflow');
			}
		}

		var current = list.querySelector('[aria-current="page"]');
		if (current && list.scrollWidth > list.clientWidth) {
			// Scrolls the row, never the page, so the current link is in view.
			var left = current.offsetLeft - list.offsetLeft;
			list.scrollLeft = Math.max(0, left - (list.clientWidth - current.offsetWidth) / 2);
		}
		list.addEventListener('scroll', overflow, { passive: true });
		if (typeof ResizeObserver === 'function') {
			new ResizeObserver(overflow).observe(list);
		} else {
			window.addEventListener('resize', overflow);
		}
		overflow();
	}

	function initSidebar(root) {
		var toggle = root.querySelector('.smtui-nav-menu__toggle');
		var panel = root.querySelector('.smtui-nav-menu__panel');
		var collapse = root.getAttribute('data-collapse') === 'true' && toggle && panel;
		var mq = window.matchMedia('(max-width: 959px)');
		var currentText = toggle ? toggle.querySelector('.smtui-nav-menu__toggle-current') : null;
		var spy = root.getAttribute('data-scroll-spy') !== 'false';

		function open() {
			return toggle.getAttribute('aria-expanded') === 'true';
		}

		function sync() {
			if (!collapse) {
				return;
			}
			if (mq.matches) {
				toggle.hidden = false;
				panel.hidden = !open();
				root.setAttribute('data-collapsed', open() ? 'false' : 'true');
			} else {
				toggle.hidden = true;
				panel.hidden = false;
				root.removeAttribute('data-collapsed');
			}
		}

		function setOpen(state, focus) {
			toggle.setAttribute('aria-expanded', state ? 'true' : 'false');
			sync();
			if (focus) {
				toggle.focus();
			}
		}

		if (collapse) {
			toggle.addEventListener('click', function () {
				setOpen(!open(), false);
			});
			root.addEventListener('keydown', function (event) {
				if (event.key === 'Escape' && mq.matches && open()) {
					event.preventDefault();
					setOpen(false, true);
				}
			});
			if (mq.addEventListener) {
				mq.addEventListener('change', sync);
			} else if (mq.addListener) {
				mq.addListener(sync);
			}
			sync();
		}

		if (!spy) {
			return;
		}

		// Section links that point at this page, with the element each one scrolls to.
		var sections = [];
		var links = root.querySelectorAll('a[data-anchor]');
		var i;
		for (i = 0; i < links.length; i++) {
			if (!samePage(links[i])) {
				continue;
			}
			var target = document.getElementById(links[i].getAttribute('data-anchor'));
			if (target) {
				target.style.scrollMarginTop = 'calc(var(--smtui-sticky-top, 32px) + 16px)';
				sections.push({ link: links[i], el: target });
			}
		}
		if (!sections.length) {
			return;
		}

		var lockUntil = 0;
		var ticking = false;
		var active = null;
		// The section that was clicked stays current until the reader scrolls on their own. A section near the
		// end of the page may never reach the top, so the scroll position alone would pick the one before it.
		var pinned = null;

		function activate(section) {
			if (section === active) {
				return;
			}
			active = section;
			var j;
			for (j = 0; j < sections.length; j++) {
				if (sections[j] === section) {
					sections[j].link.setAttribute('aria-current', 'location');
				} else if (sections[j].link.getAttribute('aria-current') === 'location') {
					sections[j].link.removeAttribute('aria-current');
				}
			}
			if (currentText && section) {
				var group = section.link.closest('.smtui-nav-menu__group');
				var title = group ? group.querySelector('.smtui-nav-menu__heading') : null;
				var text = section.link.querySelector('.smtui-nav-menu__text');
				var parts = [];
				if (title && title.textContent) {
					parts.push(title.textContent.replace(/\s+/g, ' ').trim());
				}
				if (text) {
					parts.push(text.textContent.trim());
				}
				currentText.textContent = parts.join(' · ');
			}
		}

		function update() {
			ticking = false;
			if (Date.now() < lockUntil) {
				return;
			}
			if (pinned) {
				activate(pinned);
				return;
			}
			var found = sections[0];
			var j;
			for (j = 0; j < sections.length; j++) {
				var margin = parseFloat(window.getComputedStyle(sections[j].el).scrollMarginTop) || 0;
				if (sections[j].el.getBoundingClientRect().top <= margin + 2) {
					found = sections[j];
				}
			}
			// At the bottom the last sections may never reach the top, so the last one wins.
			if (window.innerHeight + window.pageYOffset >= document.documentElement.scrollHeight - 2) {
				found = sections[sections.length - 1];
			}
			activate(found);
		}

		function schedule() {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(update);
			}
		}

		function unpin() {
			pinned = null;
		}

		function go(section, smooth) {
			pinned = section;
			activate(section);
			lockUntil = Date.now() + (smooth ? 900 : 100);
			// window.scrollTo moves only this page. scrollIntoView would also scroll a parent page when this
			// one sits in an iframe.
			var margin = parseFloat(window.getComputedStyle(section.el).scrollMarginTop) || 0;
			window.scrollTo({
				top: Math.max(0, section.el.getBoundingClientRect().top + window.pageYOffset - margin),
				behavior: smooth ? 'smooth' : 'auto'
			});
			if (section.el.tabIndex < 0 && !section.el.hasAttribute('tabindex')) {
				section.el.setAttribute('tabindex', '-1');
			}
			try {
				section.el.focus({ preventScroll: true });
			} catch (e) {
				section.el.focus();
			}
			window.setTimeout(schedule, smooth ? 950 : 150);
		}

		function find(link) {
			var j;
			for (j = 0; j < sections.length; j++) {
				if (sections[j].link === link) {
					return sections[j];
				}
			}
			return null;
		}

		root.addEventListener('click', function (event) {
			var link = event.target.closest ? event.target.closest('a[data-anchor]') : null;
			var section = link ? find(link) : null;
			if (!section || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0) {
				return;
			}
			event.preventDefault();
			go(section, !(reduced && reduced.matches));
			if (window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#' + link.getAttribute('data-anchor'));
			}
			if (collapse && mq.matches && open()) {
				setOpen(false, false);
			}
		});

		window.addEventListener('wheel', unpin, { passive: true });
		window.addEventListener('touchmove', unpin, { passive: true });
		window.addEventListener('keydown', function (event) {
			if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].indexOf(event.key) !== -1 && !event.target.closest('.smtui-nav-menu')) {
				unpin();
			}
		});
		window.addEventListener('scroll', schedule, { passive: true });
		window.addEventListener('resize', schedule);
		window.addEventListener('hashchange', function () {
			var hash = window.location.hash.replace(/^#/, '');
			var j;
			for (j = 0; j < sections.length; j++) {
				if (sections[j].link.getAttribute('data-anchor') === hash) {
					pinned = sections[j];
					activate(sections[j]);
					lockUntil = Date.now() + 900;
					window.setTimeout(schedule, 950);
					return;
				}
			}
		});

		var start = window.location.hash.replace(/^#/, '');
		var first = null;
		for (i = 0; i < sections.length; i++) {
			if (sections[i].link.getAttribute('data-anchor') === start) {
				first = sections[i];
			}
		}
		if (first) {
			pinned = first;
			activate(first);
			lockUntil = Date.now() + 600;
			window.setTimeout(schedule, 700);
		} else {
			update();
		}
	}

	window.Smtui.register('nav-menu', function (root) {
		if (root.getAttribute('data-layout') === 'sidebar') {
			initSidebar(root);
		} else {
			initNavbar(root);
		}
	});
}());
