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
	 *
	 * The flush waits for wp_loaded: flushing during init would store the rules before other
	 * plugins and post types have registered theirs on a later init priority, and drop them.
	 */
	protected function add_rewrite_rule_and_flush_when_missing( string $regex, string $query ): void
	{
		add_rewrite_rule( $regex, $query, 'top' );

		if ($this->rewrite_rule_is_missing( $regex )) {
			add_action(
				'wp_loaded',
				function () use ( $regex ): void {
					// Checked again: another rule may have flushed the rules already in this request.
					if ($this->rewrite_rule_is_missing( $regex )) {
						flush_rewrite_rules( false );
					}
				}
			);
		}
	}

	private function rewrite_rule_is_missing( string $regex ): bool
	{
		$rules = get_option( 'rewrite_rules' );

		return is_array( $rules ) && ! array_key_exists( $regex, $rules );
	}
}
