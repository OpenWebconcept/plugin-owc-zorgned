/**
 * External dependencies.
 */
import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Internal dependencies.
 */
import metadata from './block.json';
import './editor.css';

export default function Edit() {
	return (
		<div { ...useBlockProps() }>
			<Disabled>
				<ServerSideRender block={ metadata.name } />
			</Disabled>
		</div>
	);
}
