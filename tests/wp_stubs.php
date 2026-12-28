<?php
// Minimal in-memory WordPress, enough to exercise the plugin's logic without a WordPress install.
error_reporting( E_ALL );
set_error_handler( static function ( int $no, string $msg, string $file, int $line ): bool {
	fwrite( STDERR, "PHP warning: $msg at $file:$line\n" );
	exit( 1 );
} );

define( 'ABSPATH', '/tmp/' );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['wp'] = array( 'options' => array(), 'meta' => array(), 'posts' => array(), 'transients' => array(), 'mail' => array(), 'deleted' => array(), 'terms_deleted' => array(), 'json' => null, 'nonce_ok' => true, 'block_theme' => true, 'queried' => 0 );

function plugin_dir_path( $f ) { return rtrim( dirname( $f ), '/' ) . '/'; }
function plugin_dir_url( $f ) { return 'https://example.org/wp-content/plugins/track-manager/'; }
function add_action() {}
function add_filter() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
function __( $t ) { return $t; }
function esc_html__( $t ) { return esc_html( $t ); }
function esc_html_e( $t ) { echo esc_html( $t ); }
function esc_attr_e( $t ) { echo esc_attr( $t ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $u ) { return esc_html( esc_url_raw( $u ) ); }
function esc_url_raw( $u ) { $u = (string) $u; return preg_match( '#^\s*(javascript|data):#i', $u ) ? '' : $u; }
function tag_escape( $t ) { return preg_replace( '/[^a-z0-9]/', '', strtolower( $t ) ); }
function wp_kses_post( $s ) { return $s; }
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_email( $s ) { return trim( (string) $s ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $c ) ? $c : null; }
function is_email( $e ) { return false !== filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function absint( $v ) { return abs( (int) $v ); }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function wp_slash( $v ) { return is_array( $v ) ? array_map( 'wp_slash', $v ) : ( is_string( $v ) ? addslashes( $v ) : $v ); }
function wp_parse_url( $u ) { return parse_url( $u ) ?: array(); }
function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
function get_option( $k, $d = false ) { return $GLOBALS['wp']['options'][ $k ] ?? ( 'admin_email' === $k ? 'admin@example.org' : $d ); }
function update_option( $k, $v ) { $GLOBALS['wp']['options'][ $k ] = $v; return true; }
function delete_option( $k ) { unset( $GLOBALS['wp']['options'][ $k ] ); return true; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['wp']['meta'][ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['wp']['meta'][ $id ][ $key ] = is_array( $value ) ? map_strip( $value ) : stripslashes( $value ); return true; }
function map_strip( $v ) { return is_array( $v ) ? array_map( 'map_strip', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v ); }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['wp']['meta'][ $id ][ $key ] ); return true; }
function get_post_stati() { return array( 'publish' => 'publish', 'draft' => 'draft', 'private' => 'private', 'trash' => 'trash' ); }
function get_posts( $args = array() ) {
	$types = (array) ( $args['post_type'] ?? 'post' );
	$posts = array_filter( $GLOBALS['wp']['posts'], static fn( $p ) => in_array( $p['post_type'], $types, true ) );
	if ( 'ids' === ( $args['fields'] ?? '' ) ) {
		return array_keys( $posts );
	}
	$posts = array_filter( $posts, static fn( $p ) => ( $args['post_status'] ?? 'publish' ) === ( $p['post_status'] ?? '' ) && empty( $p['post_password'] ) );
	return array_map( static fn( $id ) => (object) array( 'ID' => $id, 'menu_order' => $posts[ $id ]['menu_order'] ?? 0 ), array_keys( $posts ) );
}
function get_post_type( $id ) { return $GLOBALS['wp']['posts'][ $id ]['post_type'] ?? false; }
function get_post_status( $id ) { return $GLOBALS['wp']['posts'][ $id ]['post_status'] ?? false; }
function get_the_title( $id ) { return $GLOBALS['wp']['posts'][ $id ]['post_title'] ?? ''; }
function get_the_ID() { return $GLOBALS['wp']['queried']; }
function wp_insert_post( $data ) {
	$id = count( $GLOBALS['wp']['posts'] ) + 100;
	$data = map_strip( $data );
	$GLOBALS['wp']['posts'][ $id ] = $data;
	$GLOBALS['wp']['meta'][ $id ] = $data['meta_input'] ?? array();
	return $id;
}
function wp_delete_post( $id ) { $GLOBALS['wp']['deleted'][] = $id; unset( $GLOBALS['wp']['posts'][ $id ] ); }
function register_taxonomy() {}
function register_post_type( $t, $a = array() ) { $GLOBALS['wp']['cpt'][ $t ] = $a; }
function get_terms() { return array( 7 ); }
function wp_delete_term( $id ) { $GLOBALS['wp']['terms_deleted'][] = $id; }
function is_wp_error() { return false; }
function get_transient( $k ) { return $GLOBALS['wp']['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $ttl = 0 ) { $GLOBALS['wp']['transients'][ $k ] = $v; $GLOBALS['wp']['ttl'][ $k ] = $ttl; return true; }
function apply_filters( $hook, $value ) { return $value; }
function wp_salt() { return 'salt'; }
function wp_mail( ...$args ) { $GLOBALS['wp']['mail'][] = $args; return false; } // A broken mail server.
function check_ajax_referer() { return $GLOBALS['wp']['nonce_ok']; }
function nocache_headers() {}
function wp_create_nonce() { return 'fresh-nonce'; }
function wp_send_json_success( $d = null ) { $GLOBALS['wp']['json'] = array( 'success' => true, 'data' => $d ); }
function wp_send_json_error( $d = null, $code = 200 ) { $GLOBALS['wp']['json'] = array( 'success' => false, 'data' => $d, 'code' => $code ); }
function get_bloginfo() { return 'Subadap'; }
function wp_specialchars_decode( $s ) { return $s; }
function wp_enqueue_style() {}
function wp_enqueue_script() {}
function post_password_required( $id ) { return ! empty( $GLOBALS['wp']['posts'][ $id ]['post_password'] ); }
function rest_url( $p = '' ) { return 'https://example.org/wp-json/' . $p; }
function get_the_post_thumbnail_url() { return false; }
function get_the_terms( $id, $taxonomy ) { return $GLOBALS['wp']['post_terms'][ $taxonomy ] ?? false; }
function get_post_type_archive_link( $t ) { return "https://example.org/$t/"; }
function is_singular() { return $GLOBALS['wp']['queried'] > 0; }
function get_queried_object_id() { return $GLOBALS['wp']['queried']; }
function wp_is_block_theme() { return $GLOBALS['wp']['block_theme']; }
function has_block() { return true; }
function url_to_postid( $url ) { return str_starts_with( $url, 'https://example.org/oyun' ) ? 9 : 0; }
function add_query_arg( $key, $value, $url ) { return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . "$key=$value"; }
function get_permalink( $id ) { return "https://example.org/?p=$id"; }
function get_term_link( $t ) { return 'https://example.org/etiket/'; }
function term_exists( $name ) { return in_array( $name, $GLOBALS['wp']['terms'] ?? array(), true ); }
define( 'DAY_IN_SECONDS', 86400 );
function delete_transient( $k ) { unset( $GLOBALS['wp']['transients'][ $k ] ); return true; }
function delete_site_transient( $k ) { $GLOBALS['wp']['site_deleted'][] = $k; return true; }
function plugin_basename( $f ) { return 'track-manager/' . basename( $f ); }
function home_url() { return 'https://example.org'; }
function get_role( $r ) { return $GLOBALS['wp']['roles'][ $r ] ?? null; }
function add_role( $r, $n, $caps ) { $GLOBALS['wp']['roles'][ $r ] = new class( $caps ) { public function __construct( public array $caps ) {} public function add_cap( $c, $g = true ) { $this->caps[ $c ] = $g; } }; return $GLOBALS['wp']['roles'][ $r ]; }
function admin_url( $p = '' ) { return 'https://example.org/wp-admin/' . $p; }
function remove_role( $r ) {}
function get_post_type_object( $t ) { return (object) array( 'cap' => (object) array( 'create_posts' => 'edit_' . $t . 's' ) ); }
function remove_submenu_page( $p, $s ) { $GLOBALS['wp']['removed_submenu'][] = array( $p, $s ); }
function wp_insert_term( $name ) { $GLOBALS['wp']['terms'][] = $name; }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function wp_is_serving_rest_request() { return $GLOBALS['wp']['rest'] ?? false; }
function current_user_can( $cap ) { return in_array( $cap, $GLOBALS['wp']['can'] ?? array(), true ); }
class WP_Error { public function __construct( public string $code = '', public string $message = '', public array $data = array() ) {} }

require dirname( __DIR__ ) . '/track-manager.php';

function check( bool $ok, string $label ): void {
	if ( ! $ok ) {
		fwrite( STDERR, "FAIL: $label\n" );
		exit( 1 );
	}
	echo "  ok  $label\n";
}
