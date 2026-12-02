<?php
/*
 * admin/feedback.php — facility reports from staff (Admin).
 *
 * IN:     GET show = todo (default: Open + In progress) | Resolved | Noted | all
 * TABLE:  READ Facility_Feedback JOIN User (reporter) JOIN Room
 *         LEFT JOIN Facility (NULL = room in general)
 *         LEFT JOIN User (the admin who last updated it)
 * OUT:    a table of reports, worst first; each row has a status dropdown
 *         and a reply box posting to feedback_update.php
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

$views = [
    'todo'     => ['To do',       "fb.Feedback_Status IN ('Open', 'In progress')"],
    'Resolved' => ['Resolved',    "fb.Feedback_Status = 'Resolved'"],
    'Noted'    => ['Working well', "fb.Feedback_Status = 'Noted'"],
    'all'      => ['All',         '1 = 1'],
];
$show = (string)($_GET['show'] ?? 'todo');
if (!isset($views[$show])) {
    $show = 'todo';
}

// The WHERE text comes from the fixed $views list above, never from the
// user, so it is safe to add to the SQL. "Not working" is listed first,
// then "Needs maintenance", then oldest report first.
$reports = $conn->query(
    "SELECT fb.Feedback_ID, fb.Feedback_Condition, fb.Feedback_Comment, fb.Feedback_Status,
            fb.Feedback_Admin_Response, fb.Feedback_Created_At, fb.Feedback_Handled_At,
            u.User_Full_Name, u.User_Email,
            r.Room_Code, r.Room_Name, f.Facility_Name,
            adm.User_Full_Name AS Admin_Name
       FROM Facility_Feedback fb
       JOIN `User` u ON u.User_ID = fb.Feedback_User_ID
       JOIN Room   r ON r.Room_ID = fb.Feedback_Room_ID
       LEFT JOIN Facility f ON f.Facility_ID = fb.Feedback_Facility_ID
       LEFT JOIN `User` adm ON adm.User_ID = fb.Feedback_Handled_By
      WHERE {$views[$show][1]}
      ORDER BY FIELD(fb.Feedback_Condition, 'Not working', 'Needs maintenance', 'Working well'),
               fb.Feedback_Created_At"
)->fetch_all(MYSQLI_ASSOC);

// Numbers for the tabs
$counts = ['todo' => 0, 'Resolved' => 0, 'Noted' => 0, 'all' => 0];
foreach ($conn->query('SELECT Feedback_Status, COUNT(*) AS n FROM Facility_Feedback GROUP BY Feedback_Status') as $row) {
    $n = (int)$row['n'];
    $counts['all'] += $n;
    if ($row['Feedback_Status'] === 'Open' || $row['Feedback_Status'] === 'In progress') {
        $counts['todo'] += $n;
    } else {
        $counts[$row['Feedback_Status']] += $n;
    }
}

$conditionBadge = ['Working well' => 'badge-approved', 'Needs maintenance' => 'badge-pending', 'Not working' => 'badge-rejected'];
$statuses = ['Open', 'In progress', 'Resolved', 'Noted'];

$page_title = 'Feedback';
require __DIR__ . '/../includes/header.php';
?>
<h1>Facility feedback</h1>

<p class="actions">
  <?php foreach ($views as $key => [$label]): ?>
    <a class="btn btn-small <?= $show === $key ? '' : 'btn-secondary' ?>"
       href="<?= e(url('admin/feedback.php?show=' . urlencode($key))) ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
  <?php endforeach; ?>
</p>

<?php if (!$reports): ?>
  <p class="muted"><?= $show === 'todo' ? 'Nothing to fix right now.' : 'No reports here.' ?></p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Reported</th><th>Room / facility</th><th>Condition</th><th>Comment</th><th>Status and reply</th></tr>
    </thead>
    <tbody>
      <?php foreach ($reports as $fb): ?>
        <tr>
          <td>
            <?= e(date('j M Y, H:i', strtotime($fb['Feedback_Created_At']))) ?><br>
            <span class="muted"><?= e($fb['User_Full_Name']) ?></span>
          </td>
          <td>
            <?= e($fb['Room_Name']) ?> <span class="muted">(<?= e($fb['Room_Code']) ?>)</span><br>
            <strong><?= e($fb['Facility_Name'] ?? 'Room in general') ?></strong>
          </td>
          <td><span class="badge <?= e($conditionBadge[$fb['Feedback_Condition']]) ?>"><?= e($fb['Feedback_Condition']) ?></span></td>
          <td><?= e($fb['Feedback_Comment'] ?? '') ?></td>
          <td>
            <form method="post" action="<?= e(url('admin/feedback_update.php')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($fb['Feedback_ID']) ?>">
              <input type="hidden" name="show" value="<?= e($show) ?>">
              <select name="status" aria-label="Status of report <?= e($fb['Feedback_ID']) ?>">
                <?php foreach ($statuses as $s): ?>
                  <option value="<?= e($s) ?>" <?= $s === $fb['Feedback_Status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
              <input type="text" name="response" maxlength="255" value="<?= e($fb['Feedback_Admin_Response'] ?? '') ?>"
                     placeholder="Reply shown to the staff member" aria-label="Reply to report <?= e($fb['Feedback_ID']) ?>">
              <button class="btn btn-small" type="submit">Save</button>
            </form>
            <?php if ($fb['Admin_Name']): ?>
              <div class="muted">Last updated by <?= e($fb['Admin_Name']) ?>,
                <?= e(date('j M Y', strtotime($fb['Feedback_Handled_At']))) ?></div>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php';
