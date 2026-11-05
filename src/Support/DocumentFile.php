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

	/**
	 * The file name in plain ASCII, for clients that do not support filename* (RFC 6266).
	 */
	public function file_name(): string
	{
		return $this->with_extension( $this->first_usable_name( array( $this, 'ascii_name' ) ) );
	}

	/**
	 * The file name with its UTF-8 characters, e.g. "Beschikking-beëindiging.pdf".
	 */
	public function utf8_file_name(): string
	{
		return $this->with_extension( $this->first_usable_name( array( $this, 'utf8_name' ) ) );
	}

	/**
	 * Both file names, so modern browsers show the UTF-8 name and older clients still get a valid one.
	 */
	public function content_disposition(): string
	{
		return sprintf( 'attachment; filename="%s"; filename*=UTF-8\'\'%s', $this->file_name(), rawurlencode( $this->utf8_file_name() ) );
	}

	private function first_usable_name( callable $sanitize ): string
	{
		foreach (array( (string) ( $this->document->omschrijving ?? '' ), $this->documentidentificatie ) as $candidate) {
			$name = $sanitize( $candidate );

			if ('' !== $name) {
				return $name;
			}
		}

		return 'document';
	}

	/**
	 * The WordPress sanitize_file_name() transliterates accented letters, but keeps other non-ASCII
	 * characters (e.g. Ω), which are not allowed in the quoted filename parameter.
	 */
	private function ascii_name( string $name ): string
	{
		return trim( (string) preg_replace( '/[^\x20-\x7E]+|["\\\\]+/', '', sanitize_file_name( $name ) ), '.-_' );
	}

	/**
	 * Keeps UTF-8 characters, but removes control characters and the characters Windows and macOS
	 * do not allow in a file name. Spaces become dashes, like sanitize_file_name() does.
	 */
	private function utf8_name( string $name ): string
	{
		if ( ! mb_check_encoding( $name, 'UTF-8' )) {
			return '';
		}

		$name = (string) preg_replace( '/[\\\\\/:*?"<>|\p{Cc}\p{Cf}]+/u', ' ', $name );
		$name = (string) preg_replace( '/\s+/u', '-', trim( $name ) );

		return trim( (string) preg_replace( '/-{2,}/', '-', $name ), '.-_' );
	}

	private function with_extension( string $name ): string
	{
		$extension = self::MIME_TYPES[ $this->mime_type() ] ?? '';

		return '' === $extension ? $name : $name . '.' . $extension;
	}
}
