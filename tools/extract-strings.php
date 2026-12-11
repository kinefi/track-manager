<?php
/**
 * Writes languages/track-manager.pot from the PHP files, the editor scripts and block.json.
 * Usage: php tools/extract-strings.php
 */

$root    = dirname( __DIR__ );
$entries = array(); // "context\x04msgid" => references.

function tm_add( array &$entries, string $id, string $ref, string $context = '' ): void {
	$entries[ ( '' !== $context ? $context . "\x04" : '' ) . $id ][] = $ref;
}

// JavaScript honours escapes such as \n inside single quotes; PHP does not.
function tm_unquote( string $literal, bool $js = false ): string {
	$body = substr( $literal, 1, -1 );
	return "'" === $literal[0] && ! $js ? str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $body ) : stripcslashes( $body );
}

$php = array_merge( array( $root . '/track-manager.php' ), glob( $root . '/includes/*.php' ), glob( $root . '/blocks/*/render.php' ), glob( $root . '/templates/*.php' ) );
$js  = glob( $root . '/blocks/*/index.js' );
$string = '(\'(?:[^\'\\\\\n]|\\\\.)*\'|"(?:[^"\\\\\n]|\\\\.)*")';
$call   = '/(?<![\w$])(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*' . $string . '\s*,\s*[\'"]track-manager[\'"]\s*\)/u';

foreach ( array_merge( $php, $js ) as $file ) {
	$source = file_get_contents( $file );
	$rel    = substr( $file, strlen( $root ) + 1 );
	preg_match_all( $call, $source, $matches, PREG_OFFSET_CAPTURE );
	foreach ( $matches[1] as [ $literal, $offset ] ) {
		tm_add( $entries, tm_unquote( $literal, str_ends_with( $file, '.js' ) ), $rel . ':' . ( substr_count( $source, "\n", 0, $offset ) + 1 ) );
	}
}

foreach ( glob( $root . '/blocks/*/block.json' ) as $file ) {
	$block = json_decode( file_get_contents( $file ), true );
	$rel   = substr( $file, strlen( $root ) + 1 );
	tm_add( $entries, $block['title'], $rel, 'block title' );
	tm_add( $entries, $block['description'], $rel, 'block description' );
}

ksort( $entries, SORT_STRING );

$quote = static fn( string $s ): string => '"' . str_replace( array( '\\', '"', "\n" ), array( '\\\\', '\\"', '\\n' ), $s ) . '"';
$out   = "# Track Manager translation template. Source language: Turkish.\nmsgid \"\"\nmsgstr \"\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\n";
foreach ( $entries as $key => $refs ) {
	$parts = explode( "\x04", (string) $key );
	// No line numbers: the file only changes when a string is added or removed.
	$out .= '#: ' . implode( ' ', array_unique( array_map( static fn( $r ) => strtok( $r, ':' ), $refs ) ) ) . "\n";
	if ( 2 === count( $parts ) ) {
		$out .= 'msgctxt ' . $quote( $parts[0] ) . "\n";
	}
	$out .= 'msgid ' . $quote( end( $parts ) ) . "\nmsgstr \"\"\n\n";
}
file_put_contents( $root . '/languages/track-manager.pot', $out );
echo count( $entries ) . " strings written to languages/track-manager.pot\n";
