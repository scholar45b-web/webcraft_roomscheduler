# AI-use log

One row each time AI writes or checks something. Fill in "How I checked it",
"Decision" and "Why" yourself, in your own words: that is what gets marked.

| Date | Flow step | Prompt (short) | AI's suggestion | How I checked it | Decision (Kept / Revised / Rejected) | Why |
|---|---|---|---|---|---|---|
| 2026-11-28 | Setup: database connection | Create a db.php connection with a config file kept out of git | `includes/db.php` (mysqli, utf8mb4, friendly error when debug is off), `config.example.php`, `.gitignore`, `includes/.htaccess` | | | |
| 2026-11-28 | Setup: live database test | PHP page to test the InfinityFree database | `db_test.php`: row counts per table + an insert/read-back/rollback write test | | | |
| 2026-11-28 | Step 1: schema | Fix the SQL files per the plan | Room_Facility → Room changed to ON DELETE RESTRICT; header comments updated; SQL moved to `sql/` | | | |
| 2026-11-28 | Step 2: shared core | Build auth.php, helpers.php, header/footer, base.css | `require_role()`, `e()`, `url()`, flash messages, CSRF token helpers, `old()`, the stylesheet | | | |
| 2026-11-28 | Step 3: login + accounts | Build login/logout and the admin Accounts CRUD | `index.php`, `auth/login.php`, `auth/logout.php`, `admin/account_*.php`; added "can't change own role" | | | |
| 2026-11-28 | Step 4: rooms | Build admin Rooms CRUD and staff room browse | `admin/room*.php`, `staff/rooms.php` with type/capacity/location filters | | | |
| 2026-11-28 | Steps 2–4: testing | Test Steps 2–4 | 47 scripted checks (guard, login failures, CSRF, bcrypt, duplicates, validation, soft delete, XSS); 3 failed at first: 2 were mistakes in the test script, 1 wrong assumption about room sizes. Fixed; also moved `clear_old()` into the footer | | | |
| 2026-11-29 | Lists: live filtering | Lists only filter after pressing Search | `assets/js/filters.js`: admin Accounts/Rooms tables filter while typing (no reload); staff Rooms filters submit automatically | | | |
| 2026-11-29 | Login: placeholder | Email box has no example | Added `placeholder="e.g. name@fcshd.test"` to the login and account forms | | | |
| 2026-11-29 | Forgot password | No way to recover a forgotten password | New table `Password_Reset_Request` (`sql/06`), `forgot_password.php`, `auth/forgot_save.php`, `admin/reset_requests.php`, `admin/reset_request_handle.php` (transaction + FOR UPDATE); 25 scripted checks | | | |
| 2026-11-29 | Login: wrong account bug | Logged in as Nurul but landed in Daniel's account once | Cause: a failed login left the earlier user (other tab, same session) logged in. Fix: `login.php` logs out first; `auth.php` sends no-cache headers and re-reads role/status on every request (role changes and deactivation apply at once) | | | |
| 2026-12-02 | Admin requests inbox | Build the requests inbox and approve/reject | `admin/requests.php` (filters, sort, clash + queue warnings), `admin/request_decide.php` (one transaction, FOR UPDATE on booking + room, clash blocks approve, remarks required on reject), pending count in the nav; 27 scripted checks + a two-session lock test | | | |
| 2026-12-02 | Change own password | Let staff change their password by clicking their name in the nav bar | `change_password.php` + `auth/password_save.php` (current password required, 8–72 chars, confirm box, must differ, bcrypt, new session id); nav name became a link; 17 scripted checks | | | |
| 2026-12-03 | Login: session timeout | Session never ends, even after 4 hours idle | `auth.php`: logs out after 30 minutes without a page visit (`last_activity` in the session, `SESSION_IDLE_MINUTES`), timeout message on the login page, 401 JSON for the API; `gc_maxlifetime` set above the limit; 10 scripted checks | | | |
| 2026-12-03 | Find a room: room page + facilities | Rooms menu is redundant; open the day-availability page from Find a room; show the room's facilities | Removed staff "Rooms" from the nav; "See available times" button on each search result (keeps the searched date); stats bar on `staff/room_availability.php` (capacity, floor, type + one tile per facility from Room_Facility JOIN Facility); 13 scripted checks + screenshots at phone/desktop width | | | |
| 2026-12-03 | Facility feedback | Feedback in the nav bar: pick a room's facility, report if it needs maintenance | New table `Facility_Feedback` (`sql/07`, two-column FK to Room_Facility); `staff/feedback.php` + `feedback_save.php` + `assets/js/feedback.js`; `admin/feedback.php` + `feedback_update.php`; open problems flagged on the room page; 27 scripted checks + screenshots | | | |
