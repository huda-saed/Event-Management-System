<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logout only happens through a POST request carrying a valid CSRF token.
if (is_post()) {
    verify_csrf();
    logout_user();
    session_start();
    flash('success', 'You have been logged out securely.');
    redirect('login.php');
}
// A plain visit (GET) never logs anybody out.
$u = current_user();
redirect($u ? role_home($u['role']) : 'login.php');
