<?php
// config.php
// HANYA UNTUK KONFIGURASI DAN KONEKSI DATABASE

// --- 1. KONFIGURASI DATABASE ---
define('DB_HOST', '127.0.0.1'); // <-- DIUBAH! Menggunakan IP lokal alih-alih 'localhost'
define('DB_USER', 'root');
define('DB_PASS', ''); 
define('DB_NAME', 'db_dev3phd'); // Ganti nama DB Anda

// Buat Koneksi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek Koneksi
if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}

// --- 2. KONFIGURASI SMTP UNTUK PENGIRIMAN EMAIL ---
// Alamat email yang digunakan sebagai pengirim
define('SMTP_USER', 'dev3phdmail@gmail.com'); 
// App Password 16 karakter dari Google (Password Aplikasi)
define('SMTP_PASS', 'qkfw pxah yaps adow'); 

define('SMTP_HOST', 'smtp.gmail.com');       
define('SMTP_PORT', 587);                    
?>
