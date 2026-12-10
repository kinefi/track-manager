<?php
require __DIR__ . '/wp_stubs.php';

use TrackManager\FeedbackHandler;

$handler = new FeedbackHandler();
$GLOBALS['wp']['posts'][5] = array( 'post_type' => 'tm_track', 'post_status' => 'publish', 'post_title' => 'Uçurtma' );
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
$send = static function ( array $post ) use ( $handler ): array {
	$_POST = $post;
	$handler->handle_submission();
	return $GLOBALS['wp']['json'];
};
$stored = static fn(): int => count( get_posts( array( 'post_type' => 'tm_feedback', 'fields' => 'ids' ) ) );
$valid  = array( 'post_id' => '5', 'name' => 'Ayşe', 'email' => 'ayse@example.org', 'message' => "O\\'ynadık" );

$GLOBALS['wp']['nonce_ok'] = false;
$res = $send( $valid );
check( false === $res['success'] && 403 === $res['code'] && '' !== $res['data']['message'], 'bad nonce is a JSON error' );
$GLOBALS['wp']['nonce_ok'] = true;

check( false === $send( array_merge( $valid, array( 'email' => 'x' ) ) )['success'], 'invalid e-mail rejected' );
check( true === $send( $valid + array( 'tm_website' => 'spam' ) )['success'] && 0 === $stored(), 'honeypot stores nothing' );

check( true === $send( $valid )['success'] && 1 === $stored(), 'stored even though mail fails' );
$entry = end( $GLOBALS['wp']['posts'] );
check( 'private' === $entry['post_status'] && str_contains( $entry['post_content'], 'ayse@example.org' ) && str_contains( $entry['post_content'], 'ynadık' ), 'entry content' );

for ( $i = 0; $i < 4; $i++ ) {
	$send( $valid );
}
$res = $send( $valid );
check( 429 === ( $res['code'] ?? 0 ) && 5 === $stored(), 'hourly rate limit' );

$handler->send_nonce();
check( 'fresh-nonce' === $GLOBALS['wp']['json']['data']['nonce'], 'nonce endpoint' );
