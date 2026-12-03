<?php

namespace RadishConcepts\PottingSoil;

use WP_HTML_Tag_Processor;

/**
 * Load assets from the Vite dev server (with hot module replacement) while it's running.
 *
 * When the Vite dev server starts, it writes a "hot file" (by default wp-content/.vite-hot) with its URL and a map of
 * every built file to its source file. When that file exists on a local environment, assets registered through
 * Theme::register_script() / ::register_style() (or the Plugin equivalents) are loaded from the dev server instead
 * of the built files. Without the hot file, nothing changes.
 */
class Vite
{
	/**
	 * The contents of the hot file. An empty array means the dev server is not used.
	 */
	private static ?array $hot = null;

	/**
	 * The script and style handles that are loaded from the dev server.
	 */
	private static array $handles = [ 'script' => [], 'style' => [] ];

	/**
	 * Whether the Vite client has been printed.
	 */
	private static bool $client_printed = false;

	/**
	 * Return the path to the hot file.
	 *
	 * @return string
	 */
	public static function hot_file(): string
	{
		return apply_filters( 'potting_soil_vite_hot_file', WP_CONTENT_DIR . '/.vite-hot' );
	}

	/**
	 * Check if assets are loaded from the Vite dev server.
	 *
	 * @return bool
	 */
	public static function is_running(): bool
	{
		return self::hot() !== [];
	}

	/**
	 * Return the dev server URL of a built file, or null if the dev server isn't running or doesn't know the file.
	 *
	 * @param string $file The absolute path to the built file.
	 *
	 * @return string|null
	 */
	public static function url( string $file ): ?string
	{
		$hot = self::hot();

		if ( $hot === [] ) {
			return null;
		}

		$source = $hot[ 'entries' ][ self::normalize_path( $file ) ] ?? null;

		if ( !is_string( $source ) || $source === '' ) {
			return null;
		}

		return untrailingslashit( $hot[ 'url' ] ) . '/' . ltrim( $source, '/' );
	}

	/**
	 * Load a registered script from the dev server as an ES module.
	 *
	 * @param string $handle The script handle.
	 *
	 * @return void
	 */
	public static function add_script( string $handle ): void
	{
		self::add_hooks();

		self::$handles[ 'script' ][ $handle ] = true;
	}

	/**
	 * Load a registered stylesheet from the dev server. Vite injects the CSS with JavaScript, so the <link> is
	 * replaced with a module script.
	 *
	 * @param string $handle The style handle.
	 *
	 * @return void
	 */
	public static function add_style( string $handle ): void
	{
		self::add_hooks();

		self::$handles[ 'style' ][ $handle ] = true;
	}

	/**
	 * Turn the dev server scripts into module scripts and prepend the Vite client.
	 *
	 * @param string $tag The script tag(s).
	 * @param string $handle The script handle.
	 *
	 * @return string
	 */
	public static function filter_script_tag( string $tag, string $handle ): string
	{
		if ( !isset( self::$handles[ 'script' ][ $handle ] ) ) {
			return $tag;
		}

		// The tag can also contain inline scripts (translations, localized data), so only change the one for this handle.
		$processor = new WP_HTML_Tag_Processor( $tag );

		while ( $processor->next_tag( 'script' ) ) {
			if ( $processor->get_attribute( 'id' ) === $handle . '-js' ) {
				$processor->set_attribute( 'type', 'module' );
			}
		}

		return self::client_tag() . $processor->get_updated_html();
	}

	/**
	 * Replace the stylesheet <link> of a dev server style with a module script and prepend the Vite client.
	 *
	 * @param string $tag The link tag.
	 * @param string $handle The style handle.
	 * @param string $href The stylesheet URL.
	 *
	 * @return string
	 */
	public static function filter_style_tag( string $tag, string $handle, string $href ): string
	{
		if ( !isset( self::$handles[ 'style' ][ $handle ] ) ) {
			return $tag;
		}

		return self::client_tag() . sprintf(
				'<script type="module" src="%s" id="%s-css"></script>' . "\n",
				esc_url( $href ),
				esc_attr( $handle )
			);
	}

	/**
	 * Return the script tag for the Vite client, which handles hot module replacement (only the first time).
	 *
	 * @return string
	 */
	private static function client_tag(): string
	{
		if ( self::$client_printed ) {
			return '';
		}

		self::$client_printed = true;

		return sprintf( '<script type="module" src="%s"></script>' . "\n", esc_url( untrailingslashit( self::hot()[ 'url' ] ) . '/@vite/client' ) );
	}

	/**
	 * Add the filters that change the script and style tags (once).
	 *
	 * @return void
	 */
	private static function add_hooks(): void
	{
		if ( has_filter( 'script_loader_tag', [ self::class, 'filter_script_tag' ] ) ) {
			return;
		}

		add_filter( 'script_loader_tag', [ self::class, 'filter_script_tag' ], 10, 2 );
		add_filter( 'style_loader_tag', [ self::class, 'filter_style_tag' ], 10, 3 );
	}

	/**
	 * Read the hot file (once per request).
	 *
	 * @return array The hot file data, or an empty array if the dev server isn't used.
	 */
	private static function hot(): array
	{
		if ( self::$hot !== null ) {
			return self::$hot;
		}

		self::$hot = [];

		// Only use the dev server locally, so a hot file that was deployed by accident does no harm.
		if ( !apply_filters( 'potting_soil_vite_enabled', wp_get_environment_type() === 'local' ) ) {
			return self::$hot;
		}

		$file = self::hot_file();

		if ( !is_readable( $file ) ) {
			return self::$hot;
		}

		$data = json_decode( (string) file_get_contents( $file ), true );

		if ( is_array( $data ) && !empty( $data[ 'url' ] ) && is_array( $data[ 'entries' ] ?? null ) ) {
			self::$hot = $data;
		}

		return self::$hot;
	}

	/**
	 * Normalize a path the same way the Vite plugin does, so both sides use the same keys.
	 *
	 * @param string $file The path.
	 *
	 * @return string
	 */
	private static function normalize_path( string $file ): string
	{
		return wp_normalize_path( realpath( $file ) ?: $file );
	}
}
