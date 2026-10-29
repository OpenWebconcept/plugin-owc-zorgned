<?php
/**
 * Register service provider.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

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

	/**
	 * Registers a rewrite rule and flushes the rewrite rules once when the rule is not stored yet,
	 * e.g. after updating an already active plugin, where no activation hook runs.
	 */
	protected function add_rewrite_rule_and_flush_when_missing( string $regex, string $query ): void
	{
		add_rewrite_rule( $regex, $query, 'top' );

		$rules = get_option( 'rewrite_rules' );

		if (is_array( $rules ) && ! array_key_exists( $regex, $rules )) {
			flush_rewrite_rules( false );
		}
	}
}
