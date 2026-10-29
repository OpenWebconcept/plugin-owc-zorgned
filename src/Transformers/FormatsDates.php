<?php
/**
 * Date formatting for transformers.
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

/**
 * Formats ZorgNed date strings (Y-m-d or ISO 8601) for display.
 *
 * @since 0.1.0
 */
trait FormatsDates
{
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
