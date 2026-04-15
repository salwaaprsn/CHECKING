<?php
// ============================================
// LOGOUT.PHP - Proses Logout
// ============================================

require_once __DIR__ . '/../core/auth.php';

// Log aktivitas sebelum destroy session
if (isset($_SESSION['user_id'])) {
    log_activity($_SESSION['user_id'], 'auth', 'Logout dari sistem', 'POST', 'logout.php');
}

// Destroy session
session_unset();
session_destroy();

header('Location: login.php');
exit;
