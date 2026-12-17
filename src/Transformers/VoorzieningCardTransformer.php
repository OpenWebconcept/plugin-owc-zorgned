<?php
/**
 * Transforms aanvragen into case cards for the overview.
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
use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\DTO\BeschiktProduct;
use OWC\Api\ZorgNed\Enum\ResultaatEnum;
use OWC\ZorgNed\Providers\BlockServiceProvider;
use OWC\ZorgNed\Support\VoorzieningGroep;
use OWC\ZorgNed\Support\VoorzieningStatus;

/**
 * Produces one case card per voorziening (beschikt product). An aanvraag without
 * beschikte producten (in behandeling) gets a single card of its own. Every card
 * links to the detail page of the aanvraag it belongs to.
 *
 * @since 0.1.0
 */
class VoorzieningCardTransformer
{
	use FormatsDates;

	private DateTimeImmutable $today;

	public function __construct( ?DateTimeImmutable $today = null )
	{
		$this->today = $today ?? current_datetime();
	}

	/**
	 * @param Aanvraag[] $aanvragen
	 *
	 * @return array{gepland: array, lopend: array, afgesloten: array} Cards per group, newest first.
	 */
	public function to_card_groups( array $aanvragen ): array
	{
		$groups = array_fill_keys( VoorzieningGroep::ALL, array() );

		foreach ($aanvragen as $aanvraag) {
			foreach ($this->to_cards( $aanvraag ) as $card) {
				$groups[ $card['groep'] ][] = $card;
			}
		}

		return array_map( array( $this, 'sort_and_strip' ), $groups );
	}

	/**
	 * @return array<int, array{card: array, groep: string, sorteerdatum: string}>
	 */
	public function to_cards( Aanvraag $aanvraag ): array
	{
		$producten = $aanvraag->beschikking?->beschikteProducten ?? array();

		if (array() === $producten) {
			$datum = $aanvraag->datumAanvraag ?? $aanvraag->datumAanmelding ?? $aanvraag->hulpvraag->datumRegistratie;

			return array(
				$this->card(
					$aanvraag,
					__( 'Aanvraag in behandeling', 'owc-zorgned' ),
					array( $aanvraag->regeling->omschrijving ),
					$this->prefixed_date( __( 'Aangevraagd op', 'owc-zorgned' ), $datum ),
					VoorzieningGroep::LOPEND,
					$datum
				),
			);
		}

		return array_map(
			fn ( BeschiktProduct $product ): array => $this->product_card( $aanvraag, $product ),
			$producten
		);
	}

	private function product_card( Aanvraag $aanvraag, BeschiktProduct $product ): array
	{
		$regeling        = $aanvraag->regeling->omschrijving;
		$besluit_datum   = $aanvraag->beschikking?->datumAfgifte;
		$besluit_context = $this->prefixed_date( __( 'Besluit op', 'owc-zorgned' ), $besluit_datum );

		if (ResultaatEnum::Afgewezen === $product->resultaat) {
			return $this->card( $aanvraag, $product->product->omschrijving, array( $regeling, __( 'Afgewezen', 'owc-zorgned' ) ), $besluit_context, VoorzieningGroep::AFGESLOTEN, $besluit_datum );
		}

		// An unknown resultaat must not be shown as a rejection, keep the card visible as lopend.
		if (ResultaatEnum::Toegewezen !== $product->resultaat) {
			return $this->card( $aanvraag, $product->product->omschrijving, array( $regeling ), $besluit_context, VoorzieningGroep::LOPEND, $besluit_datum );
		}

		$toegewezen = $product->toegewezenProduct;

		if (null === $toegewezen) {
			return $this->card( $aanvraag, $product->product->omschrijving, array( $regeling, __( 'Toegewezen', 'owc-zorgned' ) ), $besluit_context, VoorzieningGroep::LOPEND, $besluit_datum );
		}

		$leverancier = $toegewezen->leverancier?->omschrijving ?? ( $toegewezen->toewijzingen[0] ?? null )?->leverancier->omschrijving;

		return $this->card(
			$aanvraag,
			$product->product->omschrijving,
			array( $regeling, $leverancier ),
			$this->period( $toegewezen->datumIngangGeldigheid, $toegewezen->datumEindeGeldigheid ),
			VoorzieningStatus::for_product( $toegewezen, $this->today )->groep(),
			$toegewezen->datumIngangGeldigheid
		);
	}

	private function card( Aanvraag $aanvraag, string $title, array $sub_title_parts, ?string $context, string $groep, ?string $sorteerdatum ): array
	{
		return array(
			'card'         => array(
				'appearance' => '',
				'title'      => $title,
				'subTitle'   => implode( ' · ', array_filter( $sub_title_parts ) ),
				'context'    => (string) $context,
				'href'       => BlockServiceProvider::aanvraag_url( $aanvraag->identificatie ),
			),
			'groep'        => $groep,
			'sorteerdatum' => (string) $sorteerdatum,
		);
	}

	private function period( ?string $start, ?string $end ): ?string
	{
		$start = $this->format_date( $start );
		$end   = $this->format_date( $end );

		if (null !== $start && null !== $end) {
			/* translators: 1: start date, 2: end date */
			return sprintf( __( '%1$s t/m %2$s', 'owc-zorgned' ), $start, $end );
		}

		if (null !== $start) {
			/* translators: %s: start date */
			return sprintf( __( 'Vanaf %s', 'owc-zorgned' ), $start );
		}

		return null;
	}

	private function prefixed_date( string $prefix, ?string $date ): ?string
	{
		$date = $this->format_date( $date );

		return null === $date ? null : $prefix . ' ' . $date;
	}

	/**
	 * Sorts the cards newest first and returns only the card data.
	 */
	private function sort_and_strip( array $cards ): array
	{
		usort(
			$cards,
			static fn ( array $a, array $b ): int => strcmp( $b['sorteerdatum'], $a['sorteerdatum'] )
		);

		return array_column( $cards, 'card' );
	}
}
