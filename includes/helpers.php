<?php
/*
 * helpers.php — small functions every page uses.
 *
 * IN:     $_SESSION (flash messages, CSRF token, old form input)
 * TABLE:  none
 * OUT:    e(), url(), redirect(), flash()/show_flash(), csrf_field()/
 *         check_csrf(), old()/keep_old()
 *
 * Needs a started session, so include it through auth.php.
 */

// Escape any value before printing it into HTML, so text like
// <script> shows as plain text instead of running (stops XSS).
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Build a link that works both on InfinityFree (site in htdocs/) and on
// XAMPP (site may sit in a sub-folder such as /webcraft_roomscheduler/).
// url('admin/rooms.php') -> '/admin/rooms.php' or '/webcraft_roomscheduler/admin/rooms.php'
function url(string $path): string
{
    static $base = null;
    if ($base === null) {
        $docRoot = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $appRoot = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
        $base = ($docRoot !== '' && stripos($appRoot, $docRoot) === 0)
            ? rtrim(substr($appRoot, strlen($docRoot)), '/')
            : '';
    }
    return $base . '/' . ltrim($path, '/');
}

// Send the browser to another page and stop this script.
// Used after every POST (Post/Redirect/Get), so refreshing never re-submits.
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// One-time messages: stored now, shown on the next page, then deleted.
// $type is 'success' or 'error' (matches .alert-success / .alert-error).
function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

function show_flash(): void
{
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '" role="alert">' . e($f['text']) . '</div>';
    }
    unset($_SESSION['flash']);
}

// CSRF protection: every form carries a secret token that only this
// session knows. A form posted from another website won't have it.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// First line of every POST handler. Also refuses anything that isn't a POST.
function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    $sent = $_POST['csrf'] ?? '';
    // hash_equals compares in constant time, so the token can't be guessed
    // by measuring how long the comparison takes.
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid form token. Go back, refresh the page and try again.');
    }
}

// After a failed submit, the handler saves what was typed (keep_old) and
// the form puts it back (old), so the user doesn't retype everything.
function keep_old(array $fields): void
{
    $_SESSION['old'] = $fields;
}

function old(string $key, $default = ''): string
{
    return (string)($_SESSION['old'][$key] ?? $default);
}

// Call at the end of a form page, once old() values have been printed.
function clear_old(): void
{
    unset($_SESSION['old']);
}

// Read a trimmed text field from $_POST ('' when missing or not a string).
function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

// Read a whole-number id from GET/POST; returns 0 when invalid.
function int_param(array $src, string $key): int
{
    $v = filter_var($src[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $v === false ? 0 : (int)$v;
}

// The fixed list of room types (the categories in 03_seed_rooms.sql).
// Used by the admin room form, room_save.php and the staff filter, so a
// type can't be misspelled.
const ROOM_TYPES = [
    'Lecture Room',
    'Hall',
    'Technical / Professional',
    'Casual / Gathering',
    'Formal Events',
    'Other',
];

// Stop with a 404 page (used when an ?id= doesn't exist or isn't yours).
function not_found(): void
{
    http_response_code(404);
    exit('Not found.');
}
