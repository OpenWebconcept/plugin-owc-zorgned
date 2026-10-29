@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_ZorgNed
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$voorziening = $product['toegewezen_product'];

	$items = [
	    __('Resultaat', 'owc-zorgned') => $product['resultaat_label'],
	];

	if ($voorziening) {
	    $items += [
	        __('Status', 'owc-zorgned') => $voorziening['actueel'] ? __('Lopend', 'owc-zorgned') : __('Beëindigd', 'owc-zorgned'),
	        __('Ingangsdatum', 'owc-zorgned') => $voorziening['geldig_vanaf'],
	        __('Einddatum', 'owc-zorgned') => $voorziening['geldig_tot'],
	        __('Omvang', 'owc-zorgned') => $voorziening['omvang'],
	        __('Leveringsvorm', 'owc-zorgned') => $voorziening['leveringsvorm_label'],
	        __('Budget', 'owc-zorgned') => null === $voorziening['budget'] ? null : '€ ' . number_format_i18n($voorziening['budget']),
	        __('Leverancier', 'owc-zorgned') => $voorziening['leverancier'],
	        __('Toelichting', 'owc-zorgned') => $voorziening['toelichting'],
	    ];
	}
@endphp

<h3 class="nl-heading nl-heading--level-3">{{ $product['omschrijving'] }}</h3>

@include('partials.description-list', ['items' => $items])

@foreach ($voorziening['toewijzingen'] ?? [] as $toewijzing)
	@php
		$leveringen = array_map(function (array $levering): string {
		    $periode = $levering['einddatum']
		        ? sprintf(__('%1$s t/m %2$s', 'owc-zorgned'), $levering['begindatum'], $levering['einddatum'])
		        : sprintf(__('Vanaf %s', 'owc-zorgned'), $levering['begindatum']);

		    return $levering['reden_beeindiging'] ? $periode . ' (' . $levering['reden_beeindiging'] . ')' : $periode;
		}, array_filter($toewijzing['leveringen'], fn (array $levering): bool => (bool) $levering['begindatum']));
	@endphp

	@include('partials.description-list', [
		'caption' => sprintf(__('Toewijzing %s', 'owc-zorgned'), $toewijzing['toewijzing_nummer']),
		'items' => [
			__('Uitvoerder', 'owc-zorgned') => $toewijzing['leverancier'],
			__('Ingangsdatum', 'owc-zorgned') => $toewijzing['ingangsdatum'],
			__('Einddatum', 'owc-zorgned') => $toewijzing['einddatum'],
			__('Levering', 'owc-zorgned') => implode(', ', $leveringen),
		],
	])
@endforeach
