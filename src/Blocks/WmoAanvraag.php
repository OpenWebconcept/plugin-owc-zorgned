<?php
/**
 * "Wmo aanvraag" block: detail of a single Wmo aanvraag of the resident.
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

use OWC\Api\ZorgNed\DTO\Aanvraag;
use OWC\ZorgNed\Providers\BlockServiceProvider;
use OWC\ZorgNed\Transformers\AanvraagTransformer;
use WP_Block;

/**
 * Shows the aanvraag from the /wmo-aanvraag/{identificatie}/ url. ZorgNed has no
 * endpoint for a single aanvraag, so the aanvraag is looked up in the aanvragen of
 * the resident: an identificatie of someone else can never be shown.
 *
 * @since 0.1.0
 */
class WmoAanvraag extends AanvragenBlock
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
					'title'       => __( 'Wmo aanvraag', 'owc-zorgned' ),
					'description' => sprintf(
						/* translators: %s: page slug */
						__( 'Toont de details van een Wmo-aanvraag. Plaats dit blok op de pagina met de slug "%s".', 'owc-zorgned' ),
						BlockServiceProvider::AANVRAAG_PAGE_SLUG
					),
				)
			);
		}

		$identificatie = sanitize_text_field( rawurldecode( (string) get_query_var( BlockServiceProvider::QUERY_VAR_AANVRAAG ) ) );

		if ('' === $identificatie) {
			return owc_zorgned_render_view(
				'owc-error',
				array(
					'header_text' => __( 'Wmo aanvraag', 'owc-zorgned' ),
					'message'     => __( 'Er is geen aanvraag opgegeven om te tonen.', 'owc-zorgned' ),
				)
			);
		}

		return $this->render_with_aanvragen(
			static function ( array $aanvragen ) use ( $identificatie ): string {
				$matches = array_filter(
					$aanvragen,
					static fn ( Aanvraag $aanvraag ): bool => $aanvraag->identificatie === $identificatie
				);

				if (array() === $matches) {
					return owc_zorgned_render_view(
						'owc-error',
						array(
							'header_text' => __( 'Wmo aanvraag', 'owc-zorgned' ),
							'message'     => __( 'De opgevraagde aanvraag is niet gevonden.', 'owc-zorgned' ),
						)
					);
				}

				return owc_zorgned_render_view(
					'owc-single-wmo-aanvraag',
					array( 'aanvraag' => ( new AanvraagTransformer() )->to_view_array( reset( $matches ) ) )
				);
			}
		);
	}
}
