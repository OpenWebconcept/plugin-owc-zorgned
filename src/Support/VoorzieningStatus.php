<?php
/**
 * Status of a toegewezen voorziening.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Support;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use DateTimeImmutable;
use OWC\Api\ZorgNed\DTO\ToegewezenProduct;

/**
 * Determines the status of a toegewezen voorziening from its geldigheid dates only.
 * Only a datumEindeGeldigheid in the past makes a voorziening beëindigd.
 *
 * ZorgNed's actueel flag is ignored, because it does not describe the voorziening.
 * According to the supplier it depends on whether the voorziening runs through the
 * berichtenverkeer (iWmo):
 * - With berichtenverkeer, actueel only reflects the leveringen (their start-stops):
 *   true while a levering has no einddatum or one in the future, false otherwise.
 *   The voorziening itself plays no part, so a voorziening that is still valid gives
 *   false once its levering has ended. In practice actueel is also false for a
 *   voorziening without any levering yet, e.g. one that was just toegewezen.
 * - Without berichtenverkeer, actueel follows the voorziening's datumEindeGeldigheid:
 *   true when it is empty or in the future.
 *
 * @since 0.1.0
 */
enum VoorzieningStatus: string
{
	case Lopend          = 'lopend';
	case NogNietIngegaan = 'nog-niet-ingegaan';
	case Beeindigd       = 'beeindigd';

	public static function for_product( ToegewezenProduct $product, DateTimeImmutable $today ): self
	{
		$vandaag = $today->format( 'Y-m-d' );
		$einde   = self::to_date( $product->datumEindeGeldigheid );
		$ingang  = self::to_date( $product->datumIngangGeldigheid );

		// datumEindeGeldigheid is inclusive: the voorziening is still valid on that day.
		if (null !== $einde && $einde < $vandaag) {
			return self::Beeindigd;
		}

		if (null !== $ingang && $ingang > $vandaag) {
			return self::NogNietIngegaan;
		}

		return self::Lopend;
	}

	public function label(): string
	{
		return match ($this) {
			self::Lopend => __( 'Lopend', 'owc-zorgned' ),
			self::NogNietIngegaan => __( 'Nog niet ingegaan', 'owc-zorgned' ),
			self::Beeindigd => __( 'Beëindigd', 'owc-zorgned' ),
		};
	}

	/**
	 * The overview tab the voorziening belongs to: gepland, lopend or afgesloten.
	 *
	 * @since 0.2.0
	 */
	public function groep(): string
	{
		return match ($this) {
			self::NogNietIngegaan => VoorzieningGroep::GEPLAND,
			self::Lopend => VoorzieningGroep::LOPEND,
			self::Beeindigd => VoorzieningGroep::AFGESLOTEN,
		};
	}

	/**
	 * The Y-m-d part of a ZorgNed date (Y-m-d or ISO 8601), so dates compare as strings.
	 */
	private static function to_date( ?string $date ): ?string
	{
		return null !== $date && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}/', $date ) ? substr( $date, 0, 10 ) : null;
	}
}
