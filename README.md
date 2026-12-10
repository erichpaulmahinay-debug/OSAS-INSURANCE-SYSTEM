# OSAS Insurance Desk (office-access edition)

Internal admin portal for the OSAS insurance office. No guest login, student
portal or signup: only administrators/office staff sign in. Plain PHP + MySQL,
runs on shared hosting (InfinityFree).

## Install (fresh)
1. Put your DB credentials in `config/db.php` (kept from your old project).
2. Import `database/schema.sql` in phpMyAdmin.
3. Upload everything. Log in with `admin` / `admin123` and change the password.
4. Edit `config/app.php` (sender email, optional SMS gateway).
5. Make sure `uploads/claims/` is writable. `uploads/.htaccess` blocks direct access; files are served through `claim_file.php` after login.

## Upgrade from the old version
Run `database/upgrade_from_old.sql` once in phpMyAdmin (do NOT import schema.sql on top of the old database: it would keep the old students table). Old students get a
placeholder ID `OLD-<n>` that staff replace with the real Student ID.
Delete the old files: guest_login.php, register.php, index2.html (placeholder), edit_student.php, delete_student.php, reference/.

## What changed (per the specification)
1. Access: guest/student login and registration removed; staff only.
2. Student record: Student ID (primary key), name, course, birthdate, contact, address, selected college year and semester, auto-calculated insured year level, insurance history logs.
3. Year level = number of Paid school years (1 to 4), recalculated on every encode/void.
4. Graduation: needs 4 paid years + confirmation, then moves to the read-only Graduated Student Records (search by ID, name, course, graduation year). Each graduate has an Open PDF action for a printable record report.
5. Claims: ticket requires Paid status for the current school year; categories, incident details, uploaded documents, status flow Pending Requirements > Under Review > Approved > Disbursed, with history.
6. Outreach: SMS/Email from the student profile or claim page, every attempt logged. Email uses PHP mail() (many free hosts restrict it). SMS needs a provider: set SMS_GATEWAY_URL/TOKEN in config/app.php and adjust sendSms-style request in includes/functions.php to match your provider. Until then SMS attempts are logged as "Not sent".

School year runs June to May (Nov 2026 = 2026-2027).

## Student self-encoding via QR code
- Staff: Desk > **Student QR** (or Submissions > Show student QR) > Generate. The QR is valid 10 minutes (`INTAKE_TTL_MINUTES` in `includes/intake.php`), can be expired early, and a new QR invalidates the old one.
- Students scan it and reach only `intake.php` (no login, no other page). They submit; nothing is created yet.
- Staff review on the Desk (or Submissions page), tick rows, **Accept selected** (creates the student record) or **Reject selected**.
- Run `database/add_student_intake.sql` once (the app also tries to create the tables automatically).

## Departments / offices with their own records + end-of-day remittance
- Admin: **Offices** (nav) > add a department, then add an office account for it (username + temporary password). Admins can reset passwords and disable a department or account.
- Admin: **Departments & offices** > **Create QR / link** creates a permanent department-specific registration QR and share link one department at a time. New departments start without a link; replacing a link disables the previous one. Office users see an icon at the top of **Collect & remit** only after the manager creates their link. Public registrations show the department name and required-registration notice, then appear in that department's private **Student registrations** list.
- Office users: student registrations are saved separately from payments. Use the details in that list when recording the actual payment, amount, and Stub / OR number in **Collect & remit**.
- Students registering through a department QR link enter that department's **Registration Queue** as Pending. The department account can verify or reject each submission; the queue is private to that department. Existing databases receive the review status fields automatically, or can use `database/add_department_registration_verification.sql`.
- Office users: **Collection** shows the department's student-record counts, collected amount, amount sent to OSAS, amounts still waiting, and amounts accepted, with a breakdown by school year.
- When OSAS accepts a remitted payment, the system automatically emails its insurance receipt to the student's email on file.
- Office users sign in on the normal login page and land on `office.php`. They can only use `office*.php`: add insurance payments (student ID, name, course, birthdate, mobile, email, address, map location, amount, school year and Stub/OR) to their OWN collection, delete mistakes, and **Remit to OSAS**. Every office query is scoped to their own department; they never see main records or other offices. All main-system pages redirect them back to the office page.
- Remitting locks the batch and sends it to **Remittances** (nav + Desk). Staff select records and **Accept selected** (creates or fills the student profile + the Paid insurance record with the collected amount, tagged "via <office>", then emails the student an insurance validation receipt); unselected or conflicting records (already insured that school year, archived student, stub already used) go back to the office with a note. **Return all** sends the whole batch back.
- Offices > shows how many records each office still holds and whether any are from earlier days (not remitted on time).
- Existing databases receive the new registration-link column and table automatically. If the database user cannot alter tables, run database/add_department_registration.sql once.
- On first use after this update, previously generated department links are cleared once. If the app cannot perform that reset, run database/clear_department_registration_links.sql once.

