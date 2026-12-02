# FCSHD Faculty Room Booking System (UNIMAS)

A room booking website for the Faculty of Cognitive Sciences and Human
Development. Staff search for free rooms and request bookings; admins
manage accounts and rooms and approve or reject requests.

KMK3393 Web Programming · Group WebCraft

**Live site:** https://webt1.great-site.net/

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
index.php            login page (both roles)
auth/                login.php, logout.php
includes/            db.php, auth.php (sessions + require_role), helpers.php,
                     header.php, footer.php, config.php (not in git)
admin/               accounts, rooms, requests (Admin only)
staff/               rooms browse, free-rooms search, bookings (Staff only)
api/                 JSON endpoints for fetch()            (Step 6)
assets/css/base.css  the one stylesheet (mobile-first)
sql/                 schema + seed data
docs/                flow diagram, AI log
```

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
  Cancelled or All. It can be filtered by room and date and sorted by
  date, room or queue order (`Booking_Queued_At`).
- Approve is **blocked** if an Approved booking already overlaps it, if the
  start time has passed, or if the room was deactivated. Those requests can
  only be rejected.
- Remarks are optional on approve and **required on reject**, so the staff
  member sees why in My bookings.
- The status change and the `Booking_Approval` row are saved in one
  transaction. The booking and room rows are locked (`FOR UPDATE`), so two
  admins can't approve overlapping requests at the same moment.
- After an approval, other Pending requests for an overlapping time stay
  Pending (the waitlist) and now show as clashing; they get the room only if
  the approved booking is cancelled. Rejected is final.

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
