# Changelog

All notable changes to **BookPilot AI** are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/) and this
project adheres to [Semantic Versioning](https://semver.org/).

## [1.1.3] — 2026-06-04

### Fixed
- Final Plugin Check cleanup: removed the dot-file from the build, moved inline
  `phpcs:ignore` annotations onto the flagged lines (password + AJAX JSON input),
  and annotated the admin dashboard's prepared statistic queries.

## [1.1.2] — 2026-06-04

### Fixed
- Plugin Check pass: escaped all flagged output (staff widget render, customers
  count), added remaining "translators:" comments (services, staff, customers,
  notifications partials), justified/annotated raw input handling
  (`new_wp_password`, AJAX `config` JSON) and direct DB identifier usage in the
  activator, bumped **Tested up to** to 7.0, and shortened the 1.1.0 upgrade notice.
- Added a `.distignore` so development-only files (`.DS_Store`, `.claude`,
  `DOCUMENTATION.md`, etc.) are excluded from the distributed build.

## [1.1.1] — 2026-06-04

### Fixed
- Added missing i18n *translators* comments on the notification timing strings.
- Readme/header housekeeping ahead of WordPress.org submission. No functional changes.

## [1.1.0] — 2026-06-04

### Added
- **Notifications manager** (`BookPilot AI → Notifications`): create and manage
  unlimited custom email notifications. Replaces the three fixed templates that
  previously lived in Settings.
  - Dedicated **Add / Edit Notification** page (no inline editing).
  - **Action-based** triggers: Approved, Pending, Rejected, Cancelled,
    Details changed, Rescheduled.
  - **Scheduled** notifications: send N minutes **before** or **after** the
    appointment (e.g. 24-hour reminder, post-visit follow-up). Runs on the
    hourly cron with per-booking de-duplication via a log table.
  - **Targeting**: limit a notification to specific **services** and/or a
    specific **appointment status**.
  - **"Send only this notification"**: suppress the default notification for the
    selected services.
  - **Multiple recipients**: Client, Staff, Administrators, and/or a Custom
    email address.
  - **Rich text (TinyMCE)** message body with Visual/Text tabs.
  - One-click **placeholder chips** ({customer_name}, {service_name},
    {staff_name}, {staff_email}, {date}, {time}, {price}, {booking_id},
    {reason}, {company_name}, …).
  - Per-row **Enable/Disable** toggle, **Test send**, and **Delete**.
- **Staff Elementor widget** enhancements:
  - Layout presets: **Card Grid, Grid Overlay (title on image), Minimal,
    Classic, Compact**.
  - Query controls: default view (grid/list), columns, posts per page,
    filter by category, show category filter chips (AJAX), order by
    (name / date added / random / manual), order direction, pagination (AJAX).
  - Photo shape (circle / rounded square / full-width cover) and alignment.
  - **Book Now → service picker**: opens a popup of only the selected staff
    member's services, then runs the full booking flow with that staff locked in.
- **`[bpai_staff]` shortcode** so the staff listing works in Gutenberg,
  WPBakery, Divi, Beaver Builder, and the Classic editor.
- **Display Order** field on the staff add/edit screen (manual ordering).

### Changed
- Admin submenu reordered: Dashboard, Calendar, Appointments, Staff Members,
  Services, Customers, Notifications, Time Slots, Coupons, Reports, Categories,
  Settings, Demo Data. "Bookings" is now labelled **Appointments** and "Staff"
  is **Staff Members** (page slugs unchanged).
- Booking modal markup centralised into a single shared renderer
  (`BPAI_Staff_Renderer`) used by the booking widget, staff widget, and shortcode.
- Brand accent colour changed from `#3498db` to `#3858e9` throughout.
- `BPAI_Notifications` is now fully data-driven (`trigger()` for events,
  `process_scheduled()` for cron); the legacy `send_booking_confirmation()`,
  `send_booking_reminder()`, and `send_cancellation_notice()` methods are kept as
  thin wrappers.

### Database
- New tables: `{prefix}bpai_notifications`, `{prefix}bpai_notification_log`.
- New columns: `staff.display_order`; notification `recipients`, `services`,
  `appointment_status`, `send_only`.
- All schema changes apply automatically on update (idempotent upgrade routine);
  existing installs are seeded with a default set of notifications.

## [1.0.0]

### Added
- Initial release: services, staff, schedules, appointments, payments
  (Cash / PayPal / Stripe / WooCommerce), coupons, reports, iCal export, and the
  Elementor booking widget with Grid / List / Calendar views.

[1.1.3]: https://github.com/derwaish05/bookpilot-ai
[1.1.2]: https://github.com/derwaish05/bookpilot-ai
[1.1.1]: https://github.com/derwaish05/bookpilot-ai
[1.1.0]: https://github.com/derwaish05/bookpilot-ai
[1.0.0]: https://github.com/derwaish05/bookpilot-ai
