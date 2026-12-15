<?php
/**
 * OWC ZorgNed.
 *
 * @package OWC_ZorgNed
 *
 * @author  Yard | Digital Agency
 *
 * @since   0.1.0
 *
 * Plugin Name:       OWC | ZorgNed
 * Plugin URI:        https://github.com/OpenWebconcept/plugin-owc-zorgned
 * Description:       Toont Wmo-gegevens uit ZorgNed in Mijn Omgeving.
 * Version:           0.1.0
 * Author:            Yard | Digital Agency
 * Author URI:        https://www.yard.nl
 * License:           EUPL
 * License URI:       https://github.com/OpenWebconcept/plugin-owc-zorgned/LICENSE.txt
 * Text Domain:       owc-zorgned
 * Domain Path:       /languages
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Requires Plugins:  cmb2
 */

declare(strict_types=1);

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

define( 'OWC_ZORGNED_VERSION', '0.1.0' );
define( 'OWC_ZORGNED_FILE', __FILE__ );
define( 'OWC_ZORGNED_DIR_PATH', plugin_dir_path( OWC_ZORGNED_FILE ) );
define( 'OWC_ZORGNED_PLUGIN_URL', plugins_url( '/', OWC_ZORGNED_FILE ) );
define( 'OWC_ZORGNED_PLUGIN_SLUG', 'owc-zorgned' );
define( 'OWC_ZORGNED_LOGGER_DEFAULT_MAX_FILES', 7 );

$autoload = __DIR__ . '/vendor/autoload.php';

/**
 * When the plugin is installed through the project's Composer, the project already autoloads
 * the plugin and its dependencies. Loading the plugin's own vendor/ (e.g. installed with dev
 * dependencies for running tests) would then override the project's package versions.
 */
if ( ! class_exists( \OWC\ZorgNed\Bootstrap::class )) {
	if (file_exists( $autoload )) {
		require_once $autoload;
	} else {
		require_once __DIR__ . '/src/autoload.php';
	}
}

add_action(
	'after_setup_theme',
	function () {
		$init = new \OWC\ZorgNed\Bootstrap();
	}
);

register_deactivation_hook( __FILE__, ( new \OWC\ZorgNed\PluginLifecycle() )->deactivate( ... ) );
