<?php
/*
 * admin/reset_requests.php — "forgot password" requests (Admin).
 *
 * IN:     GET ?show=handled to see the last 50 handled requests
 * TABLE:  READ Password_Reset_Request JOIN User (requester) LEFT JOIN User (admin)
 * OUT:    Pending requests, each with a "set temporary password" form and
 *         a Dismiss button; or the handled history
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

$showHandled = ($_GET['show'] ?? '') === 'handled';

// LEFT JOIN for the admin, because Pending requests have no admin yet.
$sql = 'SELECT q.Reset_Request_ID, q.Reset_Request_Note, q.Reset_Request_Status,
               q.Reset_Request_Created_At, q.Reset_Request_Handled_At,
               u.User_ID, u.User_Full_Name, u.User_Email, u.User_Number_Phone, u.User_Account_Status,
               a.User_Full_Name AS Admin_Name
          FROM Password_Reset_Request q
          JOIN `User` u ON u.User_ID = q.Reset_Request_User_ID
          LEFT JOIN `User` a ON a.User_ID = q.Reset_Request_Handled_By';
$sql .= $showHandled
    ? " WHERE q.Reset_Request_Status <> 'Pending' ORDER BY q.Reset_Request_Handled_At DESC LIMIT 50"
    : " WHERE q.Reset_Request_Status = 'Pending' ORDER BY q.Reset_Request_Created_At";
$requests = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);   // no user input in the SQL

$page_title = 'Reset requests';
require __DIR__ . '/../includes/header.php';
?>
<?php // Heading and explanation centred above the table ?>
<div class="page-center page-center-wide">
<h1>Password reset requests</h1>
<div class="toolbar">
  <p class="muted">Set a temporary password, then give it to the person by phone or in person.
    They can't receive email from this system.</p>
  <?php if ($showHandled): ?>
    <a class="btn btn-secondary" href="<?= e(url('admin/reset_requests.php')) ?>">Show pending</a>
  <?php else: ?>
    <a class="btn btn-secondary" href="<?= e(url('admin/reset_requests.php?show=handled')) ?>">Show handled</a>
  <?php endif; ?>
</div>
</div>

<?php if (!$requests): ?>
  <p class="page-center"><?= $showHandled ? 'No handled requests yet.' : 'No pending requests.' ?></p>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Requested</th><th>Person</th><th>Phone</th><th>Account</th><th>Note</th>
          <th><?= $showHandled ? 'Outcome' : 'Action' ?></th></tr>
    </thead>
    <tbody>
    <?php foreach ($requests as $q): ?>
      <tr>
        <td><?= e(date('j M Y, g:i a', strtotime($q['Reset_Request_Created_At']))) ?></td>
        <td><?= e($q['User_Full_Name']) ?><br><span class="muted"><?= e($q['User_Email']) ?></span></td>
        <td><?= e($q['User_Number_Phone'] ?? '—') ?></td>
        <td><span class="badge <?= $q['User_Account_Status'] === 'Active' ? 'badge-approved' : 'badge-cancelled' ?>"><?= e($q['User_Account_Status']) ?></span></td>
        <td><?= e($q['Reset_Request_Note'] ?? '') ?></td>
        <td>
          <?php if ($showHandled): ?>
            <span class="badge <?= $q['Reset_Request_Status'] === 'Done' ? 'badge-approved' : 'badge-cancelled' ?>"><?= e($q['Reset_Request_Status']) ?></span>
            <span class="muted">by <?= e($q['Admin_Name'] ?? '?') ?>, <?= e(date('j M Y', strtotime((string)$q['Reset_Request_Handled_At']))) ?></span>
          <?php else: ?>
            <?php // Password box on top, the two buttons centred under it ?>
            <form method="post" action="<?= e(url('admin/reset_request_handle.php')) ?>" class="reset-action">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($q['Reset_Request_ID']) ?>">
              <input type="text" name="password" minlength="8" placeholder="Temporary password (8+ chars)"
                     autocomplete="off" aria-label="Temporary password for <?= e($q['User_Full_Name']) ?>">
              <div class="actions actions-center">
                <button class="btn btn-small" type="submit" name="action" value="reset">Set password</button>
                <button class="btn btn-small btn-secondary" type="submit" name="action" value="dismiss"
                        formnovalidate onclick="return confirm('Dismiss this request without changing the password?')">Dismiss</button>
              </div>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php';
