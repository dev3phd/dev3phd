<?php
// includes/header.php
ob_start();
session_start();

// --- PERBAIKAN: Definisikan Root URL di satu tempat ---
// Ganti "/dev3phd" jika nama folder project Anda berbeda di htdocs
$root_url = "/dev3phd"; 

// --- PENTING: Muat file-file inti ---
// 1. Koneksi Database ($conn)
require_once __DIR__ . '/../config.php'; // BENAR: (includes/../config.php)
// 2. Helper Functions (isLoggedIn(), hasRole(), redirect())
require_once __DIR__ . '/functions.php'; // PERBAIKAN: (includes/functions.php)

// --- Keamanan: Cek Login ---
// PERBAIKAN: Hanya redirect jika BELUM login DAN halaman ini BUKAN halaman publik
// (Logika ini sudah benar)
if (!isLoggedIn() && !isset($is_public_page)) {
    redirect($root_url . '/login.php?error=3'); // error=3 (belum login)
    exit;
}

// Ambil info user dari session
$current_user = $_SESSION['user'] ?? [];
$current_username = htmlspecialchars($current_user['username'] ?? 'User');
$current_role = $current_user['role'] ?? 'user';
// PERBAIKAN KRITIS: Session key Anda adalah 'user_id', bukan 'id'
$current_user_id = (int)($current_user['user_id'] ?? 0); 

// --- BARU: Lacak Kunjungan User ---
// Increment visit_count di database setiap kali header dimuat
// (Hanya berjalan jika user sudah login dan ID ditemukan)
if ($current_user_id > 0 && $conn) {
    $stmt_visit = $conn->prepare("UPDATE users SET visit_count = visit_count + 1 WHERE id = ?");
    if ($stmt_visit) {
        $stmt_visit->bind_param("i", $current_user_id);
        $stmt_visit->execute();
        $stmt_visit->close();
    }
}

// Tangkap judul halaman dari file yang memanggil (jika ada)
$page_title_output = $page_title ?? 'dev3phd';

// --- BARU: Ambil Gambar Header Sidebar ---
// Path default jika tidak ada gambar di DB
$sidebar_header_image_url = $root_url . '/upload/foto-df/default-sidebar-header.jpg'; 
$current_time_header = date('Y-m-d H:i:s');

