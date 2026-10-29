<?php
/**
 * Plugin helpers.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\ZorgNed\ContainerResolver;

/**
 * Generates a full plugin URL by appending the given path to the base plugin URL.
 */
if ( ! function_exists( 'owc_zorgned_url' )) {
	function owc_zorgned_url( string $path ): string
	{
		return OWC_ZORGNED_PLUGIN_URL . $path;
	}
}

/**
 * Generates a full asset URL by appending the given path to the plugin's asset directory.
 */
if ( ! function_exists( 'owc_zorgned_asset_url' )) {
	function owc_zorgned_asset_url( string $path ): string
	{
		return owc_zorgned_url( 'build/' . $path );
	}
}

/**
 * Generates a full asset path by appending the given path to the plugin's asset directory.
 */
if ( ! function_exists( 'owc_zorgned_asset_path' )) {
	function owc_zorgned_asset_path( string $path ): string
	{
		return OWC_ZORGNED_DIR_PATH . 'build/' . $path;
	}
}

/**
 * Render a view file.
 */
if ( ! function_exists( 'owc_zorgned_render_view' )) {
	function owc_zorgned_render_view( string $file_path, $data = array() )
	{
		$view = ContainerResolver::make()->get( 'view' );

		try {
			return $view->run( $file_path, $data );
		} catch (Throwable $e) {
			if (defined( 'WP_DEBUG' ) && WP_DEBUG) {
				error_log( 'Blade render error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Only when WP_DEBUG is enabled.
			}

			return '';
		}
	}
}
