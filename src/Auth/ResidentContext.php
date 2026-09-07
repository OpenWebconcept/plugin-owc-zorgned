<?php

declare(strict_types=1);

/**
 * Resolve the identity (BSN, gemeentecode) of the logged-in resident.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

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
 * There is no shared "Mijn Omgeving core" identity abstraction in this
 * project: every integration plugin (e.g. owc-mijn-services) wraps the same
 * underlying owc/idp-userdata DigiD session itself. This class follows that
 * established pattern rather than inventing a new DigiD/BSN mechanism.
 *
 * The gemeentecode is not a per-resident attribute in this codebase (no
 * multisite-per-gemeente lookup exists), so it is read from this plugin's
 * own configuration instead - see the "Gemeentecode" settings field.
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
		if ($bsn = $this->handle_digid_idp()) {
			return $bsn;
		}

		if ($bsn = $this->handle_digid_saml()) {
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
