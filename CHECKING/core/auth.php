<?php
// ============================================
// AUTH.PHP - Helper Fungsi Authentication
// ============================================

require_once __DIR__ . '/config.php';

/**
 * Cek apakah user sudah login. 
 * Kalau belum, redirect ke login.php
 */
function cek_login() {
    $timeout = 1800; // 30 menit dalam detik

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    // Cek Inaktivitas
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        header('Location: login.php?error=timeout');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Ambil data user yang sedang login dari database.
 * Returns associative array atau null.
 */
function get_user() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return null;
    
    $id = (int) $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id = $id LIMIT 1");
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

/**
 * Catat aktivitas ke tabel activity_logs
 */
function log_activity($user_id, $log_name, $description, $method = 'GET', $url = '') {
    global $conn;
    $user_id = (int) $user_id;
    $log_name = $conn->real_escape_string($log_name);
    $description = $conn->real_escape_string($description);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $method = $conn->real_escape_string($method);
    $url = $conn->real_escape_string($url ?: $_SERVER['REQUEST_URI']);
    $now = date('Y-m-d H:i:s');
    
    $conn->query("INSERT INTO activity_logs (user_id, log_name, description, ip_address, method, url, created_at, updated_at) 
                  VALUES ($user_id, '$log_name', '$description', '$ip', '$method', '$url', '$now', '$now')");
}
