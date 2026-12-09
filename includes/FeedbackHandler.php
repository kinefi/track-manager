<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final readonly class FeedbackHandler {
	public function register(): void {
		add_action( 'wp_ajax_tm_submit_feedback', [ $this, 'handle_submission' ] );
		add_action( 'wp_ajax_nopriv_tm_submit_feedback', [ $this, 'handle_submission' ] );
	}

	public function handle_submission(): void {
		check_ajax_referer( 'tm_feedback_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		if ( '' === $name || ! is_email( $email ) || '' === $message ) {
			wp_send_json_error( [ 'message' => __( 'Lütfen tüm alanları geçerli şekilde doldurun.', 'track-manager' ) ], 400 );
		}

		$post_title = $post_id > 0 ? get_the_title( $post_id ) : get_bloginfo( 'name' );
		$admin_mail = get_option( 'admin_email' );

		$subject = sprintf(
			/* translators: 1: Post title, 2: Sender name */
			__( '[Track Manager] Yeni Görüş: %1$s (%2$s)', 'track-manager' ),
			$post_title,
			$name
		);

		$body = sprintf(
			"İçerik: %s (ID: %d)\nGönderen: %s\nE-posta: %s\n\nMesaj:\n%s",
			$post_title,
			$post_id,
			$name,
			$email,
			$message
		);

		$headers = [ 'Reply-To: ' . $name . ' <' . $email . '>' ];
		wp_mail( $admin_mail, $subject, $body, $headers );

		if ( $post_id > 0 && comments_open( $post_id ) ) {
			wp_insert_comment(
				[
					'comment_post_ID'      => $post_id,
					'comment_author'       => $name,
					'comment_author_email' => $email,
					'comment_content'      => $message,
					'comment_approved'     => 0,
				]
			);
		}

		wp_send_json_success( [ 'message' => __( 'Görüşünüz için teşekkür ederiz!', 'track-manager' ) ] );
	}
}
