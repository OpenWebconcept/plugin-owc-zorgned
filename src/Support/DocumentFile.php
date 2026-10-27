<?php
/**
 * Download metadata of a ZorgNed document.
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

use OWC\Api\ZorgNed\DTO\Document;

/**
 * Determines the Content-Type and file name of a ZorgNed document download.
 *
 * @since 0.1.0
 */
class DocumentFile
{
	/**
	 * The mimetypes the ZorgNed OpenAPI spec allows for a document, with their file extension.
	 * Any other mimetype is served as a generic binary download.
	 */
	private const MIME_TYPES = array(
		'application/msword'                             => 'doc',
		'application/pdf'                                => 'pdf',
		'application/rtf'                                => 'rtf',
		'application/vnd.ms-excel'                       => 'xls',
		'application/vnd.oasis.opendocument.spreadsheet' => 'ods',
		'application/vnd.oasis.opendocument.text'        => 'odt',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
		'image/gif'                                      => 'gif',
		'image/jpeg'                                     => 'jpg',
		'image/png'                                      => 'png',
		'text/plain'                                     => 'txt',
	);

	private const FALLBACK_MIME_TYPE = 'application/octet-stream';

	public function __construct(
		private Document $document,
		private string $documentidentificatie
	) {
	}

	public function mime_type(): string
	{
		$mime_type = strtolower( trim( $this->document->mimetype ) );

		return array_key_exists( $mime_type, self::MIME_TYPES ) ? $mime_type : self::FALLBACK_MIME_TYPE;
	}

	public function file_name(): string
	{
		$name = sanitize_file_name( (string) ( $this->document->omschrijving ?? '' ) );

		if ('' === $name) {
			$name = sanitize_file_name( $this->documentidentificatie );
		}

		if ('' === $name) {
			$name = 'document';
		}

		$extension = self::MIME_TYPES[ $this->mime_type() ] ?? '';

		return '' === $extension ? $name : $name . '.' . $extension;
	}
}
