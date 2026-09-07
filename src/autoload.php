<?php

declare(strict_types=1);

/**
 * Autoloader for classes.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

spl_autoload_register(
	function ( string $candidate_autoload_class ): void {
		$prefixes = array(
			'OWC\\ZorgNed\\' => trailingslashit( OWC_ZORGNED_DIR_PATH ) . 'src/',
		);

		foreach ($prefixes as $prefix => $base_dir) {
			if (str_starts_with( $candidate_autoload_class, $prefix )) {
				$relative_class = substr( $candidate_autoload_class, strlen( $prefix ) );
				$relative_path  = str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';
				$file           = $base_dir . $relative_path;

				if (file_exists( $file )) {
					require_once $file;
				}
			}
		}
	}
);
