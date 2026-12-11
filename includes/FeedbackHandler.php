<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visitor feedback. Every message is stored as a private "tm_feedback" entry first; e-mail is only a
 * notification, so a broken mail setup cannot lose messages.
 */
final readonly class FeedbackHandler {
	public const POST_TYPE   = 'tm_feedback';
	public const NONCE       = 'tm_feedback_nonce';
	public const HONEYPOT    = 'tm_website';
	public const RATE_LIMIT  = 5;
	private const MAX_NAME    = 100;
	private const MAX_MESSAGE = 5000;

	public function register(): void {
		add_action( 'init', [ $this, 'register_post_type' ] );
		add_action( 'wp_ajax_tm_feedback_nonce', [ $this, 'send_nonce' ] );
		add_action( 'wp_ajax_nopriv_tm_feedback_nonce', [ $this, 'send_nonce' ] );
		add_action( 'wp_ajax_tm_submit_feedback', [ $this, 'handle_submission' ] );
		add_action( 'wp_ajax_nopriv_tm_submit_feedback', [ $this, 'handle_submission' ] );
	}

	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'              => [
					'name'          => __( 'Görüşler', 'track-manager' ),
					'singular_name' => __( 'Görüş', 'track-manager' ),
					'all_items'     => __( 'Görüşler', 'track-manager' ),
					'edit_item'     => __( 'Görüşü Görüntüle', 'track-manager' ),
				],
				'public'              => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => AdminMenu::MENU_SLUG,
				'show_in_rest'        => false,
				'supports'            => [ 'title', 'editor' ],
				'map_meta_cap'        => true,
				// Messages contain personal data: administrators unless allowed in the settings. Nobody creates them by hand.
				'capabilities'        => [
					'edit_posts'             => 'manage_tm_feedback',
					'edit_others_posts'      => 'manage_tm_feedback',
					'edit_private_posts'     => 'manage_tm_feedback',
					'edit_published_posts'   => 'manage_tm_feedback',
					'publish_posts'          => 'manage_tm_feedback',
					'read_private_posts'     => 'manage_tm_feedback',
					'delete_posts'           => 'manage_tm_feedback',
					'delete_others_posts'    => 'manage_tm_feedback',
					'delete_private_posts'   => 'manage_tm_feedback',
					'delete_published_posts' => 'manage_tm_feedback',
					'create_posts'           => 'do_not_allow',
				],
			]
		);
	}

	/**
	 * Hands out a fresh nonce. admin-ajax.php is never page-cached, unlike the page that holds the form.
	 */
	public function send_nonce(): void {
		nocache_headers();
		wp_send_json_success( [ 'nonce' => wp_create_nonce( self::NONCE ) ] );
	}

	public function handle_submission(): void {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Oturum doğrulanamadı. Lütfen sayfayı yenileyip tekrar deneyin.', 'track-manager' ) ], 403 );
			return;
		}

		// Bots fill the hidden field; answer "success" so they do not adapt.
		if ( ! empty( $_POST[ self::HONEYPOT ] ) ) {
			$this->succeed();
			return;
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$name    = trim( str_replace( [ '<', '>', '"', ',' ], '', $name ) );

		if ( '' === $name || ! is_email( $email ) || '' === $message
			|| mb_strlen( $name ) > self::MAX_NAME || mb_strlen( $message ) > self::MAX_MESSAGE ) {
			wp_send_json_error( [ 'message' => __( 'Lütfen tüm alanları geçerli şekilde doldurun.', 'track-manager' ) ], 400 );
			return;
		}

		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$rate_key = 'tm_fb_' . md5( wp_salt() . $ip );
		$sent     = (int) get_transient( $rate_key );
		if ( $sent >= (int) apply_filters( 'track_manager_feedback_hourly_limit', self::RATE_LIMIT ) ) {
			wp_send_json_error( [ 'message' => __( 'Çok sık gönderim yaptınız. Lütfen daha sonra tekrar deneyin.', 'track-manager' ) ], 429 );
			return;
		}

		$is_content = $post_id > 0
			&& in_array( get_post_type( $post_id ), [ 'tm_track', 'tm_album', 'tm_tour' ], true )
			&& 'publish' === get_post_status( $post_id );
		$post_id    = $is_content ? $post_id : 0;
		$post_title = $is_content ? wp_specialchars_decode( get_the_title( $post_id ), ENT_QUOTES ) : get_bloginfo( 'name' );

		$body = sprintf(
			"%s: %s\n%s: %s <%s>\n\n%s",
			__( 'İçerik', 'track-manager' ),
			$post_title,
			__( 'Gönderen', 'track-manager' ),
			$name,
			$email,
			$message
		);

		$stored = wp_insert_post(
			wp_slash(
				[
					'post_type'    => self::POST_TYPE,
					'post_status'  => 'private',
					'post_title'   => $name . ' — ' . $post_title,
					// Entity-encoded so the "<address>" part survives HTML filtering.
					'post_content' => esc_html( $body ),
					'meta_input'   => [
						'_tm_fb_email' => $email,
						'_tm_fb_post'  => $post_id,
					],
				]
			),
			true
		);

		if ( is_wp_error( $stored ) || ! $stored ) {
			wp_send_json_error( [ 'message' => __( 'Gönderim sırasında bir hata oluştu. Lütfen tekrar deneyin.', 'track-manager' ) ], 500 );
			return;
		}

		set_transient( $rate_key, $sent + 1, HOUR_IN_SECONDS );

		wp_mail(
			get_option( 'admin_email' ),
			/* translators: 1: Post title, 2: Sender name */
			sprintf( __( '[Track Manager] Yeni Görüş: %1$s (%2$s)', 'track-manager' ), $post_title, $name ),
			$body,
			[ 'Reply-To: ' . $name . ' <' . $email . '>' ]
		);

		$this->succeed();
	}

	private function succeed(): void {
		wp_send_json_success( [ 'message' => __( 'Görüşünüz için teşekkür ederiz!', 'track-manager' ) ] );
	}
}
