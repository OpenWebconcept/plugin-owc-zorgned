<?php
/**
 * Register the owc/zorgned-api package's WordPress integration.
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

use OWC\Api\ZorgNed\Support\EnumValue;
use OWC\Api\ZorgNed\WordPress\ClientProvider;
use OWC\Api\ZorgNed\WordPress\SettingsProvider;
use OWC\ZorgNed\Services\LoggerService;

/**
 * Registers the settings page and API client provided by owc/zorgned-api,
 * so the connection can be configured through WordPress. See
 * vendor/owc/zorgned-api/docs/wordpress.md for what these providers do.
 *
 * @since 0.1.0
 */
class ZorgNedApiServiceProvider extends ServiceProvider
{
	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		( new SettingsProvider() )->register();
		( new ClientProvider() )->register();

		// Values ZorgNed returns that this plugin does not know yet end up in the plugin log.
		EnumValue::onUnknownValue(
			static function ( string $message ): void {
				LoggerService::log( 'warning', $message );
			}
		);
	}
}
