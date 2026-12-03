<?php
/*
 * forgot_password.php — "Forgot password?" request form (public).
 *
 * IN:     nothing
 * TABLE:  none (the form posts to auth/forgot_save.php)
 * OUT:    a form asking for the account email and an optional note;
 *         anyone already logged in goes to their home page
 */
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect(home_for($user['role']));
}

$page_title = 'Forgot password';
require __DIR__ . '/includes/header.php';
?>
<?php // Centred column: heading, form and buttons in the middle of the page ?>
<div class="page-center">
<h1>Forgot your password?</h1>
<p>Send a request to the faculty admin. They will set a temporary
  password and contact you (by phone or in person) to give it to you.</p>
<form class="card form-narrow" method="post" action="<?= e(url('auth/forgot_save.php')) ?>">
  <?= csrf_field() ?>
  <div class="form-row">
    <label for="email">Your account email</label>
    <input type="email" id="email" name="email" required maxlength="100"
           placeholder="e.g. name@fcshd.test" value="<?= e(old('email')) ?>">
  </div>
  <div class="form-row">
    <label for="note">Note for the admin <span class="hint">(optional)</span></label>
    <textarea id="note" name="note" rows="3" maxlength="255"
              placeholder="e.g. best time to call me"><?= e(old('note')) ?></textarea>
  </div>
  <div class="actions actions-center">
    <button class="btn" type="submit">Send request</button>
    <a class="btn btn-secondary" href="<?= e(url('index.php')) ?>">Back to log in</a>
  </div>
</form>
</div>
<?php require __DIR__ . '/includes/footer.php';
