<?php
/*
 * Local preview of the shared layout, tables and forms (issue #9).
 * Uses sample data only and does not touch the database.
 * Remove this file before final submission.
 *
 *   styleguide.php            guest navigation
 *   styleguide.php?as=regular regular-user navigation
 *   styleguide.php?as=staff   staff navigation
 */
session_start();
if (isset($_GET['as'])) {
    if ($_GET['as'] === 'regular') {
        $_SESSION['role'] = 'regular';
        $_SESSION['name'] = 'Kevin Tran';
    } elseif ($_GET['as'] === 'staff') {
        $_SESSION['role'] = 'staff';
        $_SESSION['name'] = 'Linda Garcia';
    } else {
        session_unset();
    }
}

$items = [
    [1,  'Black umbrella with a wooden handle',  'Accessories', 'Black',  'found',    '2026-09-02', 'Walter Stiern Library, Front Desk'],
    [3,  'TI-84 graphing calculator',            'Electronics', 'Black',  'found',    '2026-09-10', 'Science III, Main Office'],
    [5,  'Black backpack with a math textbook',  'Bags',        'Black',  'found',    '2026-09-15', 'Walter Stiern Library, Front Desk'],
    [9,  'Silver iPhone with a clear case',      'Electronics', 'Silver', 'found',    '2026-10-03', 'Student Union, Information Desk'],
    [11, 'USB-C laptop charger',                 'Electronics', 'White',  'claimed',  '2026-10-08', 'Student Union, Information Desk'],
    [15, 'Blue zip-up jacket',                   'Clothing',    'Blue',   'returned', '2026-10-15', 'Runner Cafe, Front Counter'],
    [18, 'Set of keys on a red lanyard',         'Keys',        'Red',    'found',    '2026-10-21', 'Science III, Main Office'],
];

$pageTitle = 'Style guide';
require __DIR__ . '/includes/header.php';
?>
<h1>Style guide</h1>
<p class="muted">Preview of the shared layout. Switch view:
    <a href="?as=guest">guest</a> |
    <a href="?as=regular">regular user</a> |
    <a href="?as=staff">staff</a></p>

<div class="alert alert-success">Success message example.</div>
<div class="alert alert-warning">Warning message example.</div>
<div class="alert alert-error">Error message example.</div>

<section class="card">
    <h2>Found items (search and sort)</h2>
    <div class="table-tools">
        <label for="item-search" class="no-print" style="margin:0">Search</label>
        <input type="search" id="item-search" data-table-search="#items"
               placeholder="Type to filter, for example black">
        <span class="table-count" data-table-count="#items"></span>
    </div>
    <div class="table-wrap">
        <table class="data" id="items" data-sortable>
            <caption class="no-print" style="display:none">Found items</caption>
            <thead>
                <tr>
                    <th class="num">ID</th><th>Description</th><th>Category</th>
                    <th>Color</th><th>Status</th><th>Reported</th><th>Location</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <tr>
                    <td class="num"><?= h($row[0]) ?></td>
                    <td><?= h($row[1]) ?></td>
                    <td><?= h($row[2]) ?></td>
                    <td><?= h($row[3]) ?></td>
                    <td><span class="badge badge-<?= h($row[4]) ?>"><?= h($row[4]) ?></span></td>
                    <td><?= h($row[5]) ?></td>
                    <td><?= h($row[6]) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Register (validation)</h2>
        <form method="post" action="#" data-validate>
            <div class="field">
                <label for="first" class="required">First name</label>
                <input type="text" id="first" name="first" required maxlength="50">
            </div>
            <div class="field">
                <label for="email" class="required">Email</label>
                <input type="email" id="email" name="email" required maxlength="100">
            </div>
            <div class="field">
                <label for="pw" class="required">Password</label>
                <input type="password" id="pw" name="pw" required minlength="8">
                <div class="hint">At least 8 characters.</div>
            </div>
            <div class="field">
                <label for="pw2" class="required">Confirm password</label>
                <input type="password" id="pw2" name="pw2" required data-match="#pw">
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Create account</button>
                <button class="btn btn-outline" type="reset">Reset</button>
            </div>
        </form>
    </section>

    <section class="card">
        <h2>Claim proof and report dates</h2>
        <form method="post" action="#" data-validate>
            <div class="field">
                <label for="proof" class="required">Proof details</label>
                <textarea id="proof" name="proof" required minlength="15" maxlength="500"></textarea>
                <div class="hint">Describe something that is not in the public listing.</div>
            </div>
            <div class="field">
                <label for="start" class="required">Start date</label>
                <input type="date" id="start" name="start" required>
            </div>
            <div class="field">
                <label for="end" class="required">End date</label>
                <input type="date" id="end" name="end" required data-not-before="#start">
            </div>
            <div class="form-actions">
                <button class="btn btn-accent" type="submit">Submit</button>
                <button class="btn btn-danger" type="button">Delete (example)</button>
            </div>
        </form>
    </section>
</div>

<section class="card">
    <h2>Report summary cards</h2>
    <div class="report-summary">
        <div class="stat"><span class="value">19</span>Items reported</div>
        <div class="stat"><span class="value">9</span>Items with claims</div>
        <div class="stat"><span class="value">47.37%</span>Claim rate</div>
    </div>
    <button class="btn no-print" type="button" onclick="window.print()">Print / Save as PDF</button>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
