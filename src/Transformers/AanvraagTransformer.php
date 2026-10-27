<?php
/**
 * Transforms an Aanvraag DTO into a view-ready array.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Transformers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\Api\ZorgNed\DTO\Levering;
use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\DTO\Toewijzing;
use OWC\Api\ZorgNed\DTO\Beschikking;
use OWC\Api\ZorgNed\DTO\Documentinfo;
use OWC\Api\ZorgNed\DTO\BeschiktProduct;
use OWC\Api\ZorgNed\Enum\ResultaatEnum;
use OWC\Api\ZorgNed\DTO\ToegewezenProduct;
use OWC\ZorgNed\Providers\DocumentDownloadServiceProvider;

/**
 * Produces both overview and detail information for an aanvraag in a single
 * array, so blocks/templates never need to know about ZorgNed DTOs directly.
 *
 * @since 0.1.0
 */
class AanvraagTransformer
{
	public function to_view_array( Aanvraag $aanvraag ): array
	{
		return array(
			'identificatie'    => $aanvraag->identificatie,
			'regeling'         => $aanvraag->regeling->omschrijving,
			'hulpvraag_datum'  => $this->format_date( $aanvraag->hulpvraag->datumRegistratie ),
			'datum_aanmelding' => $this->format_date( $aanvraag->datumAanmelding ),
			'datum_aanvraag'   => $this->format_date( $aanvraag->datumAanvraag ),
			'status'           => $this->resolve_status( $aanvraag->beschikking ),
			'beschikking'      => null === $aanvraag->beschikking ? null : $this->map_beschikking( $aanvraag->beschikking ),
			'documenten'       => array_map( array( $this, 'map_document' ), $aanvraag->documenten ),
		);
	}

	private function resolve_status( ?Beschikking $beschikking ): string
	{
		if (null === $beschikking || array() === $beschikking->beschikteProducten) {
			return __( 'In behandeling', 'owc-zorgned' );
		}

		$resultaten = array_map(
			static function ( BeschiktProduct $product ) {
				return $product->resultaat;
			},
			$beschikking->beschikteProducten
		);

		if (in_array( ResultaatEnum::Toegewezen, $resultaten, true )) {
			return __( 'Toegewezen', 'owc-zorgned' );
		}

		return __( 'Afgewezen', 'owc-zorgned' );
	}

	private function map_beschikking( Beschikking $beschikking ): array
	{
		return array(
			'beschikking_nummer' => $beschikking->beschikkingNummer,
			'datum_afgifte'      => $this->format_date( $beschikking->datumAfgifte ),
			'toelichting'        => $beschikking->toelichting,
			'producten'          => array_map( array( $this, 'map_beschikt_product' ), $beschikking->beschikteProducten ),
		);
	}

	private function map_beschikt_product( BeschiktProduct $product ): array
	{
		return array(
			'omschrijving'       => $product->product->omschrijving,
			'resultaat'          => $product->resultaat?->value,
			'toegewezen_product' => null === $product->toegewezenProduct ? null : $this->map_toegewezen_product( $product->toegewezenProduct ),
		);
	}

	private function map_toegewezen_product( ToegewezenProduct $product ): array
	{
		return array(
			'geldig_vanaf'  => $this->format_date( $product->datumIngangGeldigheid ),
			'geldig_tot'    => $this->format_date( $product->datumEindeGeldigheid ),
			'actueel'       => $product->actueel,
			'omvang'        => $product->omvang?->omschrijving,
			'budget'        => $product->budget,
			'leveringsvorm' => $product->leveringsvorm?->value,
			'leverancier'   => $product->leverancier?->omschrijving,
			'toelichting'   => $product->toelichting,
			'toewijzingen'  => array_map( array( $this, 'map_toewijzing' ), $product->toewijzingen ),
		);
	}

	private function map_toewijzing( Toewijzing $toewijzing ): array
	{
		return array(
			'toewijzing_nummer'    => $toewijzing->toewijzingNummer,
			'ingangsdatum'         => $this->format_date( $toewijzing->ingangsdatum ),
			'einddatum'            => $this->format_date( $toewijzing->einddatum ),
			'leverancier'          => $toewijzing->leverancier->omschrijving,
			'referentie_aanbieder' => $toewijzing->referentieAanbieder,
			'leveringen'           => array_map( array( $this, 'map_levering' ), $toewijzing->leveringen ),
		);
	}

	private function map_levering( Levering $levering ): array
	{
		return array(
			'begindatum'        => $this->format_date( $levering->begindatum ),
			'einddatum'         => $this->format_date( $levering->einddatum ),
			'reden_beeindiging' => $levering->redenBeeindiging?->omschrijving,
		);
	}

	private function map_document( Documentinfo $document ): array
	{
		return array(
			'identificatie' => $document->documentidentificatie,
			'omschrijving'  => $document->omschrijving ?? $document->bestandsnaam ?? __( 'Document', 'owc-zorgned' ),
			'datum'         => $this->format_date( $document->datumDefinitief ),
			'url'           => DocumentDownloadServiceProvider::document_url( $document->documentidentificatie ),
		);
	}

	private function format_date( ?string $date ): ?string
	{
		if (null === $date || '' === $date) {
			return null;
		}

		$timestamp = strtotime( $date );

		if (false === $timestamp) {
			return $date;
		}

		return date_i18n( 'j F Y', $timestamp );
	}
}
