<?php

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\Support\EnumValue;
use OWC\ZorgNed\Transformers\VoorzieningCardTransformer;

function make_card_test_aanvraag( string $identificatie, array $extra = array() ): Aanvraag
{
	return Aanvraag::fromArray(
		array_merge(
			array(
				'identificatie'       => $identificatie,
				'procesIdentificatie' => 'PROC',
				'casusIdentificatie'  => 'CASUS',
				'regeling'            => array(
					'identificatie' => 'WMO',
					'omschrijving'  => 'Wmo',
				),
				'hulpvraag'           => array( 'datumRegistratie' => '2026-01-05' ),
			),
			$extra
		)
	);
}

function make_card_test_product( string $omschrijving, string $resultaat, ?array $toegewezen = null ): array
{
	return array_filter(
		array(
			'identificatie'     => 'BP-' . $omschrijving,
			'product'           => array(
				'identificatie'    => 'P-' . $omschrijving,
				'productsoortCode' => '01',
				'omschrijving'     => $omschrijving,
			),
			'resultaat'         => $resultaat,
			'toegewezenProduct' => $toegewezen,
		)
	);
}

it(
	'creates a lopende card for an aanvraag in behandeling',
	function () {
		$cards = ( new VoorzieningCardTransformer() )->to_cards(
			make_card_test_aanvraag( 'A-1', array( 'datumAanvraag' => '2026-10-13' ) )
		);

		expect( $cards )->toHaveCount( 1 )
		->and( $cards[0]['groep'] )->toBe( 'lopend' )
		->and( $cards[0]['card'] )->toBe(
			array(
				'appearance' => '',
				'title'      => 'Aanvraag in behandeling',
				'subTitle'   => 'Wmo',
				'context'    => 'Aangevraagd op 13 October 2026',
				'href'       => 'https://example.test/wmo-aanvraag/A-1/',
			)
		);
	}
);

it(
	'creates one card per voorziening with period and leverancier',
	function () {
		$aanvraag = make_card_test_aanvraag(
			'A-2',
			array(
				'beschikking' => array(
					'beschikkingNummer'  => 1,
					'beschikteProducten' => array(
						make_card_test_product(
							'Rolstoel',
							'toegewezen',
							array(
								'datumIngangGeldigheid' => '2025-02-01',
								'actueel'               => true,
								'leverancier'           => array(
									'identificatie' => 'L-1',
									'omschrijving'  => 'Welzorg',
								),
							)
						),
						make_card_test_product(
							'Huishoudelijke ondersteuning',
							'toegewezen',
							array(
								'datumIngangGeldigheid' => '2024-07-01',
								'datumEindeGeldigheid'  => '2025-11-30',
								'actueel'               => false,
								'toewijzingen'          => array(
									array(
										'toewijzingNummer' => 'TW-1',
										'leverancier'      => array(
											'identificatie' => 'L-2',
											'omschrijving' => 'TWB',
										),
									),
								),
							)
						),
					),
				),
			)
		);

		$cards = ( new VoorzieningCardTransformer() )->to_cards( $aanvraag );

		expect( $cards )->toHaveCount( 2 )
		->and( $cards[0]['groep'] )->toBe( 'lopend' )
		->and( $cards[0]['card']['title'] )->toBe( 'Rolstoel' )
		->and( $cards[0]['card']['subTitle'] )->toBe( 'Wmo · Welzorg' )
		->and( $cards[0]['card']['context'] )->toBe( 'Vanaf 1 February 2025' )
		->and( $cards[1]['groep'] )->toBe( 'afgesloten' )
		->and( $cards[1]['card']['subTitle'] )->toBe( 'Wmo · TWB' )
		->and( $cards[1]['card']['context'] )->toBe( '1 July 2024 t/m 30 November 2025' )
		->and( $cards[1]['card']['href'] )->toBe( 'https://example.test/wmo-aanvraag/A-2/' );
	}
);

