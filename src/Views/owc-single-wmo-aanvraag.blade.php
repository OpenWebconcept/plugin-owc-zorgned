@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_ZorgNed
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$beschikking = $aanvraag['beschikking'];
	$producten = $beschikking['producten'] ?? [];
	$title = implode(', ', array_column($producten, 'omschrijving')) ?: __('Aanvraag in behandeling', 'owc-zorgned');
@endphp

<h1 class="nl-heading nl-heading--level-1">{{ $title }}</h1>

<h2 class="nl-heading nl-heading--level-2">{{ __('Details', 'owc-zorgned') }}</h2>

@include('partials.description-list', [
	'items' => [
		__('Status', 'owc-zorgned') => $aanvraag['status'],
		__('Regeling', 'owc-zorgned') => $aanvraag['regeling'],
		__('Datum hulpvraag', 'owc-zorgned') => $aanvraag['hulpvraag_datum'],
		__('Datum aanmelding', 'owc-zorgned') => $aanvraag['datum_aanmelding'],
		__('Datum aanvraag', 'owc-zorgned') => $aanvraag['datum_aanvraag'],
		__('Aanvraagnummer', 'owc-zorgned') => $aanvraag['identificatie'],
	],
])

@if ($beschikking)
	<h2 class="nl-heading nl-heading--level-2">{{ __('Besluit', 'owc-zorgned') }}</h2>

	@include('partials.description-list', [
		'items' => [
			__('Datum besluit', 'owc-zorgned') => $beschikking['datum_afgifte'],
			__('Beschikkingnummer', 'owc-zorgned') => (string) $beschikking['beschikking_nummer'],
			__('Toelichting', 'owc-zorgned') => $beschikking['toelichting'],
		],
	])

	@foreach ($producten as $product)
		@include('partials.owc-single-wmo-aanvraag-voorziening', ['product' => $product])
	@endforeach
@endif

@if (0 < count($aanvraag['documenten']))
	<h2 class="nl-heading nl-heading--level-2">{{ __('Documenten', 'owc-zorgned') }}</h2>

	@foreach ($aanvraag['documenten'] as $document)
		@include('partials.file', [
			'id' => $document['identificatie'],
			'href' => $document['url'],
			'name' => $document['omschrijving'],
			'meta' => $document['datum'],
			'extension' => $document['extensie'],
		])
	@endforeach
@endif
