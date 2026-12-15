# OWC ZorgNed

Shows Wmo data from ZorgNed to logged-in residents in the "Mijn Omgeving" of a WordPress website. Residents see their Wmo requests (aanvragen), the products (voorzieningen) granted per request with their own status, and can download the related documents.

## Requirements

- PHP 8.1 or higher
- WordPress 6.7 or higher
- [CMB2](https://wordpress.org/plugins/cmb2/), used for the settings page
- A DigiD login, through one of:
    - [OWC IdP Userdata](https://github.com/OpenWebconcept/idp-userdata) (DigiD via an IdP), or
    - the Yard DigiD SAML plugin
- Access to the ZorgNed API (mTLS client certificate)

## Installation

### Manual installation

1. Upload the `owc-zorgned` folder to the `/wp-content/plugins/` directory.
2. `cd /wp-content/plugins/owc-zorgned`
3. Run `composer install --no-dev`. The NPM asset build is already in version control.
4. Activate the plugin through the WordPress admin.

### Composer installation

1. `composer source git@github.com:OpenWebconcept/plugin-owc-zorgned.git`
2. `composer require plugin/owc-zorgned`
3. Activate the plugin through the WordPress admin.

## Configuration

Go to **Settings > ZorgNed instellingen** and fill in:

| Setting                    | Description                                                                                                                                                       |
| -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Basis URL                  | The base URL of the ZorgNed API, e.g. `https://<tenant>.zorgned.nl/webservices/api`.                                                                              |
| Gemeentecode               | The 4-digit CBS municipality code for which this website requests Wmo data.                                                                                       |
| Wmo regeling identificatie | The identificatie (not the omschrijving) of the regeling that is "Wmo" in ZorgNed. Only requests for this regeling are shown. Leave empty to show all regelingen. |
| Publiek certificaat        | Path to the client SSL certificate for mTLS authentication.                                                                                                       |
| Privésleutel               | Path to the matching private key.                                                                                                                                 |
| CA-certificaat             | Optional: the CA certificate used to verify the ZorgNed server.                                                                                                   |
| Foutlogging inschakelen    | Logs errors of the ZorgNed connection to a local log file.                                                                                                        |

Store the certificate files outside the webroot.

## Usage

The plugin adds two blocks in the "OWC ZorgNed" block category:

- **Mijn Wmo aanvragen**: an overview of the resident's current and completed voorzieningen and aanvragen. Place it on any page in the Mijn Omgeving.
- **Wmo aanvraag**: the details of one aanvraag, including the decision (beschikking), the voorzieningen and the documents. Place this block on a page with the slug **`wmo-aanvraag`**. The overview links to `/wmo-aanvraag/{identificatie}/`.

Documents are downloaded through `/wmo-document/{documentidentificatie}/`. The BSN always comes from the DigiD session and never from the request, so residents can only open their own data. Documents are always sent as an attachment and are never cached.

The rewrite rules are added automatically. If the detail page or the document downloads return a 404, save the permalinks once via **Settings > Permalinks**.

## Logging

When logging is enabled, errors are written to `owc-zorgned-log-{date}.json` (rotated daily, 7 files by default). By default the log is written to the parent directory of `ABSPATH`. When WordPress is installed in a subdirectory (e.g. Bedrock), that may still be inside the webroot, so set your own directory in `wp-config.php`:

```php
define( 'OWC_ZORGNED_LOG_DIR', '/path/outside/webroot/logs' );
```

If the directory does not exist or is not writable, file logging is skipped.

## Hooks

### Change the log directory

```php
add_filter( 'owcz::logger/log_directory', function ( string $directory ) {
    return '/path/outside/webroot/logs';
} );
```

### Change the number of log files to keep

```php
add_filter( 'owcz::logger/rotating_filer_handler_max_files', function ( int $max_files ) {
    return 14;
} );
```

### Intercept exceptions

For example, to send errors to Sentry from your project:

```php
add_action( 'owcz::exception/intercept', function ( Throwable $exception, string $level ) {
    \Sentry\captureException( $exception );
}, 10, 2 );
```

### Override templates

The views are Blade templates in `src/Views`. To override one, add your own directory to the front of the list and place a file with the same name in it:

```php
add_filter( 'owcz::view/template-paths', function ( array $paths ) {
    array_unshift( $paths, get_stylesheet_directory() . '/templates/owc-zorgned' );

    return $paths;
} );
```

## Translations

The plugin is written in Dutch. The template for translations is `languages/owc-zorgned.pot`. Blade views are not scanned by `wp i18n make-pot`, so to regenerate the file, first convert the Blade syntax (`@php`, `{{ }}`) in a temporary copy of the plugin to plain PHP and run `make-pot` on that copy.

## Development

### Install dependencies

```bash
composer install
npm install
```

### Build assets

```bash
npm run build
```

### Run tests

```bash
composer test
```

### Code style

```bash
composer phpcs
composer phpcbf
```

## License

[EUPL-1.2](LICENSE.txt)
