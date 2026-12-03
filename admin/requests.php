<?php
/*
 * admin/requests.php — booking requests inbox (Admin home page).
 *
 * IN:     GET status = Pending (default) | Approved | Rejected | Cancelled | all
 *         GET room   (Room_ID, optional)
 *         GET date   (YYYY-MM-DD, optional)
 *         GET sort   = date (default) | room | queued
 *         GET q      (search text, optional: title, requester name/email,
 *                     room code/name, special requests or booking number)
 * TABLE:  READ Booking JOIN User (requester) JOIN Room
 *         LEFT JOIN Booking_Approval + User (the admin who decided)
 * OUT:    a table of bookings. Each Pending row has a Remarks box with
 *         Approve / Reject buttons that post to request_decide.php.
 *         Reject needs remarks: requests.js stops the click if the box is
 *         empty, and request_decide.php checks it again on the server.
 *
 * Two warnings are worked out for every Pending row:
 *   - Clash:    an APPROVED booking already overlaps it, so it can't be
 *               approved (request_decide.php blocks it as well).
 *   - Queue:    how many other Pending requests for an overlapping time
 *               were queued earlier (Booking_Queued_At). On a tie the
 *               earliest request should win.
 * Overlap rule (same as everywhere else): existing start < new end
 *                                     AND existing end   > new start
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

// ---------- 1. Read the filters (unknown values fall back to the default) ----------
$statuses = ['Pending', 'Approved', 'Rejected', 'Cancelled'];
$status   = (string)($_GET['status'] ?? 'Pending');
if ($status !== 'all' && !in_array($status, $statuses, true)) {
    $status = 'Pending';
}

$roomId = int_param($_GET, 'room');

$date = is_string($_GET['date'] ?? null) ? $_GET['date'] : '';
$d    = DateTime::createFromFormat('!Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    $date = '';
}

// Search text: trimmed, at most 100 characters
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';

// The ORDER BY text comes from this fixed list, never from the user, so it
// is safe to add to the SQL (ORDER BY can't use a ? placeholder).
$sorts = [
    'date'   => ['Date and time', 'b.Booking_Date, b.Booking_Start_Time, b.Booking_Queued_At, b.Booking_ID'],
    'room'   => ['Room',          'r.Room_Code, b.Booking_Date, b.Booking_Start_Time, b.Booking_Queued_At, b.Booking_ID'],
    'queued' => ['Queue order',   'b.Booking_Queued_At, b.Booking_ID'],
];
$sort = (string)($_GET['sort'] ?? 'date');
if (!isset($sorts[$sort])) {
    $sort = 'date';
}

// The current filters, so the decide form can send the admin back to the same view.
$filters = array_filter(['status' => $status, 'q' => $q, 'room' => $roomId ?: '', 'date' => $date, 'sort' => $sort]);

// ---------- 2. The bookings ----------
$sql = "SELECT b.Booking_ID, b.Booking_Title, b.Booking_Date,
               TIME_FORMAT(b.Booking_Start_Time, '%H:%i') AS Start_Time,
               TIME_FORMAT(b.Booking_End_Time,   '%H:%i') AS End_Time,
               b.Booking_Attendee_Count, b.Booking_Special_Requests,
               b.Booking_Status, b.Booking_Queued_At,
               TIMESTAMP(b.Booking_Date, b.Booking_Start_Time) > NOW() AS Not_Started,
               u.User_Full_Name, u.User_Email, u.User_Account_Status,
               r.Room_Code, r.Room_Name, r.Room_Capacity, r.Room_Is_Active,
               a.Booking_Approval_Remarks, a.Booking_Approval_Reviewed_At,
               adm.User_Full_Name AS Admin_Name,

               -- 1 when an APPROVED booking in the same room overlaps this one
               EXISTS (
                 SELECT 1 FROM Booking x
                  WHERE x.Booking_Room_ID = b.Booking_Room_ID
                    AND x.Booking_Date    = b.Booking_Date
                    AND x.Booking_Status  = 'Approved'
                    AND x.Booking_ID     <> b.Booking_ID
                    AND x.Booking_Start_Time < b.Booking_End_Time
                    AND x.Booking_End_Time   > b.Booking_Start_Time
               ) AS Has_Clash,

               -- how many overlapping PENDING requests were queued before this one
               (SELECT COUNT(*) FROM Booking y
                 WHERE y.Booking_Room_ID = b.Booking_Room_ID
                   AND y.Booking_Date    = b.Booking_Date
                   AND y.Booking_Status  = 'Pending'
                   AND y.Booking_ID     <> b.Booking_ID
                   AND y.Booking_Start_Time < b.Booking_End_Time
                   AND y.Booking_End_Time   > b.Booking_Start_Time
                   AND (y.Booking_Queued_At < b.Booking_Queued_At
                        OR (y.Booking_Queued_At = b.Booking_Queued_At AND y.Booking_ID < b.Booking_ID))
               ) AS Queue_Ahead

          FROM Booking b
          JOIN `User` u ON u.User_ID = b.Booking_Requester_ID
          JOIN Room   r ON r.Room_ID = b.Booking_Room_ID
          LEFT JOIN Booking_Approval a ON a.Booking_Approval_Booking_ID = b.Booking_ID
          LEFT JOIN `User` adm         ON adm.User_ID = a.Booking_Approval_Admin_ID
         WHERE 1 = 1";
// "WHERE 1 = 1" lets every filter below simply add "AND ...".
$types  = '';
$params = [];

if ($status !== 'all') {
    $sql .= ' AND b.Booking_Status = ?';
    $types .= 's';
    $params[] = $status;
}
if ($roomId) {
    $sql .= ' AND b.Booking_Room_ID = ?';
    $types .= 'i';
    $params[] = $roomId;
}
if ($date !== '') {
    $sql .= ' AND b.Booking_Date = ?';
    $types .= 's';
    $params[] = $date;
}
if ($q !== '') {
    // One LIKE pattern checked against several columns. addcslashes: a typed
    // % or _ is searched for literally instead of acting as a wildcard.
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' AND (b.Booking_Title LIKE ? OR u.User_Full_Name LIKE ? OR u.User_Email LIKE ?
                OR r.Room_Code LIKE ? OR r.Room_Name LIKE ? OR b.Booking_Special_Requests LIKE ?
                OR b.Booking_ID = ?)';
    $types .= 'ssssssi';
    array_push($params, $like, $like, $like, $like, $like, $like, ctype_digit($q) ? (int)$q : 0);
}
$sql .= ' ORDER BY ' . $sorts[$sort][1];

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ---------- 3. Numbers for the status tabs, and rooms for the filter ----------
$counts = array_fill_keys($statuses, 0);
foreach ($conn->query('SELECT Booking_Status, COUNT(*) AS n FROM Booking GROUP BY Booking_Status') as $row) {
    $counts[$row['Booking_Status']] = (int)$row['n'];
}
$counts['all'] = array_sum($counts);

$rooms = $conn->query('SELECT Room_ID, Room_Code, Room_Name FROM Room ORDER BY Room_Code')->fetch_all(MYSQLI_ASSOC);

// Link to this page with one filter changed and the others kept.
$tabUrl = static function (string $newStatus) use ($filters): string {
    return url('admin/requests.php?' . http_build_query(['status' => $newStatus] + $filters));
};

$page_title = 'Requests';
require __DIR__ . '/../includes/header.php';
?>
<h1>Booking requests</h1>

<p class="actions">
  <?php foreach (array_merge($statuses, ['all']) as $s): ?>
    <a class="btn btn-small <?= $status === $s ? '' : 'btn-secondary' ?>" href="<?= e($tabUrl($s)) ?>">
      <?= e($s === 'all' ? 'All' : $s) ?> (<?= $counts[$s] ?>)
    </a>
  <?php endforeach; ?>
</p>

<!-- data-autosubmit (filters.js): changing a filter reloads the list at once -->
<form class="card filters filters-wide" method="get" data-autosubmit>
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <div class="form-row filter-search">
    <label for="q">Search</label>
    <input type="search" id="q" name="q" value="<?= e($q) ?>" maxlength="100" autocomplete="off"
           placeholder="Title, staff name or email, room, or booking number">
  </div>
  <div class="form-row">
    <label for="room">Room</label>
    <select id="room" name="room">
      <option value="">All rooms</option>
      <?php foreach ($rooms as $r): ?>
        <option value="<?= e($r['Room_ID']) ?>" <?= (int)$r['Room_ID'] === $roomId ? 'selected' : '' ?>>
          <?= e($r['Room_Code']) ?> - <?= e($r['Room_Name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-row">
    <label for="date">Date</label>
    <input type="date" id="date" name="date" value="<?= e($date) ?>">
  </div>
  <div class="form-row">
    <label for="sort">Sort by</label>
    <select id="sort" name="sort">
      <?php foreach ($sorts as $key => [$label]): ?>
        <option value="<?= e($key) ?>" <?= $key === $sort ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-row actions">
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-secondary" href="<?= e(url('admin/requests.php?status=' . urlencode($status))) ?>">Reset</a>
  </div>
</form>

<p class="muted"><?= count($bookings) ?> booking(s) shown.</p>

<?php if (!$bookings): ?>
  <p>No <?= $status === 'all' ? '' : e(strtolower($status)) . ' ' ?>bookings match those filters.</p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>When</th>
        <th>Room</th>
        <th>Request</th>
        <th>Status</th>
        <th><?= $status === 'Pending' ? 'Decision' : 'Decided by' ?></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($bookings as $b):
          $isPending = $b['Booking_Status'] === 'Pending';
          $canApprove = $isPending && !(int)$b['Has_Clash'] && (int)$b['Not_Started'] && (int)$b['Room_Is_Active'];
      ?>
        <tr>
          <td>
            <?= e(date('D j M Y', strtotime($b['Booking_Date']))) ?><br>
            <?= e($b['Start_Time']) ?>–<?= e($b['End_Time']) ?>
          </td>
          <td>
            <?= e($b['Room_Name']) ?> <span class="muted">(<?= e($b['Room_Code']) ?>)</span>
            <?php if (!(int)$b['Room_Is_Active']): ?><br><span class="badge badge-cancelled">Room inactive</span><?php endif; ?>
          </td>
          <td>
            <strong><?= e($b['Booking_Title']) ?></strong><br>
            <?= e($b['User_Full_Name']) ?> <span class="muted">(<?= e($b['User_Email']) ?>)</span>
            <?php if ($b['User_Account_Status'] !== 'Active'): ?>
              <span class="badge badge-cancelled">Account inactive</span>
            <?php endif; ?>
            <br><?= e($b['Booking_Attendee_Count']) ?> of <?= e($b['Room_Capacity']) ?> people
            <?php if ($b['Booking_Special_Requests']): ?>
              <div class="muted">Special requests: <?= e($b['Booking_Special_Requests']) ?></div>
            <?php endif; ?>
            <div class="muted">Queued <?= e(date('j M Y, H:i', strtotime($b['Booking_Queued_At']))) ?></div>
          </td>
          <td>
            <span class="badge badge-<?= e(strtolower($b['Booking_Status'])) ?>"><?= e($b['Booking_Status']) ?></span>
            <?php if ($isPending && (int)$b['Has_Clash']): ?>
              <div><span class="badge badge-rejected">Clashes with an approved booking</span></div>
            <?php endif; ?>
            <?php if ($isPending && !(int)$b['Not_Started']): ?>
              <div><span class="badge badge-cancelled">Start time has passed</span></div>
            <?php endif; ?>
            <?php if ($isPending && (int)$b['Queue_Ahead'] > 0): ?>
              <div class="muted"><?= (int)$b['Queue_Ahead'] ?> earlier request(s) for an overlapping time</div>
            <?php elseif ($isPending && !(int)$b['Has_Clash']): ?>
              <div class="muted">First in the queue</div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($isPending): ?>
              <form method="post" action="<?= e(url('admin/request_decide.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($b['Booking_ID']) ?>">
                <input type="hidden" name="back" value="<?= e(http_build_query($filters)) ?>">
                <input type="text" name="remarks" maxlength="255" placeholder="Remarks (required to reject)"
                       data-remarks
                       aria-label="Remarks for booking <?= e($b['Booking_ID']) ?>">
                <div class="actions">
                  <?php if ($canApprove): ?>
                    <button class="btn btn-small" type="submit" name="decision" value="approve"
                            data-confirm="Approve this booking?">Approve</button>
                  <?php endif; ?>
                  <button class="btn btn-small btn-danger" type="submit" name="decision" value="reject"
                          data-needs-remarks data-confirm="Reject this booking? This is final.">Reject</button>
                </div>
              </form>
            <?php elseif ($b['Admin_Name']): ?>
              <?= e($b['Admin_Name']) ?>
              <div class="muted"><?= e(date('j M Y, H:i', strtotime($b['Booking_Approval_Reviewed_At']))) ?></div>
              <?php if ($b['Booking_Approval_Remarks']): ?>
                <div class="muted">"<?= e($b['Booking_Approval_Remarks']) ?>"</div>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<script src="<?= e(url('assets/js/filters.js')) ?>"></script>
<script src="<?= e(url('assets/js/requests.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php';
