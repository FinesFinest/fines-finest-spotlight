/* Fines Finest Spotlight: image picker of the quick form. Without this script the web address field still works. */
( function () {
	'use strict';

	var box = document.querySelector( '[data-ffspot-media]' );
	var buttons = box ? box.querySelector( '[data-ffspot-media-buttons]' ) : null;
	if ( ! box || ! buttons || ! window.wp || ! window.wp.media ) {
		return;
	}
	var idField = box.querySelector( '[data-ffspot-media-id]' );
	var preview = box.querySelector( '[data-ffspot-media-preview]' );
	var remove = box.querySelector( '[data-ffspot-media-remove]' );
	var frame = null;

	buttons.hidden = false;

	function show( url, alt ) {
		while ( preview.firstChild ) {
			preview.removeChild( preview.firstChild );
		}
		if ( url ) {
			var img = document.createElement( 'img' );
			img.src = url;
			img.alt = alt || '';
			img.className = 'ffspot-quick-image';
			preview.appendChild( img );
		}
		remove.hidden = ! url;
	}

	box.querySelector( '[data-ffspot-media-choose]' ).addEventListener( 'click', function () {
		if ( ! frame ) {
			frame = window.wp.media( {
				title: box.getAttribute( 'data-title' ),
				button: { text: box.getAttribute( 'data-button' ) },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var image = frame.state().get( 'selection' ).first().toJSON();
				var size = image.sizes && ( image.sizes.medium || image.sizes.full );
				idField.value = image.id;
				show( size ? size.url : image.url, image.alt );
			} );
		}
		frame.open();
	} );

	remove.addEventListener( 'click', function () {
		idField.value = '0';
		show( '', '' );
	} );
}() );

/* The end date cannot be picked before the start date. */
( function () {
	'use strict';
	var from = document.getElementById( 'ffspot_q_from' );
	var until = document.getElementById( 'ffspot_q_until' );
	if ( ! from || ! until ) {
		return;
	}
	function sync() {
		until.min = from.value || '';
	}
	from.addEventListener( 'change', sync );
	sync();
}() );
