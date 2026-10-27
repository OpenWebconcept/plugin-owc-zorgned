<?php
/**
 * Documenten repository.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Repositories;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\Api\ZorgNed\DTO\Document;
use OWC\Api\ZorgNed\Client\ClientInterface;
use OWC\Api\ZorgNed\Request\DocumentRequest;

/**
 * Thin wrapper around the zorgned-api InkijkAPI documenten endpoint.
 *
 * @since 0.1.0
 */
class DocumentenRepository
{
	protected ClientInterface $client;

	public function __construct( ClientInterface $client )
	{
		$this->client = $client;
	}

	public function document_for_resident( string $bsn, string $gemeentecode, string $documentidentificatie ): Document
	{
		return $this->client->documenten()->get( new DocumentRequest( $bsn, $gemeentecode, $documentidentificatie ) );
	}
}
