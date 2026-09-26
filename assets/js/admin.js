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

	// Swap each per-language label control inside a row between a single-line
	// <input> and a multi-line <textarea> when the type flips to / from « html ».
	// Preserves the `name`, `value` and CSS class so the form submission stays
	// intact regardless of the type flip history. Also rewrites the accompanying
	// <span> so the merchant reads « HTML (FR) » instead of « Label (FR) » (and
	// back) - copy comes from PAY4ALL_WIN_ADMIN.i18n so it stays translated.
	function swapLabelInputsForType(row, type) {
		if (!row) { return; }
		var isHtml = (type === 'html');
		var i18n   = (window.PAY4ALL_WIN_ADMIN && window.PAY4ALL_WIN_ADMIN.i18n) || {};
		var tpl    = isHtml ? (i18n.labelHtml || 'HTML (%s)') : (i18n.labelText || 'Label (%s)');
		row.querySelectorAll('.p4all-win-fields__label-input').forEach(function (wrapEl) {
			var lang    = wrapEl.getAttribute('data-lang') || '';
			var lbl     = wrapEl.querySelector('label');
			if (!lbl) { return; }
			var span    = lbl.querySelector('span');
			if (span) { span.textContent = tpl.replace('%s', lang.toUpperCase()); }
			var current = lbl.querySelector('.p4all-win-fields__label-field');
			if (!current) { return; }
			var isTextarea = current.tagName.toLowerCase() === 'textarea';
			if (isHtml === isTextarea) { return; }  // already the right shape
			var next;
			if (isHtml) {
				next = document.createElement('textarea');
				next.rows = 6;
				next.value = current.value;
			} else {
				next = document.createElement('input');
				next.type = 'text';
				next.value = current.value;
			}
			next.name = current.name;
			next.className = current.className;
			current.parentNode.replaceChild(next, current);
		});
	}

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
			opts.style.display = (sel.value === 'select' || sel.value === 'radio' || sel.value === 'checkboxes') ? '' : 'none';
		}
		// HTML fields have no <input>, hide the « Required » toggle so the
		// merchant doesn't try to tick it (server also forces it to false).
		var req = row.querySelector('.p4all-win-fields__req-label');
		if (req) {
			req.hidden = (sel.value === 'html');
		}
		// HTML fields carry a multi-line HTML blob per language ; the other
		// types keep the single-line label input. Swap in place so the
		// merchant sees the right editor immediately without a page reload.
		swapLabelInputsForType(row, sel.value);
	});

	// Recompute which preset options in the picker should be hidden : any
	// preset whose pinned key (address / pay4allshop_npa / city / country
	// / question) is already sitting somewhere in the list. Called on load,
	// after « Add », and after a delete so the merchant never picks a
	// duplicate that would fall back to a random cf_XXXX key.
	function refreshPresetPicker() {
		var picker = document.getElementById('pay4all-win-fields-newtype');
		var list   = document.getElementById('pay4all-win-fields-list');
		if (!picker || !list) { return; }
		var present = {};
		Array.prototype.forEach.call(
			list.querySelectorAll('.p4all-win-fields__panel input[type="hidden"][name$="[key]"]'),
			function (input) { present[input.value] = true; }
		);
		var visibleCount = 0;
		Array.prototype.forEach.call(
			picker.querySelectorAll('option[data-preset-key]'),
			function (opt) {
				var k = opt.getAttribute('data-preset-key');
				var already = !!present[k];
				opt.hidden   = already;
				opt.disabled = already;
				if (!already) { visibleCount++; }
			}
		);
		// Fold the whole « Contact-details field types » heading when every
		// preset has been re-added - the empty heading looks weird otherwise.
		var group = document.getElementById('pay4all-win-fields-newtype-presets');
		if (group) {
			group.hidden   = (visibleCount === 0);
			group.disabled = (visibleCount === 0);
		}
	}
	refreshPresetPicker();

	// ---- Delete row (custom + optional-default only ; strict-core rows
	// have no delete btn because their template branch skipped it) -------
	document.addEventListener('click', function (e) {
		var del = e.target.closest('.p4all-win-fields__delete');
		if (!del) { return; }
		e.preventDefault();
		var row = del.closest('.p4all-win-fields__row');
		if (row && row.parentNode && ! row.classList.contains('is-locked')) {
			row.parentNode.removeChild(row);
			refreshPresetPicker();
		}
	});

	// ---- Add a new field ---------------------------------------------
	// The picker offers two kinds of entries : standard field types
	// (« text », « select »...) and preset entries (« preset:address »...)
	// that re-add a pay4all-shop-compatible field with its pinned key +
	// type + default labels.
	document.addEventListener('click', function (e) {
		var btn = e.target.closest('#pay4all-win-fields-add');
		if (!btn) { return; }
		e.preventDefault();
		var picker = document.getElementById('pay4all-win-fields-newtype');
		var value  = picker ? picker.value : '';
		if (!value) {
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

		var pickedOpt = picker.options[picker.selectedIndex];
		var isPreset  = value.indexOf('preset:') === 0;
		var presetKey    = isPreset ? pickedOpt.getAttribute('data-preset-key')    : '';
		var presetType   = isPreset ? pickedOpt.getAttribute('data-preset-type')   : '';
		var presetLabels = {};
		if (isPreset) {
			try {
				presetLabels = JSON.parse(pickedOpt.getAttribute('data-preset-labels') || '{}');
			} catch (err) { presetLabels = {}; }
		}
		var effectiveType = isPreset ? (presetType || 'text') : value;
		var typeLabel     = pickedOpt.textContent.trim();

		var html = tpl.innerHTML
			.replace(/__i__/g, String(next))
			.replace(/__TYPE_LABEL__/g, typeLabel);

		var wrap = document.createElement('div');
		wrap.innerHTML = html;
		var row = wrap.firstElementChild;
		if (!row) { return; }
		list.appendChild(row);

		// Pre-fill the hidden key. For presets, this is the pinned key
		// (« address » / « pay4allshop_npa » ...) so pay4all-shop customer
		// sync works. For standard types, leave it empty and the server
		// will mint a cf_XXXX key at save time.
		var keyInput = row.querySelector('input[type="hidden"][name$="[key]"]');
		if (keyInput) {
			keyInput.value = isPreset ? presetKey : '';
		}

		// Pre-select the resolved type in the panel dropdown + toggle
		// Options visibility (select / radio only).
		var sel = row.querySelector('.p4all-win-fields__type-select');
		if (sel) {
			sel.value = effectiveType;
			// Presets pin their type - lock the dropdown so the merchant
			// can't swap « Address » to « Number » and break the sync.
			if (isPreset) {
				sel.disabled = true;
				sel.setAttribute('title', 'Le type est verrouillé pour les champs Pay4All Shop.');
			}
			var opts = row.querySelector('.p4all-win-fields__options');
			if (opts) {
				opts.style.display = (effectiveType === 'select' || effectiveType === 'radio' || effectiveType === 'checkboxes') ? '' : 'none';
			}
			var req = row.querySelector('.p4all-win-fields__req-label');
			if (req) {
				req.hidden = (effectiveType === 'html');
			}
			// Same input/textarea swap as the change handler above so a
			// freshly-added « HTML content » field gets the multi-line editor
			// straight away, matching the render used on subsequent edits.
			swapLabelInputsForType(row, effectiveType);
		}

		// Presets seed per-language label inputs so the merchant sees
		// « Adresse / Adresse / Indirizzo / Address » ready to save.
		if (isPreset && presetLabels) {
			Array.prototype.forEach.call(
				row.querySelectorAll('.p4all-win-fields__label-input'),
				function (wrapEl) {
					var lang = wrapEl.getAttribute('data-lang');
					var input = wrapEl.querySelector('input, textarea');
					if (input && lang && presetLabels[lang]) {
						input.value = presetLabels[lang];
					}
				}
			);
			// Update the compact-row preview title.
			var preview = row.querySelector('.p4all-win-fields__label-preview');
			if (preview) {
				preview.setAttribute('data-labels', JSON.stringify(presetLabels));
				var primary = document.querySelector('.p4all-win-fields');
				var lang    = primary ? (primary.getAttribute('data-primary-language') || 'fr') : 'fr';
				if (presetLabels[lang]) { preview.textContent = presetLabels[lang]; }
			}
			// Presets ship as required by default.
			var req = row.querySelector('input[type="checkbox"][name$="[required]"]');
			if (req) { req.checked = true; }
			var badges = row.querySelector('.p4all-win-fields__badges');
			if (badges && !badges.querySelector('.p4all-win-badge--required')) {
				var pill = document.createElement('span');
				pill.className = 'p4all-win-badge p4all-win-badge--required';
				pill.textContent = 'Required';
				badges.insertBefore(pill, badges.firstChild);
			}
		}

		// Open the Edit panel right away so the merchant can name the field.
		var panel = row.querySelector('.p4all-win-fields__panel');
		if (panel) { panel.hidden = false; }

		// Restore the picker to « -- Type -- » so a second click doesn't
		// silently re-add the same option, and refresh the presets so a
		// just-added preset falls out of the choice list.
		picker.value = '';
		refreshPresetPicker();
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
	// ---- Live contest-form preview (Settings > General) ---------------
	// The preview is a static mock-up, not an iframe : every colour change
	// repaints it on the spot, with no network round trip and no contest
	// needing to exist. Same approach as Pay4All Shop's Couleur tab.
	(function () {
		var preview = document.getElementById('p4all-win-color-preview');
		if (!preview) { return; }

		var submit = preview.querySelector('.pv-submit');
		var labels = preview.querySelectorAll('.pv-label, .pv-title, .pv-lead, .pv-desc, .pv-checkbox');
		var inputs = preview.querySelectorAll('.pv-input');

		function colour(name, fallback) {
			var input = document.querySelector('[name="' + name + '"]');
			if (input && /^#[0-9a-f]{6}$/i.test(input.value)) { return input.value; }
			return fallback;
		}

		function apply() {
			var pageBg   = colour('default_page_bg', '#ffffff');
			var pageText = colour('default_page_text', '#222222');

			preview.style.background = pageBg;
			preview.style.color      = pageText;
			labels.forEach(function (el) { el.style.color = pageText; });
			// The fields keep the page background so the mock-up matches the
			// real entry page, where they inherit it too.
			inputs.forEach(function (el) { el.style.color = pageText; });

			if (submit) {
				submit.style.background = colour('default_button_bg', '#0d6efd');
				submit.style.color      = colour('default_button_text', '#ffffff');
			}
		}

		['default_page_bg', 'default_page_text', 'default_button_bg', 'default_button_text']
			.forEach(function (name) {
				var input = document.querySelector('[name="' + name + '"]');
				if (!input) { return; }
				input.addEventListener('input', apply);
				input.addEventListener('change', apply);
			});

		apply();
	})();

})(window.jQuery);
