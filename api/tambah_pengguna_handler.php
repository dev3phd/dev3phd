<?php
// admin/tambah_pengguna.php

// Definisikan ROOT URL (Asumsi folder Anda adalah /dev3phd/)
$root_url = "/dev3phd";

// DEFINISIKAN CSS SPESIFIK DI SINI (path root-relative)
$page_specific_css = $root_url . "/css-page/tambah_pengguna.css";

// Path untuk include header
// __DIR__ akan menunjuk ke folder 'admin', jadi '../' akan naik ke folder 'dev3phd'
include_once __DIR__ . '/../includes/header.php';

// Hanya admin dan superuser yang boleh akses
if (!hasRole(['admin', 'superuser'])) {
    // Redirect harus root-relative
    redirect($root_url . '/halaman-utama.php');
    exit; // Pastikan script berhenti setelah redirect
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

<!-- Judul halaman ini akan dimasukkan ke <head> oleh header.php -->
<title>Tambah Pengguna Baru - dev3phd</title>

<div class="page-header">
    <h1>Manajemen Pengguna</h1>
    <p>Buat akun baru untuk pengguna.</p>
</div>

<div class="content-box">
    <div class="content-box-header">
        Formulir Pengguna Baru
    </div>

    <?php if (!empty($message)): ?>
        <div class="form-message <?php echo $msg_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Form action harus root-relative -->
    <form action="<?php echo $root_url; ?>/api/tambah_pengguna_handler.php" method="POST">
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
        
        <div style="margin-top: 1.5rem;">
            <button type="submit" class="btn-submit">Buat Akun</button>
        </div>
    </form>
</div>

<?php
// Perhatikan path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>

