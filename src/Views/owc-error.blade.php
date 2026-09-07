@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_ZorgNed
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$header_text = $header_text ?? __('Mijn Wmo aanvragen', 'owc-zorgned');
	$message = $message ?? __('Er is een onbekende fout opgetreden. Probeer het later opnieuw.', 'owc-zorgned');
@endphp

<div class="owc-error">
	<h2>{{ $header_text }}</h2>
	<p>{{ $message }}</p>
</div>
