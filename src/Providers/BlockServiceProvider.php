<?php

declare(strict_types=1);

/**
 * Register block service provider.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use WP_Block_Editor_Context;
use OWC\ZorgNed\Blocks\MijnWmoAanvragen;

/**
 * Register block service provider.
 *
 * @since 0.1.0
 */
class BlockServiceProvider extends ServiceProvider
{
	public const BLOCK_CATEGORY = 'owc-zorgned';

	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		add_filter( 'block_categories_all', $this->register_block_category( ... ), 10, 2 );
		add_action( 'init', $this->register_blocks( ... ) );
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
	}
}
