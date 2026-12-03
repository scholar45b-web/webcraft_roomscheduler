<?php
/*
 * change_password.php — change your own password (any logged-in user).
 * Opened by clicking your name in the nav bar (includes/header.php).
 *
 * IN:     nothing (the logged-in user comes from the session)
 * TABLE:  none (the form posts to auth/password_save.php)
 * OUT:    a form asking for the current password and the new one twice
 *
 * Useful after an admin has set a temporary password (new account or a
 * "forgot password" request): the person replaces it with their own.
 */
require_once __DIR__ . '/includes/auth.php';
require_role(['Staff', 'Admin']);

$page_title = 'Change password';
require __DIR__ . '/includes/header.php';
?>
<?php // Centred page. From 768px the form has two columns: the current
      // password on the left, the new password (twice) on the right. ?>
<div class="page-center page-center-wide">
<h1>Change password</h1>
<p class="muted">Choose a password only you know. If you were given a temporary
  password by the admin, replace it here.</p>

<form class="card" method="post" action="<?= e(url('auth/password_save.php')) ?>">
  <?= csrf_field() ?>
  <div class="form-2col">
    <div class="form-col">
      <div class="form-row">
        <label for="current_password">Current password</label>
        <input type="password" id="current_password" name="current_password" required
               autocomplete="current-password">
      </div>
    </div>
    <div class="form-col">
      <div class="form-row">
        <label for="new_password">New password <span class="hint">(at least 8 characters)</span></label>
        <input type="password" id="new_password" name="new_password" required minlength="8" maxlength="72"
               autocomplete="new-password">
      </div>
      <div class="form-row">
        <label for="confirm_password">Type the new password again</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" maxlength="72"
               autocomplete="new-password">
      </div>
    </div>
  </div>
  <div class="actions actions-center">
    <button class="btn" type="submit">Change password</button>
    <a class="btn btn-secondary" href="<?= e(url(home_for(current_user()['role']))) ?>">Cancel</a>
  </div>
</form>
</div>
<?php require __DIR__ . '/includes/footer.php';
