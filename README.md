# Campus Lost and Found

CMPS 3420-01 Database Systems, Fall 2026. Phase 5: database programming and GUI.

A web app where CSUB students and staff report lost items, log found items, and claim items. Regular users report and claim. Staff log found items and approve or deny claims.

**Team**

| Member | Part | Issues |
|---|---|---|
| Jasdeep Singh | 1. Login, regular-user side, PHP core, final assembly | #1, #2, #3, #4 |
| Abubaker Ahmadi | 2. Staff side and database layer | #5, #6, #7 |
| Jason Escalante | 3. Reports and front end | #8, #9, #10 |

Work order: #1 first (everyone depends on `db.php` and login). Then the regular-user pages, staff pages and reports in parallel. Screenshots and final assembly come last. Everyone proofreads the whole PDF once before submitting.

## Stack

- PHP running on Apache (Artemis)
- MariaDB 10.11, database `campuslostnfound`
- HTML, CSS, JavaScript (Chart.js for charts, FPDF for PDF export)

## Database

Tables: `User`, `Location`, `Item`, `Claim`, `ItemHistory`.

| Object | Type | Used by |
|---|---|---|
| `unclaimed_items_view` | view | regular users browsing found items |
| `item_details_view` | view | staff item details |
| `pending_claims_view` | view | staff claim review |
| `add_found_item` | procedure | staff, adding found items |
| `delete_item` | procedure | deleting items |
| `update_item_status` | procedure | staff, changing item status |
| `item_stats` | procedure | report page |
| `trg_item_after_insert`, `trg_item_after_update`, `trg_item_after_delete` | triggers | write to `ItemHistory` automatically |
| `location_summary_view` | view (Phase 5) | staff Locations page: items held at each location |
| `login_user` | procedure (Phase 5) | authenticates regular and staff accounts |
| `review_claim` | procedure (Phase 5) | staff approving or denying a claim in one transaction |
| `trg_claim_before_update` | trigger (Phase 5) | only staff verify claims; one approved claim per item |

New objects added in Phase 5 go in `sql/` and are listed here. The staff-side objects are in `sql/phase5_staff.sql` and login is in `sql/phase5_login.sql`.

Rules the app has to respect:

- Foreign keys use `RESTRICT`. An item with claims cannot be deleted, and a user with items or claims cannot be deleted, until the related rows are handled.
- A user can claim an item only once (`UNIQUE (UserID, ItemID)`).
- A staff member cannot verify their own claim (CHECK constraint).
- Found, claimed and returned items need a `LocationID`. Lost items do not have one.
- Passwords are stored as `SHA2(password, 256)`. Hash the input the same way when checking a login.
- Reporter and claimant emails are for staff only. Do not show them to regular users.

## Test accounts

Seed data uses fake passwords (`pass1` to `pass15`, matching UserID). Check that they still work before relying on them.

| Role | Email | Password |
|---|---|---|
| regular | mlopez12@csub.edu | pass1 |
| regular | ktran3@csub.edu | pass2 |
| staff | lgarcia@csub.edu | pass12 |
| staff | rwilson@csub.edu | pass13 |

## Setup

### Run locally (XAMPP)

1. Clone the repo: `git clone https://github.com/jasone9/Campus-lost-n-found.git`
2. Start MariaDB (XAMPP Control Panel, or `C:\xampp\mysql\bin\mysqld.exe --standalone`).
3. Load the complete local database (tables, seed data, views, procedures and triggers). **This resets the database; use it only on a local test copy.** In the MariaDB client, run:
   ```sql
   SOURCE sql/campuslostnfound.sql;
   ```
   Start the client from the project directory, or specify the full path to the SQL file.
4. Copy `config.sample.php` to `config.php` and enter your database user and password. For default XAMPP use host `127.0.0.1`, user `root`, empty password, and `base_path` `''`.
5. From the project folder run `php -S localhost:8000` and open http://localhost:8000.

The PHP application requires PDO MySQL and iconv. Chart.js loads from a CDN; the report tables still work without the chart library. FPDF is included in `lib/fpdf/`.

### Artemis

The SSH host is `artemis.cs.csub.edu`. Copy the application into your assigned web directory, without `.git` or any local `config.php`. Create the server's own `config.php` using the actual database credentials and URL path. The database name is `campuslostnfound` and the database host is `localhost`.

On an existing Artemis database, do **not** run the local rebuild script. After confirming the Phase 4 objects are installed, load only the new Phase 5 objects:

```sh
mariadb -u YOUR_DATABASE_USER -p campuslostnfound < sql/phase5_staff.sql
mariadb -u YOUR_DATABASE_USER -p campuslostnfound < sql/phase5_login.sql
```

The Phase 5 scripts create or replace programming objects without deleting any existing data. The database owner must have the required privileges. Verify that the live `add_found_item` procedure accepts seven arguments as in the Phase 4 script.

Never commit real passwords. Put them in `config.php` only.

## Folder layout

```
/                    index.php, login.php, register.php, logout.php
includes/            db.php, auth.php (require_login, require_staff), header.php, footer.php
user/                regular-user pages (Part 1)
staff/               staff pages (Part 2)
reports/             report page and PDF export (Part 3)
assets/css/          shared stylesheet
assets/js/           shared scripts (search, sort, validation)
sql/                 complete local setup and Phase 5 migrations
lib/fpdf/            PDF export library
docs/                report sections and screenshots
```

## Working together

- One branch per issue, for example `issue-2-user-pages`. Do not commit directly to `main`.
- Open a pull request that says `Closes #N` so the issue closes when it merges.
- Pull `main` before you start and before you open a pull request.
- Use the shared helpers instead of writing your own: `require_login()` and `require_staff()` for page protection, and the one connection from `includes/db.php`.
- Use prepared statements for every query that takes user input.
- Include `assets/css` and `assets/js` from the shared layout. Do not add per-page styling for things the shared CSS covers.
- Tell the owner of #6 before changing the database, and tell the owner of #4 before the final `mysqldump`.

## Phase 5 requirements implemented in code

- [x] Login for two user groups (regular, staff)
- [x] Regular users manage only their own data
- [x] Create, read, update and delete work for both groups
- [x] Report built from aggregate and GROUP BY queries, exportable to PDF
- [x] Uses views, stored procedures and triggers
- [x] Every table is used, directly or indirectly

## Final test on Artemis

- Sign in with both roles and reject an incorrect password.
- Register a new regular account, edit the profile and delete the unused account.
- Create, edit and delete a lost report; verify one regular user cannot modify another user's data.
- Log a found item, submit claims as a regular user, approve one and verify competing claims are denied.
- Mark a claimed item returned, inspect item history, manage a location and export an activity report to PDF.
- Capture fresh screenshots for registration, profile, account deletion and the updated navigation before assembling the final report.

## Final submission

- PDF with title page, clickable table of contents, changelog and Phases 1 to 5, with page breaks between sections
- Full `mysqldump` in one `.sql` file
- `credentials.txt` with the site link, any basic-auth login, and regular and staff accounts with plaintext passwords
- Code shown as snippets in the report, not screenshots. No leftover instructional text. No typos.


