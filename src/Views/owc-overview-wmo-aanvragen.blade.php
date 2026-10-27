@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_ZorgNed
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}
@endphp

<div class="owc-zorgned owc-overview-wmo-aanvragen">
	<h2>{{ __('Mijn Wmo aanvragen', 'owc-zorgned') }}</h2>

	@foreach ($aanvragen as $aanvraag)
		<article class="owc-wmo-aanvraag" data-identificatie="{{ $aanvraag['identificatie'] }}">
			<header class="owc-wmo-aanvraag__header">
				<h3>{{ $aanvraag['regeling'] }}</h3>
				<span class="owc-wmo-aanvraag__status">{{ $aanvraag['status'] }}</span>
				@if ($aanvraag['datum_aanvraag'])
					<span class="owc-wmo-aanvraag__datum">{{ __('Aangevraagd op', 'owc-zorgned') }} {{ $aanvraag['datum_aanvraag'] }}</span>
				@endif
			</header>

			@if ($aanvraag['beschikking'])
				@php $beschikking = $aanvraag['beschikking']; @endphp
				<section class="owc-wmo-beschikking">
					<h4>{{ __('Beschikking', 'owc-zorgned') }} {{ $beschikking['beschikking_nummer'] }}</h4>

					@if ($beschikking['datum_afgifte'])
						<p>{{ __('Datum afgifte', 'owc-zorgned') }}: {{ $beschikking['datum_afgifte'] }}</p>
					@endif

					@if ($beschikking['toelichting'])
						<p>{{ $beschikking['toelichting'] }}</p>
					@endif

					@foreach ($beschikking['producten'] as $product)
						<div class="owc-wmo-product">
							<h5>{{ $product['omschrijving'] }} - {{ $product['resultaat'] }}</h5>

							@if ($product['toegewezen_product'])
								@php $voorziening = $product['toegewezen_product']; @endphp
								<dl class="owc-wmo-voorziening">
									<dt>{{ __('Geldig vanaf', 'owc-zorgned') }}</dt>
									<dd>{{ $voorziening['geldig_vanaf'] }}</dd>

									@if ($voorziening['geldig_tot'])
										<dt>{{ __('Geldig tot', 'owc-zorgned') }}</dt>
										<dd>{{ $voorziening['geldig_tot'] }}</dd>
									@endif

									@if ($voorziening['omvang'])
										<dt>{{ __('Omvang', 'owc-zorgned') }}</dt>
										<dd>{{ $voorziening['omvang'] }}</dd>
									@endif

									@if ($voorziening['leveringsvorm'])
										<dt>{{ __('Leveringsvorm', 'owc-zorgned') }}</dt>
										<dd>{{ $voorziening['leveringsvorm'] }}</dd>
									@endif

									@if ($voorziening['leverancier'])
										<dt>{{ __('Leverancier', 'owc-zorgned') }}</dt>
										<dd>{{ $voorziening['leverancier'] }}</dd>
									@endif
								</dl>

								@if (0 < count($voorziening['toewijzingen']))
									<h6>{{ __('Toewijzingen', 'owc-zorgned') }}</h6>
									<ul class="owc-wmo-toewijzingen">
										@foreach ($voorziening['toewijzingen'] as $toewijzing)
											<li>
												{{ $toewijzing['toewijzing_nummer'] }} - {{ $toewijzing['leverancier'] }}
												@if ($toewijzing['ingangsdatum'])
													({{ $toewijzing['ingangsdatum'] }}@if ($toewijzing['einddatum']) - {{ $toewijzing['einddatum'] }} @endif)
												@endif
											</li>
										@endforeach
									</ul>
								@endif
							@endif
						</div>
					@endforeach
				</section>
			@endif

			@if (0 < count($aanvraag['documenten']))
				<section class="owc-wmo-documenten">
					<h4>{{ __('Documenten', 'owc-zorgned') }}</h4>
					<ul>
						@foreach ($aanvraag['documenten'] as $document)
							<li><a href="{{ $document['url'] }}" download>{{ $document['omschrijving'] }}</a>@if ($document['datum']) ({{ $document['datum'] }})@endif</li>
						@endforeach
					</ul>
				</section>
			@endif
		</article>
	@endforeach
</div>
