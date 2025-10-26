<?php
// login.php (Versi Flip Penuh dengan Logika Validasi)

// PERBAIKAN: Beri tahu header.php (jika dimuat) bahwa ini adalah halaman publik
$is_public_page = true; 

session_start(); 

// Definisikan ROOT URL
$root_url = "/dev3phd"; // Sesuaikan jika folder project berbeda
$_SESSION['root_url'] = $root_url; 

// Muat functions.php dan config.php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config.php';

// Cek apakah sudah login
if (isLoggedIn()) {
    redirect($root_url . '/halaman-utama.php');
    exit;
}

// --- VARIABEL GAMBAR SIDEBAR ---
// PERBAIKAN 1: Path Default HARUS ABSOLUT jika DB juga ABSOLUT
$default_image_url = $root_url . '/upload/foto-df/default-page-login.jpg'; // Path gambar default
$sidebar_image_url = $default_image_url;
$sidebar_posts = [];
$current_time = date('Y-m-d H:i:s');

// Ambil Postingan Aktif (jenis_post='page_login') yang belum expired
$sql = "SELECT nama_gambar, link_gambar, tanggal_expired FROM post 
        WHERE jenis_post = 'page_login' 
        AND status = 'active'
        AND (tanggal_expired IS NULL OR tanggal_expired > ?)
        ORDER BY tanggal_diupload DESC 
        LIMIT 1";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("s", $current_time);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $post = $result->fetch_assoc();
        
        // PERBAIKAN 2: JANGAN TAMBAHKAN $root_url LAGI
        // Asumsi $post['link_gambar'] sudah ABSOLUT dari DB (cth: /dev3phd/upload/...)
        $sidebar_image_url = $post['link_gambar'];
        
        // Untuk konten teks, buat array sederhana (jika diperlukan)
        $sidebar_posts[] = [
            'title' => htmlspecialchars($post['nama_gambar']),
            'expired_at' => $post['tanggal_expired'],
        ];

    } else {
        // Jika tidak ada postingan aktif atau yang aktif sudah expired, gunakan default
        $sidebar_posts[] = [
            'title' => 'Selamat Datang!',
            'expired_at' => null,
        ];
    }
    $stmt->close();
}
// Logika untuk menampilkan beberapa berita (Placeholder - bisa diperluas)
// Saat ini hanya menampilkan gambar utama dan satu item berita placeholder.

// --- LOGIKA ERROR & SUCCESS ---
$error_login = '';
$error_register = '';
$success_register = '';

// Cek error login
if (isset($_GET['error'])) {
    if ($_GET['error'] == '1') $error_login = "Username atau password salah.";
    if ($_GET['error'] == '2') $error_login = "Silakan isi semua field.";
    // BARIS BARU UNTUK VALIDASI AKUN PENDING
    if ($_GET['error'] == '3') $error_login = "Akun Anda belum aktif. Silakan verifikasi email Anda atau masukkan kode OTP.";
    if ($_GET['error'] == 'db') $error_login = "Terjadi masalah server. Coba lagi nanti.";
}
// Cek error register (mengikuti kode Anda sebelumnya)
if (isset($_GET['error_register'])) {
    if ($_GET['error_register'] == '1') $error_register = "Semua field wajib diisi.";
    if ($_GET['error_register'] == '2') $error_register = "Email sudah terdaftar.";
    if ($_GET['error_register'] == '3') $error_register = "Username sudah terdaftar.";
    if ($_GET['error_register'] == '4') $error_register = "Password tidak cocok.";
    if ($_GET['error_register'] == '5') $error_register = "Password minimal 8 karakter.";
}

// Cek sukses register
if (isset($_GET['success']) && $_GET['success'] == '1') {
    // Pesan khusus setelah registrasi sukses, meminta user cek email
    $success_register = "Akun berhasil dibuat! **Silakan verifikasi akun Anda** sebelum login.";
}

// Cek apakah harus menampilkan sisi register
$show_register = (isset($_GET['show']) && $_GET['show'] == 'register') || !empty($error_register);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Registrasi - dev3phd</title>
    
    <!-- Muat Google Font VT323 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    
    <!-- Muat CSS Halaman Login -->
    <link rel="stylesheet" href="<?php echo $root_url; ?>/css/login.css">
