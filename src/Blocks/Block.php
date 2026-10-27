<?php
/**
 * Base block: resolves the resident's BSN and renders the block-editor placeholder.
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

use OWC\ZorgNed\Auth\ResidentContext;
use WP_Block;
use WP_Screen;

/**
 * @since 0.1.0
 */
abstract class Block
{
	protected string $bsn = '';

	final public function render( array $attributes, string $block_content, WP_Block $block ): string
	{
		if ($this->is_block_editor()) {
			return $this->render_block( $attributes, $block_content, $block );
		}

		$this->bsn = ResidentContext::make()->bsn();

		if ('' === $this->bsn) {
			return owc_zorgned_render_view(
				'owc-error',
				array( 'message' => __( 'Je moet ingelogd zijn om deze informatie te kunnen zien.', 'owc-zorgned' ) )
			);
		}

		return $this->render_block( $attributes, $block_content, $block );
	}

	abstract protected function render_block( array $attributes, string $block_content, WP_Block $block ): string;

	protected function is_block_editor(): bool
	{
		global $current_screen;

		if ($current_screen instanceof WP_Screen
			&& method_exists( $current_screen, 'is_block_editor' )
			&& $current_screen->is_block_editor()
		) {
			return true;
		}

		if (defined( 'REST_REQUEST' ) && REST_REQUEST) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only detection of a block editor REST request.
			if ('edit' === sanitize_text_field( wp_unslash( $_GET['action'] ?? '' ) )) {
				return true;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only detection of a block editor REST request.
			if ('user' === sanitize_text_field( wp_unslash( $_GET['_locale'] ?? '' ) )) {
				return true;
			}
		}

		return false;
	}
}
