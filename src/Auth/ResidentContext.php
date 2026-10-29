<?php
/**
 * Resolve the identity (BSN, gemeentecode) of the logged-in resident.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

declare(strict_types=1);

namespace OWC\ZorgNed\Auth;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

use OWC\ZorgNed\ContainerResolver;

/**
 * Resolve the identity (BSN, gemeentecode) of the logged-in resident.
 *
 * @since 0.1.0
 */
class ResidentContext
{
	public static function make(): self
	{
		return new static();
	}

	public function bsn(): string
	{
		$bsn = $this->handle_digid_idp();

		if ($bsn) {
			return $bsn;
		}

		$bsn = $this->handle_digid_saml();

		if ($bsn) {
			return $bsn;
		}

		return '';
	}

	public function gemeentecode(): string
	{
		return (string) ContainerResolver::make()->get( 'zorgned.gemeentecode' );
	}

	private function handle_digid_idp(): string
	{
		if ( ! class_exists( '\OWC\IdpUserData\DigiDSession' )) {
			return '';
		}

		if ( ! \OWC\IdpUserData\DigiDSession::isLoggedIn() || is_null( \OWC\IdpUserData\DigiDSession::getUserData() )) {
			return '';
		}

		return \OWC\IdpUserData\DigiDSession::getUserData()->getBsn();
	}

	private function handle_digid_saml(): string
	{
		if ( ! function_exists( '\\Yard\\DigiD\\Foundation\\Helpers\\resolve' )) {
			return '';
		}

		if ( ! function_exists( '\\Yard\\DigiD\\Foundation\\Helpers\\decrypt' )) {
			return '';
		}

		$bsn = \Yard\DigiD\Foundation\Helpers\resolve( 'session' )->getSegment( 'digid' )->get( 'bsn' );

		return ! empty( $bsn ) && is_string( $bsn ) ? \Yard\DigiD\Foundation\Helpers\decrypt( $bsn ) : '';
	}
}
