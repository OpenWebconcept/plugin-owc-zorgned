<?php
/**
 * Register the document download route.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\ZorgNed\Controllers\DocumentDownloadController;

/**
 * Register the document download route: /wmo-document/{documentidentificatie}/.
 *
 * @since 0.1.0
 */
class DocumentDownloadServiceProvider extends ServiceProvider
{
	public const QUERY_VAR = 'owc_zorgned_document';

	private const ROUTE_PREFIX  = 'wmo-document';
	private const REWRITE_REGEX = '^' . self::ROUTE_PREFIX . '/([^/]+)/?$';

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'query_vars', $this->add_query_vars( ... ) );
		add_action( 'init', $this->register_rewrite_rule( ... ) );
		add_action( 'template_redirect', $this->maybe_handle_document_download( ... ) );
	}

	public static function document_url( string $documentidentificatie ): string
	{
		return home_url( user_trailingslashit( self::ROUTE_PREFIX . '/' . rawurlencode( $documentidentificatie ) ) );
	}

	public function add_query_vars( array $vars ): array
	{
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Registers the rewrite rule and flushes the rewrite rules once when the rule is not stored yet,
	 * e.g. after updating an already active plugin, where no activation hook runs.
	 */
	public function register_rewrite_rule(): void
	{
		add_rewrite_rule( self::REWRITE_REGEX, 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );

		$rules = get_option( 'rewrite_rules' );

		if (is_array( $rules ) && ! array_key_exists( self::REWRITE_REGEX, $rules )) {
			flush_rewrite_rules( false );
		}
	}

	public function maybe_handle_document_download(): void
	{
		$documentidentificatie = sanitize_text_field( rawurldecode( (string) get_query_var( self::QUERY_VAR ) ) );

		if ('' === $documentidentificatie) {
			return;
		}

		( new DocumentDownloadController() )->handle( $documentidentificatie );
	}
}
