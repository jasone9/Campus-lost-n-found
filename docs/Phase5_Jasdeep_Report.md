# 5 - GUI Development

Campus Lost and Found is a web application that helps CSUB students and employees report lost belongings, find items that have been turned in, and request their return. It uses PHP to communicate with our MariaDB database. The application uses the same login page for regular users and staff, but the available features depend on the user's role.

## Phase 5 requirements summary

The application supports two user groups: regular users who report and claim items, and staff who manage found items and review claims.

| Operation | Regular users | Staff |
| --- | --- | --- |
| Create | Create a regular account, report a lost item or submit a claim | Log a found item or add a location |
| Read | View their profile, found items, own reports and claims | View item records, pending claims and history |
| Update | Edit their profile or a lost report that is still marked lost | Update an item or location and approve or deny claims |
| Delete | Delete their own account or lost report when foreign keys permit | Delete items without claims or unused locations |

- **Login and access control:** PHP verifies account details against the User table, starts a session and checks the account's role before allowing access to protected pages. Regular users can manage only their own profile, reports and claims.
- **Report generation:** The staff report uses COUNT, SUM and GROUP BY to summarize items by category, status, month and location, and claims by staff member. It uses Chart.js for charts and FPDF to download a PDF.
- **Views:** Regular users browse items through `unclaimed_items_view`. Staff use `item_details_view`, `pending_claims_view` and the Phase 5 `location_summary_view`.
- **Stored procedures:** Staff pages and reports use `add_found_item`, `delete_item`, `update_item_status`, `item_stats` and the Phase 5 `review_claim` procedure. Login calls the new `login_user` procedure when it has been installed.
- **Triggers:** Changes to Item automatically invoke `trg_item_after_insert`, `trg_item_after_update` or `trg_item_after_delete`. The new `trg_claim_before_update` checks whether a claim is verified by staff and whether an approved claim already exists for the item.

| Database table | How it is used |
| --- | --- |
| User | Directly, for registration, authentication and profile management; also report and claim details |
| Item | Directly, for creating, viewing, updating and deleting reports and other items; indirectly, through views and procedures |
| Claim | Directly, for submitting claims and showing a user's claim status; indirectly, through claim review and the pending claims view |
| Location | Directly, through the My Claims query and staff location management; indirectly, through the found items and location summary views |
| ItemHistory | Directly, on the staff history page; indirectly, through triggers that record changes to Item |

## 5.1 - GUI Functionalities and User Groups

The application supports regular and staff accounts. Both use the same login form. New regular users can register, but registration does not create staff accounts. After login, the regular-user dashboard offers links to browse found items, report a lost item, view personal reports, track claims and manage their profile. Staff accounts are directed to a separate dashboard, with navigation to item management, claim review, reports and history. Staff-only controls are not available to regular users.

### 5.1.1 - User Capabilities

Regular users can create an account and update their own name, email address and password. They can delete their account when there are no related reports or claims preventing deletion. They can also search and filter found items by category, color or description. They can report a lost item, edit or delete their own lost reports, and submit proof of ownership when claiming a found item. They can also check whether their claims are pending, approved or denied.

Staff are responsible for managing lost and found records. Their functions include logging found items with a drop-off location, updating item records, deleting eligible records, reviewing claims and generating reports. Staff can access reporter and claimant information that is not shown to regular users.

## 5.2.2 - Application Layer Programming

The application layer uses PHP and PDO to pass data between the browser and MariaDB. Prepared statements are used for SQL queries that receive user input. Database credentials are stored separately in a local configuration file and are not committed to GitHub.

### Database connection

The shared `db()` function in `includes/db.php` returns a PDO connection. All pages can use this connection rather than opening separate connections.

```php
$config = app_config();
$dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port']
    . ';dbname=' . $config['database'] . ';charset=utf8mb4';
$connection = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
```

### Login and role-based authorization

In `login.php`, PHP calls the Phase 5 `login_user` stored procedure when it is available. The procedure compares the supplied credentials using SHA-256 and returns the matching UserID and role. If the procedure is not installed, PHP uses a prepared SELECT and verifies the password against the stored hash. After successful authentication, PHP regenerates the session ID and stores the UserID.

