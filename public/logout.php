<?php
/**
 * public/logout.php
 * Destroys the session and redirects to login page.
 */
session_start();
session_unset();    // Clear all session variables
session_destroy();  // Destroy the session on the server

// Redirect to login
header('Location: login.php');
exit;
