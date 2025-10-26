<?php
// otp_verification.php
session_start(); 
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$root_url = $_SESSION['root_url'] ?? '/dev3phd';
$message = '';
$is_success = false;

// 1. Cek apakah kode verifikasi diterima via URL (simulasi link email)
if (isset($_GET['code'])) {
    $verification_code = trim($_GET['code']);
    
    if (empty($verification_code)) {
        $message = "Kode verifikasi tidak valid.";
    } else {
        // Cari user dengan kode verifikasi ini
        $stmt = $conn->prepare("SELECT id, status FROM users WHERE verification_code = ? AND status = 'pending'");
        if ($stmt) {
            $stmt->bind_param("s", $verification_code);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Update status menjadi 'active' dan hapus verification_code
                $update_stmt = $conn->prepare("UPDATE users SET status = 'active', verification_code = NULL WHERE id = ?");
                if ($update_stmt) {
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $is_success = true;
                    $message = "Akun berhasil diaktifkan! Anda sekarang bisa **Login**.";
                } else {
                    $message = "Gagal memperbarui status akun. Silakan hubungi admin.";
                }
            } else {
                $message = "Kode verifikasi tidak ditemukan, sudah digunakan, atau kadaluarsa.";
            }
            $stmt->close();
        } else {
            error_log("Verification Prepare failed: " . $conn->error);
            $message = "Terjadi masalah server.";
        }
    }
} else {
    $message = "Akses tidak sah. Silakan gunakan link verifikasi dari email Anda.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Akun</title>
    <!-- Muat Google Font VT323 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    <!-- Menggunakan CSS login.css yang sudah ada untuk styling -->
    <link rel="stylesheet" href="<?php echo $root_url; ?>/css/login.css">
    <style>
        .verification-box {
            text-align: center;
            max-width: 500px;
            padding: 40px;
            background-color: var(--card-bg);
            border: 3px solid var(--border-color);
            box-shadow: 8px 8px 0px 0px var(--shadow-color);
            margin: 2rem;
        }
        .verification-box h2 { font-size: 2.5rem; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <div class="auth-container" style="perspective: none;">
        <div class="verification-box">
            <h2>Verifikasi Akun</h2>
            <div class="auth-message <?php echo $is_success ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
            <a href="<?php echo $root_url; ?>/login.php" class="btn-auth" style="display: block; width: auto;">
                Kembali ke Halaman Login
            </a>
        </div>
    </div>
</body>
</html>
