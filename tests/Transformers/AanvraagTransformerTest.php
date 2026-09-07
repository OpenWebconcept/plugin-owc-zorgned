<?php

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\DTO\Regeling;
use OWC\Api\ZorgNed\DTO\Hulpvraag;
use OWC\ZorgNed\Transformers\AanvraagTransformer;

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
