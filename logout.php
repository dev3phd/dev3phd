<?php
// logout.php
session_start();

// Muat file konfigurasi dan fungsi helper
// config.php mendefinisikan $conn (koneksi database)
// functions.php mendefinisikan redirect() dan isLoggedIn()
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$root_url = $_SESSION['root_url'] ?? '/dev3phd';
// Ambil user ID dari session sebelum session dihancurkan
$user_id = $_SESSION['user']['user_id'] ?? null;

// Logika Logout
if ($user_id) {
    // Update status_online di database menjadi 0 (Offline)
    $update_sql = "UPDATE users SET status_online = 0, session_token = NULL, token_expired = NULL WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);

    if ($update_stmt) {
        $update_stmt->bind_param("i", $user_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Log error jika gagal update, tapi proses logout tetap berlanjut
        error_log("Gagal update status_online saat logout: " . $conn->error);
    }
}

// Hapus semua variabel session dan hancurkan session
$_SESSION = array();
session_destroy();

// Tutup koneksi database (hanya jika koneksi berhasil dibuat)
if (isset($conn)) {
    $conn->close();
}

// Redirect ke halaman login
redirect($root_url . '/login.php');
// exit dipanggil di dalam fungsi redirect()
?>
