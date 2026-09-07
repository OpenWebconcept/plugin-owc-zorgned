<?php

declare(strict_types=1);

/**
 * A wrapper class for the Monolog Logger.
 * Integrates with the DI container to check if logging is enabled before processing log entries.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use Monolog\Level;
use Monolog\Logger;

/**
 * @since 0.1.0
 */
class LoggerZorgNed
{
	protected Logger $logger;

	public function __construct( Logger $logger )
	{
		$this->logger = $logger;
	}

	public function debug( string $message, array $context = array() ): void
	{
		$this->add_record( Level::fromName( 'debug' )->value, $message, $context );
	}

	public function info( string $message, array $context = array() ): void
	{
		$this->add_record( Level::fromName( 'info' )->value, $message, $context );
	}

	public function notice( string $message, array $context = array() ): void
	{
		$this->add_record( Level::fromName( 'notice' )->value, $message, $context );
	}

	public function warning( string $message, array $context = array() ): void
	{
		$this->add_record( Level::fromName( 'warning' )->value, $message, $context );
	}

	public function error( string $message, array $context = array() ): void
	{
		$this->add_record( Level::fromName( 'error' )->value, $message, $context );
	}

	protected function add_record( int $level, string $message, array $context = array() ): void
	{
		if ( ! ( (bool) ContainerResolver::make()->get( 'message.logger.active' ) )) {
			return;
		}

		$this->logger->addRecord(
			$level,
			sprintf( 'OWC\ZorgNed: %s', $message ),
			$context
		);
	}
}