```php
try {
    $rows = call_procedure('login_user', [$email, $password]);
    $account = $rows[0] ?? null;
} catch (PDOException $ex) {
    if ((int)($ex->errorInfo[1] ?? 0) !== 1305) throw $ex;
    $stmt = db()->prepare('SELECT UserID, Password, Role FROM `User` WHERE Email = ?');
    $stmt->execute([$email]);
    $account = $stmt->fetch();
    if (!$account || !password_matches($account['Password'], $password)) {
        $account = null;
    }
}
if ($account) {
    session_regenerate_id(true);
    $_SESSION = ['user_id' => (int)$account['UserID']];
    redirect('index.php');
}
```

The following functions in `includes/auth.php` enforce permissions on the server. A regular user who tries to access a staff-only page receives a 403 response.

```php
function require_role(string $role): array {
    $user = require_login();
    if ($user['Role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
    return $user;
}
function require_staff(): array {
    return require_role('staff');
}
function require_regular(): array {
    return require_role('regular');
}
```

### Data flow from a form to the database

When a regular user reports a lost item, the form sends its values to `user/report.php` using POST. PHP checks the session and form token, validates the description, category and color, then inserts the record. The reporter's ID comes from the logged-in account, not from a form field. The location is NULL because the item is lost. Once saved, the user is redirected to My Reports.

```php
require_post();
$description = field($_POST, 'description', 255);
$category = field($_POST, 'category', 30);
$color = field($_POST, 'color', 20);
$stmt = db()->prepare("INSERT INTO Item
    (Description, Category, Color, Status, DateReported, ReportedBy, LocationID)
    VALUES (?, ?, ?, 'lost', CURDATE(), ?, NULL)");
$stmt->execute([$description, $category, $color, $user['UserID']]);
flash('Lost item reported.');
redirect('user/my_items.php');
```

The INSERT trigger records the operation in ItemHistory automatically.

### Executing queries and displaying results

The My Reports page (`user/my_items.php`) retrieves only items reported by the logged-in user. The query results are stored in an array and displayed in an HTML table. The `e()` function escapes database values before displaying them.

```php
$user = require_regular();
$stmt = db()->prepare('SELECT ItemID, Description, Category, Color, Status, DateReported
                       FROM Item WHERE ReportedBy = ? ORDER BY DateReported DESC, ItemID DESC');
$stmt->execute([$user['UserID']]);
$items = $stmt->fetchAll();
```

```php
<?php foreach ($items as $item): ?>
<tr>
    <td><?= e($item['Description']) ?></td>
    <td><?= e($item['Category']) ?></td>
    <td><?= e($item['Color']) ?></td>
    <td><?= e($item['DateReported']) ?></td>
    <td><?= e($item['Status']) ?></td>
</tr>
<?php endforeach; ?>
```

The browse page also retrieves data through the Phase 4 `unclaimed_items_view`, with filters for description, category and color. The query joins claims using the current user's ID so other users' claim information is not displayed.

### Enforcing ownership and item status

PHP must enforce application-specific permissions in addition to database constraints. The delete query in `user/delete_item.php` checks the item ID, reporter ID and status. A user cannot delete another person's report by changing an item ID in a request. The same ownership and status checks are used when editing a lost report. MariaDB's foreign key restrictions also prevent the deletion of items that have related claims.

```php
$stmt = db()->prepare("DELETE FROM Item WHERE ItemID = ? AND ReportedBy = ? AND Status = 'lost'");
$stmt->execute([$id, $user['UserID']]);
```

When a user submits a claim, PHP locks the item record inside a transaction and verifies that it is still marked found. It then inserts a pending claim. The database's unique constraint on UserID and ItemID prevents duplicate claims.

```php
$connection->beginTransaction();
$stmt = $connection->prepare('SELECT Status FROM Item WHERE ItemID = ? FOR UPDATE');
$stmt->execute([$id]);
if ($stmt->fetchColumn() !== 'found') {
    throw new InvalidArgumentException('This item is no longer available to claim.');
}
$stmt = $connection->prepare("INSERT INTO Claim
    (UserID, ItemID, ClaimDate, Status, ProofDetails)
    VALUES (?, ?, CURDATE(), 'pending', ?)");
$stmt->execute([$user['UserID'], $id, $proof]);
$connection->commit();
```

If an error occurs, PHP rolls back the transaction. The regular-user application does not approve claims; staff review claims through the review_claim procedure.


### Registration and profile management

The registration page creates only regular accounts. The role is fixed in the SQL statement rather than entered by the person registering. Passwords are stored using the same SHA-256 format as the existing database accounts.

