<?php
/**
 * Test site only: lets "Get the image from a web address" fetch files from the local test server.
 * WordPress normally refuses local addresses and ports other than 80, 443 and 8080.
 */
add_filter( 'http_request_host_is_external', '__return_true' );
add_filter(
	'http_allowed_safe_ports',
	static function ( $ports ) {
		return array_merge( (array) $ports, array( 8068, 8072, 8080 ) );
	}
);
