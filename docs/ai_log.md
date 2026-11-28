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
