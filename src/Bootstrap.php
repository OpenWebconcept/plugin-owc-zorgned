<?php
/**
 * Bootstrap providers and containers.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use DI\ContainerBuilder;
use OWC\ZorgNed\Providers\BladeServiceProvider;
use OWC\ZorgNed\Providers\BlockServiceProvider;
use OWC\ZorgNed\Providers\DocumentDownloadServiceProvider;
use OWC\ZorgNed\Providers\ZorgNedApiServiceProvider;
use Psr\Container\ContainerInterface;

require_once __DIR__ . '/helpers.php';

/**
 * Bootstrap providers and containers.
 *
 * @since 0.1.0
 */
final class Bootstrap
{
	/**
	 * Dependency Injection container.
	 *
	 * @var ContainerInterface
	 */
	private static ContainerInterface $container;

	/**
	 * Dependency providers.
	 *
	 * @var array
	 */
	private array $providers;

	/**
	 * Plugin constructor.
	 */
	public function __construct()
	{
		self::$container = $this->build_container();
		$this->providers = $this->get_providers();
		$this->register_providers();
		$this->boot_providers();
	}

	/**
	 * Gets all providers.
	 */
	protected function get_providers(): array
	{
		$providers = array(
			ZorgNedApiServiceProvider::class,
			BladeServiceProvider::class,
			BlockServiceProvider::class,
			DocumentDownloadServiceProvider::class,
		);

		foreach ($providers as &$provider) {
			$provider = self::$container->get( $provider );
		}

		return $providers;
	}

	/**
	 * Registers all providers.
	 */
	protected function register_providers(): void
	{
		foreach ($this->providers as $provider) {
			$provider->register();
		}
	}

	/**
	 * Boots all providers.
	 */
	protected function boot_providers(): void
	{
		foreach ($this->providers as $provider) {
			$provider->boot();
		}
	}

	/**
	 * Builds the container.
	 */
	protected function build_container(): ContainerInterface
	{
		$builder = new ContainerBuilder();

		// Use DIRECTORY_SEPARATOR to ensure the path works on both Windows and Unix-like systems.
		$config_path = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'php-di.php';

		$builder->addDefinitions( $config_path );

		return $builder->build();
	}

	public static function get_container(): ContainerInterface
	{
		return self::$container;
	}
}
