<?php
/**
 * Base block for blocks that show the resident's Wmo aanvragen.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Blocks;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\ZorgNed\Auth\ResidentContext;
use OWC\ZorgNed\ContainerResolver;
use OWC\ZorgNed\Services\LoggerService;
use Throwable;

/**
 * @since 0.1.0
 */
abstract class AanvragenBlock extends Block
{
	/**
	 * Retrieves the Wmo aanvragen of the resident and passes them to the callback,
	 * or renders an error when they cannot be retrieved.
	 *
	 * @param callable(Aanvraag[]): string $render
	 */
	protected function render_with_aanvragen( callable $render ): string
	{
		$gemeentecode = ResidentContext::make()->gemeentecode();

		if ('' === $gemeentecode) {
			LoggerService::log( 'error', 'Geen gemeentecode geconfigureerd voor de ZorgNed-koppeling.' );

			return owc_zorgned_render_view(
				'owc-error',
				array( 'message' => __( 'Deze functionaliteit is nog niet correct geconfigureerd.', 'owc-zorgned' ) )
			);
		}

		try {
			$aanvragen = ContainerResolver::make()->get( 'zorgned.wmo-overview-service' )
				->get_wmo_aanvragen_for_resident( $this->bsn, $gemeentecode );
		} catch (Throwable $e) {
			LoggerService::log_exception( $e, array( 'context' => 'Ophalen Wmo-aanvragen uit ZorgNed' ) );

			return owc_zorgned_render_view(
				'owc-error',
				array( 'message' => __( 'Je Wmo-gegevens konden niet worden opgehaald. Probeer het later opnieuw.', 'owc-zorgned' ) )
			);
		}

		return $render( $aanvragen );
	}
}
