# Final assembly guide (issue #4)

This file is for the group. It is not part of the report.

## 1. Order of work

1. Merge the open pull requests, then pull `main`.
2. Deploy the app to Artemis and test it (section 5).
3. Fix Phases 1 to 4 in the Google Doc (section 4).
4. Paste Phase 5 into the Google Doc (section 2).
5. Update the title page, changelog and table of contents (section 3).
6. Everyone proofreads the whole document once.
7. Download the PDF. Make the database dump and `credentials.txt` (section 6).
8. Submit three files: the PDF, the `.sql` dump and `credentials.txt`.

## 2. Add Phase 5 to the Google Doc

`docs/Phase5_report.html` holds all of Phase 5 in the right order, with real heading levels and the 18 screenshots.

1. Open the Phase 4 Google Doc. Go to the end of the document and insert a page break.
2. Open `docs/Phase5_report.html` in Chrome (double-click the file).
3. Press Ctrl+A, Ctrl+C, and paste into the Google Doc after the page break (Ctrl+V).
4. Check that the headings show as Heading 1 (Phase 5), Heading 2 (5.1, 5.2) and Heading 3 (5.1.1, 5.1.2, 5.2.1, 5.2.2, 5.2.3). Code should be in a monospace font.
5. Add a page break before 5.1, 5.1.2 and 5.2 if the paste leaves them cramped.

If any section changes after this file was built, regenerate it:

```
npm install marked@12
node tools/build_phase5_html.js
```

## 3. Title page, changelog and table of contents

**Title page.** Keep the existing page. It already lists the project name, the three group members, `CMPS 3420-01 Fall 2026` and the emoji. Insert a page break after it.

**Table of contents.** Click the table, press the refresh icon, and check that Phase 5 headings appear and are clickable. Put a page break after it.

**Changelog.** Add this block above "Updates since Phase 3", in the same two-column table style:

Updates since Phase 4:

| What Changed | Why |
|---|---|
| Added Phase 5 (Sections 5.1 to 5.2.3) | New phase of the project |
| Added the `login_user` and `review_claim` procedures, `location_summary_view` and `trg_claim_before_update` (Section 5.2.1) | Login now runs through a stored procedure. Approving a claim updates the claim, the item and the competing claims in one transaction. Staff can see how many items each location holds. The two Phase 3 rules that a CHECK constraint cannot enforce (only staff verify claims, and only one claim per item is approved) are now enforced by a trigger. |
| Fixed typos in Phases 1, 2 and 4 and removed a leftover note in Section 4.2 | Cleanup before final submission |
| Updated the title page and table of contents | To cover all five phases |

Put a page break after the changelog and between the phases.

## 4. Fixes needed in Phases 1 to 4

These were found by reading the Phase 4 text. Use Find and replace (Ctrl+H) in the Google Doc.

| Where | Change |
|---|---|
| Phase 1 heading | "Phase 1 - Conceptional Database Design" should be "Conceptual" |
| Changelog, first row under "Updates since Phase 3" | "NOT EISTS" should be "NOT EXISTS" |
| Section 2.3.1, business rules | "a different staff members have to approve it" should be "a different staff member has to approve it" |
| Section 4.2 introduction | Delete "The definitions below match the Phase 3 table structure and the outputs in our Phase 4 working notes. Before final submission, compare the CREATE VIEW statements against SHOW CREATE VIEW in the shared database." Keep "All three have already been tested in MariaDB." The three definitions in the live database dump match the text. |
| Section headings | Phase 4 uses "4.1  Introduction" with two spaces and no dash. Phases 1 to 3 use "1.1 - Title". Change Phase 4 headings to "4.1 - Introduction", "4.2 - Views", "4.2.1 - unclaimed_items_view", and so on, and the table of contents entry "4  Programming Logic for SQL" to "Phase 4 - Programming Logic for SQL". |
| Section 3.1 | The script is called `campuslostandfound.sql`, but the database is `campuslostnfound`. Make the names agree, or leave it if the file really has that name. |
| Section 3.1.1, "NULL Values and CHECK Constraints" | "We plan to handle those with triggers in Phase 4" is out of date. Change to "We handle those with a trigger in Phase 5 (Section 5.2.1)". |

Also check the following, which the rubric penalizes:
- No instructional text left in any phase.
- Code appears as text snippets, not screenshots.
- Screenshots of query results are large enough to read.
- Page breaks after the title page, table of contents and changelog, and between phases.

## 5. Deploy to Artemis

The steps are in the README ("Artemis"). Do not run `sql/campuslostnfound.sql` on Artemis, because it resets the database. On the live database, run only:

```
mariadb -u YOUR_DATABASE_USER -p campuslostnfound < sql/phase5_staff.sql
mariadb -u YOUR_DATABASE_USER -p campuslostnfound < sql/phase5_login.sql
```

Check that the live `add_found_item` procedure takes seven arguments, then walk through the "Final test on Artemis" list in the README. Retake any screenshot that differs on the live site.

## 6. Database dump and `credentials.txt`

**Dump.** Run this on Artemis. It includes the data, procedures, triggers and views, and I tested the same options locally by restoring the dump into an empty database (15 users, 19 items, 12 claims, 6 procedures, 4 triggers and 4 views came back):

```
mysqldump -u YOUR_DATABASE_USER -p --routines --triggers --single-transaction campuslostnfound > campuslostnfound_dump.sql
```

**credentials.txt.** Copy `docs/credentials.template.txt`, fill in the values marked `REPLACE`, and save it as `credentials.txt`. The file is ignored by git, so it is not committed. Test every login in it on the live site before submitting.