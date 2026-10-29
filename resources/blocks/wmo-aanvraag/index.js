/**
 * External dependencies.
 */
import { registerBlockType } from '@wordpress/blocks';

/**
 * Lets webpack process CSS files referenced in JavaScript files. Applied to
 * both the front of the site and the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './style.css';

/**
 * Internal dependencies.
 */
import Edit from './edit';
import Save from './save';
import metadata from './block.json';

registerBlockType( metadata, {
	edit: Edit,
	save: Save,
} );
