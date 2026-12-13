<?php
/**
 * Router for PHP's built-in server: real files and folders are served as they are,
 * everything else goes to WordPress (pretty permalinks). Test site only.
 */
$ffspot_path = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( '/' !== $ffspot_path && file_exists( $_SERVER['DOCUMENT_ROOT'] . $ffspot_path ) ) {
	return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