it(
	'creates an afgesloten card for an afgewezen voorziening',
	function () {
		$aanvraag = make_card_test_aanvraag(
			'A-3',
			array(
				'beschikking' => array(
					'beschikkingNummer'  => 2,
					'datumAfgifte'       => '2026-06-08',
					'beschikteProducten' => array( make_card_test_product( 'Scootmobiel', 'afgewezen' ) ),
				),
			)
		);

		$cards = ( new VoorzieningCardTransformer() )->to_cards( $aanvraag );

		expect( $cards[0]['groep'] )->toBe( 'afgesloten' )
		->and( $cards[0]['card']['subTitle'] )->toBe( 'Wmo · Afgewezen' )
		->and( $cards[0]['card']['context'] )->toBe( 'Besluit op 8 June 2026' );
	}
);

it(
	'groups the cards into gepland, lopend and afgesloten, newest first',
	function () {
		$toegewezen = static fn ( string $omschrijving, string $start, bool $actueel, ?string $einde = null ): array => make_card_test_product(
			$omschrijving,
			'toegewezen',
			array(
				'datumIngangGeldigheid' => $start,
				'datumEindeGeldigheid'  => $einde,
				'actueel'               => $actueel,
			)
		);

		$aanvragen = array(
			make_card_test_aanvraag(
				'A-4',
				array(
					'beschikking' => array(
						'beschikkingNummer'  => 3,
						'beschikteProducten' => array(
							$toegewezen( 'Deeltaxi', '2018-01-01', true ),
							$toegewezen( 'Woonvoorziening', '2023-06-07', true ),
							$toegewezen( 'Begeleiding', '2025-04-15', false, '2025-10-31' ),
							$toegewezen( 'Rolstoel', '2027-03-01', false ),
							$toegewezen( 'Traplift', '2027-01-15', false ),
						),
					),
				)
			),
			make_card_test_aanvraag( 'A-5', array( 'datumAanvraag' => '2026-10-13' ) ),
		);

		$groups = ( new VoorzieningCardTransformer( new DateTimeImmutable( '2026-12-17' ) ) )->to_card_groups( $aanvragen );

		expect( array_keys( $groups ) )->toBe( array( 'gepland', 'lopend', 'afgesloten' ) )
		->and( array_column( $groups['gepland'], 'title' ) )->toBe( array( 'Rolstoel', 'Traplift' ) )
		->and( array_column( $groups['lopend'], 'title' ) )->toBe( array( 'Aanvraag in behandeling', 'Woonvoorziening', 'Deeltaxi' ) )
		->and( array_column( $groups['afgesloten'], 'title' ) )->toBe( array( 'Begeleiding' ) );
	}
);

it(
	'keeps a voorziening with an unknown resultaat as a lopende card without "Afgewezen"',
	function () {
		EnumValue::onUnknownValue( static fn () => null );

		try {
			$aanvraag = make_card_test_aanvraag(
				'A-6',
				array(
					'beschikking' => array(
						'beschikkingNummer'  => 4,
						'datumAfgifte'       => '2026-06-08',
						'beschikteProducten' => array( make_card_test_product( 'Traplift', 'ingetrokken' ) ),
					),
				)
			);
		} finally {
			EnumValue::onUnknownValue( null );
		}

		$cards = ( new VoorzieningCardTransformer() )->to_cards( $aanvraag );

		expect( $cards[0]['groep'] )->toBe( 'lopend' )
		->and( $cards[0]['card']['subTitle'] )->toBe( 'Wmo' )
		->and( $cards[0]['card']['context'] )->toBe( 'Besluit op 8 June 2026' );
	}
);

it(
	'shows a toegewezen voorziening that starts in the future as gepland, also when not actueel',
	function () {
		$aanvraag = make_card_test_aanvraag(
			'A-7',
			array(
				'beschikking' => array(
					'beschikkingNummer'  => 5,
					'beschikteProducten' => array(
						make_card_test_product(
							'Rolstoel',
							'toegewezen',
							array(
								'datumIngangGeldigheid' => '2026-06-01',
								'actueel'               => false,
							)
						),
					),
				),
			)
		);

		$cards = ( new VoorzieningCardTransformer( new DateTimeImmutable( '2026-05-01' ) ) )->to_cards( $aanvraag );

		expect( $cards[0]['groep'] )->toBe( 'gepland' )
		->and( $cards[0]['card']['context'] )->toBe( 'Vanaf 1 June 2026' );
	}
);
