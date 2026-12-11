<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\ChordParser;
use TrackManager\Sanitizer;
use TrackManager\TemplateHelper;

$text = static fn( string $html ): string => html_entity_decode( strip_tags( str_replace( '</div>', "\n", $html ) ) );

$mid = ChordParser::to_chord_html( 'uçur[G]tma' );
check( str_contains( $mid, '<span class="ac-chord">G</span>' ) && ! str_contains( $mid, '[' ), 'chord inside a word' );
check( str_contains( $mid, 'ac-joined' ), 'split word stays together' );
$double = ChordParser::to_chord_html( '[C][G]Uç' );
check( 2 === substr_count( $double, 'ac-chord' ) && ! str_contains( $double, '[' ), 'two chords in a row' );
check( str_contains( ChordParser::to_chord_html( '[C maj7]Uç' ), '>C maj7<' ), 'chord with a space' );
check( ! str_contains( ChordParser::to_chord_html( "[C]a\n\nb\n[G]c" ), "\n" ), 'no newlines that pre-line would render' );
check( ! str_contains( ChordParser::to_chord_html( '<script>x</script>' ), '<script>' ), 'lyrics are escaped' );
check( "uçurtma\nbeni\n\nson" === ChordParser::to_plain_lyrics( "uçur[G]tma\n[C] [G]\nbeni\n\n[Am]son" ), 'plain lyrics' );

foreach ( array(
	'p4JRXqkh2dc',
	'https://www.youtube.com/watch?v=p4JRXqkh2dc',
	'https://www.youtube.com/watch?feature=shared&v=p4JRXqkh2dc',
	'https://youtube.com/live/p4JRXqkh2dc?si=abc',
	'https://m.youtube.com/shorts/p4JRXqkh2dc',
	'https://music.youtube.com/watch?v=p4JRXqkh2dc&list=x',
	'https://www.youtube-nocookie.com/embed/p4JRXqkh2dc',
	'youtu.be/p4JRXqkh2dc?t=3',
) as $input ) {
	check( 'p4JRXqkh2dc' === TemplateHelper::extract_youtube_id( $input ), "YouTube: $input" );
}
foreach ( array( '', 'https://vimeo.com/1', 'https://evil.example/youtube.com/watch?v=p4JRXqkh2dc', 'https://youtube.com/watch?v[]=x' ) as $input ) {
	check( '' === TemplateHelper::extract_youtube_id( $input ), "not a video: $input" );
}

$m = Sanitizer::materials( array( 'junk', array( 'type' => 'exe', 'url' => 'javascript:alert(1)', 'title' => '<b>T</b>' ), array( 'type' => 'youtube', 'url' => 'p4JRXqkh2dc' ) ) );
check( 2 === count( $m ) && 'pdf' === $m[0]['type'] && '' === $m[0]['url'] && 'T' === $m[0]['title'], 'materials are cleaned' );
check( 'p4JRXqkh2dc' === $m[1]['url'] && '' === $m[1]['btn_label'], 'video ID kept, missing keys filled' );
check( array() === Sanitizer::videos( 'x' ) && array() === Sanitizer::tour_stops( null ), 'non-arrays become empty' );
check( array( 'spotify' => 'https://s' ) === Sanitizer::streaming( array( 'spotify' => 'https://s', 'evil' => 'https://e', 'deezer' => '' ) ), 'streaming keys' );
check( array( 3, 5 ) === Sanitizer::ids( array( '3', 5, 5, 0, 'x' ) ), 'ids' );