```php
$stmt = db()->prepare("INSERT INTO `User` (FirstName, LastName, Email, Password, Role) VALUES (?, ?, ?, ?, 'regular')");
$stmt->execute([$first, $last, $email, hash('sha256', $password)]);
```

The profile and account deletion pages both use `require_regular()` and verify the user's current password. They take the account ID from the logged-in session. The profile update uses a transaction and changes only the current regular user's record. An empty new password preserves the existing password hash.

```php
$password = $new_password === '' ? $stored : hash('sha256', $new_password);
$stmt = $connection->prepare("UPDATE `User` SET FirstName = ?, LastName = ?, Email = ?, Password = ?
    WHERE UserID = ? AND Role = 'regular'");
$stmt->execute([$first, $last, $email, $password, $user['UserID']]);
$connection->commit();
```

A regular user can delete their own account after confirming their password. MariaDB's foreign keys prevent deletion while related reports or claims exist. PHP displays an explanation when a deletion is rejected instead of deleting the related records. On success, PHP clears the session and redirects to the login page.

```php
$stmt = $connection->prepare("DELETE FROM `User` WHERE UserID = ? AND Role = 'regular'");
$stmt->execute([$user['UserID']]);
if ($stmt->rowCount() !== 1) {
    throw new InvalidArgumentException('Unable to delete this account.');
}
$connection->commit();
$_SESSION = [];
session_regenerate_id(true);
flash('Your account has been deleted.');
redirect('login.php');
```

### Calling stored procedures

The helper in `includes/procedures.php` allows staff pages to execute a stored procedure with bound arguments. It reads the first result set, clears remaining result sets and closes the cursor before another query runs.

```php
$placeholders = implode(', ', array_fill(0, count($args), '?'));
$stmt = db()->prepare("CALL `$name`($placeholders)");
$stmt->execute(array_values($args));
$rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
while ($stmt->nextRowset()) {
}
$stmt->closeCursor();
return $rows;
```

The found item form in `staff/add_item.php` validates the item's description, category, color and location. The Phase 4 procedure expects seven arguments, including the date and optional photo URL. The corrected call supplies today's date and NULL for the optional photo.

```php
call_procedure('add_found_item', [$description, $category, $color, date('Y-m-d'), null, $user['UserID'], $location_id]);
```

The claim review page in `staff/claims.php` first checks for a staff account. When the Approve or Deny form is submitted, PHP converts the action into a decision and calls the Phase 5 `review_claim` procedure. The procedure handles the transaction and checks whether the claim can be approved. The trigger adds a check against multiple approved claims. The item history trigger records changes to the item's status.

```php
if ($action === 'approve' || $action === 'deny') {
    $decision = $action === 'approve' ? 'approved' : 'denied';
    call_procedure('review_claim', [$claim_id, $user['UserID'], $decision]);
    flash($decision === 'approved'
        ? 'Claim approved. The item is marked claimed and other pending claims were denied.'
        : 'Claim denied.');
}
```

### Staff item status changes

Staff can change a lost item to found only after choosing a valid drop-off location. The status and location are saved together. A claimed item can be marked returned through the Phase 4 `update_item_status` procedure.

```php
$stmt = db()->prepare("UPDATE Item SET Status = 'found', LocationID = ? WHERE ItemID = ? AND Status = 'lost'");
$stmt->execute([$location_id, $id]);
if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('The item status has already changed.');
```

### Report generation

The report queries are shared between the web page and PDF export in `reports/data.php`. PHP passes the date range to the `item_stats` procedure, reads its three result sets and runs additional aggregate queries. The data is displayed in HTML tables and charts on the report page, and the PDF export uses the same queries through FPDF.

```php
$stmt = db()->prepare('CALL item_stats(?, ?)');
$stmt->execute($range);
$sets = [];
do {
    if ($stmt->columnCount() > 0) {
        $sets[] = $stmt->fetchAll();
    }
} while ($stmt->nextRowset());
$stmt->closeCursor();
```

The following grouped query counts items by current status within the selected date range.

```sql
SELECT Status, COUNT(*) AS Total
FROM Item
WHERE DateReported BETWEEN ? AND ?
GROUP BY Status
ORDER BY FIELD(Status, 'lost', 'found', 'claimed', 'returned')
```

The `report_rows()` helper executes this and other report queries with prepared statements.

```php
function report_rows(string $sql, array $params): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
```
