<?php
// register.php
session_start(); 

// Definisikan ROOT URL
$root_url = "/dev3phd"; 
$_SESSION['root_url'] = $root_url;

// Muat functions.php
require_once __DIR__ . '/includes/functions.php';

// Cek apakah sudah login, jika ya, tendang ke dashboard
if (isLoggedIn()) {
    redirect($root_url . '/halaman-utama.php');
    exit;
}

$error = '';
// Cek apakah ada pesan error dari URL
if (isset($_GET['error'])) {
    if ($_GET['error'] == '1') {
        $error = "Semua field wajib diisi.";
    } elseif ($_GET['error'] == '2') {
        $error = "Email sudah terdaftar. Silakan gunakan email lain.";
    } elseif ($_GET['error'] == '3') {
        $error = "Username sudah terdaftar. Silakan gunakan username lain.";
    } elseif ($_GET['error'] == '4') {
        $error = "Password tidak cocok.";
    } elseif ($_GET['error'] == '5') {
        $error = "Password minimal 8 karakter.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun - dev3phd</title>
    
    <!-- Muat Google Font VT323 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    
    <!-- Muat CSS Utama (Tema Pixel & Layout) -->
    <link rel="stylesheet" href="<?php echo $root_url; ?>/css/style.css">
    
    <!-- PENTING: Kita gunakan ulang CSS dari login -->
    <link rel="stylesheet" href="<?php echo $root_url; ?>/css/login.css">
</head>
<body>
    <div class="login-container">
        <!-- Bagian Gambar Kiri -->
        <div class="login-image-sidebar">
            <h1>Buat Akun</h1>
            <p>Bergabunglah dengan dev3phd untuk mengakses semua tools harian Anda.</p>
        </div>

        <!-- Bagian Form Kanan -->
        <div class="login-form-container">
            <div class="login-box">
                <h2>Registrasi</h2>
                
                <?php if (!empty($error)): ?>
                    <div class="login-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form action="<?php echo $root_url; ?>/api/register_handler.php" method="POST">
                    <div class="input-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="input-group">
                        <label for="password">Password (Min. 8 karakter)</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                     <div class="input-group">
                        <label for="confirm_password">Konfirmasi Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <!-- Tombol .btn-login akan otomatis mendapat style hijau -->
                    <button type="submit" class="btn-login">Buat Akun</button>
                </form>

                 <div class="register-link">
                    Sudah punya akun? <a href="<?php echo $root_url; ?>/login.php">Login di sini</a>
                </div>

            </div>
        </div>
    </div>
</body>
</html>
