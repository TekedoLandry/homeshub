<?php
/**
 * Logout Page
 * Handles user logout
 */

require_once '../includes/config.php';
require_once '../controllers/AuthController.php';

$auth = new AuthController(getDBConnection());
$auth->logout();
?>