## Collection totals
- The Collection manager for OSAS Office Staff Admin reports accepted department payments by date range. Pending batches and returned records are excluded until OSAS accepts them.
- Department pages, remittance history, and OSAS remittance review show related student and amount totals.
- Run `database/add_departments.sql` once (the app also applies it automatically on first use).

## Live updates (no more refreshing)
- Every page keeps itself current: when anything changes in the system (a student submits through the QR, an office remits, staff accept a record, an admin edits an office...) the lists, counters and badges on every open page update by themselves within about 6 seconds. A small **Live** dot (bottom-left) shows the connection; it says "Reconnecting..." if the internet drops and recovers on its own.
- A pop-up appears when a new student submission or a new remittance arrives.
- It never overwrites what you are doing: an open edit form, a half-typed field or ticked checkboxes are left alone and refreshed afterwards.
- How it works: `live_state` holds one counter that is bumped after every change; `live.php` returns it (tiny JSON) and `assets/js/live.js` re-reads the current page and swaps only the parts marked `data-live`. The table is created automatically; `database/add_live_updates.sql` is there if you prefer to run it by hand.
- Polling pauses while the browser tab is hidden. If your host limits hits per day, raise `INTERVAL` at the top of `assets/js/live.js`.

## Edit / delete features added
- **Offices (admin):** edit an office's name and code; delete an office (removes its accounts, uncollected records and remittance history; payments already accepted into the main records are kept; blocked while a remittance is waiting for review); edit an office account (name, username, email, move to another office); delete an account; search offices and accounts; per-office counters (waiting, awaiting review, accepted so far).
- **Office users:** edit their own not-yet-remitted records, delete several at once (tick + "Delete ticked"), search their collection, and use **My account**.
- **Staff accounts (admin, new "Staff" page):** add, edit, change role, reset password, disable and delete staff/admin accounts. Safeguards: you cannot delete, disable or change the role of your own account, and the last active administrator cannot be removed.
- **My account (everyone):** change own name, email and password.

## Payment amounts and insurance validation receipts
- Main-system payment encoding and office collection both require a PHP amount; amounts are stored in the insurance history.
- When a payment is encoded directly or an office remittance is accepted, the student is emailed a validation receipt with the student ID, school year, Stub / OR and amount. A valid email must be on the student record. The success notice reports whether sending succeeded.
- Email uses PHP `mail()` when `EMAIL_API_KEY` is empty, or Brevo when configured in `config/app.php`. Configure a working sender address and email transport for delivery.
- Existing databases receive the new office profile, amount and payment amount columns automatically when the office schema is initialized. Fresh installs include them in `database/schema.sql`.

## Navigation
- Main-system and office navigation now appears in a persistent sidebar on desktop and a collapsible menu on smaller screens.


## Register student with payment
- The Register student form has an optional **Insurance payment** block (amount, Stub / OR, school year). If filled, the payment is saved and the validation receipt (HTML + text) is emailed to the student.
- Office record form now matches the main student form (course suggestions, pin location, email, address, amount).


## Academic-year folders and active-year setting
- Administrators open **School years** to add and activate an academic year (for example `2026-2027`). The active year is prefilled on new office records and main-system payment encodings.
- Accepted office remittances stay filed under their department and school year. **Office records** shows one row per department/college for the selected year; opening a row displays that department's accepted records. Earlier years remain available as folders.
- Office accounts have a **School-year folders** view scoped to their assigned department. They cannot browse the main student list or another department's records.
- Existing databases receive the academic-year configuration tables automatically; fresh installs include them in `database/schema.sql`.


## System Administrator and OSAS Office Staff Admin roles
- **System Administrator (`admin`)** has a separate IT management console for departments, academic years, system accounts and account requests. It cannot open student records, the Desk, claims, remittances or office record folders.
- **OSAS Office Staff Admin (`office_admin`)** manages the main system's student records, insurance entries, claims, remittances and accepted department folders. It does not create accounts or change roles.
- Staff and department office users can submit an account request with the person's name, email, account type, department (for a department recording account), and reason. The System Administrator reviews the request and creates the account with a temporary password. Department office users can request accounts only for their own department.
- The System Administrator can also directly create and manage main-system staff and OSAS Office Staff Admin accounts. Department recording accounts are created by the System Administrator through department settings or an approved account request. Departments with accepted year folders cannot be deleted; disable them to keep their folder history.
- Existing `admin` accounts become system-only administrators; existing staff and department office accounts retain their roles. Role and request tables are initialized automatically by the app.

- Registration asks for current college year (1st–4th Year or Returnee) and semester (1st, 2nd, or Summer). These choices are separate from insured-year calculations; prior year or payment records are not required.
