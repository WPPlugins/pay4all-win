/* Pay4All WIN - admin JS
 *
 * Drives the compact field builder (pay4all-shop parity) :
 *   - single language bar at the top drives the label shown in each compact row
 *     and controls which language input is visible inside the Edit panel
 *   - Edit button toggles an inline panel below the row
 *   - « Ajouter un champ » spawns a fresh row from the <script type="text/html">
 *     template, with the type pre-picked from the dropdown
 *   - drag-and-drop reordering via jQuery UI sortable
 *   - click-to-copy for shortcode inputs in the Shortcodes metabox
 */
(function ($) {
	'use strict';

	// ---- Global language switch (Fields metabox) ---------------------
	// Selecting a language updates the compact-row label AND toggles which
	// language input is visible inside every open Edit panel.
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.p4all-win-fields__lang-btn');
		if (!btn) { return; }
		e.preventDefault();
		var wrap = btn.closest('.p4all-win-fields');
		if (!wrap) { return; }
		var lang = btn.getAttribute('data-lang') || '';

		wrap.querySelectorAll('.p4all-win-fields__lang-btn').forEach(function (b) {
			b.classList.toggle('is-active', b === btn);
		});

		// Update the compact-row previews.
		wrap.querySelectorAll('.p4all-win-fields__label-preview').forEach(function (preview) {
			var row = preview.closest('.p4all-win-fields__row');
			if (!row) { return; }
			// Preferred source of truth : the current value of the language
			// input inside the row's Edit panel (kept in sync as the user
			// types). Falls back to the data-labels JSON attribute.
			var input = row.querySelector('.p4all-win-fields__label-input[data-lang="' + lang + '"] .p4all-win-fields__label-field');
			var val   = input ? String(input.value || '') : '';
			if (val === '') {
				try {
					var labels = JSON.parse(preview.getAttribute('data-labels') || '{}');
					val = String(labels[lang] || '');
				} catch (_) {}
			}
			preview.textContent = val || preview.getAttribute('data-fallback') || '';
		});

		// Show only the matching language input inside every panel.
		wrap.querySelectorAll('.p4all-win-fields__label-input').forEach(function (grp) {
			if (grp.getAttribute('data-lang') === lang) {
				grp.hidden = false;
			} else {
				grp.hidden = true;
			}
		});
	});

	// When the merchant types inside a label input, mirror it to the
	// compact-row preview IF the row's active language matches the input's.
	document.addEventListener('input', function (e) {
		var input = e.target.closest('.p4all-win-fields__label-field');
		if (!input) { return; }
		var row = input.closest('.p4all-win-fields__row');
		if (!row) { return; }
		var wrap    = row.closest('.p4all-win-fields');
		var active  = wrap ? (wrap.querySelector('.p4all-win-fields__lang-btn.is-active') || {}) : {};
		var lang    = active.getAttribute ? active.getAttribute('data-lang') : '';
		var grp     = input.closest('.p4all-win-fields__label-input');
		if (grp && grp.getAttribute('data-lang') === lang) {
			var preview = row.querySelector('.p4all-win-fields__label-preview');
			if (preview) { preview.textContent = input.value; }
		}
	});

	// ---- Edit panel toggle -------------------------------------------
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.p4all-win-fields__toggle');
		if (!btn) { return; }
		e.preventDefault();
		var row   = btn.closest('.p4all-win-fields__row');
		if (!row) { return; }
		var panel = row.querySelector('.p4all-win-fields__panel');
		if (!panel) { return; }
		panel.hidden = ! panel.hidden;
	});

	// ---- Width badge + Required badge live sync ----------------------
	// Width dropdown -> badge in the compact row.
	document.addEventListener('change', function (e) {
		var sel = e.target.closest('select[name*="[width]"]');
		if (!sel) { return; }
		var row = sel.closest('.p4all-win-fields__row');
		if (!row) { return; }
		var badge = row.querySelector('.p4all-win-badge--width');
		if (badge) { badge.textContent = sel.value + ' %'; }
	});
	// Required checkbox -> add/remove the red pill in the compact row.
	document.addEventListener('change', function (e) {
		var chk = e.target.closest('input[type="checkbox"][name*="[required]"]');
		if (!chk) { return; }
		var row = chk.closest('.p4all-win-fields__row');
		if (!row) { return; }
		var badges = row.querySelector('.p4all-win-fields__badges');
		if (!badges) { return; }
		var pill = badges.querySelector('.p4all-win-badge--required');
		if (chk.checked && ! pill) {
			pill = document.createElement('span');
			pill.className = 'p4all-win-badge p4all-win-badge--required';
			pill.textContent = 'Required';
			badges.insertBefore(pill, badges.firstChild);
		} else if ( ! chk.checked && pill ) {
			pill.parentNode.removeChild(pill);
		}
	});
	// Type dropdown -> update the type label in the compact row + toggle Options.
	document.addEventListener('change', function (e) {
		var sel = e.target.closest('.p4all-win-fields__type-select');
		if (!sel) { return; }
		var row = sel.closest('.p4all-win-fields__row');
		if (!row) { return; }
		var label = row.querySelector('.p4all-win-fields__type-label');
		if (label) {
			var opt = sel.options[sel.selectedIndex];
			label.textContent = opt ? opt.textContent.trim() : sel.value;
		}
		var opts = row.querySelector('.p4all-win-fields__options');
		if (opts) {
			opts.style.display = (sel.value === 'select' || sel.value === 'radio') ? '' : 'none';
		}
	});

	// ---- Delete row (custom only ; locked rows have no delete btn) ---
	document.addEventListener('click', function (e) {
		var del = e.target.closest('.p4all-win-fields__delete');
		if (!del) { return; }
		e.preventDefault();
		var row = del.closest('.p4all-win-fields__row');
		if (row && row.parentNode && ! row.classList.contains('is-locked')) {
			row.parentNode.removeChild(row);
		}
	});

	// ---- Add a new field ---------------------------------------------
	// The bottom Type dropdown seeds the initial type of the clone. Empty
	// value blocks the click so the merchant is forced to pick one.
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('#pay4all-win-fields-add');
		if (!btn) { return; }
		e.preventDefault();
		var picker = document.getElementById('pay4all-win-fields-newtype');
		var type   = picker ? picker.value : '';
		if (!type) {
			if (picker) { picker.focus(); }
			return;
		}
		var tpl  = document.getElementById('pay4all-win-field-row-tpl');
		var list = document.getElementById('pay4all-win-fields-list');
		if (!tpl || !list) { return; }

		var used = {};
		var rows = list.querySelectorAll('.p4all-win-fields__row');
		Array.prototype.forEach.call(rows, function (r) {
			used[r.getAttribute('data-index') || ''] = true;
		});
		var next = rows.length;
		while (used[String(next)]) { next++; }

		// Replace the __TYPE_LABEL__ placeholder with the human name from
		// the picker so the compact row is coherent from the get-go.
		var typeLabel = picker.options[picker.selectedIndex].textContent.trim();
		var html = tpl.innerHTML
			.replace(/__i__/g, String(next))
			.replace(/__TYPE_LABEL__/g, typeLabel);

		var wrap = document.createElement('div');
		wrap.innerHTML = html;
		var row = wrap.firstElementChild;
		if (!row) { return; }
		list.appendChild(row);

		// Pre-select the picked type in the panel dropdown + toggle options.
		var sel = row.querySelector('.p4all-win-fields__type-select');
		if (sel) {
			sel.value = type;
			var opts = row.querySelector('.p4all-win-fields__options');
			if (opts) {
				opts.style.display = (type === 'select' || type === 'radio') ? '' : 'none';
			}
		}
		// Open the Edit panel right away so the merchant can name the field.
		var panel = row.querySelector('.p4all-win-fields__panel');
		if (panel) { panel.hidden = false; }

		// Restore the picker to « -- Type -- » so a second click doesn't
		// silently re-add the same type.
		picker.value = '';
	});

	// ---- Drag-and-drop reordering (jQuery UI sortable) ---------------
	$(function () {
		var $list = $('#pay4all-win-fields-list');
		if ( ! $list.length || typeof $.fn.sortable !== 'function' ) { return; }
		$list.sortable({
			handle:      '.p4all-win-fields__handle',
			items:       '> .p4all-win-fields__row',
			placeholder: 'p4all-win-fields__placeholder',
			forcePlaceholderSize: true,
			tolerance:   'pointer',
			opacity:     0.85,
			cursor:      'move'
		});
	});

	// ---- Legacy language tabs (Translations metabox) -----------------
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.p4all-win-lang-tabs__btn');
		if (!btn) { return; }
		e.preventDefault();
		var target = btn.getAttribute('data-target');
		if (!target) { return; }
		var wrap = btn.closest('.p4all-win-lang-tabs');
		if (!wrap) { return; }
		wrap.querySelectorAll('.p4all-win-lang-tabs__btn').forEach(function (b) { b.classList.remove('is-active'); });
		wrap.querySelectorAll('.p4all-win-lang-tabs__pane').forEach(function (p) { p.classList.remove('is-active'); });
		btn.classList.add('is-active');
		var pane = document.getElementById(target);
		if (pane) { pane.classList.add('is-active'); }
	});

	// ---- QR language picker (Shortcodes & QR metabox) ---------------
	// Fetches a freshly-rendered SVG (server-side, our own Pay4All\Win\Lib\QrEncoder,
	// no external service) whenever the language dropdown changes so the
	// merchant can pick which language the poster QR should target before
	// saving the image.
	document.addEventListener('change', function (e) {
		var sel = e.target.closest('.p4all-win-qr-tool__lang');
		if (!sel) { return; }
		var tool = sel.closest('.p4all-win-qr-tool');
		if (!tool) { return; }
		var slug       = tool.getAttribute('data-slug') || '';
		var lang       = sel.value;
		var previewA   = tool.querySelector('.p4all-win-qr-tool__preview');
		var download   = tool.querySelector('.p4all-win-qr-tool__download');
		var wrap       = tool.querySelector('.p4all-win-qr-tool__preview-wrap');
		var cfg        = window.PAY4ALL_WIN_ADMIN && window.PAY4ALL_WIN_ADMIN.qr;
		if (!wrap || !slug || !lang || !cfg) { return; }

		var params = new URLSearchParams({
			action: cfg.action,
			nonce:  cfg.nonce,
			slug:   slug,
			lang:   lang,
			size:   '220'
		});
		fetch(window.PAY4ALL_WIN_ADMIN.ajaxUrl + '?' + params.toString(), {
			credentials: 'same-origin'
		})
		.then(function (r) { return r.json().catch(function () { return null; }); })
		.then(function (json) {
			if (!json || !json.success || !json.data) { return; }
			// Swap the inline SVG. json.data.svg is our own trusted output
			// (built by Pay4All\Win\Lib\QrEncoder), safe to inject.
			wrap.innerHTML = json.data.svg;
			if (previewA) { previewA.href = json.data.url; }
			if (download) {
				// Bake the SVG into a data URL so the download link works
				// without a second HTTP round-trip.
				var b64 = window.btoa(unescape(encodeURIComponent(json.data.svg)));
				download.href = 'data:image/svg+xml;base64,' + b64;
				download.setAttribute('download', 'pay4all-win-' + slug + '-' + lang + '.svg');
			}
		});
	});

	// ---- Click-to-copy shortcode inputs ------------------------------
	document.addEventListener('click', function (e) {
		var input = e.target.closest('.p4all-win-copy');
		if (!input) { return; }
		try { input.select(); } catch (_) {}
		var ok = false;
		try {
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(input.value);
				ok = true;
			} else {
				document.execCommand('copy');
				ok = true;
			}
		} catch (_) {}
		if (!ok) { return; }
		var orig = input.style.background;
		input.style.background = '#d1e7dd';
		clearTimeout(input._p4allWinCopyTimer);
		input._p4allWinCopyTimer = setTimeout(function () {
			input.style.background = orig;
		}, 800);
	});
})(window.jQuery);
