<?php

namespace RadishConcepts\PottingSoil\Traits\Features;

use RadishConcepts\PottingSoil\Vite;

trait HasAssets
{
	/**
	 * Register a script of the plugin or theme. The file modification time is used as the version.
	 *
	 * While the Vite dev server is running (see the Vite class), the script is loaded from the dev server instead.
	 *
	 * @param string $handle The script handle.
	 * @param string $file The built file, relative to the plugin or theme (e.g. assets/js/main.js).
	 * @param array $deps The handles of the scripts this script depends on.
	 * @param array|bool $args The arguments for wp_register_script(), or whether to load it in the footer.
	 *
	 * @return bool Whether the script has been registered.
	 */
	public static function register_script( string $handle, string $file, array $deps = [], array|bool $args = [ 'in_footer' => true ] ): bool
	{
		$dev_url = Vite::url( self::path( $file ) );

		if ( $dev_url !== null ) {
			Vite::add_script( $handle );

			return wp_register_script( $handle, $dev_url, $deps, null, $args );
		}

		return wp_register_script( $handle, self::url( $file ), $deps, self::asset_version( $file ), $args );
	}

	/**
	 * Register and enqueue a script of the plugin or theme. See register_script().
	 *
	 * @param string $handle The script handle.
	 * @param string $file The built file, relative to the plugin or theme (e.g. assets/js/main.js).
	 * @param array $deps The handles of the scripts this script depends on.
	 * @param array|bool $args The arguments for wp_register_script(), or whether to load it in the footer.
	 *
	 * @return void
	 */
	public static function enqueue_script( string $handle, string $file, array $deps = [], array|bool $args = [ 'in_footer' => true ] ): void
	{
		self::register_script( $handle, $file, $deps, $args );

		wp_enqueue_script( $handle );
	}

	/**
	 * Register a stylesheet of the plugin or theme. The file modification time is used as the version.
	 *
	 * While the Vite dev server is running (see the Vite class), the stylesheet is loaded from the dev server instead.
	 *
	 * @param string $handle The style handle.
	 * @param string $file The built file, relative to the plugin or theme (e.g. assets/css/style.css).
	 * @param array $deps The handles of the stylesheets this stylesheet depends on.
	 * @param string $media The media for which this stylesheet has been defined.
	 *
	 * @return bool Whether the stylesheet has been registered.
	 */
	public static function register_style( string $handle, string $file, array $deps = [], string $media = 'all' ): bool
	{
		$dev_url = Vite::url( self::path( $file ) );

		if ( $dev_url !== null ) {
			Vite::add_style( $handle );

			return wp_register_style( $handle, $dev_url, $deps, null, $media );
		}

		return wp_register_style( $handle, self::url( $file ), $deps, self::asset_version( $file ), $media );
	}

	/**
	 * Register and enqueue a stylesheet of the plugin or theme. See register_style().
	 *
	 * @param string $handle The style handle.
	 * @param string $file The built file, relative to the plugin or theme (e.g. assets/css/style.css).
	 * @param array $deps The handles of the stylesheets this stylesheet depends on.
	 * @param string $media The media for which this stylesheet has been defined.
	 *
	 * @return void
	 */
	public static function enqueue_style( string $handle, string $file, array $deps = [], string $media = 'all' ): void
	{
		self::register_style( $handle, $file, $deps, $media );

		wp_enqueue_style( $handle );
	}

	/**
	 * Return the version of a file of the plugin or theme: its modification time.
	 *
	 * @param string $file The file, relative to the plugin or theme.
	 *
	 * @return string|null The version, or null if the file doesn't exist.
	 */
	public static function asset_version( string $file ): ?string
	{
		$path = self::path( $file );

		return file_exists( $path ) ? (string) filemtime( $path ) : null;
	}
}
