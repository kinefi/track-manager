<?php
require __DIR__ . '/wp_stubs.php';

$root = dirname( __DIR__ );
foreach ( glob( $root . '/blocks/*/block.json' ) as $file ) {
	$block = json_decode( file_get_contents( $file ), true );
	check( ! isset( $block['version'] ), basename( dirname( $file ) ) . ' has no version to keep in sync' );
	check( 'tm-editor' === $block['editorStyle'] && 'tm-frontend' === $block['style'], 'styles reach the editor iframe' );
	check( ! isset( $block['attributes']['showFeedback']['default'] ), 'no attribute default hides the setting' );
}
check( str_contains( file_get_contents( $root . '/CHANGELOG.md' ), '## [' . TM_VERSION . ']' ), 'changelog entry' );
check( str_starts_with( file_get_contents( $root . '/languages/track-manager-en_US.mo' ), pack( 'V', 0x950412de ) ), 'English .mo' );
check( file_exists( $root . '/templates/single.php' ) && str_contains( file_get_contents( $root . '/.github/workflows/release.yml' ), 'templates' ), 'templates are shipped' );
foreach ( glob( $root . '/blocks/*/index.js' ) as $file ) {
	check( ! preg_match( '/useEffect/', file_get_contents( $file ) ), basename( dirname( $file ) ) . ' writes nothing on open' );
}
