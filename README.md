# FCSHD Faculty Room Booking System (UNIMAS)

A room booking website for the Faculty of Cognitive Sciences and Human
Development. Staff search for free rooms and request bookings; admins
manage accounts and rooms and approve or reject requests.

KMK3393 Web Programming · Group WebCraft

**Live site:** https://webt1.great-site.net/

> **Teammates:** start with **[docs/TEAM_GUIDE.md](docs/TEAM_GUIDE.md)**. It
> walks you through installing everything, which files are yours to
> annotate, and how to send changes back. To change anything else, see
> [Changing the site](#changing-the-site) below.

## Demo logins (test data only)

| Role | Email | Password |
|---|---|---|
| Admin | admin.nurul@fcshd.test | Admin@1234 |
| Staff | hafiz.osman@fcshd.test | Staff@1234 |
| Inactive staff (login is refused) | former.staff@fcshd.test | Staff@1234 |

## Run it locally (XAMPP)

1. Start **MySQL** in the XAMPP Control Panel.
2. In phpMyAdmin, create a database called `fcshd_booking`, then import the
   files in `sql/` in order: `01_schema.sql` → `02` → `03` → `04` → `05` →
   `06` → `07`. (`05_seed_facilities.sql` fills the room facilities that the
   room page and the feedback form use; `07` needs it.)
3. Copy `includes/config.example.php` to `includes/config.php`. The XAMPP
   defaults in it work as they are.
4. From the project folder, run
   `C:\xampp\php\php.exe -S localhost:8000`
   and open http://localhost:8000/.
   (Or put the folder inside `C:\xampp\htdocs\` and open it through Apache.)

## Folder map

```
index.php              login page (both roles)
change_password.php    change your own password (both roles)
forgot_password.php    ask the admin for a password reset (public)
auth/                  form handlers: login, logout, password_save, forgot_save
includes/              db.php (connection), auth.php (sessions, require_role),
                       helpers.php (e(), url(), redirect(), flash, CSRF),
                       header.php / footer.php (top and bottom of every page),
                       booking_form.php + booking_rules.php (shared booking code),
                       config.example.php (template), config.php (NOT in git)
admin/                 Admin pages: requests inbox, rooms, accounts,
                       reset requests, facility feedback (+ their *_save handlers)
staff/                 Staff pages: Find a room, booking form, my bookings,
                       room timetable, facility feedback
api/free_rooms.php     JSON answer for the Find a room search (called with fetch())
assets/css/base.css    the one stylesheet (mobile-first, colours at the top)
assets/js/             one small script per page (each file says which page)
assets/fcshd-floor*    the 3D floor maps (viewer pages + .glb models)
assets/img/            the login page picture
sql/                   01-07: tables and test data, imported in order
docs/                  TEAM_GUIDE.md, ai_log.md
```

## Changing the site

### Where do I change…?

| I want to change… | Open |
|---|---|
| Colours, fonts, spacing (whole site) | `assets/css/base.css`, the `:root` block at the top |
| Layout of one page on phones / desktop | `assets/css/base.css`, search for that page's class names |
| The menu links | `includes/header.php` (the `$menu` lists, one per role) |
| Text or layout of a page | the page itself, e.g. `staff/my_bookings.php` |
| What happens when a form is submitted | the file in the form's `action="..."`, e.g. `staff/booking_save.php` |
| Booking rules (opening hours, overlap check) | `includes/booking_rules.php` |
| The booking form's fields | `includes/booking_form.php` (used by `staff/book.php` and `staff/booking_save.php`) |
| Find a room search results | `api/free_rooms.php` (server) and `assets/js/free_rooms.js` (screen) |
| Room labels / colours on the 3D map | `assets/fcshd-floor*-viewer.html` (all 4 files) |
| Who may open a page | the `require_role('Admin')` / `require_role('Staff')` line at its top |
| Session timeout (30 min) | `SESSION_IDLE_MINUTES` in `includes/auth.php` |
| Test data (rooms, users, bookings) | `sql/02`-`05`, then re-import (see below) |

Every PHP page starts with a comment saying what comes in (**IN**), what is
checked (**CHECKS**), which tables it uses (**TABLE**) and where the user
goes next (**OUT**). Read that first: it tells you where to look.

### Steps for any change

1. **Branch:** in GitHub Desktop, *Current branch → New branch* from `main`,
   named after the change (e.g. `fix-room-capacity-text`).
2. **Edit** in VS Code, with the site running locally
   (`C:\xampp\php\php.exe -S localhost:8000`).
3. **Test:**
   - `C:\xampp\php\php.exe -l path\to\file.php` must say *No syntax errors*.
   - Click through the page you changed **as both Admin and Staff**.
   - Shrink the browser to phone width (or press F12 → device toolbar):
     nothing may scroll sideways.
4. **Commit** in GitHub Desktop. Check `includes/config.php` is **not** in
   the list of changed files. Then **Push** and **Create Pull Request**.
5. The group leader reviews it, merges it into `main` and updates the live
   site.

### Rules that keep the marks (from the brief)

- **SQL:** always `$conn->prepare(...)` with `?` placeholders and
  `bind_param`. Never put a `$variable` inside the SQL text.
- **Every page** starts with `require_role(...)`. **Every form handler**
  calls `check_csrf()`, and every form has `<?= csrf_field() ?>`.
- **Every output** of data goes through `e(...)` (stops HTML/script injection).
- **Every new page or handler** gets the IN / CHECKS / TABLE / OUT header,
  in your own words.
- **"Delete"** buttons deactivate or cancel (soft delete) and ask
  `confirm(...)` first. Rows are never really deleted.
- **Don't rename files** (our documentation refers to them by name) and
  **never commit** `includes/config.php` or any real password.
- Used AI for it? Add a row to `docs/ai_log.md`.

### Changing the database

- Never edit a table by hand only in phpMyAdmin: the change must be in a
  `.sql` file, or nobody else (and not the live site) gets it.
- **New table or column:** add it to `sql/01_schema.sql` (so a fresh install
  has it) **and** write a new file `sql/08_<what>.sql` with just the change
  (`ALTER TABLE …` / `CREATE TABLE …`), so existing databases can be
  updated without wiping them. Add the new file to the import order in this
  README.
- **Re-importing everything** (01 → 07) wipes all data, including bookings
  made on the live site. Only do that on the live site when the group agrees.

### Putting changes online

Only the group leader does this, because it needs the live database password:
merge to `main`, rebuild the upload package (kept outside this repo),
upload it to InfinityFree, and run any new `sql/` file in phpMyAdmin.

## Decisions (defaults chosen while building)

**Accounts**
- There is no public sign-up. The admin creates accounts and types a
  temporary password (at least 8 characters).
- The admin can edit name, email, phone and role. A blank password on edit
  keeps the old one.
- An admin can't deactivate their own account or change their own role.
- Accounts are never deleted, only deactivated. A deactivated user can't log
  in; their Pending bookings stay in the inbox for the admin to reject.

**Rooms**
- Room type comes from a fixed list (the categories in `03_seed_rooms.sql`).
- Capacity must be 1–500. The room code can be edited.
- Rooms are never deleted, only deactivated. Admins see inactive rooms greyed
  out at the bottom of their list; staff don't see them at all.
- A room with upcoming Approved bookings can't be deactivated.

**Booking requests (admin inbox)**
- The inbox opens on Pending requests; tabs show Approved, Rejected,
  Cancelled or All. A search box finds requests by title, staff name or
  email, room, special requests or booking number. They can also be
  filtered by room and date and sorted by date, room or queue order
  (`Booking_Queued_At`).
- Approve is **blocked** if an Approved booking already overlaps it, if the
  start time has passed, or if the room was deactivated. Those requests can
  only be rejected.
- Remarks are optional on approve and **required on reject**, so the staff
  member sees why in My bookings. The browser stops an empty reject
  (`assets/js/requests.js`) and the server checks again.
- The status change and the `Booking_Approval` row are saved in one
  transaction. The booking and room rows are locked (`FOR UPDATE`), so two
  admins can't approve overlapping requests at the same moment.
- After an approval, other Pending requests for an overlapping time stay
  Pending (the waitlist) and now show as clashing; they get the room only if
  the approved booking is cancelled. Rejected is final.

**Find a room** (staff home page)
- Booking Date and Room Name are always shown; times, attendees and floor
  are under **More filters**.
- Picking a date searches by itself (`fetch()` to `api/free_rooms.php`, no
  page reload). Free rooms turn green on the 3D map and each floor button
  shows how many are free. Clicking a green room opens its booking form
  (if a time is picked) or its timetable for that day.
- Before a search, clicking a room on the map fills in Room Name; clicking it
  again deselects it.

**My bookings**
- On phones the bookings are cards, with the Upcoming / Past / All filter in
  a side drawer; on desktop they are a table.
- Clicking a room name opens the facility feedback form for that room.

**Facility feedback** (needs `sql/05` and `sql/07_facility_feedback.sql`)
- Staff open **Feedback** in the menu (or "Report it" on a room's page), pick
  a room, then one of *that room's* facilities or "the room in general", and
  say whether it is Working well, Needs maintenance or Not working.
- A comment is required for a problem, optional for "Working well".
- The two-column foreign key (room, facility) → `Room_Facility` means the
  database itself refuses a report about a facility the room doesn't have.
- Problem reports start **Open**; admins move them to In progress /
  Resolved and can add a reply the staff member sees. "Working well"
  reports are saved as **Noted** (nothing to fix).
- While a problem is Open or In progress, the room page marks that facility
  "Reported: not working / needs maintenance", so staff know before booking.

**Login**
- Admins land on Requests, staff land on Find a room.
- Every login failure (unknown email, wrong password, inactive account) shows
  the same message, so the form can't be used to find out which emails exist.

**Forgot password** (needs `sql/06_password_reset.sql`)
- The free hosting can't send email, so there is no emailed reset link.
- "Forgot password?" on the login page saves a request (email + optional
  note). It always shows the same "request sent" message, whether or not the
  email has an account. Only one Pending request per account is kept.
- Admins see the requests under **Reset requests (N)**. They set a temporary
  password (saved together with marking the request Done, in one
  transaction) or dismiss it, then contact the person by phone or in person.
  This is why the account keeps a phone number.
- **If an admin forgets their password**, another admin handles their
  request. **If every admin is locked out**, reset one in phpMyAdmin:
  1. Make a hash: `C:\xampp\php\php.exe -r "echo password_hash('NewPass123', PASSWORD_BCRYPT);"`
  2. In phpMyAdmin, edit that admin's row in `User` and paste the hash into
     `User_Password`.
