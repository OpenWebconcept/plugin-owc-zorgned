<?php

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\DTO\Regeling;
use OWC\Api\ZorgNed\DTO\Hulpvraag;
use OWC\Api\ZorgNed\Enum\LeveringsvormEnum;
use OWC\Api\ZorgNed\Enum\ResultaatEnum;
use OWC\Api\ZorgNed\Support\EnumValue;
use OWC\ZorgNed\Transformers\AanvraagTransformer;

/**
 * Transforms an aanvraag with a single beschikt product with the given resultaat and leveringsvorm.
 */
function transform_aanvraag_with_product( string $resultaat, string $leveringsvorm = 'zin' ): array
{
	$aanvraag = Aanvraag::fromArray(
		array(
			'identificatie'       => 'AANVR-ENUM',
			'procesIdentificatie' => 'PROC',
			'casusIdentificatie'  => 'CASUS',
			'regeling'            => array(
				'identificatie' => 'WMO',
				'omschrijving'  => 'Wmo',
			),
			'hulpvraag'           => array( 'datumRegistratie' => '2026-01-05' ),
			'beschikking'         => array(
				'beschikkingNummer'  => 1,
				'beschikteProducten' => array(
					array(
						'identificatie'     => 'BP-1',
						'product'           => array(
							'identificatie'    => 'P-1',
							'productsoortCode' => '01',
							'omschrijving'     => 'Rolstoel',
						),
						'resultaat'         => $resultaat,
						'toegewezenProduct' => array(
							'datumIngangGeldigheid' => '2026-02-01',
							'actueel'               => true,
							'leveringsvorm'         => $leveringsvorm,
						),
					),
				),
			),
		)
	);

	return ( new AanvraagTransformer() )->to_view_array( $aanvraag );
}

it(
	'transforms an aanvraag without a beschikking into an "in behandeling" status',
	function () {
		$aanvraag = new Aanvraag(
			'AANVR-1',
			'PROC-1',
			'CASUS-1',
			new Regeling( 'WMO', 'Wet maatschappelijke ondersteuning' ),
			new Hulpvraag( '2026-01-05' )
		);

		$view = ( new AanvraagTransformer() )->to_view_array( $aanvraag );

		expect( $view['identificatie'] )->toBe( 'AANVR-1' )
		->and( $view['regeling'] )->toBe( 'Wet maatschappelijke ondersteuning' )
		->and( $view['status'] )->toBe( 'In behandeling' )
		->and( $view['beschikking'] )->toBeNull()
		->and( $view['documenten'] )->toBe( array() );
	}
);

it(
	'maps a full beschikking with a toegewezen product and toewijzing',
	function () {
		$data = array(
			'identificatie'       => 'AANVR-2',
			'procesIdentificatie' => 'PROC-2',
			'casusIdentificatie'  => 'CASUS-2',
			'regeling'            => array(
				'identificatie' => 'WMO',
				'omschrijving'  => 'Wmo',
			),
			'hulpvraag'           => array( 'datumRegistratie' => '2026-01-05' ),
			'beschikking'         => array(
				'beschikkingNummer'  => 999,
				'beschikteProducten' => array(
					array(
						'identificatie'     => 'PROD-1',
						'product'           => array(
							'identificatie'    => 'P-1',
							'productsoortCode' => 'HH',
							'omschrijving'     => 'Huishoudelijke hulp',
						),
						'resultaat'         => 'toegewezen',
						'toegewezenProduct' => array(
							'datumIngangGeldigheid' => '2026-02-01',
							'actueel'               => true,
							'leverancier'           => array(
								'identificatie' => 'L-1',
								'omschrijving'  => 'Zorgaanbieder X',
							),
							'toewijzingen'          => array(
								array(
									'toewijzingNummer' => 'TW-1',
									'leverancier'      => array(
										'identificatie' => 'L-1',
										'omschrijving'  => 'Zorgaanbieder X',
									),
								),
							),
						),
					),
				),
			),
		);

		$view = ( new AanvraagTransformer() )->to_view_array( Aanvraag::fromArray( $data ) );

		expect( $view['status'] )->toBe( 'Toegewezen' )
		->and( $view['beschikking']['beschikking_nummer'] )->toBe( 999 )
		->and( $view['beschikking']['producten'][0]['omschrijving'] )->toBe( 'Huishoudelijke hulp' )
		->and( $view['beschikking']['producten'][0]['toegewezen_product']['leverancier'] )->toBe( 'Zorgaanbieder X' )
		->and( $view['beschikking']['producten'][0]['toegewezen_product']['toewijzingen'][0]['toewijzing_nummer'] )->toBe( 'TW-1' );
	}
);

