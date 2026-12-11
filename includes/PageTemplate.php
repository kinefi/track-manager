<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Song, album and tour pages use the plugin's own template: site header and footer, then the card.
 * No theme title, author or date line. Can be switched off in the settings.
 *
 * Also serves "?tm_embed=1": a page's content without the theme, for games shown in an iframe.
 */
final readonly class PageTemplate {
	public const EMBED_ARG = 'tm_embed';
	private const TYPES    = [ 'tm_track', 'tm_album', 'tm_tour' ];

	public function register(): void {
		add_action( 'init', [ $this, 'register_block_templates' ], 25 );
		add_filter( 'template_include', [ $this, 'classic_template' ], 99 );
		add_action( 'template_redirect', [ $this, 'maybe_render_embed' ] );
	}

	public static function enabled(): bool {
		return 'theme' !== AdminMenu::get_settings()['page_template'];
	}

	public function register_block_templates(): void {
		if ( ! self::enabled() || ! wp_is_block_theme() ) {
			return;
		}
		foreach ( self::TYPES as $type ) {
			register_block_template(
				'track-manager//single-' . $type,
				[
					'title'      => 'Track Manager: ' . $type,
					'post_types' => [ $type ],
					'content'    => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
						. '<!-- wp:group {"tagName":"main"} --><main class="wp-block-group"><!-- wp:post-content /--></main><!-- /wp:group -->'
						. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
				]
			);
		}
	}

	/** Whether this request is rendered by one of the plugin templates. */
	public static function applies(): bool {
		if ( ! self::enabled() || ! is_singular( [ ...self::TYPES, 'post' ] ) ) {
			return false;
		}
		$id = get_queried_object_id();
		if ( wp_is_block_theme() && 'post' === get_post_type( $id ) ) {
			return false;
		}
		return has_block( 'track-manager/track-card', $id )
			|| has_block( 'track-manager/album-card', $id )
			|| has_block( 'track-manager/tour-card', $id );
	}

	public function classic_template( string $template ): string {
		return ! wp_is_block_theme() && self::applies() ? TM_PLUGIN_DIR . 'templates/single.php' : $template;
	}

	public static function embed_url( string $url ): string {
		// Only pages of this site can be stripped; plain .html files are already bare.
		return url_to_postid( $url ) > 0 ? add_query_arg( self::EMBED_ARG, '1', $url ) : $url;
	}

	public function maybe_render_embed(): void {
		if ( empty( $_GET[ self::EMBED_ARG ] ) || ! is_singular( [ 'page', 'post' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return;
		}
		header( 'X-Robots-Tag: noindex' );
		require TM_PLUGIN_DIR . 'templates/embed.php';
		exit;
	}
}
