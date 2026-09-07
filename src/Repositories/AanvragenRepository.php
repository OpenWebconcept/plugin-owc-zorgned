<?php

declare(strict_types=1);

/**
 * Repository for ZorgNed aanvragen.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed\Repositories;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\Api\ZorgNed\Client\ClientInterface;
use OWC\Api\ZorgNed\Request\AanvragenRequest;

/**
 * Thin wrapper around the zorgned-api InkijkAPI client. Contains no Wmo-specific
 * logic: any domain filtering belongs in the Services layer.
 *
 * @since 0.1.0
 */
class AanvragenRepository
{
	protected ClientInterface $client;

	public function __construct( ClientInterface $client )
	{
		$this->client = $client;
	}

	/**
	 * @return Aanvraag[]
	 */
	public function for_resident( string $bsn, string $gemeentecode, ?string $regeling = null ): array
	{
		return $this->client->aanvragen()->forPerson( new AanvragenRequest( $bsn, $gemeentecode, $regeling ) );
	}
}
