<?php

declare(strict_types=1);

use DI\Container;
use OWC\Api\ZorgNed\Credentials;
use OWC\Api\ZorgNed\Client\ClientFactory;
use OWC\ZorgNed\LoggerZorgNed;
use OWC\ZorgNed\Settings\Settings;
use OWC\ZorgNed\Services\WmoOverviewService;
use OWC\ZorgNed\Repositories\AanvragenRepository;

/**
 * Link interfaces to their concretions.
 */

return array(
	/**
	 * Settings.
	 */
	'zorgned.settings'                   => function ( Container $container, string $type, string $name ) {
		return Settings::make( OWC_ZORGNED_SETTINGS_KEY )->get( $name );
	},
	'zorgned.base-url'                   => function ( Container $container ) {
		return (string) $container->make( 'zorgned.settings', array( 'zorgned-base-url' ) );
	},
	'zorgned.gemeentecode'               => function ( Container $container ) {
		return (string) $container->make( 'zorgned.settings', array( 'zorgned-gemeentecode' ) );
	},
	'zorgned.wmo-regeling-identificatie' => function ( Container $container ) {
		return (string) $container->make( 'zorgned.settings', array( 'zorgned-wmo-regeling-identificatie' ) );
	},

	/**
	 * ZorgNed API client.
	 */
	'zorgned.credentials'                => function ( Container $container ) {
		$credentials = new Credentials();

		$public  = (string) $container->make( 'zorgned.settings', array( 'zorgned-ssl-public-cert-file' ) );
		$private = (string) $container->make( 'zorgned.settings', array( 'zorgned-ssl-private-cert-file' ) );
		$ca      = (string) $container->make( 'zorgned.settings', array( 'zorgned-ssl-ca-cert-file' ) );

		if ('' !== $public && '' !== $private) {
			$credentials->setPublicCertificate( $public );
			$credentials->setPrivateCertificate( $private );
			$credentials->setCaCertificate( $ca );
		}

		return $credentials;
	},
	'zorgned.client'                     => function ( Container $container ) {
		return ClientFactory::make(
			$container->get( 'zorgned.credentials' ),
			$container->get( 'zorgned.base-url' )
		);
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
	'message.logger.active'              => function ( Container $container ) {
		return (bool) $container->make( 'zorgned.settings', array( 'zorgned-enable-logging' ) );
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
