<?php
/*
 * admin/account_form.php — create or edit an account (Admin).
 *
 * IN:     GET ?id= (edit mode); no id = create mode
 * TABLE:  READ User (the account being edited), READ Role (dropdown)
 * OUT:    a form posting to account_save.php, pre-filled in edit mode;
 *         unknown id -> 404
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('Admin');

$id = int_param($_GET, 'id');
$account = ['User_Full_Name' => '', 'User_Email' => '', 'User_Number_Phone' => '', 'User_Role_ID' => 2];

if ($id) {
    $stmt = $conn->prepare('SELECT User_Full_Name, User_Email, User_Number_Phone, User_Role_ID FROM `User` WHERE User_ID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $account = $stmt->get_result()->fetch_assoc() ?: not_found();
}

$roles = $conn->query('SELECT Role_ID, Role_Name FROM Role ORDER BY Role_Name')->fetch_all(MYSQLI_ASSOC);

// After a failed save, old() returns what was typed; otherwise the saved value.
$name  = old('full_name', $account['User_Full_Name']);
$email = old('email', $account['User_Email']);
$phone = old('phone', $account['User_Number_Phone'] ?? '');
$role  = (int)old('role_id', (string)$account['User_Role_ID']);

$page_title = $id ? 'Edit account' : 'Add account';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($page_title) ?></h1>
<form class="card" method="post" action="<?= e(url('admin/account_save.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($id) ?>">
  <div class="form-2col">
    <div class="form-row">
      <label for="full_name">Full name</label>
      <input id="full_name" name="full_name" required maxlength="100" value="<?= e($name) ?>">
    </div>
    <div class="form-row">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required maxlength="100" value="<?= e($email) ?>" placeholder="e.g. name@fcshd.test">
    </div>
    <div class="form-row">
      <label for="phone">Phone <span class="hint">(optional)</span></label>
      <input id="phone" name="phone" type="tel" maxlength="20" value="<?= e($phone) ?>" placeholder="012-3456789">
    </div>
    <div class="form-row">
      <label for="role_id">Role</label>
      <select id="role_id" name="role_id" required>
        <?php foreach ($roles as $r): ?>
          <option value="<?= e($r['Role_ID']) ?>" <?= (int)$r['Role_ID'] === $role ? 'selected' : '' ?>><?= e($r['Role_Name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <label for="password">
        <?= $id ? 'New password <span class="hint">(leave blank to keep the current one)</span>'
                : 'Temporary password <span class="hint">(at least 8 characters)</span>' ?>
      </label>
      <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
    </div>
  </div>
  <div class="actions">
    <button class="btn" type="submit"><?= $id ? 'Save changes' : 'Create account' ?></button>
    <a class="btn btn-secondary" href="<?= e(url('admin/accounts.php')) ?>">Cancel</a>
  </div>
</form>
<?php
clear_old();
require __DIR__ . '/../includes/footer.php';
