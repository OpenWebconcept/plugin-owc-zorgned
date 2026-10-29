<?php
/**
 * Pest bootstrap.
 *
 * Every plugin file guards with `if (! defined('ABSPATH')) { exit; }`. Define
 * it before anything autoloads a plugin class, otherwise that guard silently
 * kills the test process (no output, exit code 0).
 *
 * @package OWC_ZorgNed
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

/**
 * Stub for get_option().
 */
function get_option( $key, $default_value = false )
{
	if ( 'owc_zorgned_settings' === $key ) {
		return array(
			'zorgned-base-url'                   => 'https://tenant.zorgned.nl/webservices/api',
			'zorgned-gemeentecode'               => '0344',
			'zorgned-wmo-regeling-identificatie' => 'WMO',
		);
	}

	return $default_value;
}

/**
 * Stub for __().
 */
function __( $text, $domain = 'default' ) // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Must match the WordPress signature.
{
	return $text;
}

/**
 * Stub for date_i18n().
 */
function date_i18n( $format, $timestamp = null )
{
	return date( $format, $timestamp ?? time() ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date -- gmdate() would change the stub's output.
}

/**
 * Stub for home_url().
 */
function home_url( $path = '' )
{
	return 'https://example.test/' . ltrim( $path, '/' );
}

/**
 * Stub for user_trailingslashit().
 */
function user_trailingslashit( $url )
{
	return rtrim( $url, '/' ) . '/';
}

/**
 * Simplified stub for sanitize_file_name(): spaces become dashes, other special characters are removed.
 */
function sanitize_file_name( $filename )
{
	$filename = preg_replace( '/\s+/', '-', trim( $filename ) );

	return trim( preg_replace( '/[^A-Za-z0-9._-]/', '', $filename ), '.-_' );
}

/**
 * Stub for current_datetime().
 */
function current_datetime()
{
	return new DateTimeImmutable();
}
