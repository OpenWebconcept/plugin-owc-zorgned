import { createRoot } from '@wordpress/element';
import { datasetToProps } from './../../js/utils/dataset-to-props';

import { DescriptionList } from './components/DescriptionList';

document.addEventListener( 'DOMContentLoaded', () => {
	document
		.querySelectorAll( '.js-nlds-denhaag-description-list-component' )
		.forEach( ( el ) => {
			const props = datasetToProps( el.dataset );

			createRoot( el ).render( <DescriptionList { ...props } /> );
		} );
} );
