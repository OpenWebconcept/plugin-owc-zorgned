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
	        'label' => __('Lopende voorzieningen', 'owc-zorgned'),
	        'cards' => $lopende_voorzieningen ?? [],
	        'emptyMessage' => __('Je hebt op dit moment geen lopende voorzieningen of aanvragen.', 'owc-zorgned'),
	    ],
	    [
	        'label' => __('Afgeronde voorzieningen', 'owc-zorgned'),
	        'cards' => $afgeronde_voorzieningen ?? [],
	        'emptyMessage' => __('Je hebt nog geen afgeronde voorzieningen.', 'owc-zorgned'),
	    ],
	];
@endphp

<div class="js-nlds-denhaag-tab-component" data-tabs="{{ wp_json_encode($tabs) }}"></div>
