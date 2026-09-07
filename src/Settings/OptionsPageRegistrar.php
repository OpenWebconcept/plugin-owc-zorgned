<?php

declare(strict_types=1);

/**
 * Registers the ZorgNed settings page.
 *
 * @package OWC_ZorgNed
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\ZorgNed\Settings;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' )) {
	exit;
}

/**
 * Registers the ZorgNed settings page.
 *
 * Nothing here is hardcoded: base URL, certificate paths, gemeentecode and
 * the Wmo "regeling" identificatie are all configured through this page.
 *
 * @since 0.1.0
 */
class OptionsPageRegistrar
{
	public function addSettingsFields(): void
	{
		$options = new_cmb2_box(
			array(
				'id'           => 'owc-zorgned-settings',
				'title'        => 'ZorgNed instellingen',
				'object_types' => array( 'options-page' ),
				'option_key'   => OWC_ZORGNED_SETTINGS_KEY,
				'parent_slug'  => 'options-general.php',
				'capability'   => 'manage_options',
			)
		);

		$options->add_field(
			array(
				'name'       => 'Basis URL',
				'desc'       => "Bijvoorbeeld: https://<tenant>.zorgned.nl/webservices/api. Zonder een pad zoals '/api/InkijkAPI/v1'.",
				'attributes' => array( 'placeholder' => 'https://website.nl' ),
				'protocols'  => array( 'https', 'http' ),
				'id'         => 'zorgned-base-url',
				'type'       => 'text_url',
			)
		);

		$options->add_field(
			array(
				'name' => 'Gemeentecode',
				'desc' => 'De 4-cijferige CBS-gemeentecode waarvoor deze website Wmo-gegevens opvraagt.',
				'id'   => 'zorgned-gemeentecode',
				'type' => 'text',
			)
		);

		$options->add_field(
			array(
				'name' => 'Wmo regeling identificatie',
				'desc' => "De identificatie (niet de omschrijving) van de regeling die in ZorgNed 'Wmo' vertegenwoordigt voor deze gemeente. Dit is geen vaste waarde: zoek deze per gemeente op via het codelijsten-endpoint (regeling). Laat leeg om Wmo-filtering (nog) niet toe te passen.",
				'id'   => 'zorgned-wmo-regeling-identificatie',
				'type' => 'text',
			)
		);

		$options->add_field(
			array(
				'name'            => 'Publiek certificaat (.cer/.crt)',
				'desc'            => 'Voer het pad in naar het client SSL-certificaat voor mTLS-authenticatie bij ZorgNed.',
				'id'              => 'zorgned-ssl-public-cert-file',
				'type'            => 'text',
				'sanitization_cb' => array( $this, 'sanitize_certificate_path' ),
			)
		);

		$options->add_field(
			array(
				'name'            => 'Privésleutel (.key)',
				'desc'            => 'Voer het pad in naar de bijbehorende privésleutel.',
				'id'              => 'zorgned-ssl-private-cert-file',
				'type'            => 'text',
				'sanitization_cb' => array( $this, 'sanitize_key_path' ),
			)
		);

		$options->add_field(
			array(
				'name'            => 'CA-certificaat (.cer/.crt)',
				'desc'            => 'Optioneel: het CA-certificaat om de ZorgNed-server te verifiëren.',
				'id'              => 'zorgned-ssl-ca-cert-file',
				'type'            => 'text',
				'sanitization_cb' => array( $this, 'sanitize_certificate_path' ),
			)
		);

		$options->add_field(
			array(
				'name'    => 'Foutlogging inschakelen',
				'desc'    => 'Logt fouten van de ZorgNed-koppeling naar een lokaal logbestand.',
				'id'      => 'zorgned-enable-logging',
				'type'    => 'checkbox',
				'default' => 0,
			)
		);
	}

	/**
	 * Prevents directory traversal and verifies the path points to a readable certificate file.
	 */
	public function sanitize_certificate_path( $value, $field_args, \CMB2_Field $field ): string
	{
		if (empty( $value )) {
			return '';
		}

		if ( ! $this->is_readable_path( $value )) {
			$this->add_field_error( $field, 'Het ingevoerde pad is ongeldig of niet leesbaar.' );

			return '';
		}

		return realpath( $value );
	}

	/**
	 * Prevents directory traversal and verifies the path points to a readable key file.
	 */
	public function sanitize_key_path( $value, $field_args, \CMB2_Field $field ): string
	{
		return $this->sanitize_certificate_path( $value, $field_args, $field );
	}

	private function is_readable_path( string $path ): bool
	{
		$real = realpath( $path );

		if (empty( $real ) || $real !== $path) {
			return false;
		}

		return is_readable( $real );
	}

	private function add_field_error( \CMB2_Field $field, string $message ): void
	{
		$transient_key = 'cmb2_errors_' . get_current_user_id();
		$current       = json_decode( (string) get_transient( $transient_key ), true );

		if (empty( $current )) {
			$current = array();
		}

		$current[] = array(
			'title'   => sprintf( 'Foutmelding voor veld "%s"', esc_html( $field->args['name'] ) ),
			'message' => esc_html( $message ),
		);

		set_transient( $transient_key, wp_json_encode( $current ), 45 );
	}
}
