# Repository cleanup · 14 December 2026

## Security and retention

- Blanked the application key in the tracked `env.example`. The historical template values differ from the current local settings. Neither local environment file uses a historical key as a current or previous key. The historical database and payment server credentials also differ from the local settings, and the historical default admin password matched neither local admin account. Confirm retirement in other environments before considering those historical credentials closed.
- The restricted Midtrans investigation report contained the server key still configured for the local sandbox. The report is now in private retention. The account owner should deploy a replacement server key, check gateway traffic and revoke the exposed key. [Midtrans Access Keys](https://docs.midtrans.com/docs/access-keys)
- A legacy transfer-proof image was publicly readable and the local `payments` table contained zero rows. The original moved to `storage/app/private/retention/legacy-transfer/` with a matching SHA-256 checksum. The public URL changed from HTTP 200 to 404. The retention directory limits local access to the current user, administrators, and the system account.
- The current application key remains configured. A deployment that still uses a disclosed historical key needs a planned rotation. Inventory encrypted cookies and data first, account for session invalidation, and retire the disclosed key from accepted decryption keys once any required data has been migrated. No application-level encrypted model casts or direct encryption calls were found during the review. [Laravel encryption key rotation](https://laravel.com/docs/12.x/encryption#gracefully-rotating-encryption-keys)
- Composer now locks Carbon 3.15.2, Laravel 12.77.0, and Guzzle 7.17.4. Resolution also updated Guzzle PSR-7 and added Symfony's time polyfill. Nine of ten Composer advisories were resolved, and the production-only audit and npm audit are clean. The remaining advisory affects development-only Pint. Pint 1.29.3 preserves PHP 8.2 development installs. The patched release requires PHP 8.3. [Carbon advisory](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-2v85-79j8-g549) · [Pint advisory](https://github.com/laravel/pint/security/advisories/GHSA-x3fj-vxgr-g763)

## File inventory

| Action | Paths | Evidence |
| --- | --- | --- |
| Removed | `database/seeders/TourPackageSeeder.php`, `database/seeders/UpdateDestinationPhotosSeeder.php` | No active callers, seed registration or tests reference either class. The tour-package seeder was a placeholder. |
| Removed | 16 one-off PHP files under `scripts/` | No application or documentation entry points referenced them. The group included temporary database queries, fixture password/reset helpers, notification mutations and render probes. |
| Removed | Five `storage/test-run-*.txt` logs | Archived output from earlier test sessions. |
| Removed | `BaliScenic_Diagrams_Simplified.zip`, `screenshots/baliscenic.zip`, `screenshots/screenshot baliscenic.zip` | Every file in each ZIP had a byte-identical workspace original before removal. |
| Moved | 89 screenshots from the project root, `screenshots/` and `storage/screenshots/` into `docs/testing/local-evidence/` | The original directory grouping is preserved and ignored by Git. |
| Moved | `AUDIT_REPORT.md` to `docs/testing/SYSTEM_AUDIT.md` and `MY_BOOKINGS_UI_REFINEMENT.md` to `docs/testing/` | Updated references in the diagram audit and master progress report. |
| Moved | `docs/mysql-schema.sql`, restricted investigation report and legacy proof to `storage/app/private/retention/` | The SQL dump includes data statements. The investigation report and proof are restricted evidence. |
| Retained | `BaliScenic_Diagrams.zip`, `docs/diagrams/`, active migrations and seeders, `bootstrap/`, gallery images, notification components, and existing implementation changes | The full ZIP contains a distinct version of `DIAGRAM_AUDIT.md`. Canonical diagram sources and existing runtime assets remain in place. |
| Modified | `.gitignore`, `env.example`, `composer.lock`, `public/css/home-navigation.css` | Expanded local artifact coverage, blanked the template key, patched dependencies, and consolidated equivalent navigation declarations. |

The 26 removals cleared 10,054,861 bytes of original files. All approved removals and QA moves were backed up in `storage/app/private/retention/repository-cleanup-2026-12-13.zip`. The ZIP passed an integrity check and every entry matched its source SHA-256 checksum. Its internal manifest lists original paths, sizes, hashes and destinations. The retained backup occupies 25,470,039 bytes, so these removals and moves did not produce a net disk saving.

## Verification

- The full PHP suite passed on isolated SQLite with 438 tests and 4,046 assertions. PHPUnit reported one deprecation. All 24 JavaScript tests passed, as did the Vite production build and Composer validation.
- Playwright compared computed navigation styles before and after across 234 public and 130 signed-in route and viewport combinations. Widths ranged from 320px to 1920px and included all eleven required widths and both sides of the desktop menu breakpoint. The checks covered default, hover, keyboard, and open states where available. One transient result at 414px matched on a repeat that waited for all assets. Eighteen before-and-after screenshot pairs were identical.
- The signed-in checks used a separate copy of an existing SQLite fixture. Public navigation and transfer-proof checks used the local web server. No migrations, seeders, or database resets ran against the local application database.
