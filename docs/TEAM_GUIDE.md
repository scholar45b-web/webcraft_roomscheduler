# Team guide: getting the code and annotating it

This guide is for every WebCraft member. It takes you from nothing to
having the project running on your own laptop, then explains how to check
and annotate your share of the code and send your changes back.

**Live site:** https://webt1.great-site.net/
**Code:** https://github.com/scholar45b-web/webcraft_roomscheduler (branch `main`)

> **Do not ask for or share `htdocs.zip`.** That upload package contains the
> live database password. Everything you need is on GitHub, and GitHub has
> no password in it.

---

## Why we are doing this

The marking brief (Part B, Component 2) gives:

- **20%** for code commentary: every page and form handler must say
  **what data comes in**, **which database table it touches**, and
  **where the user goes afterwards**. Comments must "describe the actual
  code, not generic AI-generated text".
- **30%** for the live walkthrough: in the demo, **each of us** traces one
  click from the browser to the database and back, and must explain it
  without help.

So the goal is not just to add comments. You should understand your files
well enough to explain them out loud, and the comments should be in your
own words.

---

## Part 1: Set up the project on your laptop (about 20 minutes)

You need: **XAMPP** (for PHP and MySQL), **VS Code**, and **GitHub Desktop**
(the easiest way to use git). All three are free.

### 1. Get access
Send the group leader your **GitHub username**. They add you under the
repository's *Settings → Collaborators*. Accept the email invitation.

### 2. Download the code
1. Open **GitHub Desktop** and sign in.
2. *File → Clone repository → URL* and paste
   `https://github.com/scholar45b-web/webcraft_roomscheduler`
3. Choose a folder you can find again (e.g. `Documents\GitHub`) and click
   **Clone**.
4. At the top, check **Current branch** says `main`.

### 3. Create the database
1. Open the **XAMPP Control Panel** and click **Start** next to **MySQL**.
2. Click **Admin** next to MySQL. phpMyAdmin opens in your browser.
3. Click **New** (left side), type the name `fcshd_booking`, click **Create**.
4. With `fcshd_booking` selected, open the **Import** tab and import the
   files in the project's `sql\` folder **one at a time, in this order**:
   `01_schema.sql` → `02` → `03` → `04` → `05` → `06` → `07`.

### 4. Add your settings file
In the project's `includes\` folder, copy `config.example.php` and name
the copy **`config.php`**. Don't change anything in it: the XAMPP defaults
already work.

`config.php` is listed in `.gitignore`, so git will never upload it. Keep
it that way.

### 5. Start the site
1. Open the project folder in **VS Code** (*File → Open Folder*).
2. Open a terminal (*Terminal → New Terminal*) and run:
   ```
   C:\xampp\php\php.exe -S localhost:8000
   ```
3. Open http://localhost:8000 in your browser.
4. Log in with a demo account (these only exist in the test data):

   | Role  | Email                    | Password   |
   |-------|--------------------------|------------|
   | Admin | admin.nurul@fcshd.test   | Admin@1234 |
   | Staff | rajesh.kumar@fcshd.test  | Staff@1234 |

Leave that terminal open while you work. Press **Ctrl+C** in it to stop
the site.

---

## Part 2: Who annotates what

Each person takes one area, which is also the area they will trace in the
demo. Write your name in the table and agree on it in the group chat
before starting, so two people don't edit the same file.

| # | Area | Files | Suggested demo trace | Name |
|---|------|-------|----------------------|------|
| 1 | Login, sessions, accounts | `index.php`, `auth/login.php`, `auth/logout.php`, `includes/auth.php`, `includes/helpers.php`, `admin/accounts.php`, `admin/account_form.php`, `admin/account_save.php`, `admin/account_status.php`, `assets/js/nav_menu.js` | Admin creates a staff account → the new row in `User` | |
| 2 | Rooms | `admin/rooms.php`, `admin/room_form.php`, `admin/room_save.php`, `admin/room_status.php`, `staff/room_availability.php`, `assets/js/filters.js`, `assets/js/responsive_tables.js` | Admin edits a room's capacity → `UPDATE Room` | |
| 3 | Find a room + making a booking | `staff/free_rooms.php`, `api/free_rooms.php`, `assets/js/free_rooms.js`, `staff/book.php`, `staff/booking_save.php`, `includes/booking_form.php`, `includes/booking_rules.php`, `assets/js/booking_form.js` | Staff picks a date → `fetch()` → green rooms → books one → `INSERT Booking` | |
| 4 | Approving + my bookings | `admin/requests.php`, `admin/request_decide.php`, `assets/js/requests.js`, `staff/my_bookings.php`, `staff/booking_cancel.php`, `assets/js/my_bookings.js` | Admin approves a request → `Booking` status + `Booking_Approval` row | |
| 5 | Passwords + facility feedback | `change_password.php`, `auth/password_save.php`, `forgot_password.php`, `auth/forgot_save.php`, `admin/reset_requests.php`, `admin/reset_request_handle.php`, `staff/feedback.php`, `staff/feedback_save.php`, `assets/js/feedback.js`, `admin/feedback.php`, `admin/feedback_update.php` | Staff reports a broken projector → `INSERT Facility_Feedback` → admin replies | |

