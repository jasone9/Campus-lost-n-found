<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// Calls a stored procedure with positional arguments and returns its first result set, if any.
function call_procedure(string $name, array $args = []): array {
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
        throw new InvalidArgumentException('Invalid procedure name.');
    }
    $placeholders = implode(', ', array_fill(0, count($args), '?'));
    $stmt = db()->prepare("CALL `$name`($placeholders)");
    $stmt->execute(array_values($args));
    $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
    // Drain remaining result sets so the connection can run the next query.
    while ($stmt->nextRowset()) {
    }
    $stmt->closeCursor();
    return $rows;
}

// Turns a database error into a message that is safe to show the user.
// Messages raised with SIGNAL SQLSTATE '45000' are written for users, so they are shown as is.
function db_error_message(PDOException $error, string $fallback): string {
    error_log($error->getMessage());
    $info = $error->errorInfo ?? [];
    if (($info[0] ?? '') === '45000' && !empty($info[2])) {
        return $info[2];
    }
    if (($info[1] ?? 0) === 1451) {
        return 'This record is still referenced by other records and cannot be deleted.';
    }
    if (($info[1] ?? 0) === 1062) {
        return 'A record with these values already exists.';
    }
    if (($info[1] ?? 0) === 4025) {
        return 'These values break a database rule. Check the status and location.';
    }
    return $fallback;
}

function all_locations(): array {
    return db()->query('SELECT LocationID, Building, RoomOrArea FROM Location ORDER BY Building, RoomOrArea')->fetchAll();
}

function location_id_or_null($value): ?int {
    if ($value === null || $value === '') return null;
    $id = positive_id($value);
    $stmt = db()->prepare('SELECT 1 FROM Location WHERE LocationID = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) throw new InvalidArgumentException('Choose a valid location.');
    return $id;
}
