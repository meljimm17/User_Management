<?php
/**
 * public/index.php
 * Entry point — redirects based on session state and role.
 */
session_start();

if (!empty($_SESSION['user_id'])) {
    // Send admin to dashboard, regular user to profile
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_users.php');
    } else {
        header('Location: profile.php');
    }
} else {
    // Not logged in — go to login page
    header('Location: login.php');
}
exit;
