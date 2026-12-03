<?php
/*
 * index.php — login page (public, both roles).
 *
 * IN:     GET ?msg=login | loggedout (set by require_role / logout.php)
 * TABLE:  none (the form posts to auth/login.php)
 * OUT:    the login form; anyone already logged in goes to their home page
 */
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user) {
    redirect(home_for($user['role']));
}

// Messages passed in the URL (the session may be gone after logout).
$msg = $_GET['msg'] ?? '';
if ($msg === 'login') {
    flash('error', 'Please log in to continue.');
} elseif ($msg === 'timeout') {
    flash('error', 'You were logged out after ' . SESSION_IDLE_MINUTES . ' minutes without activity. Please log in again.');
} elseif ($msg === 'loggedout') {
    flash('success', 'You have logged out.');
}

$page_title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<!-- Two columns on tablet/desktop: the form left, a picture right.
     On a phone only the form shows (see .login-layout in base.css). -->
<div class="login-layout">
<div class="login-main">
<h1>Log in</h1>
<form class="card form-narrow" method="post" action="<?= e(url('auth/login.php')) ?>">
  <?= csrf_field() ?>
  <div class="form-row">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required autocomplete="username"
           placeholder="e.g. name@fcshd.test"
           value="<?= e(old('email')) ?>">
  </div>
  <div class="form-row">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
  </div>
  <div class="actions">
    <button class="btn" type="submit">Log in</button>
    <a href="<?= e(url('forgot_password.php')) ?>">Forgot password?</a>
  </div>
</form>
<p class="muted">Accounts are created by the faculty admin. Contact the faculty office if you need one.</p>
</div>
<?php // alt="": the picture is decoration only, so screen readers skip it ?>
<figure class="login-art">
  <img src="<?= e(url('assets/img/login-calendar.jpg')) ?>" alt="" width="288" height="458">
</figure>
</div>
<?php
clear_old();
require __DIR__ . '/includes/footer.php';
