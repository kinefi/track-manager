<?php
/**
 * A page's content without theme header, menu or footer. $post is set by PageTemplate.
 *
 * @package TrackManager
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Keep wp_head and wp_footer so scripts a game enqueues still load.
show_admin_bar( false );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( get_the_title( $post ) ); ?></title>
	<?php wp_head(); ?>
	<style>html, body { margin: 0; padding: 0; }</style>
</head>
<body>
<?php echo apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php wp_footer(); ?>
</body>
</html>
