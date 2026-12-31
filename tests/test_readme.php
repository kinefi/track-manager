<?php
// readme.txt must describe the same release as the plugin header, or Plugin Check fails the release.
declare(strict_types=1);

$root   = dirname( __DIR__ );
$plugin = (string) file_get_contents( "$root/track-manager.php" );
$readme = (string) file_get_contents( "$root/readme.txt" );
$failed = 0;

foreach ( [ 'Version' => 'Stable tag', 'Requires at least' => 'Requires at least', 'Requires PHP' => 'Requires PHP', 'License' => 'License' ] as $header => $field ) {
	preg_match( "/^\s*\*\s*$header:\s*(\S+)/m", $plugin, $a );
	preg_match( "/^$field:\s*(\S+)/m", $readme, $b );
	if ( ! isset( $a[1], $b[1] ) || $a[1] !== $b[1] ) {
		echo "FAIL: readme.txt '$field' does not match plugin header '$header'\n";
		++$failed;
	}
}

echo $failed ? "$failed failed\n" : "readme.txt matches the plugin header\n";
exit( $failed ? 1 : 0 );
