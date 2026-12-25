# Cibro Arabicca Caffe

A Laravel-based café operations app for dine-in ordering, cash POS, menu and inventory management, staff access, and sales reporting. Customer orders are paid in cash at the counter; online payment, delivery, and loyalty features are not enabled.

## Run locally

1. Configure the database and application key in `.env`.
2. Run `php artisan migrate --seed`.
3. Run `npm install` once, then `npm run build`.
4. Start the app with `php artisan serve`.

The database seeder creates:

- Admin: `admin` / `CibroAdmin!2026`
- Cashier: `kasir` / `CibroKasir!2026`

Set `CIBRO_ADMIN_PASSWORD` and `CIBRO_CASHIER_PASSWORD` in `.env` before seeding to choose local credentials. Change the sample credentials before deploying.

Run automated tests with `php artisan test`.

## Core workflows

- Public catalog supports search, category filters, a responsive cart, barista notes, and dine-in reference confirmation. Orders remain unpaid until a cashier confirms cash received.
- Staff sign in at `/login`. `ADMIN` manages categories, menus, ingredients, staff, and transaction corrections; `KASIR` uses POS and views transactions/reports.
- POS totals, menu availability, change, cash receipts, and inventory movements are validated on the server. Stock adjustments and sales use database transactions and row locks.
- A transaction cannot be edited or deleted by a cashier. Admins can correct item quantities using the stored historical prices or cancel the transaction; every correction stores the administrator, reason, and correction timestamp.
- On-site orders and completed POS transactions provide a separate printable barista/kitchen ticket without payment details.
- Reports filter a date range and support browser printing and CSV export.

## Focused test cases

Covered by `tests/Feature/CibroOperationsTest.php`:

1. Active staff login succeeds; a disabled account cannot sign in.
2. Cash POS computes the total and change from database menu prices and stores item notes.
3. An unavailable menu and an underpaid cash sale are rejected at checkout.
4. On-site orders remain unpaid until a cashier confirms cash received; kitchen tickets preserve barista notes.
5. Cashier correction is forbidden; admin quantity correction and cancellation record their reason and timestamp.
6. An outgoing inventory movement cannot reduce stock below zero.
7. Sales reports respect the requested date range, including a date-only filter.

## Visual system

The storefront and staff panel use the Cibro specialty-coffee palette: Forest Green `#234B3D`, Coffee Brown `#654332`, Warm Cream `#F7F2E8`, Burnt Orange `#C87545`, white panels, and charcoal text. Menu illustrations are local inline SVG placeholders; the mobile cart reserves safe-area space and the desktop drawer uses a translucent green scrim.
