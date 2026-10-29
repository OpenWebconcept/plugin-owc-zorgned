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

use DateTimeImmutable;
use OWC\Api\ZorgNed\DTO\Levering;
use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\DTO\Toewijzing;
use OWC\Api\ZorgNed\DTO\Beschikking;
use OWC\Api\ZorgNed\DTO\Documentinfo;
use OWC\Api\ZorgNed\DTO\BeschiktProduct;
use OWC\Api\ZorgNed\Enum\ResultaatEnum;
use OWC\Api\ZorgNed\Enum\LeveringsvormEnum;
use OWC\Api\ZorgNed\DTO\ToegewezenProduct;
use OWC\ZorgNed\Providers\DocumentDownloadServiceProvider;
use OWC\ZorgNed\Support\VoorzieningStatus;

/**
 * Produces both overview and detail information for an aanvraag in a single
 * array, so blocks/templates never need to know about ZorgNed DTOs directly.
 *
 * @since 0.1.0
 */
class AanvraagTransformer
{
	use FormatsDates;

	private DateTimeImmutable $today;

	public function __construct( ?DateTimeImmutable $today = null )
	{
		$this->today = $today ?? current_datetime();
	}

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

		// Only "afgewezen" when every product is: an unknown resultaat must not be shown as a rejection.
		$niet_afgewezen = array_filter(
			$resultaten,
			static fn ( ?ResultaatEnum $resultaat ): bool => ResultaatEnum::Afgewezen !== $resultaat
		);

		if (array() === $niet_afgewezen) {
			return __( 'Afgewezen', 'owc-zorgned' );
		}

		return __( 'Besluit genomen', 'owc-zorgned' );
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
			'resultaat_label'    => null === $product->resultaat ? $this->unknown_code_label( $product->resultaatCode ) : $this->resultaat_label( $product->resultaat ),
			'toegewezen_product' => null === $product->toegewezenProduct ? null : $this->map_toegewezen_product( $product->toegewezenProduct ),
		);
	}

	private function map_toegewezen_product( ToegewezenProduct $product ): array
	{
		$status = VoorzieningStatus::for_product( $product, $this->today );

		return array(
			'geldig_vanaf'        => $this->format_date( $product->datumIngangGeldigheid ),
			'geldig_tot'          => $this->format_date( $product->datumEindeGeldigheid ),
			'actueel'             => $product->actueel,
			'status'              => $status->value,
			'status_label'        => $status->label(),
			'omvang'              => $product->omvang?->omschrijving,
			'budget'              => $product->budget,
			'leveringsvorm'       => $product->leveringsvorm?->value,
			'leveringsvorm_label' => null === $product->leveringsvorm ? $this->unknown_code_label( $product->leveringsvormCode ) : $this->leveringsvorm_label( $product->leveringsvorm ),
			'leverancier'         => $product->leverancier?->omschrijving,
			'toelichting'         => $product->toelichting,
			'toewijzingen'        => array_map( array( $this, 'map_toewijzing' ), $product->toewijzingen ),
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
			'extensie'      => strtolower( pathinfo( (string) $document->bestandsnaam, PATHINFO_EXTENSION ) ),
		);
	}

	/**
	 * Labels follow the descriptions of LeveringsvormEnum in the ZorgNed OpenAPI spec.
	 * The match is exhaustive: a new enum case without a label fails AanvraagTransformerTest.
	 */
	private function leveringsvorm_label( LeveringsvormEnum $leveringsvorm ): string
	{
		return match ($leveringsvorm) {
			LeveringsvormEnum::Zin => __( 'Zorg in natura', 'owc-zorgned' ),
			LeveringsvormEnum::Pgb => __( 'Persoonsgebonden budget (pgb)', 'owc-zorgned' ),
			LeveringsvormEnum::Fin => __( 'Financiële tegemoetkoming in de kosten', 'owc-zorgned' ),
			LeveringsvormEnum::Omniet => __( 'Om niet', 'owc-zorgned' ),
			LeveringsvormEnum::RenteLozeLening => __( 'Renteloze lening', 'owc-zorgned' ),
			LeveringsvormEnum::RenteDragendeLening => __( 'Rentedragende lening', 'owc-zorgned' ),
		};
	}

	/**
	 * The match is exhaustive: a new enum case without a label fails AanvraagTransformerTest.
	 */
	private function resultaat_label( ResultaatEnum $resultaat ): string
	{
		return match ($resultaat) {
			ResultaatEnum::Toegewezen => __( 'Toegewezen', 'owc-zorgned' ),
			ResultaatEnum::Afgewezen => __( 'Afgewezen', 'owc-zorgned' ),
		};
	}

	/**
	 * A value ZorgNed returns that is not (yet) a known enum case is shown as is, better
	 * something than nothing. The unknown value itself is logged by the zorgned-api package.
	 */
	private function unknown_code_label( ?string $code ): ?string
	{
		return null === $code ? null : ucfirst( $code );
	}
}
