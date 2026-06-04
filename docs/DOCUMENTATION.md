# BookPilot AI — Documentation

Version 1.1.1

This guide covers configuration and the features added in 1.1.0 (Notifications
manager, Staff widget, and shortcodes). For payments and general setup see the
plugin **Settings** screen and `readme.txt`.

---

## 1. Getting started

1. Activate the plugin. Database tables are created on activation and kept up to
   date automatically on every update.
2. Create your **Services** and **Staff Members**, assign services to staff, and
   set staff schedules.
3. Place a booking form on a page with the **BookPilot AI** Elementor widget or
   the `[bpai_booking_form]` shortcode.
4. Configure messaging under **BookPilot AI → Notifications**.

---

## 2. Notifications

**Location:** `BookPilot AI → Notifications`

The list shows every notification with its trigger, recipients, timing, an
enable toggle, and **Edit / Test / Delete** actions. Click **Add Notification**
(or **Edit**) to open the editor page.

### 2.1 Editor fields

| Field | Description |
|-------|-------------|
| **Notification name** | Internal label shown in the list. |
| **State** | Enabled or Disabled. Disabled notifications never send. |
| **Notification type** | **Action-based** (fires on a booking event) or **Scheduled** (fires relative to the appointment time). |
| **Event** *(action-based)* | Approved, Pending, Rejected, Canceled, Details changed, Rescheduled. |
| **Send** *(scheduled)* | "Before" or "After" the appointment, plus an offset in **minutes** (e.g. 1440 = 24 hours). |
| **Appointment status** | Only send when the booking has this status (Any, Pending, Confirmed, Cancelled, Completed). |
| **Services** | Limit to specific services. Leave all unchecked to apply to **all** services. |
| **Send only this notification** | When checked, the default (all-services) notification is **not** sent for the selected services. |
| **Recipients** | One or more of: Client, Staff, Administrators, Custom email. |
| **Subject** | Email subject (placeholders allowed). |
| **Body** | Rich text (TinyMCE) message. Plain text is also fine. |

### 2.2 Placeholders

Click a placeholder chip to insert it into the subject (when focused) or the
message body. Available tokens:

```
{customer_name}   {customer_email}   {customer_phone}
{service_name}    {staff_name}       {staff_email}
{date}            {time}             {start_time}     {end_time}
{price}           {booking_id}       {status}         {payment_method}
{notes}           {reason}           {company_name}   {site_url}
```

### 2.3 Scheduled notifications & cron

Scheduled (before/after) notifications are evaluated by the plugin's **hourly
WordPress cron** (`bpai_send_reminders`). Each notification is sent at most once
per booking (tracked in `bpai_notification_log`). For reliable timing on
low-traffic sites, configure a real server cron to hit `wp-cron.php`.

### 2.4 Defaults seeded on first run

Approved → customer, New booking → admin, Pending → customer (disabled),
Cancelled → customer, Rescheduled → customer, Reminder 24h before, and a
Follow-up 24h after (disabled). Edit or delete any of them.

---

## 3. Staff widget (Elementor)

Widget: **BookPilot AI — Staff**.

### Query
- **Layout Style** — Card Grid, Grid Overlay (title on image), Minimal, Classic,
  Compact.
- **Default View** (grid/list) and **Show View Switcher**.
- **Columns in Grid** (responsive, 1–6).
- **Posts Per Page** (0 = show all).
- **Filter by Category** — restrict to chosen staff categories.
- **Show Selected Categories** — render the chosen categories as clickable AJAX
  filter chips above the grid.
- **Order By** — Name, Date Added, Random, Manual (Display Order).
- **Order** — Ascending / Descending.
- **Show Pagination** — AJAX paging.

### Content & Style
Show/hide photo, bio, services, and the Book button; set the button text and
optional URL. Style sections cover layout/alignment, colours, cards, typography,
filter chips, and the book button.

### Book Now behaviour
**Book Action**:
- **Open booking form (this staff's services)** *(default)* — opens a popup with
  only that staff member's services; choosing one runs the full booking flow with
  the staff member locked in (the staff-selection step is skipped).
- **Go to custom URL** — link to any URL; use `{staff_id}` as a placeholder.

### Manual ordering
Set a number in the **Display Order** field on each staff member
(`Staff Members → Edit`). Lower numbers appear first when **Order By** is set to
**Manual**.

---

## 4. Shortcodes

### `[bpai_staff]`
Renders the same staff listing in Gutenberg, WPBakery, Divi, Beaver Builder, or
the Classic editor.

| Attribute | Default | Notes |
|-----------|---------|-------|
| `layout` | `card` | `card`, `overlay`, `minimal`, `classic`, `compact` |
| `view` | `grid` | `grid` or `list` |
| `columns` | `3` | 1–6 |
| `photo_shape` | `circle` | `circle`, `square`, `cover` |
| `per_page` | `6` | 0 = show all |
| `categories` | *(empty)* | Comma-separated staff category IDs |
| `show_categories` | `no` | `yes` to show AJAX filter chips |
| `show_switcher` | `yes` | Grid/List switcher |
| `orderby` | `name` | `name`, `date`, `random`, `display_order` |
| `order` | `ASC` | `ASC` or `DESC` |
| `pagination` | `yes` | AJAX pagination |
| `show_photo` / `show_bio` / `show_services` / `show_button` | `yes` | Toggle elements |
| `button_text` | `Book Now` | Book button label |
| `book_action` | `modal` | `modal` (service-picker popup) or `url` |
| `button_url` | *(empty)* | Used when `book_action="url"`; supports `{staff_id}` |

**Examples**

```
[bpai_staff]

[bpai_staff layout="overlay" columns="4" per_page="8" categories="3,5"
            show_categories="yes" orderby="display_order" book_action="modal"]

[bpai_staff layout="minimal" book_action="url"
            button_text="Reserve" button_url="https://example.com/book/?staff={staff_id}"]
```

### `[bpai_booking_form]`
Renders the multi-step booking form. Optional `service_id` and `staff_id`
attributes pre-select a service/staff member.

---

## 5. Developer notes

- **Renderer:** `BPAI_Staff_Renderer` (in `includes/`) holds the staff markup,
  the shared booking modal, the config sanitiser (`normalize_config()`), and the
  results/pagination renderers. It has no Elementor dependency, so the Elementor
  widget, the shortcode, and AJAX all share it.
- **Notifications engine:** `BPAI_Notifications::trigger( $event, $booking_id, $extra )`
  fires immediate event notifications; `process_scheduled()` is the cron entry
  point for before/after notifications.
- **AJAX actions** (frontend, nonce `bpai_public_nonce` unless noted):
  `bpai_filter_staff` (nonce `bpai_staff_filter`), `bpai_get_services_by_staff`.
  Admin (nonce `bpai_admin_nonce`): `bpai_save_notification`,
  `bpai_delete_notification`, `bpai_toggle_notification`,
  `bpai_send_test_notification`.
- **Tables:** `{prefix}bpai_notifications`, `{prefix}bpai_notification_log`;
  `staff.display_order`; notification columns `recipients`, `services`,
  `appointment_status`, `send_only`.
- **Source:** https://github.com/derwaish05/bookpilot-ai
