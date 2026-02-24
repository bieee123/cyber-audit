<?php
/**
 * Logout Handler
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

logoutUser();

// Redirect to login page
header('Location: /modules/auth/login.php');
exit;
