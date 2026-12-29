# Changelog

## [2.0.0] - 2026-12-29

- Read checkout eligibility and payment settings from Club 3.0 and remove the obsolete Club lookup.
- Update related iLungu plugins together. Migrate saved references to retired names before switching an existing site.

## 1.2.0 - 2026-11-23

- Added payment lookup and caller-supplied idempotency keys for payment recovery.
- Added metadata to identify uncertain payment outcomes.

## 1.1.5 - Unreleased

- Raised the declared compatibility floor to PHP 8.3 and WordPress 6.5.
- Aligned customer setup guidance with the supported runtime floor, administrator-only Square settings access, Square credential ownership, sandbox use, and support safety.
- Added an administrator-controlled, opt-in uninstall cleanup that removes only Square Gateway-owned runtime transients.
- Preserved compatibility settings, iLungu Club payment data, and all remote Square provider records during uninstall.
- Removed sensitive payment request diagnostics from the shared PHP error log.
- Added GPL-3.0-or-later licensing declarations and the complete repository licence text.
- Added bounded minimum-runtime and HTTP settings-security coverage, including access-token non-disclosure and blank-token preservation.

## 1.1.4 - 2026-08-17

- Renamed the public product to iLungu Square Gateway and migrated the release package identity to `tpw-ilungu-square-gateway`.

All notable changes to iLungu Square Gateway are documented in this file.

## 1.1.3 - 2026-08-05

- Updated the legacy Square bridge to prefer the established shared Core path contract and support both `tpw-flexiclub` and `tpw-ilungu-club` plugin folder locations.

## 1.1.2 - 2026-05-14

- Updated plugin descriptions, admin notices, and public-facing documentation to refer to FlexiClub instead of TPW Core.
- Updated the legacy bridge loader path to the FlexiClub plugin location so compatibility loading continues to work after the platform rename.

## 1.1.1 - 2026-03-25

- Added a public `readme.txt` in standard WordPress plugin format with concise setup guidance, requirements, and FAQ content for site admins.

## 1.1.0 - 2026-03-25

- Added a GitHub release packaging flow that builds a filtered `tpw-square-gateway.zip` archive using `.distignore` and preserves the correct `tpw-square-gateway/` root folder.
- Added a GitHub Actions release workflow that publishes the release asset, generates `tpw-square-gateway.json`, and deploys the manifest through GitHub Pages.
- Added a WordPress-native GitHub updater that reads the public manifest, handles context-aware cache refresh behaviour, injects update metadata into plugin update transients, and provides plugin details for the update modal.

## 1.0.0 - 2026-03-20

First stable production release.

- Added the standalone TPW Square Gateway add-on bootstrap, loader, admin, settings, compatibility loader, and webhook controller structure.
- Added add-on ownership of the Square settings page, Square settings registration, and the legacy `TPW_Square_Gateway` surface used by existing TPW integrations.
- Added direct HTTP payment processing against Square's Payments API, including request building, surcharge-aware totals, idempotency keys, and normalized payment error handling.
- Added legacy response adapters and Square class aliases so existing TPW consumers continue to work without requiring consumer-side code changes.
- Added conditional frontend enqueue ownership for the Square Web Payments SDK so payment pages continue to work with `TPW_Core_Payments.boot()` and `tpw_square_ready`.
- Preserved existing Square option keys, route slug, and checkout integration points while moving live Square ownership into the add-on.