</head>
<body>

    <!-- === STRUKTUR BARU (FULL FLIP) === -->
    <div class="auth-container">
        <!-- Flipper (yang berputar) -->
        <div class="flipper <?php echo $show_register ? 'is-flipped' : ''; ?>" id="flipper">
            
            <!-- === SISI DEPAN (LOGIN) === -->
            <div class="front">
                
                <!-- Kolom Kiri (Berita + Gambar) -->
                <!-- BARU: Menambahkan inline style untuk gambar latar -->
                <div class="login-image-sidebar" style="background-image: url('<?php echo $sidebar_image_url; ?>');">
                    <div class="sidebar-content">
                        <h1>dev3phd</h1>
                        
                        <?php foreach ($sidebar_posts as $item): ?>
                            <!-- Menampilkan Nama Gambar/Postingan -->
                            <div class="admin-news-item sidebar-main-post">
                                <h4><?php echo $item['title']; ?></h4>
                                <p>Selamat datang! Silakan login untuk melanjutkan.</p>
                                <?php if (!empty($item['expired_at'])): ?>
                                    <small>Tayang hingga: <?php echo date('d M Y', strtotime($item['expired_at'])); ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Placeholder Berita Tambahan -->
                        <div class="admin-news-item">
                            <h4>Perhatian: Update v1.2</h4>
                            <p>Fitur upload gambar telah diaktifkan di panel admin. - Admin</p>
                        </div>

                    </div>
                </div>

                <!-- Kolom Kanan (Form) -->
                <div class="auth-form-wrapper">
                    <div class="auth-box">
                        <h2>Login Akun</h2>
                        
                        <?php if (!empty($error_login)): ?>
                            <div class="auth-message error"><?php echo htmlspecialchars($error_login); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($success_register)): ?>
                            <div class="auth-message success"><?php echo htmlspecialchars($success_register); ?></div>
                        <?php endif; ?>

                        <form action="<?php echo $root_url; ?>/api/login_handler.php" method="POST">
                            <div class="input-group">
                                <label for="username">Username atau Email</label>
                                <input type="text" id="username" name="username" required>
                            </div>
                            <div class="input-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn-auth">Masuk</button>
                        </form>
                        
                        <button type="button" class="auth-link" id="flip-to-register">Belum punya akun? Daftar di sini</button>
                    </div>
                </div> <!-- /end auth-form-wrapper -->

            </div> <!-- /end front -->

            <!-- === SISI BELAKANG (REGISTER) === -->
            <div class="back">
                
                <!-- Kolom Kiri (Sidebar Registrasi - disembunyikan di CSS saat flipped) -->
                <!-- BARU: Menambahkan inline style untuk gambar latar (agar register juga punya gambar) -->
                <div class="login-image-sidebar register-sidebar" style="background-image: url('<?php echo $sidebar_image_url; ?>');">
                    <div class="sidebar-content">
                        <h1>Gabung Sekarang!</h1>
                        <p>Daftar untuk mengakses semua fitur dan tools kami.</p>
                        <div class="admin-news-item">
                            <h4>Penting!</h4>
                            <p>Verifikasi email wajib dilakukan setelah registrasi untuk mengaktifkan akun Anda.</p>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan (Form) - Mengambil full span saat flipped -->
                    <div class="auth-form-wrapper register-form-full-span">
                    <div class="auth-box">
                        <h2>Registrasi Akun Baru</h2> 
                        
                        <?php if (!empty($error_register)): ?>
                            <div class="auth-message error"><?php echo htmlspecialchars($error_register); ?></div>
                        <?php endif; ?>

                        <form action="<?php echo $root_url; ?>/api/register_handler.php" method="POST">
                            
                            <!-- === GRID BARU UNTUK REGISTER === -->
                            <div class="form-grid-register">
                                <div class="input-group"> <!-- Username (Kiri) -->
                                    <label for="reg_username">Username</label>
                                    <input type="text" id="reg_username" name="username" required>
                                </div> 
                                
                                <div class="input-group"> <!-- Email (Kanan) -->
                                    <label for="reg_email">Email</label>
                                    <input type="email" id="reg_email" name="email" required>
                                </div>
                                <div class="input-group"> <!-- Password (Kiri) -->
                                    <label for="reg_password">Password (Min. 8 karakter)</label>
                                    <input type="password" id="reg_password" name="password" required>
                                </div>
                                    <div class="input-group"> <!-- Konfirmasi (Kanan) -->
                                    <label for="reg_confirm_password">Konfirmasi Password</label>
                                    <input type="password" id="reg_confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                            <!-- === END GRID === -->

                            <button type="submit" class="btn-auth">Buat Akun</button> 
                        </form>

                        <button type="button" class="auth-link" id="flip-to-login">Sudah punya akun? Login di sini</button>
                    </div>
                </div> <!-- /end auth-form-wrapper -->

            </div> <!-- /end back -->

        </div> <!-- /end flipper -->
    </div> <!-- /end auth-container -->


    <!-- JAVASCRIPT UNTUK FLIP -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const flipper = document.getElementById('flipper');
            const flipToRegisterBtn = document.getElementById('flip-to-register');
            const flipToLoginBtn = document.getElementById('flip-to-login');

            // Cek apakah halaman awalnya sudah flipped (dari PHP)
            if (flipper && flipper.classList.contains('is-flipped')) {
                // Pastikan URL mencerminkan status flipped jika terjadi reload
                if (window.location.search.indexOf('show=register') === -1) {
                    history.replaceState(null, '', '<?php echo $root_url; ?>/login.php?show=register');
                }
            } else {
                 // Pastikan URL bersih jika tidak flipped
                if (window.location.search.indexOf('show=register') > -1) {
                    history.replaceState(null, '', '<?php echo $root_url; ?>/login.php');
                }
            }


            if (flipToRegisterBtn) {
                flipToRegisterBtn.addEventListener('click', function() {
                    // Menggunakan History API untuk mengubah URL tanpa reload (untuk share/refresh)
                    history.pushState(null, '', '<?php echo $root_url; ?>/login.php?show=register');
                    flipper.classList.add('is-flipped');
                });
            }

            if (flipToLoginBtn) {
                flipToLoginBtn.addEventListener('click', function() {
                    history.pushState(null, '', '<?php echo $root_url; ?>/login.php');
                    flipper.classList.remove('is-flipped');
                });
            }
        });
    </script>

</body>
</html>
