<?php
/**
 * SEAIT NSTP - Entry Point Router
 * Redirects authenticated users to their role-specific portal or to login.php
 */

require_once __DIR__ . '/config/auth.php';

if (Auth::check()) {
    $user = Auth::user();
    if ($user) {
        header('Location: ' . Auth::dashboardUrlForRole($user['role']));
        exit;
    }
}

header('Location: ' . BASE_URL . '/login.php');
exit;