if (isset($conn)) {
    // Cari gambar dengan jenis_post 'sidebar_header'
    $sql_header_img = "SELECT link_gambar FROM post 
                       WHERE jenis_post = 'sidebar_header' 
                       AND status = 'active'
                       AND (tanggal_expired IS NULL OR tanggal_expired > ?)
                       ORDER BY tanggal_diupload DESC 
                       LIMIT 1";
    
    $stmt_header_img = $conn->prepare($sql_header_img);
    
    if ($stmt_header_img) {
        $stmt_header_img->bind_param("s", $current_time_header);
        $stmt_header_img->execute();
        $result_header_img = $stmt_header_img->get_result();

        if ($result_header_img->num_rows > 0) {
            $post_header = $result_header_img->fetch_assoc();
            // Asumsi link_gambar sudah absolut (cth: /dev3phd/upload/...)
            $sidebar_header_image_url = $post_header['link_gambar']; 
        }
        $stmt_header_img->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title_output; ?></title>
    
    <!-- Muat Google Font VT323 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=VT323&display=swap" rel="stylesheet">
    
    <!-- Muat CSS Utama (Tema Pixel & Layout) -->
    <link rel="stylesheet" href="<?php echo $root_url; ?>/css/style.css">
    <!-- Muat CSS Global Modal -->
    <link rel="stylesheet" href="<?php echo $root_url; ?>/css/global_modal.css">
    
    <!-- Muat CSS Khusus Halaman (jika didefinisikan) -->
    <?php if (isset($page_specific_css)): ?>
        <link rel="stylesheet" href="<?php echo $page_specific_css; ?>">
    <?php endif; ?>

    <!-- CSS BARU UNTUK TAMPILAN LOGIN/LOGOUT (Tugas 1: Tampilan Rapi) -->
    <style>
        /* --- PERUBAHAN CSS UNTUK HEADER BERGAMBAR --- */
        .sidebar-header {
            /* Terapkan gambar latar */
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative; /* Diperlukan untuk overlay */
            border-bottom: 2px solid var(--border-color); /* Jaga konsistensi */
        }
        .sidebar-header a {
            display: block;
            padding: 2.5rem 1.5rem; /* Beri padding lebih agar tinggi */
            font-size: 2.5rem;
            font-weight: bold;
            color: white; /* Teks putih agar kontras */
            text-decoration: none;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.7); /* Bayangan agar terbaca */
            position: relative;
            z-index: 2;
            text-align: center;
        }
        /* Overlay gelap agar teks selalu mudah dibaca */
        .sidebar-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.4); /* Overlay gelap 40% */
            z-index: 1;
        }
        /* --- AKHIR PERUBAHAN CSS HEADER --- */

        .sidebar-login-prompt {
            padding: 1.5rem 1rem;
            text-align: center;
            border-bottom: 2px solid var(--border-color);
        }
        .sidebar-login-prompt p {
            font-size: 1.2rem;
            color: var(--text-secondary);
            margin-top: 0.75rem;
            margin-bottom: 0;
        }
        .btn-login {
            /* Ambil style dari .btn-launch */
            display: inline-block;
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 1.5rem;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
            color: var(--text-color);
            background: var(--accent-green);
            border: 2px solid var(--border-color);
            box-shadow: 4px 4px 0px 0px var(--border-color);
            transition: all 0.1s ease;
        }
        .btn-login:hover {
            background-color: #6bc961; /* sedikit lebih terang */
            box-shadow: 2px 2px 0px 0px var(--border-color);
            transform: translate(2px, 2px);
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- PERUBAHAN: Menambahkan style background-image inline -->
            <div class="sidebar-header" style="background-image: url('<?php echo $sidebar_header_image_url; ?>');">
                <a href="<?php echo $root_url; ?>/halaman-utama.php">dev3phd</a>
            </div>
            
            <!-- === PERUBAHAN UTAMA (Tugas 2: Login/Logout) === -->
            <?php if (isLoggedIn()): ?>
                <!-- TAMPILAN JIKA SUDAH LOGIN -->
                <div class="sidebar-user">
                    <div class="profile-pic">
                        <!-- Inisial huruf pertama dari username -->
                        <span><?php echo strtoupper(substr($current_username, 0, 1)); ?></span>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?php echo $current_username; ?></span>
                        <span class="user-role"><?php echo $current_role; ?></span>
                        <!-- PERBAIKAN: Tombol Logout pindah ke sini -->
                        <a href="<?php echo $root_url; ?>/logout.php" class="user-logout-link">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <!-- TAMPILAN JIKA BELUM LOGIN (PUBLIK) -->
                <div class="sidebar-login-prompt">
                    <a href="<?php echo $root_url; ?>/login.php" class="btn-login">Login</a>
                    <p>Login untuk fitur & limit lebih!</p>
                </div>
            <?php endif; ?>
            <!-- === AKHIR PERUBAHAN === -->


            <nav class="sidebar-nav">
                <ul>
                    <!-- (Logika 'active' bisa ditambahkan nanti) -->
                    <!-- PERBAIKAN: Link ke free-area.php (atau dashboard-klien.php) -->
                    <li><a href="<?php echo $root_url; ?>/free-area.php">Alat/Tools</a></li>
                    <li><a href="<?php echo $root_url; ?>/halaman-statistik.php">Statisik</a></li>
                    <li><a href="<?php echo $root_url; ?>/public/store/beli_limit.php">Beli Limit</a></li>
                    <li><a href="<?php echo $root_url; ?>/public/riwayat_transaksi.php">Riwayat Transaksi</a></li>
                    
                    
                    <!-- Menu Khusus Admin/Superuser (Hanya tampil jika login DAN role-nya pas) -->
                    <?php if (isLoggedIn() && hasRole(['admin', 'superuser'])): ?>
                        <li class="nav-separator">Tools Menu</li>
                        <li><a href="<?php echo $root_url; ?>/halaman-tools.php">Tools Saya</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/manajemen_tools.php">Manajemen Tools</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/daftar-tools.php">Edit Tools</a></li>
                        <li class="nav-separator">Media Menu</li>
                        <li><a href="<?php echo $root_url; ?>/admin/daftar_transaksi.php">Data Transaksi</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/tambah_postingan.php">Tambah Postingan</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/manajemen_postingan.php">Manajemen Postingan</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/manajemen_paket.php">Manajemen Paket</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/daftar-paket.php">Edit Paket</a></li>
                        <li class="nav-separator">Pengguna Menu</li>
                        <li><a href="<?php echo $root_url; ?>/admin/tambah_pengguna.php">Tambah Pengguna</a></li>
                        <li><a href="<?php echo $root_url; ?>/admin/tambah_limits.php">Tambah Limit</a></li>
                        <li class="nav-separator">Pengguna Menu</li>
                        <li><a href="<?php echo $root_url; ?>/admin/payment_tools.php">Pembayaran</a></li>
                        <li><a href="<?php echo $root_url; ?>/public/halaman-profile.php">Profile</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            
            <!-- PERBAIKAN: Footer dikosongkan -->
            <div class="sidebar-footer">
                <!-- Tombol logout dipindah ke atas -->
            </div>
        </aside>
        
        <!-- Konten Utama -->
        <main class="main-content">
            <!-- Konten halaman akan dimuat di sini -->

<!-- === GLOBAL MODAL NOTIFICATION (HARUS ADA DI BODY) === -->
<?php require_once __DIR__ . '/../template/modal_notif.php'; ?>

<!-- === GLOBAL JAVASCRIPT NOTIFICATION HANDLER === -->
<script>
/**
 * Fungsi global untuk menampilkan Pop-up Notifikasi Modal.
 * Dipanggil setelah aksi AJAX (Sukses/Gagal).
 * @param {string} type - 'success' atau 'error'.
 *m * @param {string} message - Pesan yang akan ditampilkan.
 * @param {function} [onClose] - Fungsi yang dipanggil saat modal ditutup.
 */
window.showModalNotif = function(type, message, onClose = null) {
    const overlay = document.getElementById('global-modal-overlay');
    const box = overlay.querySelector('.modal-box');
    const icon = document.getElementById('modal-icon');
    const msg = document.getElementById('modal-message');
    const closeBtn = document.getElementById('modal-close-btn');

    // Reset kelas
    box.className = 'modal-box';
    
    // Atur tipe dan ikon
    box.classList.add(type);
    // Menggunakan simbol Unicode untuk ikon Centang dan X
    icon.innerHTML = (type === 'success') ? '&#10003;' : '&#10007;'; 
    msg.textContent = message;
    
    // Tampilkan modal
    overlay.classList.add('is-visible');

    // Kloning tombol untuk menghapus listener lama (agar callback tidak menumpuk)
    const newCloseBtn = closeBtn.cloneNode(true);
    closeBtn.parentNode.replaceChild(newCloseBtn, closeBtn);

    // Tambah listener baru
    newCloseBtn.addEventListener('click', function handler() {
        overlay.classList.remove('is-visible');
        // Panggil callback jika ada
        if (onClose && typeof onClose === 'function') {
            onClose();
        }
    });

    // Tutup modal jika overlay di-klik
    overlay.addEventListener('click', function overlayHandler(e) {
        if (e.target === overlay) {
            newCloseBtn.click();
            overlay.removeEventListener('click', overlayHandler);
        }
    });
};
</script>

