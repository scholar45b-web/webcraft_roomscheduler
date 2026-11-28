<?php
/*
 * config.example.php — TEMPLATE for the database settings.
 *
 * HOW TO USE:
 *   1. Copy this file and name the copy  config.php  (same folder).
 *   2. Put the real values into config.php.
 *   3. Never commit config.php: it holds the password. It is listed in
 *      .gitignore, so git skips it automatically.
 *
 * This template IS committed, so teammates (and markers) can see which
 * settings exist without seeing the real password.
 *
 * Where to find the InfinityFree values:
 *   Control Panel (vPanel) -> MySQL Databases -> your database row.
 */

return [
    // XAMPP: 'localhost'.  InfinityFree: something like 'sql123.infinityfree.com'
    'db_host' => 'localhost',

    // XAMPP: any name you created in phpMyAdmin, e.g. 'fcshd_booking'.
    // InfinityFree: the full prefixed name, e.g. 'if0_12345678_fcshd'
    'db_name' => 'fcshd_booking',

    // XAMPP: 'root'.  InfinityFree: your account username, e.g. 'if0_12345678'
    'db_user' => 'root',

    // XAMPP: '' (empty).  InfinityFree: your hosting account password
    'db_pass' => '',

    // true = show the real error on screen (only on your own computer).
    // false = show a friendly message and log the details (live site).
    'debug'   => true,
];
