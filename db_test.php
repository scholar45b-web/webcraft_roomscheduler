<?php
/*
 * db_test.php — "hello + DB connected" check page (temporary).
 *
 * IN:     nothing (just open the page in a browser)
 * TABLE:  counts the rows in each table, then a write test on Facility
 *         that is rolled back, so nothing is changed
 * OUT:    a small HTML report: connected or not, plus row counts
 *
 * Expected after importing 01-05: Role 2, User 9, Room 33, Booking 17,
 * Booking_Approval 11, Facility 12, Room_Facility 18.
 *
 * DELETE THIS FILE from the live site once the real pages exist:
 * it tells strangers which tables you have.
 */

require_once __DIR__ . '/includes/db.php';   // creates $conn or stops with a message

// Fixed list of table names written by us, not typed by a user, so
// there is no SQL-injection risk in the query below.
$tables = ['Role', 'User', 'Room', 'Booking', 'Booking_Approval', 'Facility', 'Room_Facility'];
$counts = [];
foreach ($tables as $t) {
    try {
        $counts[$t] = $conn->query("SELECT COUNT(*) FROM `$t`")->fetch_row()[0];
    } catch (mysqli_sql_exception $e) {
        $counts[$t] = 'missing';   // table not imported yet
    }
}
// Write test: insert one row with a prepared statement, read it back,
// then ROLLBACK so the database is left exactly as it was.
// (Works because the tables are InnoDB, which supports transactions.)
try {
    $conn->begin_transaction();
    $name = 'DB_TEST_' . time();
    $stmt = $conn->prepare('INSERT INTO Facility (Facility_Name, Facility_Type) VALUES (?, ?)');
    $type = 'Test';
    $stmt->bind_param('ss', $name, $type);
    $stmt->execute();
    $newId = $conn->insert_id;

    $stmt = $conn->prepare('SELECT Facility_Name FROM Facility WHERE Facility_ID = ?');
    $stmt->bind_param('i', $newId);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_row();

    $conn->rollback();   // undo the insert
    $writeTest = ($found && $found[0] === $name) ? 'OK (row inserted, read back, rolled back)' : 'FAILED: row not read back';
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $writeTest = 'FAILED' . (!empty($config['debug']) ? ': ' . $e->getMessage() : '');
}

$server = $conn->server_info;   // e.g. "10.6.x-MariaDB"
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>DB connection test</title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 32rem; margin: 2rem auto; padding: 0 1rem; }
    .ok { color: #11733a; }
    table { border-collapse: collapse; width: 100%; }
    td, th { border: 1px solid #ccc; padding: .4rem .6rem; text-align: left; }
  </style>
</head>
<body>
  <h1 class="ok">Hello — database connected ✔</h1>
  <p>Server: <?= htmlspecialchars($server) ?> &middot; PHP <?= PHP_VERSION ?></p>
  <table>
    <tr><th>Table</th><th>Rows</th></tr>
    <?php foreach ($counts as $t => $n): ?>
      <tr><td><?= htmlspecialchars($t) ?></td><td><?= htmlspecialchars((string)$n) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <p><strong>Write test:</strong> <?= htmlspecialchars($writeTest) ?></p>
</body>
</html>
