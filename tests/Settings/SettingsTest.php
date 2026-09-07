<?php

namespace OWC\ZorgNed\Tests\Settings;

use OWC\ZorgNed\Settings\Settings;

it(
	'retrieves the correct value for an existing key',
	function () {
		$settings = Settings::make( 'owc_zorgned_settings' );

		expect( $settings->get( 'zorgned-gemeentecode' ) )->toBe( '0344' );
		expect( $settings->get( 'zorgned-wmo-regeling-identificatie' ) )->toBe( 'WMO' );
	}
);

it(
	'returns an empty string for a non-existing key',
	function () {
		$settings = Settings::make( 'owc_zorgned_settings' );

		expect( $settings->get( 'non-existing-key' ) )->toBe( '' );
	}
);
