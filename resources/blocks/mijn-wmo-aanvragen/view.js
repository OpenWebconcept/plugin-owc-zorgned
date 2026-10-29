import { createRoot } from '@wordpress/element';
import { Tabs } from './components/Tabs';
import { CaseCard } from './components/CaseCard';

const CardGroup = ( { cards } ) => (
	<div className="denhaag-card-group">
		{ cards.map( ( card, index ) => (
			<CaseCard key={ index } { ...card } />
		) ) }
	</div>
);

const EmptyMessage = ( { message } ) => (
	<p className="nl-paragraph owc-zorgned-empty">{ message }</p>
);

const renderTabPanel = ( tab ) => {
	if ( tab.cards?.length ) {
		return <CardGroup cards={ tab.cards } />;
	}

	return <EmptyMessage message={ tab.emptyMessage } />;
};

document.addEventListener( 'DOMContentLoaded', () => {
	const mounts = document.querySelectorAll(
		'.js-nlds-denhaag-tab-component'
	);

	mounts.forEach( ( el ) => {
		const tabData = JSON.parse( el.dataset.tabs ?? '[]' ).map(
			( tab ) => ( {
				label: tab.label,
				panelContent: renderTabPanel( tab ),
			} )
		);

		createRoot( el ).render( <Tabs tabData={ tabData } /> );
	} );
} );