it(
	'adds a download url to each document',
	function () {
		$aanvraag = Aanvraag::fromArray(
			array(
				'identificatie'       => 'AANVR-3',
				'procesIdentificatie' => 'PROC-3',
				'casusIdentificatie'  => 'CASUS-3',
				'regeling'            => array(
					'identificatie' => 'WMO',
					'omschrijving'  => 'Wmo',
				),
				'hulpvraag'           => array( 'datumRegistratie' => '2026-01-05' ),
				'documenten'          => array(
					array(
						'documentidentificatie' => 'DOC 1/2',
						'datumDefinitief'       => '2026-02-02T10:30:00',
						'omschrijving'          => 'Beschikking',
					),
				),
			)
		);

		$view = ( new AanvraagTransformer() )->to_view_array( $aanvraag );

		expect( $view['documenten'][0]['url'] )->toBe( 'https://example.test/wmo-document/DOC%201%2F2/' );
	}
);

it(
	'has a label for every leveringsvorm',
	function ( LeveringsvormEnum $leveringsvorm ) {
		$view = transform_aanvraag_with_product( 'toegewezen', $leveringsvorm->value );

		expect( $view['beschikking']['producten'][0]['toegewezen_product']['leveringsvorm_label'] )->toBeString()->not->toBeEmpty();
	}
)->with( LeveringsvormEnum::cases() );

it(
	'has a label for every resultaat',
	function ( ResultaatEnum $resultaat ) {
		$view = transform_aanvraag_with_product( $resultaat->value );

		expect( $view['beschikking']['producten'][0]['resultaat_label'] )->toBeString()->not->toBeEmpty();
	}
)->with( ResultaatEnum::cases() );

it(
	'shows an unknown resultaat as is, not as afgewezen',
	function () {
		EnumValue::onUnknownValue( static fn () => null );

		try {
			$view = transform_aanvraag_with_product( 'ingetrokken' );
		} finally {
			EnumValue::onUnknownValue( null );
		}

		expect( $view['status'] )->toBe( 'Besluit genomen' )
		->and( $view['beschikking']['producten'][0]['resultaat_label'] )->toBe( 'Ingetrokken' );
	}
);

it(
	'shows an unknown leveringsvorm as is',
	function () {
		EnumValue::onUnknownValue( static fn () => null );

		try {
			$view = transform_aanvraag_with_product( 'toegewezen', 'voucher' );
		} finally {
			EnumValue::onUnknownValue( null );
		}

		expect( $view['beschikking']['producten'][0]['toegewezen_product']['leveringsvorm_label'] )->toBe( 'Voucher' );
	}
);

it(
	'gives a toegewezen voorziening that starts in the future the status "Nog niet ingegaan"',
	function () {
		$aanvraag = Aanvraag::fromArray(
			array(
				'identificatie'       => 'AANVR-4',
				'procesIdentificatie' => 'PROC-4',
				'casusIdentificatie'  => 'CASUS-4',
				'regeling'            => array(
					'identificatie' => 'WMO',
					'omschrijving'  => 'Wmo',
				),
				'hulpvraag'           => array( 'datumRegistratie' => '2026-01-05' ),
				'beschikking'         => array(
					'beschikkingNummer'  => 4,
					'beschikteProducten' => array(
						array(
							'identificatie'     => 'BP-1',
							'product'           => array(
								'identificatie'    => 'P-1',
								'productsoortCode' => '01',
								'omschrijving'     => 'Rolstoel',
							),
							'resultaat'         => 'toegewezen',
							'toegewezenProduct' => array(
								'datumIngangGeldigheid' => '2026-06-01',
								'actueel'               => false,
							),
						),
					),
				),
			)
		);

		$view = ( new AanvraagTransformer( new DateTimeImmutable( '2026-05-01' ) ) )->to_view_array( $aanvraag );

		expect( $view['beschikking']['producten'][0]['toegewezen_product']['status'] )->toBe( 'nog-niet-ingegaan' )
		->and( $view['beschikking']['producten'][0]['toegewezen_product']['status_label'] )->toBe( 'Nog niet ingegaan' );
	}
);
