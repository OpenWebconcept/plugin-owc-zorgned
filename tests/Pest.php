<?php

/*
|--------------------------------------------------------------------------
| ABSPATH
|--------------------------------------------------------------------------
|
| Every plugin file guards with `if (! defined('ABSPATH')) { exit; }`. Define
| it before anything autoloads a plugin class, otherwise that guard silently
| kills the test process (no output, exit code 0).
|
*/

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

use OWC\ZorgNed\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses( TestCase::class )->in( __DIR__ );

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| Minimal WordPress function stubs so plugin classes can be unit tested
| without booting WordPress or requiring 10up/wp_mock for every test.
|
*/

function get_option( $key, $default = false )
{
	if ( 'owc_zorgned_settings' === $key ) {
		return array(
			'zorgned-base-url'                   => 'https://tenant.zorgned.nl/webservices/api',
			'zorgned-gemeentecode'               => '0344',
			'zorgned-wmo-regeling-identificatie' => 'WMO',
		);
	}

	return $default;
}

function __( $text, $domain = 'default' )
{
	return $text;
}

function date_i18n( $format, $timestamp = null )
{
	return date( $format, $timestamp ?? time() );
}
