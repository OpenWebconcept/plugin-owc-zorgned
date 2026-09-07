<?php

declare(strict_types=1);

/**
 * Logger service.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed\Services;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use Throwable;
use Exception;
use Monolog\Level;
use OWC\ZorgNed\ContainerResolver;

/**
 * Logger service.
 *
 * @since 0.1.0
 */
class LoggerService
{
	public static function log( string $level, string $message, array $context = array() ): void
	{
		$logger = ContainerResolver::make()->get( 'logger.zorgned' );

		switch (strtolower( $level )) {
			case 'debug':
				$logger->debug( $message, $context );

				break;
			case 'info':
				$logger->info( $message, $context );

				break;
			case 'notice':
				$logger->notice( $message, $context );

				break;
			case 'warning':
				$logger->warning( $message, $context );

				break;
			case 'error':
				$logger->error( $message, $context );

				break;
		}
	}

	public static function log_exception( Throwable $exception, array $context = array() ): void
	{
		try {
			$level  = Level::from( $exception->getCode() );
			$method = $level->toPsrLogLevel();
		} catch (Throwable $e) {
			$method = 'error';
		}

		$logger = ContainerResolver::make()->get( 'logger.zorgned' );

		if ( ! method_exists( $logger, $method )) {
			$method = 'error';
		}

		/**
		 * Intercept the exception for further processing, such as logging to e.g. Sentry from the project itself.
		 *
		 * @param Throwable $exception The exception to intercept.
		 * @param string $method PSR-3 log level name (e.g. 'error', 'debug').
		 */
		do_action( 'owcz::exception/intercept', $exception, $method );

		$logger->$method( $exception->getMessage(), $context );
	}
}
