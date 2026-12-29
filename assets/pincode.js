/* Opsetu Shipping & Tracking: pincode check. Remembers the last pincode on this device. */
( function () {
	'use strict';
	var cfg = window.opsetuPincode || {};
	var KEY = 'opsetu-pincode';
	function run( form ) {
		var input = form.querySelector( 'input[name=pin]' ), out = form.querySelector( '.opsetu-pin__out' ), btn = form.querySelector( 'button' );
		try { if ( ! input.value && localStorage.getItem( KEY ) ) { input.value = localStorage.getItem( KEY ); } } catch ( e ) {}
		form.addEventListener( 'submit', function ( ev ) {
			ev.preventDefault();
			var pin = input.value.replace( /\D/g, '' );
			if ( ! /^[1-9]\d{5}$/.test( pin ) ) {
				out.className = 'opsetu-pin__out is-bad'; out.textContent = form.getAttribute( 'data-bad' ) || 'Enter a 6-digit pincode.';
				input.setAttribute( 'aria-invalid', 'true' ); input.focus(); return;
			}
			input.removeAttribute( 'aria-invalid' ); btn.disabled = true; out.className = 'opsetu-pin__out'; out.textContent = '…';
			fetch( cfg.url + ( cfg.url.indexOf( '?' ) < 0 ? '?' : '&' ) + 'pin=' + encodeURIComponent( pin ), { credentials: 'same-origin' } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( d ) {
					out.className = 'opsetu-pin__out ' + ( d.ok ? 'is-ok' : 'is-bad' );
					out.textContent = d.message + ( d.ok && d.cod === true ? ' ' + ( form.getAttribute( 'data-cod' ) || 'Cash on delivery available.' ) : '' ) + ( d.ok && d.cod === false ? ' ' + ( form.getAttribute( 'data-nocod' ) || 'Pay online for this pincode.' ) : '' );
					try { localStorage.setItem( KEY, pin ); } catch ( e ) {}
				} )
				.catch( function () { out.className = 'opsetu-pin__out is-bad'; out.textContent = 'Could not check right now. Please try again.'; } )
				.finally( function () { btn.disabled = false; } );
		} );
	}
	document.querySelectorAll( 'form[data-opsetu-pin]' ).forEach( run );
} )();
