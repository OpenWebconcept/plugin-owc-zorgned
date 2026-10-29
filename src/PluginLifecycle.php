<?php
/**
 * Plugin lifecycle hooks for deactivation.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use StdClass;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use WP_Filesystem_Direct;

/**
 * Plugin lifecycle hooks for deactivation.
 *
 * @since 0.1.0
 */
class PluginLifecycle
{
	/**
	 * Executes actions on plugin deactivation.
	 */
	public function deactivate(): void
	{
		$this->remove_blade_cache_dir();
	}

	/**
	 * Removal of the Blade cache directory on plugin deactivation.
	 */
	private function remove_blade_cache_dir(): void
	{
		$uploads   = wp_upload_dir();
		$cache_dir = trailingslashit( $uploads['basedir'] ) . 'owc-zorgned-blade';

		if ( ! is_dir( $cache_dir )) {
			return;
		}

		global $wp_filesystem;

		if ( ! $wp_filesystem instanceof WP_Filesystem_Direct) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		if ($wp_filesystem instanceof WP_Filesystem_Direct) {
			$wp_filesystem->delete( file: $cache_dir, recursive: true );
		} elseif (class_exists( 'WP_Filesystem_Direct' )) {
			// Force direct fallback.
			$fs = new WP_Filesystem_Direct( new StdClass() );
			$fs->delete( file: $cache_dir, recursive: true );
		} elseif (is_dir( $cache_dir )) {
			// Ultimate fallback. (plain PHP)
			$iterator = new RecursiveDirectoryIterator( $cache_dir, RecursiveDirectoryIterator::SKIP_DOTS );
			$files    = new RecursiveIteratorIterator( $iterator, RecursiveIteratorIterator::CHILD_FIRST );

			foreach ($files as $file) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- WP_Filesystem is not available here.
				$file->isDir() ? rmdir( $file->getPathname() ) : wp_delete_file( $file->getPathname() );
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- WP_Filesystem is not available here.
			rmdir( $cache_dir );
		}
	}
}
