/* Fines Finest Spotlight: shows the plugin's notices in the block editor right after saving. */
( function ( wp, config ) {
	'use strict';

	if ( ! wp || ! wp.data || ! wp.apiFetch || ! config ) {
		return;
	}

	var wasSaving = false;
	var counter = 0;

	function fetchNotices() {
		wp.apiFetch( { path: config.path, method: 'POST' } ).then( function ( response ) {
			if ( ! response || ! response.notices ) {
				return;
			}
			response.notices.forEach( function ( notice ) {
				counter += 1;
				wp.data.dispatch( 'core/notices' ).createNotice(
					notice.type,
					config.prefix + ' ' + notice.message,
					{ id: 'ffspot-notice-' + counter, isDismissible: true }
				);
			} );
		} ).catch( function () {
			// The notices stay queued and show up on the next page load.
		} );
	}

	wp.domReady( function () {
		wp.data.subscribe( function () {
			var editPost = wp.data.select( 'core/edit-post' );
			if ( ! editPost || ! editPost.isSavingMetaBoxes ) {
				return;
			}
			var saving = editPost.isSavingMetaBoxes();
			if ( wasSaving && ! saving ) {
				// The address was handled on the server. Left in the field it would be sent again with the next save.
				var imageField = document.getElementById( 'ffspot_image_url' );
				if ( imageField ) {
					imageField.value = '';
				}
				fetchNotices();
			}
			wasSaving = saving;
		} );
	} );
}( window.wp, window.ffspotEditor ) );
