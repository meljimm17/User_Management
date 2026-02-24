<?php
/**
 * public/admin_user_delete.php
 * Deletes a user by ID. No HTML output — processes and redirects.
 * PROTECTED: requireAdmin() enforced.
 * SAFETY: Prevents admin from deleting their own account.
 */
session_start();
require_once __DIR__ . '/../components/pdo.php';
require_once __DIR__ . '/../components/auth.php';

requireAdmin();

$pdo = getPDO();

// Validate ?id= param — must be a positive integer
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    setFlash('danger', 'Invalid user ID.');
    header('Location: admin_users.php');
    exit;
}

// Prevent self-deletion — admin cannot delete their own account
if ($id == $_SESSION['user_id']) {
    setFlash('warning', 'You cannot delete your own account while logged in.');
    header('Location: admin_users.php');
    exit;
}

// Confirm the user exists before deleting
$stmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'User not found.');
    header('Location: admin_users.php');
    exit;
}

// Execute deletion (prepared statement — safe from SQL injection)
$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);

setFlash('success', 'User <strong>' . h($user['username']) . '</strong> has been permanently deleted.');
header('Location: admin_users.php');
exit;
