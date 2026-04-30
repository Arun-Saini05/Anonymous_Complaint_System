<?php
/**
 * Admin Logout
 * Anonymous Complaint & Feedback System
 */

require_once '../config/functions.php';

// Destroy session
$_SESSION = [];
session_destroy();

// Redirect to login
header('Location: login.php');
exit;
