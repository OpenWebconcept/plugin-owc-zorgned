<?php

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\DTO\Regeling;
use OWC\Api\ZorgNed\DTO\Hulpvraag;
use OWC\ZorgNed\Repositories\AanvragenRepository;
use OWC\ZorgNed\Services\WmoOverviewService;

function make_test_aanvraag( string $identificatie, string $regeling_identificatie ): Aanvraag
{
	return new Aanvraag(
		$identificatie,
		'PROC-1',
		'CASUS-1',
		new Regeling( $regeling_identificatie, $regeling_identificatie ),
		new Hulpvraag( '2026-01-01' )
	);
}

it(
	'filters out aanvragen for other regelingen when a Wmo regeling identificatie is configured',
	function () {
		$repository = new class() extends AanvragenRepository {
			public function __construct()
			{
			}

			// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Must match the parent signature.
			public function for_resident( string $bsn, string $gemeentecode, ?string $regeling = null ): array
			{
				return array(
					make_test_aanvraag( 'A-1', 'WMO' ),
					make_test_aanvraag( 'A-2', 'JEUGDWET' ),
				);
			}
		};

		$service = new WmoOverviewService( $repository, 'WMO' );
		$result  = $service->get_wmo_aanvragen_for_resident( '123456789', '0344' );

		expect( $result )->toHaveCount( 1 )
		->and( $result[0]->identificatie )->toBe( 'A-1' );
	}
);

it(
	'returns everything unfiltered when no Wmo regeling identificatie is configured',
	function () {
		$repository = new class() extends AanvragenRepository {
			public function __construct()
			{
			}

			// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Must match the parent signature.
			public function for_resident( string $bsn, string $gemeentecode, ?string $regeling = null ): array
			{
				return array(
					make_test_aanvraag( 'A-1', 'WMO' ),
					make_test_aanvraag( 'A-2', 'JEUGDWET' ),
				);
			}
		};

		$service = new WmoOverviewService( $repository, '' );

		expect( $service->get_wmo_aanvragen_for_resident( '123456789', '0344' ) )->toHaveCount( 2 );
	}
);

it(
	'passes the configured regeling identificatie through as a request-side filter',
	function () {
		$repository = new class() extends AanvragenRepository {
			public ?string $received_regeling = null;

			public function __construct()
			{
			}

			public function for_resident( string $bsn, string $gemeentecode, ?string $regeling = null ): array
			{
				$this->received_regeling = $regeling;

				return array();
			}
		};

		$service = new WmoOverviewService( $repository, 'WMO' );
		$service->get_wmo_aanvragen_for_resident( '123456789', '0344' );

		expect( $repository->received_regeling )->toBe( 'WMO' );
	}
);
