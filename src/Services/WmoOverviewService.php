<?php

declare(strict_types=1);

/**
 * Central place for resolving and filtering the Wmo-aanvragen of a resident.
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

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\ZorgNed\Repositories\AanvragenRepository;

/**
 * ZorgNed does not exclusively return Wmo data: the "regeling" a resident's
 * aanvraag falls under can be any regulation (Wmo, Jeugdwet, ...). This is
 * the single place that decides what counts as "Wmo" for this gemeente, so
 * no ZorgNed-specific regeling checks are needed in blocks or templates.
 *
 * @since 0.1.0
 */
class WmoOverviewService
{
	protected AanvragenRepository $repository;
	protected string $wmo_regeling_identificatie;

	public function __construct( AanvragenRepository $repository, string $wmo_regeling_identificatie )
	{
		$this->repository                 = $repository;
		$this->wmo_regeling_identificatie = $wmo_regeling_identificatie;
	}

	/**
	 * @return Aanvraag[]
	 */
	public function get_wmo_aanvragen_for_resident( string $bsn, string $gemeentecode ): array
	{
		$wmo_regeling = trim( $this->wmo_regeling_identificatie );

		// Filter server-side when a Wmo regeling identificatie is configured for this gemeente.
		$aanvragen = $this->repository->for_resident( $bsn, $gemeentecode, '' !== $wmo_regeling ? $wmo_regeling : null );

		if ('' === $wmo_regeling) {
			// Not configured yet: return everything rather than guessing which
			// regeling represents Wmo. See the "Wmo regeling identificatie" setting.
			return $aanvragen;
		}

		// Response-side safety net: the request-level filter is not guaranteed
		// to be exhaustive, so aanvragen for other regelingen are filtered out here too.
		return array_values(
			array_filter(
				$aanvragen,
				static function ( Aanvraag $aanvraag ) use ( $wmo_regeling ): bool {
					return $aanvraag->regeling->identificatie === $wmo_regeling;
				}
			)
		);
	}
}
