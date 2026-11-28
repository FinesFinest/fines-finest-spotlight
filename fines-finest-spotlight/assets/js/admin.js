/* Fines Finest Spotlight: settings page (tabs and shortcode builder). */
( function () {
	'use strict';

	var root = document.querySelector( '.ffspot-settings' );
	if ( ! root ) {
		return;
	}
	root.classList.add( 'ffspot-js' );

	/* ---------- Tabs ---------- */
	var tabs = Array.prototype.slice.call( root.querySelectorAll( '[data-ffspot-tab]' ) );
	var panels = Array.prototype.slice.call( root.querySelectorAll( '[data-ffspot-panel]' ) );
	var save = root.querySelector( '[data-ffspot-save]' );
	var refererField = root.querySelector( 'input[name="_wp_http_referer"]' );
	var refererBase = refererField ? refererField.value.split( '#' )[ 0 ] : '';

	function show( key, focus ) {
		var found = false;
		panels.forEach( function ( panel ) {
			var on = panel.getAttribute( 'data-ffspot-panel' ) === key;
			panel.hidden = ! on;
			found = found || on;
		} );
		if ( ! found ) {
			return show( tabs[ 0 ].getAttribute( 'data-ffspot-tab' ), focus );
		}
		tabs.forEach( function ( tab ) {
			var on = tab.getAttribute( 'data-ffspot-tab' ) === key;
			tab.classList.toggle( 'nav-tab-active', on );
			if ( on ) {
				tab.setAttribute( 'aria-current', 'page' );
				if ( focus ) {
					tab.focus();
				}
			} else {
				tab.removeAttribute( 'aria-current' );
			}
		} );
		if ( save ) {
			// The builder saves nothing, so the save button would only confuse there.
			save.hidden = key === 'builder';
		}
		if ( refererField ) {
			// After saving, WordPress comes back to the tab that was open.
			refererField.value = refererBase + '#ffspot-tab-' + key;
		}
	}

	function keyFromHash() {
		var match = /^#ffspot-tab-([a-z]+)$/.exec( window.location.hash );
		return match ? match[ 1 ] : '';
	}

	if ( tabs.length ) {
		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				var key = tab.getAttribute( 'data-ffspot-tab' );
				if ( window.history && window.history.replaceState ) {
					window.history.replaceState( null, '', '#ffspot-tab-' + key );
				}
				show( key, false );
			} );
		} );
		window.addEventListener( 'hashchange', function () {
			show( keyFromHash(), false );
		} );
		show( keyFromHash(), false );
	}

	/* ---------- Shortcode builder ---------- */
	var builder = root.querySelector( '[data-ffspot-builder]' );
	if ( ! builder ) {
		return;
	}
	var output = builder.querySelector( '[data-ffspot-output]' );
	var status = builder.querySelector( '.ffspot-builder-status' );
	var fields = Array.prototype.slice.call( builder.querySelectorAll( '[data-ffspot-att]' ) );
	var viewField = builder.querySelector( '[data-ffspot-att="view"]' );

	function clean( value ) {
		// Square brackets and double quotes would break a shortcode attribute.
		return String( value ).replace( /[\[\]"]/g, '' ).replace( /\s+/g, ' ' ).trim();
	}

	function build() {
		var view = viewField ? viewField.value : 'current';
		Array.prototype.forEach.call( builder.querySelectorAll( '[data-ffspot-only]' ), function ( row ) {
			row.hidden = row.getAttribute( 'data-ffspot-only' ) !== view;
		} );

		var parts = [ 'fines_finest_spotlight' ];
		fields.forEach( function ( field ) {
			var row = field.closest( '[data-ffspot-only]' );
			if ( row && row.hidden ) {
				return;
			}
			var value;
			if ( field.type === 'checkbox' ) {
				value = field.checked ? field.getAttribute( 'data-ffspot-on' ) : field.getAttribute( 'data-ffspot-off' );
			} else {
				value = clean( field.value );
			}
			if ( value === '' || value === field.getAttribute( 'data-ffspot-default' ) ) {
				return;
			}
			parts.push( field.getAttribute( 'data-ffspot-att' ) + '="' + value + '"' );
		} );
		output.textContent = '[' + parts.join( ' ' ) + ']';
		status.textContent = '';
	}

	function say( key, isError ) {
		status.textContent = status.getAttribute( key );
		status.classList.toggle( 'is-error', isError );
	}

	function copyFallback( text ) {
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'fixed';
		area.style.top = '-1000px';
		document.body.appendChild( area );
		area.select();
		var ok = false;
		try {
			ok = document.execCommand( 'copy' );
		} catch ( e ) {
			ok = false;
		}
		document.body.removeChild( area );
		return ok;
	}

	fields.forEach( function ( field ) {
		field.addEventListener( 'input', build );
		field.addEventListener( 'change', build );
	} );

	builder.querySelector( '[data-ffspot-copy]' ).addEventListener( 'click', function () {
		var text = output.textContent;
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then(
				function () {
					say( 'data-ffspot-copied', false );
				},
				function () {
					var ok = copyFallback( text );
					say( ok ? 'data-ffspot-copied' : 'data-ffspot-failed', ! ok );
				}
			);
			return;
		}
		var ok = copyFallback( text );
		say( ok ? 'data-ffspot-copied' : 'data-ffspot-failed', ! ok );
	} );

	build();
}() );
