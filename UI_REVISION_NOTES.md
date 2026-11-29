# UI Revision Notes

This revision fixes the missing Bootstrap asset references that caused the interface to render as largely unstyled HTML. The project ZIP did not contain the referenced `public/vendor/bootstrap` or `public/vendor/bootstrap-icons` assets.

## Changes
- Replaced broken local Bootstrap references with pinned Bootstrap 5.3.8 CDN assets using official SRI hashes.
- Added Bootstrap Icons 1.13.1 CDN stylesheet.
- Updated the Content Security Policy to permit the pinned jsDelivr styles, scripts, and icon font while keeping application scripts same-origin.
- Reworked the application CSS into a consistent charcoal + violet design system with responsive sidebar, topbar, cards, tables, forms, auth layout, and a neutral charcoal dark theme.
- Added a persistent light/dark theme toggle using localStorage and system preference on first visit.
- Kept Laravel routes, controllers, models, migrations, services, and authorization logic unchanged.

## Important
The Bootstrap assets currently load from jsDelivr, so a browser needs internet access. For a fully self-hosted/offline production build, vendor the exact Bootstrap and Bootstrap Icons files locally and adjust the CSP accordingly.

## Verification status
This is a frontend asset/layout revision only. It has not been browser-tested in the user's XAMPP environment. Re-run `php artisan test` after replacing the project files, then verify login, dashboard, navigation, dropdowns, mobile offcanvas, and theme switching in the browser.
