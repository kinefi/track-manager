<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which non-administrator roles may work with which part of the plugin.
 *
 * No roles are added and nothing is written to them. The plugin's capabilities are worked out per request:
 * inside an allowed area a user may do exactly what the WordPress role allows for posts (an author only
 * their own songs, a contributor only drafts). Administrators may always do everything.
 */
final readonly class Permissions {
	public const TYPES = [
		'tracks' => 'tm_tracks',
		'albums' => 'tm_albums',
		'tours'  => 'tm_tours',
	];

	private const POST_CAPS = [
		'edit_posts',
		'edit_others_posts',
		'edit_private_posts',
		'edit_published_posts',
		'publish_posts',
		'read_private_posts',
		'delete_posts',
		'delete_others_posts',
		'delete_private_posts',
		'delete_published_posts',
	];

	public const ROLE         = 'tm_song_editor';
	public const ROLE_VERSION = '1';

	public function register(): void {
		add_action( 'init', [ $this, 'sync_role' ], 9 );
		add_action( 'admin_menu', [ $this, 'allow_new_item_page' ], 999 );
		add_filter( 'login_redirect', [ $this, 'login_redirect' ], 10, 3 );
		add_filter( 'user_has_cap', [ $this, 'grant' ], 10, 4 );
		add_filter( 'pre_insert_term', [ $this, 'guard_illustrators' ], 10, 2 );
	}

	/** Capabilities of the song editor role: songs of their own and uploads, nothing else on the site. */
	public static function role_caps(): array {
		return array_fill_keys(
			[
				'read',
				'upload_files',
				'edit_tm_tracks',
				'publish_tm_tracks',
				'edit_published_tm_tracks',
				'delete_tm_tracks',
				'delete_published_tm_tracks',
				'tm_access',
			],
			true
		);
	}

	/** Creates the role, or brings an existing one up to date. Runs once per role version. */
	public function sync_role(): void {
		if ( self::ROLE_VERSION === get_option( 'tm_role_version' ) ) {
			return;
		}
		$role = get_role( self::ROLE );
		if ( null === $role ) {
			add_role( self::ROLE, __( 'Şarkı Editörü', 'track-manager' ), self::role_caps() );
		} else {
			foreach ( self::role_caps() as $cap => $grant ) {
				$role->add_cap( $cap, $grant );
			}
		}
		update_option( 'tm_role_version', self::ROLE_VERSION );
	}

	/**
	 * A WordPress core flaw: a post type placed in a custom menu (ours) has its "Add New" page refused with
	 * "not allowed to access this page" for users without the plain "edit_posts" capability, because the core
	 * Posts menu marks post-new.php as forbidden for them. Taking that one entry out of the menu for this
	 * request lets the real capability check (create_posts of the song, album or tour) decide.
	 * See https://core.trac.wordpress.org/ticket/16808.
	 */
	public function allow_new_item_page(): void {
		global $pagenow;
		if ( 'post-new.php' !== ( $pagenow ?? '' ) || current_user_can( 'edit_posts' ) ) {
			return;
		}
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['post_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which page is being opened.
		if ( ! in_array( $type, [ 'tm_track', 'tm_album', 'tm_tour' ], true ) ) {
			return;
		}
		$object = get_post_type_object( $type );
		if ( $object && current_user_can( $object->cap->create_posts ) ) {
			remove_submenu_page( 'edit.php', 'post-new.php' );
		}
	}

	/** After logging in, the song editor lands on the song list instead of the dashboard. */
	public function login_redirect( string $redirect, string $requested, mixed $user ): string {
		if ( is_object( $user ) && in_array( self::ROLE, (array) ( $user->roles ?? [] ), true ) && '' === $requested ) {
			return admin_url( 'edit.php?post_type=tm_track' );
		}
		return $redirect;
	}

	/** Area => label, in the order of the settings table. */
	public static function areas(): array {
		return [
			'tracks'   => __( 'Şarkılar', 'track-manager' ),
			'albums'   => __( 'Albümler', 'track-manager' ),
			'tours'    => __( 'Turneler', 'track-manager' ),
			'lists'    => __( 'Listeler (etiket, çizer, başlık)', 'track-manager' ),
			'feedback' => __( 'Görüşler', 'track-manager' ),
		];
	}

	/**
	 * The saved choice for a role, or the default: content like posts, lists for roles that manage
	 * categories, feedback (personal data) for nobody.
	 */
	public static function role_allows( string $role, string $area, array $role_caps ): bool {
		// Read the option directly: this runs on every capability check, possibly before translations load.
		$saved = get_option( AdminMenu::OPTION_KEY, [] );
		if ( isset( $saved['permissions'][ $role ] ) ) {
			return ! empty( $saved['permissions'][ $role ][ $area ] );
		}
		return match ( $area ) {
			'lists'    => ! empty( $role_caps['manage_categories'] ),
			'feedback' => false,
			default    => true,
		};
	}

	/** Filter for "user_has_cap". */
	public function grant( array $allcaps, array $caps, array $args, object $user ): array {
		$admin   = ! empty( $allcaps['manage_options'] );
		$allowed = static function ( string $area ) use ( $admin, $allcaps, $user ): bool {
			if ( $admin ) {
				return true;
			}
			foreach ( (array) $user->roles as $role ) {
				if ( self::role_allows( $role, $area, $allcaps ) ) {
					return true;
				}
			}
			return false;
		};
		$writes  = $admin || ! empty( $allcaps['edit_posts'] );
		$any     = false;

		foreach ( self::TYPES as $area => $plural ) {
			if ( ! $allowed( $area ) ) {
				continue;
			}
			foreach ( self::POST_CAPS as $cap ) {
				if ( ! empty( $allcaps[ $cap ] ) ) {
					$allcaps[ str_replace( '_posts', '_' . $plural, $cap ) ] = true;
					$any = true;
				}
			}
		}
		foreach ( [ 'lists' => 'manage_tm_lists', 'feedback' => 'manage_tm_feedback' ] as $area => $cap ) {
			if ( $writes && $allowed( $area ) ) {
				$allcaps[ $cap ] = true;
				$any             = true;
			}
		}
		if ( $any ) {
			$allcaps['tm_access'] = true; // Shows the "Track Manager" menu.
		}

		return $allcaps;
	}

	/**
	 * WordPress lets everyone who writes posts create terms of a flat taxonomy from the editor.
	 * Illustrators are a fixed list, so adding one needs the "lists" permission.
	 */
	public function guard_illustrators( mixed $term, string $taxonomy ): mixed {
		if ( Lists::ILLUSTRATOR === $taxonomy && wp_is_serving_rest_request() && ! current_user_can( 'manage_tm_lists' ) ) {
			return new \WP_Error( 'tm_forbidden', __( 'Çizer listesini değiştirme izniniz yok.', 'track-manager' ), [ 'status' => 403 ] );
		}
		return $term;
	}

	/** Roles shown in the settings table: those that can write, except administrators. */
	public static function configurable_roles(): array {
		return array_filter(
			wp_roles()->roles,
			static fn( array $role ): bool => ! empty( $role['capabilities']['edit_posts'] ) && empty( $role['capabilities']['manage_options'] )
		);
	}

	/** Cleans the submitted table. A role listed with no box ticked is allowed nothing. */
	public static function sanitize( mixed $input ): array {
		$clean = [];
		foreach ( is_array( $input ) ? $input : [] as $role => $areas ) {
			$role = sanitize_key( $role );
			if ( '' === $role || ! is_array( $areas ) ) {
				continue;
			}
			$clean[ $role ] = [];
			foreach ( array_keys( self::areas() ) as $area ) {
				if ( ! empty( $areas[ $area ] ) ) {
					$clean[ $role ][ $area ] = 1;
				}
			}
		}
		return $clean;
	}

	public static function render_table(): void {
		$areas = self::areas();
		?>
		<h2><?php esc_html_e( 'İzinler', 'track-manager' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Yönetici her zaman her şeyi yapar. İşaretli bölümde rol, WordPress yazılarında yapabildiği kadarını yapar: örneğin Yazar yalnız kendi şarkılarını düzenler, İçerik Sağlayıcı yayımlayamaz. Görüşler kişisel veri içerir.', 'track-manager' ); ?></p>
		<table class="widefat striped" style="max-width: 900px;">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Rol', 'track-manager' ); ?></th>
					<?php foreach ( $areas as $label ) : ?>
						<th scope="col"><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( self::configurable_roles() as $slug => $role ) : ?>
					<?php $name = 'tm_settings[permissions][' . $slug . ']'; ?>
					<tr>
						<th scope="row">
							<?php echo esc_html( translate_user_role( $role['name'] ) ); ?>
							<input type="hidden" name="<?php echo esc_attr( $name . '[_]' ); ?>" value="1">
						</th>
						<?php foreach ( $areas as $area => $label ) : ?>
							<td>
								<input type="checkbox" name="<?php echo esc_attr( $name . '[' . $area . ']' ); ?>" value="1"
									aria-label="<?php echo esc_attr( translate_user_role( $role['name'] ) . ': ' . $label ); ?>"
									<?php checked( self::role_allows( $slug, $area, $role['capabilities'] ) ); ?>>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				<?php $song_editor = get_role( self::ROLE ); ?>
				<?php if ( null !== $song_editor ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Şarkı Editörü', 'track-manager' ); ?></th>
						<?php foreach ( $areas as $area => $label ) : ?>
							<td>
								<input type="checkbox" disabled
									aria-label="<?php echo esc_attr( __( 'Şarkı Editörü', 'track-manager' ) . ': ' . $label ); ?>"
									<?php checked( 'tracks' === $area ); ?>>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Şarkı Editörü rolünün yetkileri sabittir: yalnız kendi şarkılarını girer ve medya yükler. Bu satır bilgi içindir, değiştirilemez.', 'track-manager' ); ?></p>
		<?php
	}
}
