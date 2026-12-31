<?php

declare(strict_types=1);

namespace TrackManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Source strings are Turkish; an English (en_US) catalogue ships in /languages and is used for every
 * non-Turkish locale that has no catalogue of its own.
 */
final readonly class I18n {
	public function register(): void {
		add_action( 'init', [ $this, 'load_textdomain' ], 1 );
		add_filter( 'load_textdomain_mofile', [ $this, 'fallback_mofile' ], 10, 2 );
		add_filter( 'load_script_translation_file', [ $this, 'fallback_script_file' ], 10, 3 );
	}

	public function load_textdomain(): void {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Not hosted on WordPress.org; translations ship with the plugin.
		load_plugin_textdomain( 'track-manager', false, dirname( plugin_basename( TM_PLUGIN_FILE ) ) . '/languages' );
	}

	public function fallback_mofile( string $mofile, string $domain ): string {
		return 'track-manager' === $domain ? $this->fallback( $mofile ) : $mofile;
	}

	public function fallback_script_file( string|false $file, string $handle, string $domain ): string|false {
		return 'track-manager' === $domain && is_string( $file ) ? $this->fallback( $file ) : $file;
	}

	private function fallback( string $file ): string {
		if ( file_exists( $file ) || str_contains( $file, 'track-manager-tr_TR' ) ) {
			return $file;
		}
		$english = preg_replace( '/track-manager-[a-z]{2,3}(_[A-Za-z0-9_]+?)?(?=(-tm-[a-z-]+)?\.(mo|json)$)/', 'track-manager-en_US', $file );
		return is_string( $english ) && file_exists( $english ) ? $english : $file;
	}
}
