<?php
/**
 * Document download controller.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Controllers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\Api\ZorgNed\Http\Errors\ResourceNotFoundError;
use OWC\ZorgNed\Auth\ResidentContext;
use OWC\ZorgNed\ContainerResolver;
use OWC\ZorgNed\Services\LoggerService;
use OWC\ZorgNed\Support\DocumentFile;
use Throwable;

/**
 * Streams a ZorgNed document of the logged-in resident to the browser.
 *
 * @since 0.1.0
 */
class DocumentDownloadController
{
	public function handle( string $documentidentificatie ): void
	{
		// The BSN always comes from the DigiD session, never from the request,
		// so a resident can only download their own documents.
		$bsn = ResidentContext::make()->bsn();

		if ('' === $bsn) {
			$this->abort( __( 'Je moet ingelogd zijn om dit document te kunnen downloaden.', 'owc-zorgned' ), 403 );
		}

		$gemeentecode = ResidentContext::make()->gemeentecode();

		if ('' === $gemeentecode) {
			LoggerService::log( 'error', 'Geen gemeentecode geconfigureerd voor de ZorgNed-koppeling.' );
			$this->abort( __( 'Deze functionaliteit is nog niet correct geconfigureerd.', 'owc-zorgned' ), 500 );
		}

		try {
			$document = ContainerResolver::make()->get( 'zorgned.documenten-repository' )
				->document_for_resident( $bsn, $gemeentecode, $documentidentificatie );
			$content  = $document->getDecodedInhoud();
		} catch (ResourceNotFoundError $e) {
			$this->abort( __( 'Het document kon niet worden gevonden.', 'owc-zorgned' ), 404 );
		} catch (Throwable $e) {
			LoggerService::log_exception( $e, array( 'context' => 'Ophalen document uit ZorgNed' ) );
			$this->abort( __( 'Het document kon niet worden opgehaald. Probeer het later opnieuw.', 'owc-zorgned' ), 502 );
		}

		$this->send( new DocumentFile( $document, $documentidentificatie ), $content );
	}

	/**
	 * Always sent as an attachment and never cached: the document contains personal data.
	 */
	protected function send( DocumentFile $file, string $content ): void
	{
		nocache_headers();
		header( 'Content-Type: ' . $file->mime_type() );
		header( sprintf( 'Content-Disposition: attachment; filename="%s"', $file->file_name() ) );
		header( 'Content-Length: ' . strlen( $content ) );
		header( 'X-Content-Type-Options: nosniff' );

		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file content.
		exit;
	}

	protected function abort( string $message, int $status ): never
	{
		wp_die(
			esc_html( $message ),
			esc_html__( 'Document downloaden', 'owc-zorgned' ),
			array( 'response' => absint( $status ) )
		);

		exit;
	}
}
