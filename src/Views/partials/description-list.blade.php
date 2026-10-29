@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_ZorgNed
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	/**
	 * @var array<string, ?string> $items Title => detail, empty details are left out.
	 */
	$items ??= [];
	$caption ??= null;

	$list = [];

	foreach ($items as $title => $detail) {
	    if (null !== $detail && '' !== $detail) {
	        $list[] = ['title' => $title, 'detail' => $detail];
	    }
	}
@endphp

@if ($list)
	<div class="js-nlds-denhaag-description-list-component" data-items="{{ wp_json_encode($list) }}"
		@if ($caption) data-caption="{{ $caption }}" @endif>
	</div>
@endif
