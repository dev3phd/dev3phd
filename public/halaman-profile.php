<?php
// public/halaman-profile.php
// Halaman untuk menampilkan dan mengelola data profil klien, termasuk informasi rekening.

// --- 1. SESSION & INIT ---
$root_url = "/dev3phd"; 
$page_title = "Profil Akun Klien";
// Asumsikan kita memuat file header standar
// JALUR DIPERBAIKI UNTUK DARI DALAM FOLDER /public/
require_once __DIR__ . '/../includes/header.php'; 

// Cek apakah user sudah login, jika belum, redirect ke halaman login
if (!isLoggedIn()) {
    header("Location: {$root_url}/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$current_user_id = (int)($_SESSION['user']['user_id'] ?? 0);
$user_data = [];
$error_message = null;

// --- 2. AMBIL DATA USER DARI DATABASE ---
if ($current_user_id > 0 && $conn) {
    // Ambil semua data profil, termasuk kolom baru untuk rekening
    // Catatan: Asumsikan kolom 'bank_name' dan 'bank_account_number' sudah ada di tabel users
    $stmt = $conn->prepare("SELECT username, email, role, sub_role, no_hp, limit_tools, bank_name, bank_account_number, tanggal_dibuat FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $user_data = $row;
        } else {
            $error_message = "Data pengguna tidak ditemukan.";
        }
        $stmt->close();
    } else {
        $error_message = "Kesalahan koneksi database saat mengambil data pengguna.";
    }
} else {
    $error_message = "ID pengguna tidak valid.";
}
?>

<style>
/* --- GAYA UNTUK HALAMAN PROFIL --- */

.profile-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 1rem;
}

.profile-card {
    background: var(--content-bg);
    border: 3px solid var(--border-color);
    box-shadow: 8px 8px 0px 0px var(--border-color);
    padding: 2rem;
    margin-bottom: 2rem;
}

.profile-card-header {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    border-bottom: 2px dashed var(--border-color);
    padding-bottom: 1.5rem;
    margin-bottom: 1.5rem;
}

.profile-icon {
    font-size: 3rem;
    padding: 0.5rem 1rem;
    border: 2px solid var(--accent-blue);
    background: #F0F9FF;
    color: var(--accent-blue);
    box-shadow: 2px 2px 0px 0px var(--accent-blue);
}

.profile-header-text h2 {
    font-size: 2.5rem;
    color: var(--text-color);
    margin: 0;
}
.profile-header-text p {
    font-size: 1.3rem;
    color: var(--accent-brown);
    margin: 0.25rem 0 0;
}

/* Data Grid */
.profile-data-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
}
@media (min-width: 600px) {
    .profile-data-grid {
        grid-template-columns: 1fr 1fr;
    }
}

.data-item {
    padding: 0.75rem 0;
    border-bottom: 1px dotted #CCC;
}
.data-item-label {
    display: block;
    font-size: 1.2rem;
    color: var(--text-secondary);
    margin-bottom: 0.25rem;
}
.data-item-value {
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--text-color);
}

/* Bagian Rekening (Aksen Hijau) */
.bank-section-header {
    font-size: 2rem;
    color: var(--accent-green);
    border-bottom: 2px dashed var(--accent-green);
    padding-bottom: 0.5rem;
    margin: 2rem 0 1.5rem;
}

.bank-detail-box {
    border: 2px solid var(--accent-green);
    background: #EBFDEF; /* Background hijau muda */
    padding: 1.5rem;
    box-shadow: 4px 4px 0px 0px var(--accent-green);
}
.bank-detail-box .data-item {
    border-bottom: none;
    padding: 0.5rem 0;
}
.bank-detail-box .data-item-value {
    color: var(--accent-green);
}

/* Tombol Edit */
.edit-profile-action {
    text-align: right;
    margin-top: 2rem;
}
</style>

<div class="page-header">
    <h1>Profil Akun Saya</h1>
    <p>Kelola informasi akun dan detail rekening Anda.</p>
</div>

<div class="profile-container">

    <?php if ($error_message): ?>
        <div class="content-box">
            <div class="content-box-header error">Error</div>
            <div style="padding: 1.5rem;">
                <p><?php echo $error_message; ?></p>
            </div>
        </div>
    <?php else: ?>

    <div class="profile-card">
        
        <div class="profile-card-header">
            <span class="profile-icon">👤</span>
            <div class="profile-header-text">
                <h2><?php echo htmlspecialchars($user_data['username'] ?? 'Nama Pengguna'); ?></h2>
                <p>Member Sejak: <?php echo date('d M Y', strtotime($user_data['tanggal_dibuat'] ?? 'now')); ?></p>
            </div>
        </div>

        <h3 class="bank-section-header" style="color: var(--accent-brown); border-color: var(--accent-brown);">Data Diri</h3>
        <div class="profile-data-grid">
            
            <div class="data-item">
                <span class="data-item-label">Email</span>
                <span class="data-item-value"><?php echo htmlspecialchars($user_data['email'] ?? '-'); ?></span>
            </div>
            
            <div class="data-item">
                <span class="data-item-label">Nomor HP</span>
                <span class="data-item-value"><?php echo htmlspecialchars($user_data['no_hp'] ?? '-'); ?></span>
            </div>
            
            <div class="data-item">
                <span class="data-item-label">Peran (Role)</span>
                <span class="data-item-value" style="color: var(--accent-red);"><?php echo htmlspecialchars($user_data['role'] ?? '-'); ?></span>
            </div>
            
            <div class="data-item">
                <span class="data-item-label">Limit Tools Tersisa</span>
                <span class="data-item-value" style="color: var(--accent-green);"><?php echo number_format($user_data['limit_tools'] ?? 0); ?>x</span>
            </div>
        </div>

        <h3 class="bank-section-header">Rekening Terhubung (Untuk Refund/Verifikasi)</h3>
        
        <div class="bank-detail-box">
            <?php 
            $bank_name = $user_data['bank_name'] ?? '-';
            $bank_number = $user_data['bank_account_number'] ?? '-';
            ?>

            <?php if ($bank_number !== '-'): ?>
                <div class="data-item">
                    <span class="data-item-label">Nama Bank</span>
                    <span class="data-item-value"><?php echo htmlspecialchars($bank_name); ?></span>
                </div>
                <div class="data-item">
                    <span class="data-item-label">Nomor Rekening</span>
                    <span class="data-item-value" id="bank-acc-num"><?php echo htmlspecialchars($bank_number); ?></span>
                </div>
                <div class="data-item">
                    <span class="data-item-label">Status</span>
                    <span class="data-item-value">Terdaftar & Aktif</span>
                </div>
            <?php else: ?>
                <p style="font-size: 1.3rem; color: var(--accent-red); text-align: center;">
                    Anda belum mendaftarkan nomor rekening. Silakan lengkapi untuk memudahkan proses refund.
                </p>
            <?php endif; ?>
        </div>

        <div class="edit-profile-action">
            <!-- TAUTAN DIPERBARUI KE JALUR API -->
            <a href="<?php echo $root_url; ?>/api/edit-profile.php" class="btn-launch">Ubah Profil & Rekening</a>
        </div>
    </div>
    
    <?php endif; ?>

</div>

<?php
// JALUR DIPERBAIKI UNTUK DARI DALAM FOLDER /public/
include_once __DIR__ . '/../includes/footer.php'; 
?>