`includes/header.php`, `includes/footer.php` and `includes/db.php` are
shared. Whoever finishes first can take them.

---

## Part 3: How to annotate

### What is already there
Almost every PHP page already starts with a header comment like this one
(from `admin/account_status.php`):

```php
/*
 * admin/account_status.php — deactivate or reactivate an account (Admin, POST).
 * This is the "delete" of accounts: a soft delete, the row always stays.
 *
 * IN:     POST id, csrf
 * CHECKS: CSRF; account exists; it is not your own account
 * TABLE:  UPDATE User (flips User_Account_Status Active <-> Inactive)
 * OUT:    accounts.php with a message
 */
```

- **IN:** what data comes in, and how (GET from the address bar, POST
  from a form, the session).
- **CHECKS:** what is validated before the database is touched.
- **TABLE:** which tables are read (`READ`) or changed (`INSERT`,
  `UPDATE`), and what exactly changes.
- **OUT:** where the user ends up: which page, or what the page shows.

### Your job, file by file
1. **Read the whole file**, top to bottom. Click things on the local site
   while you read, so you see what each part does.
2. **Check the header against the code.** Is every input listed? Every
   table? Every place it redirects to? Fix anything that is wrong or
   missing.
3. **Rewrite it in your own words** where it doesn't sound like you. Keep
   the IN / CHECKS / TABLE / OUT structure.
4. **Add short comments inside the code** at the important steps: where
   the input is validated, where each SQL query runs, and where it
   redirects. Explain *why*, not just *what*. For example:

   ```php
   // Good: explains the reason
   // Only Approved bookings block a time; Pending ones just queue.

   // Not useful: repeats the code
   // Run the query
   ```
5. **JavaScript files** have a different header (no tables). Make sure each
   one says which page uses it and what happens on the screen. If it talks
   to the server, say which file it calls (e.g. `free_rooms.js` calls
   `api/free_rooms.php` with `fetch()`).

### Rules
- **Change comments only, not code.** If you think something in the code
  is wrong, write it in the group chat instead of fixing it yourself.
- Keep **file names** as they are: the documentation refers to them.
- After editing a PHP file, check you didn't break it. In the VS Code
  terminal (a second one, while the site runs in the first):
  ```
  C:\xampp\php\php.exe -l staff\booking_save.php
  ```
  It must say `No syntax errors detected`. Then click through that page on
  the local site once.
- If you used AI to help write or explain something, add a row to
  `docs/ai_log.md` saying what you asked, what you kept, and why.

---

## Part 4: Send your changes back

Work on your **own branch**, so nobody overwrites anybody else's work.

1. In **GitHub Desktop**: *Current branch → New branch*, and name it
   `comments-yourname` (e.g. `comments-aisyah`). Create it from `main`.
2. Edit your files in VS Code and save.
3. Back in GitHub Desktop, your changed files appear on the left. Check
   **`config.php` is NOT in the list** (it shouldn't be; if it is, untick
   it and tell the group).
4. Write a short summary at the bottom left (e.g. *Comments for booking
   pages*) and click **Commit to comments-yourname**.
5. Click **Publish branch** (or **Push origin**).
6. Click **Create Pull Request**. GitHub opens in the browser. Click
   **Create pull request** again. The group leader reviews and merges it
   into `main`.

You can commit and push as many times as you like before the pull request
is merged. Each push adds to the same pull request.

---

## Part 5: Before the demo

Practise your trace on the **live site** with someone watching, and have
these answers ready:

1. Which button do you click, and which PHP file receives it?
2. Is it GET or POST, and what data is sent?
3. What is checked before the database is touched (login, role, CSRF,
   validation)?
4. What is the exact SQL (open the file and point at it), and which table
   changes?
5. Where does the user end up, and what message do they see?
6. "What happens if…?" For example: the room is already booked, the
   attendee count is too high, or a staff member types an admin page's
   address. Find the line of code that handles it.

Questions or stuck on setup? Post a screenshot in the group chat.
