<?php
/**
 * Draws the five simple product images the test content uses (bottle, box, cup, book, plant).
 * Usage: php make-testdata.php <target folder>
 */
$dir = rtrim( $argv[1], '/' );
@mkdir( $dir, 0777, true );
$shapes = array(
	'bottle' => array( 0x2f6f8f, 0xe8f1f5 ),
	'box'    => array( 0xc85a6e, 0xfbeef0 ),
	'cup'    => array( 0x4f7f6a, 0xeef5f1 ),
	'book'   => array( 0x2b50c8, 0xeef1fb ),
	'plant'  => array( 0xd08a2e, 0xfbf3e8 ),
);
foreach ( $shapes as $name => $c ) {
	$im = imagecreatetruecolor( 800, 600 );
	$bg = imagecolorallocate( $im, ( $c[1] >> 16 ) & 255, ( $c[1] >> 8 ) & 255, $c[1] & 255 );
	$fg = imagecolorallocate( $im, ( $c[0] >> 16 ) & 255, ( $c[0] >> 8 ) & 255, $c[0] & 255 );
	$wh = imagecolorallocate( $im, 255, 255, 255 );
	imagefill( $im, 0, 0, $bg );
	imagefilledellipse( $im, 400, 190, 260, 120, $fg );
	imagefilledrectangle( $im, 300, 220, 500, 480, $fg );
	imagefilledrectangle( $im, 340, 300, 460, 380, $wh );
	imagepng( $im, "$dir/$name.png" );
	imagedestroy( $im );
}
echo "testdata in $dir\n";
