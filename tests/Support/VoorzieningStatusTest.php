<?php

use OWC\Api\ZorgNed\DTO\ToegewezenProduct;
use OWC\ZorgNed\Support\VoorzieningStatus;

/**
 * The status on 1 May 2026 of a toegewezen product with the given geldigheid.
 */
function voorziening_status_on_1_may_2026( string $ingang, ?string $einde, bool $actueel ): VoorzieningStatus
{
	$product = ToegewezenProduct::fromArray(
		array_filter(
			array(
				'datumIngangGeldigheid' => $ingang,
				'datumEindeGeldigheid'  => $einde,
				'actueel'               => $actueel,
			),
			static fn ( $value ): bool => null !== $value
		)
	);

	return VoorzieningStatus::for_product( $product, new DateTimeImmutable( '2026-05-01' ) );
}

it(
	'determines the status from the geldigheid only, ignoring actueel',
	function ( string $ingang, ?string $einde, bool $actueel, VoorzieningStatus $expected ) {
		expect( voorziening_status_on_1_may_2026( $ingang, $einde, $actueel ) )->toBe( $expected );
	}
)->with(
	array(
		'started, no einddatum, actueel'     => array( '2026-01-01', null, true, VoorzieningStatus::Lopend ),
		'starts in the future, not actueel'  => array( '2026-06-01', null, false, VoorzieningStatus::NogNietIngegaan ),
		'starts in the future, actueel'      => array( '2026-06-01', '2027-05-31', true, VoorzieningStatus::NogNietIngegaan ),
		'starts today'                       => array( '2026-05-01', null, true, VoorzieningStatus::Lopend ),
		'ends today, einddatum is inclusive' => array( '2025-05-01', '2026-05-01', true, VoorzieningStatus::Lopend ),
		'einddatum passed, still actueel'    => array( '2025-05-01', '2026-04-30', true, VoorzieningStatus::Beeindigd ),
		'within its dates, not actueel'      => array( '2026-01-01', '2026-12-31', false, VoorzieningStatus::Lopend ),
		'started, no einddatum, not actueel' => array( '2026-01-01', null, false, VoorzieningStatus::Lopend ),
		'einddatum passed, not actueel'      => array( '2025-05-01', '2026-04-30', false, VoorzieningStatus::Beeindigd ),
		'ISO 8601 dates'                     => array( '2026-06-01T00:00:00', null, false, VoorzieningStatus::NogNietIngegaan ),
		'unparsable ingangsdatum'            => array( 'onbekend', null, false, VoorzieningStatus::Lopend ),
	)
);

it(
	'puts a voorziening that has not started yet in the gepland tab',
	function () {
		expect( VoorzieningStatus::NogNietIngegaan->groep() )->toBe( 'gepland' )
		->and( VoorzieningStatus::Lopend->groep() )->toBe( 'lopend' )
		->and( VoorzieningStatus::Beeindigd->groep() )->toBe( 'afgesloten' );
	}
);

it(
	'has a label for every status',
	function ( VoorzieningStatus $status ) {
		expect( $status->label() )->toBeString()->not->toBeEmpty();
	}
)->with( VoorzieningStatus::cases() );
