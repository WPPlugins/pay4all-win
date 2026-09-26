/* Pay4All WIN - frontend AJAX submission.
 *
 * Serialises the form via FormData, POSTs to admin-ajax.php with the
 * action `pay4all_win_submit` plus the nonce embedded in the form.
 * Shows inline validation errors (server-side) and a success message
 * on submit.
 */
(function () {
	'use strict';

	if ( typeof window.PAY4ALL_WIN === 'undefined' ) { return; }
	var cfg = window.PAY4ALL_WIN;

	function markError( form, key, message ) {
		// Server sends error keys as either a plain field name (« firstname »,
		// « email », « terms ») or « cf__<key> » for merchant-added custom
		// fields. Their inputs on the page carry the matching `name` :
		// « firstname », « cf[address] » or « cf[my_key][] » (checkboxes
		// multi-choice). Query all three shapes at once so every requiredness
		// error lands on a real DOM node.
		var stripped = key.replace( /^cf__/, '' );
		var input = form.querySelector(
			'[name="' + key + '"], ' +
			'[name="cf[' + stripped + ']"], ' +
			'[name="cf[' + stripped + '][]"]'
		);
		if ( ! input ) { return; }
		input.classList.add( 'is-invalid' );
		// Also highlight the enclosing field wrapper so the whole row lights
		// up (label + input), not just a red border on a small control like a
		// checkbox or radio. Prefer the outer `.pay4all-win-field` (the
		// merchant-visible « card » of the field) over the inner
		// `.pay4all-win-checkbox` label that wraps each individual option in
		// a multi-choice group.
		var wrap = input.closest( '.pay4all-win-field' ) || input.closest( '.pay4all-win-checkbox' );
		if ( wrap ) { wrap.classList.add( 'is-invalid' ); }
	}

	function clearErrors( form ) {
		var marked = form.querySelectorAll( '.is-invalid' );
		Array.prototype.forEach.call( marked, function ( el ) {
			el.classList.remove( 'is-invalid' );
		} );
	}

	function focusFirstError( form ) {
		var first = form.querySelector( '.pay4all-win-field.is-invalid, .pay4all-win-checkbox.is-invalid' );
		if ( first && typeof first.scrollIntoView === 'function' ) {
			first.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		}
	}

	document.addEventListener( 'submit', function ( ev ) {
		var form = ev.target;
		if ( ! form || ! form.classList || ! form.classList.contains( 'pay4all-win-form' ) ) { return; }

		ev.preventDefault();
		clearErrors( form );

		var wrap   = form.closest( '.pay4all-win-form-wrap' );
		var status = form.querySelector( '.pay4all-win-status' );
		var submit = form.querySelector( '.pay4all-win-submit' );

		if ( submit ) { submit.disabled = true; }
		if ( status ) {
			status.textContent = cfg.i18n.sending;
			status.className = 'pay4all-win-status';
		}

		var data = new FormData( form );
		data.append( 'action', 'pay4all_win_submit' );

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		} )
		.then( function ( r ) {
			return r.json().catch( function () { return null; } );
		} )
		.then( function ( json ) {
			if ( submit ) { submit.disabled = false; }
			if ( ! json ) {
				if ( status ) { status.className = 'pay4all-win-status is-error'; status.textContent = cfg.i18n.network; }
				return;
			}
			if ( json.success ) {
				// Replace the whole form section with a clean « done » panel
				// so the merchant's page keeps a single clear message rather
				// than a hidden form + status line stacked below the title.
				var okMsg = ( json.data && json.data.message ) ? json.data.message : cfg.i18n.ok;
				if ( wrap ) {
					var panel = document.createElement( 'div' );
					panel.className = 'pay4all-win-panel pay4all-win-panel--done';
					panel.setAttribute( 'role', 'status' );
					panel.textContent = okMsg;
					wrap.innerHTML = '';
					wrap.appendChild( panel );
				} else if ( status ) {
					status.className = 'pay4all-win-status is-success';
					status.textContent = okMsg;
					form.style.display = 'none';
				}
				return;
			}
			if ( status ) {
				status.className = 'pay4all-win-status is-error';
				status.textContent = ( json.data && json.data.message ) ? json.data.message : cfg.i18n.network;
			}
			if ( json.data && json.data.errors && typeof json.data.errors === 'object' ) {
				Object.keys( json.data.errors ).forEach( function ( key ) {
					markError( form, key, json.data.errors[ key ] );
				} );
				focusFirstError( form );
			}
		} )
		.catch( function () {
			if ( submit ) { submit.disabled = false; }
			if ( status ) { status.className = 'pay4all-win-status is-error'; status.textContent = cfg.i18n.network; }
		} );
	} );
})();
