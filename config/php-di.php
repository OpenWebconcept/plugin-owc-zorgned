<?php

declare(strict_types=1);

use DI\Container;
use OWC\ZorgNed\LoggerZorgNed;
use OWC\ZorgNed\Services\WmoOverviewService;
use OWC\ZorgNed\Repositories\AanvragenRepository;

use function OWC\Api\ZorgNed\zorgnedSetting;
use function OWC\Api\ZorgNed\zorgnedApiClient;

/**
 * Link interfaces to their concretions.
 */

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
	'message.logger.path'                => sprintf( '%s/owc-zorgned-log.json', dirname( ABSPATH ) ),
	'message.logger'                     => function ( Container $container ) {
		$logger    = new \Monolog\Logger( 'owc_zorgned_log' );
		$max_files = apply_filters( 'owcz::logger/rotating_filer_handler_max_files', OWC_ZORGNED_LOGGER_DEFAULT_MAX_FILES );

		$handler = ( new \Monolog\Handler\RotatingFileHandler(
			filename: $container->get( 'message.logger.path' ),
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
