<?php
// admin/tambah_pengguna.php

// --- PERBAIKAN 1: Tentukan Variabel SEBELUM include header ---
$root_url = "/dev3phd"; // Ganti jika nama folder project Anda berbeda
$page_title = "Tambah Pengguna Baru - dev3phd";
$page_specific_css = $root_url . "/css/tambah_pengguna.css";

// --- PERBAIKAN 2: Sertakan header SETELAH variabel didefinisikan ---
// header.php sekarang akan memuat config, functions, session, dan semua CSS
include_once __DIR__ . '/../includes/header.php';

// --- PERBAIKAN 3: Cek Otorisasi (Fungsi hasRole() sekarang ada di functions.php) ---
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php');
    // 'exit' sudah ada di dalam fungsi redirect()
}

// Cek pesan sukses atau error dari URL
$message = '';
$msg_type = '';
if (isset($_GET['success'])) {
    $message = "User baru berhasil ditambahkan!";
    $msg_type = 'success';
}
if (isset($_GET['error'])) {
    $message = "Gagal menambahkan user: " . htmlspecialchars($_GET['error']);
    $msg_type = 'error';
}
?>

<!-- 
  PERBAIKAN 4: Hapus <title> tag dari sini.
  Judul sudah diatur oleh variabel $page_title di atas.
-->

<div class="page-header">
    <h1>Manajemen Pengguna</h1>
    <p>Buat akun baru untuk pengguna.</p>
</div>

<!-- Typo 'class.' sudah diperbaiki -->
<div class="content-box">
    <div class="content-box-header">
        Formulir Pengguna Baru
    </div>

    <!-- PERBAIKAN: Tambahkan div pembungkus untuk padding -->
    <div style="padding: 1.5rem;">

        <?php if (!empty($message)): ?>
            <!-- PERBAIKAN: Pindahkan form-message ke dalam padding -->
            <div class="form-message <?php echo $msg_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Form action menggunakan $root_url -->
        <form action="<?php echo $root_url; ?>/api/tambah_pengguna_handler.php" method="POST">
            
            <!-- PERBAIKAN: Hapus <br> yang tidak perlu -->

            <div class="form-grid">
                <!-- Kolom Kiri -->
                <div>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="no_hp">No. HP (Opsional)</label>
                        <input type="text" id="no_hp" name="no_hp">
                    </div>
                </div>
                
                <!-- Kolom Kanan -->
                <div>
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="user">User</option>
                            <option value="superuser">Superuser</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                     <div class="form-group">
                        <label for="sub_role">Sub-Role (Opsional)</label>
                        <input type="text" id="sub_role" name="sub_role">
                    </div>
                    <div class="form-group">
                        <label for="provinsi">Provinsi (Opsional)</label>
                        <input type="text" id="provinsi" name="provinsi">
                    </div>
                    <div class="form-group">
                        <label for="kabupaten">Kabupaten (Opsional)</label>
                        <input type="text" id="kabupaten" name="kabupaten">
                    </div>
                </div>
            </div>
            
            <!-- Tombol submit sekarang akan memiliki padding dari wrapper -->
            <div style="margin-top: 1.5rem;">
                <button type="submit" class="btn-submit">Buat Akun</button>
            </div>
        </form>
    </div> <!-- Akhir dari div padding -->
</div>

<?php
// Path untuk footer sudah benar
include_once __DIR__ . '/../includes/footer.php';
?>

