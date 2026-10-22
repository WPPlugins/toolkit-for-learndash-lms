( function () {
	'use strict';

	// Live preview for the colour editor.
	var preview = document.querySelector( '.tkflld-preview' );
	if ( preview ) {
		document.querySelectorAll( '.tkflld-editor [data-var]' ).forEach( function ( input ) {
			var update = function () {
				var value = input.value;
				if ( input.dataset.unit ) {
					value += input.dataset.unit;
				}
				if ( input.dataset.scale ) {
					value = String( input.value / parseFloat( input.dataset.scale ) );
				}
				preview.style.setProperty( input.dataset.var, value );
				var out = input.parentNode.querySelector( 'output' );
				if ( out ) {
					out.textContent = input.value;
				}
			};
			input.addEventListener( 'input', update );
		} );
	}

	// Highlight the chosen skin card.
	document.querySelectorAll( '.tkflld-skin input' ).forEach( function ( radio ) {
		radio.addEventListener( 'change', function () {
			document.querySelectorAll( '.tkflld-skin' ).forEach( function ( card ) {
				card.classList.remove( 'is-active' );
			} );
			radio.closest( '.tkflld-skin' ).classList.add( 'is-active' );
		} );
	} );

	// Confirm reset.
	var reset = document.querySelector( '.tkflld-reset-form' );
	if ( reset ) {
		reset.addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( window.tkflldAdmin.confirmReset ) ) {
				e.preventDefault();
			}
		} );
	}
} )();
