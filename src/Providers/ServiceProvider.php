<?php

declare(strict_types=1);

/**
 * Register service provider.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

/**
 * Register service provider.
 *
 * @since 0.1.0
 */
class ServiceProvider
{
	public function register(): void
	{
	}

	public function boot(): void
	{
	}
}
