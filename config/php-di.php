<?php
/**
 * Link interfaces to their concretions.
 *
 * @package OWC_ZorgNed
 */

declare(strict_types=1);

use DI\Container;
use OWC\ZorgNed\LoggerZorgNed;
use OWC\ZorgNed\Services\WmoOverviewService;
use OWC\ZorgNed\Repositories\AanvragenRepository;
use OWC\ZorgNed\Repositories\DocumentenRepository;

use function OWC\Api\ZorgNed\zorgnedSetting;
use function OWC\Api\ZorgNed\zorgnedApiClient;

return array(
	/**
	 * Settings. Registered and configured by owc/zorgned-api's
	 * WordPress\SettingsProvider/ClientProvider, see ZorgNedApiServiceProvider.
	 */
	'zorgned.gemeentecode'               => function () {
		return (string) zorgnedSetting( 'zorgned-gemeentecode' );
	},
	'zorgned.wmo-regeling-identificatie' => function () {
		return (string) zorgnedSetting( 'zorgned-wmo-regeling-identificatie' );
	},

	/**
	 * ZorgNed API client.
	 */
	'zorgned.client'                     => function () {
		$client = zorgnedApiClient();

		if (null === $client) {
			throw new \RuntimeException( 'ZorgNed is niet geconfigureerd: vul de basis URL in via Instellingen > ZorgNed instellingen.' );
		}

		return $client;
	},
	'zorgned.aanvragen-repository'       => function ( Container $container ) {
		return new AanvragenRepository( $container->get( 'zorgned.client' ) );
	},
	'zorgned.documenten-repository'      => function ( Container $container ) {
		return new DocumentenRepository( $container->get( 'zorgned.client' ) );
	},
	'zorgned.wmo-overview-service'       => function ( Container $container ) {
		return new WmoOverviewService(
			$container->get( 'zorgned.aanvragen-repository' ),
			$container->get( 'zorgned.wmo-regeling-identificatie' )
		);
	},

	/**
	 * ZorgNed error logging.
	 */
	'message.logger.active'              => function () {
		return (bool) zorgnedSetting( 'zorgned-enable-logging' );
	},
	/**
	 * The default dirname(ABSPATH) resolves to the public webroot when WordPress
	 * is installed in a subdirectory (e.g. Bedrock), so allow overriding it.
	 * Returns null when the directory is invalid, in which case file logging is skipped.
	 */
	'message.logger.directory'           => function ( Container $container ) {
		$directory = defined( 'OWC_ZORGNED_LOG_DIR' ) ? OWC_ZORGNED_LOG_DIR : dirname( ABSPATH );
		$directory = apply_filters( 'owcz::logger/log_directory', $directory );

		if ( ! is_string( $directory ) || '' === $directory || ! is_dir( $directory ) || ! wp_is_writable( $directory )) {
			if ($container->get( 'message.logger.active' )) {
				/** This action is documented in src/Services/LoggerService.php */
				do_action(
					'owcz::exception/intercept',
					new \Exception( sprintf( 'Log directory "%s" does not exist or is not writable, file logging is disabled.', is_string( $directory ) ? $directory : gettype( $directory ) ), 300 ),
					'warning'
				);
			}

			return null;
		}

		return untrailingslashit( $directory );
	},
	'message.logger.path'                => function ( Container $container ) {
		$directory = $container->get( 'message.logger.directory' );

		return null === $directory ? null : sprintf( '%s/owc-zorgned-log.json', $directory );
	},
	'message.logger'                     => function ( Container $container ) {
		$logger = new \Monolog\Logger( 'owc_zorgned_log' );
		$path   = $container->get( 'message.logger.path' );

		if (null === $path) {
			$logger->pushHandler( new \Monolog\Handler\NullHandler() );

			return $logger;
		}

		$max_files = apply_filters( 'owcz::logger/rotating_filer_handler_max_files', OWC_ZORGNED_LOGGER_DEFAULT_MAX_FILES );

		$handler = ( new \Monolog\Handler\RotatingFileHandler(
			filename: $path,
			maxFiles: is_int( $max_files ) && 0 < $max_files ? $max_files : OWC_ZORGNED_LOGGER_DEFAULT_MAX_FILES,
			level: \Monolog\Level::Debug
		) )->setFormatter( new \Monolog\Formatter\JsonFormatter() );

		$logger->pushHandler( $handler );
		$logger->pushProcessor( new \Monolog\Processor\IntrospectionProcessor() );

		return $logger;
	},
	'logger.zorgned'                     => function ( Container $container ) {
		return new LoggerZorgNed( $container->get( 'message.logger' ) );
	},
);
