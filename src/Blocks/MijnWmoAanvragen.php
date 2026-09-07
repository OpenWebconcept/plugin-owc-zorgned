<?php

declare(strict_types=1);

/**
 * "Mijn Wmo aanvragen" block: overview and detail of the resident's Wmo aanvragen.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed\Blocks;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\ZorgNed\Auth\ResidentContext;
use OWC\ZorgNed\ContainerResolver;
use OWC\ZorgNed\Services\LoggerService;
use OWC\ZorgNed\Transformers\AanvraagTransformer;
use Throwable;
use WP_Block;

/**
 * @since 0.1.0
 */
class MijnWmoAanvragen extends Block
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
					'description' => __( 'Toont een overzicht van de Wmo-aanvragen voor de ingelogde inwoner.', 'owc-zorgned' ),
				)
			);
		}

		$gemeentecode = ResidentContext::make()->gemeentecode();

		if ('' === $gemeentecode) {
			LoggerService::log( 'error', 'Geen gemeentecode geconfigureerd voor de ZorgNed-koppeling.' );

			return owc_zorgned_render_view(
				'owc-error',
				array( 'message' => __( 'Deze functionaliteit is nog niet correct geconfigureerd.', 'owc-zorgned' ) )
			);
		}

		try {
			$aanvragen = ContainerResolver::make()->get( 'zorgned.wmo-overview-service' )
				->get_wmo_aanvragen_for_resident( $this->bsn, $gemeentecode );
		} catch (Throwable $e) {
			LoggerService::log_exception( $e, array( 'context' => 'Ophalen Wmo-aanvragen uit ZorgNed' ) );

			return owc_zorgned_render_view(
				'owc-error',
				array( 'message' => __( 'Je Wmo-gegevens konden niet worden opgehaald. Probeer het later opnieuw.', 'owc-zorgned' ) )
			);
		}

		if (array() === $aanvragen) {
			return owc_zorgned_render_view(
				'owc-error',
				array( 'message' => __( 'Er zijn geen Wmo-aanvragen gevonden.', 'owc-zorgned' ) )
			);
		}

		$transformer = new AanvraagTransformer();

		return owc_zorgned_render_view(
			'owc-overview-wmo-aanvragen',
			array(
				'aanvragen' => array_map( array( $transformer, 'to_view_array' ), $aanvragen ),
			)
		);
	}
}
