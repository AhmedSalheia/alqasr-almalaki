# Changelog

All notable changes to this project are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Reservation types: wedding (حفل زفاف, as before) and event organising (حجز تنظيم فعالية). Events ask for the organisation / organiser instead of the groom and have no DJ; the card, reservation page and lists show the type. Reports break booked income down by type (also in the PDF and Excel). Existing reservations are weddings.
- Cancel reservation (إلغاء الحجز): removes it from every phone and cancels its receipt vouchers and invoice with the reason «أُلغي الحجز». Staff can cancel only reservations with no payments or invoice; otherwise an admin does it.

### Changed
- Cancelling an invoice now also removes it from the app (إلغاء الفاتورة وحذفها): it disappears from the reservation and the finance hub but stays in Firebase, and its number is never reused.
- Weeks run Friday → Thursday everywhere (calendar, weekly expenses, reports).

## [1.5.0] - 2026-12-18

### Added
- Invoices (فاتورة, no tax): admins issue one from a reservation with as many service lines as needed (description + amount; earlier lines are suggested). The total is the lines minus the reservation's discount. Lines and amounts are frozen once issued; paid status and voucher numbers stay live. Re-issuing cancels the previous invoice (it keeps its number). A4 PDF in the approved design; staff can view.
- Financial reports (admins): week, month, year or a custom range — booked income, collected income (cash, bank transfer, opening balances), expenses by category, net, and what is still owed; export as a multi-page A4 PDF or an Excel workbook (summary, collected income, reservations, expenses).
- Finance hub (المالية) in the bottom bar for admins: this month at a glance, reports, weekly expenses, recent invoices. Devices moved to the Users page.
- Firestore rules for `invoices`.

### Removed
- The PDF/Excel test page from Settings (replaced by the real vouchers, invoices and reports).

## [1.4.0] - 2026-12-18

### Added
- Receipt vouchers (سندات القبض): "تسجيل دفعة" on every reservation (staff and admins) records a payment and issues a numbered voucher, shown on the reservation and exportable as a half-A4 PDF (save to Downloads or share). Admins can cancel a voucher (with a reason); nothing is ever deleted. A new reservation can take its first payment (deposit) right in the form.
- A reservation's paid amount is now its opening balance (what was paid before vouchers) plus its vouchers; the remaining amount, chips, card and month totals follow it.
- Weekly expenses (admins, Settings → المصروفات الأسبوعية): a few lines per week by category (salaries, services, workers, maintenance, cleaning, hospitality, supplies, other), week totals, cancel instead of delete.
- Document numbers: 8 digits = type (1 voucher, 2 invoice, 3 expense) + the phone's 2-digit code + that phone's counter, e.g. 10300021. Each phone gets its code once from Firebase (`meta/deviceCodes`); numbers never repeat and need no network after that.
- Firestore rules for `payments`, `expenses` and `meta/deviceCodes`.
- Export proof of concept (admins: Settings → "تجربة تصدير PDF و Excel"): sample receipt voucher (half A4) and invoice (A4) as PDF, and a sample financial report as Excel, saved to the phone's Downloads or shared. Pure PHP writers (no extensions needed): `App\Support\Export\ImagePdf`, `App\Support\Export\Xlsx`; amounts in Arabic words (`App\Support\Tafqeet`); new `Gallery.SaveFile` bridge function to save files into Downloads.

## [1.2.0] - 2026-11-04

### Added
- Morning reservations: any reservation that starts before 14:00 is a morning reservation. Nothing is stored for it — it comes from the start time. Morning reservations get their own dawn-teal colour (theme token `--app-morning`, light and dark) in the month grid, the day view, lists and the details page ("صباحي" tags). The card is unchanged.
- Calendar filter: "كل الحجوزات" (default), "صباحي" and "مسائي".
- Discount (خصم) on every reservation: a fixed amount in ₪, not a percentage, 0 by default (reservations saved before 1.2.0 get 0). It is taken off the total before "remaining" is worked out and shows on the details page and the card. The paid amount can't exceed the total after discount.

## [1.1.0] - 2026-10-25

### Added
- In-app updates from GitHub Releases: the app checks for a newer release every 6 hours (and from Settings → "Check for updates"), downloads the APK in the background on Wi-Fi (or on request on mobile data), and opens Android's installer with one tap. New local plugin `packages/alqasr-updater`.
- Venue DJ by default: new reservations use the venue DJ (أحمد النجار, +972 59 275 8021); choosing "External DJ" shows the DJ name and phone fields, both required.
- Venue details in Settings (admins): location, main contact number, venue DJ name and phone. They appear on every card and sync to all phones (Firestore `settings/venue`).
- DJ phone numbers carry a country code (+972 / +970).

### Fixed
- Card PNG used system fonts and lost the logo on phones: the card's fonts now come from the app itself as one small stylesheet (`/card/fonts.css`) and the logo is embedded, so nothing is fetched while drawing.

### Changed
- Event card redesigned: the full logo, "DJ details" (name + number with country code), notes always shown, venue location and contact in the footer, and every name, date and time kept on one line.
- Arabic month names follow `lang/ar/calendar.php`; the " / 10" month number shows only in the calendar page header, not on the event card, dates or reminders.

## [1.0.2] - 2026-10-22

### Fixed
- The 1.0.1 build was published without the app fixes below (only the CI changes made it in); 1.0.2 ships them.
- Network failures of any kind (TLS errors, resets, captive Wi-Fi) are treated as "offline", so they never sign anyone out.

## [1.0.1] - 2026-10-21

### Fixed
- Event card "Download" and "Share" now work on Android: only the fonts the card uses are embedded (the WebView could not draw the full set), images are inlined before drawing, the PNG upload sends the CSRF token in the body, and the gallery plugin detects the phone correctly.
- The Users and Devices screens no longer freeze the app while offline; Firebase calls fail fast for 20 seconds after a connection error and background sync skips the network when the phone reports it is offline.
- Signing credentials (`ANDROID_KEYSTORE_*`, `ANDROID_KEY_*`) are no longer bundled into the app's `.env`.

### Added
- Clear error messages on the card toast, `[card]` / `[client]` entries in the app log, and `scripts/android-logs.ps1` to follow the phone's logs.
- CI: the release job uses the runner's Android SDK and has permission to publish GitHub Releases.

## [1.0.0] - 2026-10-21

### Added
- Reservations calendar with month and day views, swipe navigation and a "Today" shortcut.
- Add / edit / delete reservations: groom name and phone, date and time, DJ name and phone, total cost, paid amount, remaining, notes.
- Reservation page with call / WhatsApp buttons and a designed event card (Ivory or Royal style) saved as PNG to the gallery or shared.
- Arabic (RTL) and English, light / dark / system themes, Al Qasr Al Malaki gold and navy design.
- Firebase sync (Authentication + Firestore): works offline from the local copy and syncs every 30 seconds.
- Admin-managed users with device binding: the first device is tied automatically, new devices need admin approval.
- Monthly financial totals visible to admins only.
- Reminder notifications 3 days before each reservation, for the person who added it and for every admin.
- GitHub Actions: tests on every push; signed APK + AAB attached to a GitHub Release for every `v*` tag.
