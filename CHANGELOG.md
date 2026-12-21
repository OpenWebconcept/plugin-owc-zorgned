# Changelog

## [v0.2.1] - 2026-12-21

-   Removed: The "Toelichting" field is no longer shown on a Wmo aanvraag, neither for the besluit nor for its voorzieningen.

## [v0.2.0] - 2026-12-17

-   Changed: The "Mijn Wmo aanvragen" overview has three tabs: Gepland, Lopend and Afgesloten. A voorziening that has not started yet is now shown under Gepland instead of Lopend.

## [v0.1.0] - 2026-12-15

-   Added: First release of the connection between ZorgNed and WordPress.
-   Added: "Mijn Wmo aanvragen" block with an overview of current and completed voorzieningen and aanvragen of the logged-in resident.
-   Added: "Wmo aanvraag" block with the details of an aanvraag, its beschikking and voorzieningen.
-   Added: Each voorziening within an aanvraag is shown as a separate card with its own status.
-   Added: Document downloads of the logged-in resident, with UTF-8 file names (RFC 6266).
-   Added: Configurable log directory (`OWC_ZORGNED_LOG_DIR` constant or `owcz::logger/log_directory` filter) to keep log files outside the webroot.
-   Added: Dutch translation template (`languages/owc-zorgned.pot`) and README.
-   Changed: Styling of the list and detail views aligned with mijn-services.
-   Changed: The status of a voorziening is based on its start and end date only, the `actueel` flag of ZorgNed is ignored.
-   Fixed: Rewrite rules are flushed on `wp_loaded`.
-   Fixed: Autoloader when `composer install` was run inside the plugin directory.
