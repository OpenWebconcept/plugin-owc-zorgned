<?php
/**
 * Register block service provider.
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

use WP_Block_Editor_Context;
use OWC\ZorgNed\Blocks\MijnWmoAanvragen;
use OWC\ZorgNed\Blocks\WmoAanvraag;

/**
 * Register block service provider.
 *
 * @since 0.1.0
 */
class BlockServiceProvider extends ServiceProvider
{
	public const BLOCK_CATEGORY = 'owc-zorgned';

	public const QUERY_VAR_AANVRAAG = 'owc_zorgned_aanvraag';

	/**
	 * Slug of the page that contains the "Wmo aanvraag" detail block.
	 */
	public const AANVRAAG_PAGE_SLUG = 'wmo-aanvraag';

	private const AANVRAAG_REWRITE_REGEX = '^' . self::AANVRAAG_PAGE_SLUG . '/([^/]+)/?$';

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'query_vars', $this->add_query_vars( ... ) );
		add_action( 'init', $this->register_rewrite_rules( ... ) );
		add_filter( 'block_categories_all', $this->register_block_category( ... ), 10, 2 );
		add_action( 'init', $this->register_blocks( ... ) );
	}

	public static function aanvraag_url( string $identificatie ): string
	{
		return home_url( user_trailingslashit( self::AANVRAAG_PAGE_SLUG . '/' . rawurlencode( $identificatie ) ) );
	}

	public function add_query_vars( array $vars ): array
	{
		$vars[] = self::QUERY_VAR_AANVRAAG;

		return $vars;
	}

	public function register_rewrite_rules(): void
	{
		$this->add_rewrite_rule_and_flush_when_missing(
			self::AANVRAAG_REWRITE_REGEX,
			'index.php?pagename=' . self::AANVRAAG_PAGE_SLUG . '&' . self::QUERY_VAR_AANVRAAG . '=$matches[1]'
		);
	}

	public function register_block_category( array $block_categories, WP_Block_Editor_Context $block_editor_context ): array
	{
		$block_categories[] = array(
			'slug'  => self::BLOCK_CATEGORY,
			'title' => 'OWC ZorgNed',
		);

		return $block_categories;
	}

	public function register_blocks(): void
	{
		register_block_type(
			owc_zorgned_asset_path( 'mijn-wmo-aanvragen' ),
			array(
				'render_callback' => array( new MijnWmoAanvragen(), 'render' ),
				'category'        => self::BLOCK_CATEGORY,
			)
		);

		register_block_type(
			owc_zorgned_asset_path( 'wmo-aanvraag' ),
			array(
				'render_callback' => array( new WmoAanvraag(), 'render' ),
				'category'        => self::BLOCK_CATEGORY,
			)
		);
	}
}
