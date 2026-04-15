<?php
// ============================================
// CONFIG.PHP - Koneksi Database & Session
// Sistem Pemeriksaan Rak - AQUA Mekarsari
// ============================================

session_start();

// Koneksi Database
// Koneksi Database (Otomatis deteksi Railway atau XAMPP)
$DB_HOST = getenv('MYSQLHOST') ?: '127.0.0.1';
$DB_USER = getenv('MYSQLUSER') ?: 'root';
$DB_PASS = getenv('MYSQLPASSWORD') ?: '';
$DB_NAME = getenv('MYSQLDATABASE') ?: 'checking_rak';
$DB_PORT = getenv('MYSQLPORT') ?: '3306';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
