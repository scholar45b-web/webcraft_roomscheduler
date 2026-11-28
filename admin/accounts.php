<?php
/*
 * admin/accounts.php — list of staff and admin accounts (Admin).
 *
 * IN:     GET ?q= (optional search on name or email)
 * TABLE:  READ User JOIN Role
 * OUT:    a table of accounts with Edit and Deactivate/Activate actions
 */
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('Admin');

$q = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT u.User_ID, u.User_Full_Name, u.User_Email, u.User_Account_Status,
               u.User_Created_At, r.Role_Name
          FROM `User` u
          JOIN Role r ON r.Role_ID = u.User_Role_ID';
if ($q !== '') {
    // The search text is bound as a value, never pasted into the SQL.
    $sql .= ' WHERE (u.User_Full_Name LIKE ? OR u.User_Email LIKE ?)';
}
$sql .= ' ORDER BY r.Role_Name, u.User_Full_Name';

$stmt = $conn->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param('ss', $like, $like);
}
$stmt->execute();
$accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Accounts';
require __DIR__ . '/../includes/header.php';
?>
<h1>Accounts</h1>

<div class="toolbar">
  <form method="get" class="actions" role="search">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email or role" aria-label="Search accounts"
           data-filter-table="accounts-table" data-filter-empty="accounts-empty" autocomplete="off">
    <button class="btn btn-secondary" type="submit">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-secondary" href="<?= e(url('admin/accounts.php')) ?>">Clear</a><?php endif; ?>
  </form>
  <a class="btn" href="<?= e(url('admin/account_form.php')) ?>">Add account</a>
</div>

<?php if (!$accounts): ?>
  <p class="muted">No accounts match "<?= e($q) ?>".</p>
<?php else: ?>
<p id="accounts-empty" class="muted" hidden>No accounts match that search.</p>
<div class="table-wrap">
  <table id="accounts-table">
    <thead>
      <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($accounts as $a):
        $active = $a['User_Account_Status'] === 'Active'; ?>
      <tr class="<?= $active ? '' : 'inactive' ?>">
        <td><?= e($a['User_Full_Name']) ?></td>
        <td><?= e($a['User_Email']) ?></td>
        <td><?= e($a['Role_Name']) ?></td>
        <td><span class="badge <?= $active ? 'badge-approved' : 'badge-cancelled' ?>"><?= e($a['User_Account_Status']) ?></span></td>
        <td><?= e(date('j M Y', strtotime($a['User_Created_At']))) ?></td>
        <td class="actions">
          <a class="btn btn-secondary btn-small" href="<?= e(url('admin/account_form.php?id=' . $a['User_ID'])) ?>">Edit</a>
          <?php if ((int)$a['User_ID'] !== $me['id']): // no button on your own row ?>
            <form class="inline" method="post" action="<?= e(url('admin/account_status.php')) ?>"
                  onsubmit="return confirm('<?= $active ? 'Deactivate' : 'Activate' ?> this account?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= e($a['User_ID']) ?>">
              <button class="btn btn-small <?= $active ? 'btn-danger' : '' ?>" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<script src="<?= e(url('assets/js/filters.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php';
