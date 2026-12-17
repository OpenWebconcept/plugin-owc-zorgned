<?php
/**
 * The tabs of the Wmo overview.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.2.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Support;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

/**
 * The overview groups voorzieningen and aanvragen into these tabs, in this order.
 *
 * @since 0.2.0
 */
final class VoorzieningGroep
{
	/** A toegewezen voorziening whose ingangsdatum is still in the future. */
	public const GEPLAND = 'gepland';

	/** A running voorziening or an aanvraag that is still in behandeling. */
	public const LOPEND = 'lopend';

	/** A beëindigde or afgewezen voorziening. */
	public const AFGESLOTEN = 'afgesloten';

	public const ALL = array( self::GEPLAND, self::LOPEND, self::AFGESLOTEN );
}
