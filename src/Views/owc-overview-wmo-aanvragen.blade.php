@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_ZorgNed
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$tabs = [
	    [
	        'label' => __('Gepland', 'owc-zorgned'),
	        'cards' => $geplande_voorzieningen ?? [],
	        'emptyMessage' => __('Je hebt op dit moment geen geplande voorzieningen.', 'owc-zorgned'),
	    ],
	    [
	        'label' => __('Lopend', 'owc-zorgned'),
	        'cards' => $lopende_voorzieningen ?? [],
	        'emptyMessage' => __('Je hebt op dit moment geen lopende voorzieningen of aanvragen.', 'owc-zorgned'),
	    ],
	    [
	        'label' => __('Afgesloten', 'owc-zorgned'),
	        'cards' => $afgesloten_voorzieningen ?? [],
	        'emptyMessage' => __('Je hebt nog geen afgesloten voorzieningen.', 'owc-zorgned'),
	    ],
	];
@endphp

<div class="js-nlds-denhaag-tab-component" data-tabs="{{ wp_json_encode($tabs) }}"></div>
