<?php
/**
 * "Mijn Wmo aanvragen" block: overview of the resident's voorzieningen.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Blocks;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\ZorgNed\Transformers\VoorzieningCardTransformer;
use WP_Block;

/**
 * @since 0.1.0
 */
class MijnWmoAanvragen extends AanvragenBlock
{
	/**
	 * @inheritDoc
	 */
	protected function render_block( array $attributes, string $block_content, WP_Block $block ): string
	{
		if ($this->is_block_editor()) {
			return owc_zorgned_render_view(
				'owc-block-editor-placeholder',
				array(
					'title'       => __( 'Mijn Wmo aanvragen', 'owc-zorgned' ),
					'description' => __( 'Toont een overzicht van de Wmo-voorzieningen en -aanvragen voor de ingelogde inwoner.', 'owc-zorgned' ),
				)
			);
		}

		return $this->render_with_aanvragen(
			static function ( array $aanvragen ): string {
				$groups = ( new VoorzieningCardTransformer() )->to_card_groups( $aanvragen );

				return owc_zorgned_render_view(
					'owc-overview-wmo-aanvragen',
					array(
						'geplande_voorzieningen'   => $groups['gepland'],
						'lopende_voorzieningen'    => $groups['lopend'],
						'afgesloten_voorzieningen' => $groups['afgesloten'],
					)
				);
			}
		);
	}
}
