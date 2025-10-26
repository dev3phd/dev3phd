<?php
// admin/payment_tools.php - Halaman untuk Tambah/Edit Metode Pembayaran

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
// Menggunakan CSS yang sama dengan manajemen_tools untuk konsistensi
$page_specific_css = $root_url . "/css/manajemen_tools.css";
$page_title = "Manajemen Metode Pembayaran - dev3phd"; 

// Muat header (termasuk config & functions)
include_once __DIR__ . '/../includes/header.php';

// --- 2. OTORISASI ---
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php');
}

// --- 3. PESAN STATUS ---
$message = '';
$msg_type = '';
if (isset($_GET['success'])) {
    $message = htmlspecialchars($_GET['success']);
    $msg_type = 'success';
}
if (isset($_GET['error'])) {
    $message = htmlspecialchars($_GET['error']);
    $msg_type = 'error';
}

// --- 4. LOGIKA UNTUK MODE EDIT ---
// Inisialisasi data default
$is_edit_mode = false;
$edit_account = [
    'id' => null,
    'account_name' => '',
    'account_number' => '',
    'bank_or_provider' => '',
    'account_type' => 'BANK', // Default
    'is_active' => 1,
    'is_default' => 0,
    'payment_notes' => '' // Kolom baru ditambahkan
];

// Asumsi $conn sudah tersedia dari includes/header.php
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) && isset($conn)) {
    $edit_id = (int)$_GET['id'];
    
    // Ambil data akun yang spesifik untuk diedit (termasuk payment_notes)
    $sql_edit = "SELECT id, account_name, account_number, bank_or_provider, account_type, is_active, is_default, payment_notes 
                 FROM payment_accounts 
                 WHERE id = ? LIMIT 1";
    $stmt_edit = $conn->prepare($sql_edit);

    if ($stmt_edit) {
        $stmt_edit->bind_param('i', $edit_id);
        $stmt_edit->execute();
        $result_edit = $stmt_edit->get_result();
        $fetched_account = $result_edit->fetch_assoc();
        $stmt_edit->close();

        if ($fetched_account) {
            $is_edit_mode = true;
            $edit_account = $fetched_account;
        } else {
            // Akun tidak ditemukan, redirect ke halaman daftar
            redirect($root_url . '/admin/daftar_payment.php?error=' . urlencode('Akun tidak ditemukan.'));
        }
    }
}
?>

<!-- === CSS KUSTOM UNTUK 2 KOLOM === -->
<style>
.form-grid-2-col {
    display: grid;
    grid-template-columns: 1fr; /* Default 1 kolom */
    gap: 1.5rem;
}
/* Terapkan 2 kolom di layar yang lebih besar */
@media (min-width: 768px) {
    .form-grid-2-col {
        grid-template-columns: 1fr 1fr; /* 2 kolom sama besar */
    }
}
.full-width-buttons {
    margin-top: 1.5rem;
}
/* Style untuk input color picker */
input[type="color"] {
    width: 100%;
    height: 50px;
    padding: 5px;
    border: 2px solid var(--border-color);
    box-shadow: 2px 2px 0px 0px var(--text-secondary);
    box-sizing: border-box;
    cursor: pointer;
}
</style>
<!-- === AKHIR CSS KUSTOM === -->

<div class="page-header">
    <h1><?php echo $is_edit_mode ? 'Edit Metode Pembayaran' : 'Tambah Metode Pembayaran'; ?></h1>
    <p><?php echo $is_edit_mode ? 'Ubah detail akun pembayaran.' : 'Tambahkan akun pembayaran baru (Bank/Ewallet).'; ?></p>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH/EDIT -->
<div class="content-box">
    <div class="content-box-header">
        Form Akun Pembayaran
    </div>
    
    <div style="padding: 1.5rem;">
        <form action="<?php echo $root_url; ?>/api/payment_tools_api.php" method="POST">
            
            <?php if ($is_edit_mode): ?>
                <input type="hidden" name="account_id" value="<?php echo (int)$edit_account['id']; ?>">
                <input type="hidden" name="action" value="update">
            <?php else: ?>
                <input type="hidden" name="action" value="create">
            <?php endif; ?>
            
            <div class="form-grid-2-col">
                <!-- === KOLOM KIRI === -->
                <div>
                    <div class="form-group">
                        <label for="account_name">Nama Akun (Atas Nama)</label>
                        <input type="text" id="account_name" name="account_name" required value="<?php echo htmlspecialchars($edit_account['account_name']); ?>" placeholder="Cth: Yunzhi Dev">
                    </div>

                    <div class="form-group">
                        <label for="bank_or_provider">Bank atau Provider</label>
                        <input type="text" id="bank_or_provider" name="bank_or_provider" required value="<?php echo htmlspecialchars($edit_account['bank_or_provider']); ?>" placeholder="Cth: BCA, DANA, GOPAY">
                    </div>

                    <div class="form-group">
                        <label for="account_type">Tipe Akun</label>
                        <select id="account_type" name="account_type" required>
                            <option value="BANK" <?php echo ($edit_account['account_type'] === 'BANK') ? 'selected' : ''; ?>>BANK</option>
                            <option value="EWALLET" <?php echo ($edit_account['account_type'] === 'EWALLET') ? 'selected' : ''; ?>>EWALLET</option>
                            <option value="QRIS" <?php echo ($edit_account['account_type'] === 'QRIS') ? 'selected' : ''; ?>>QRIS</option>
                        </select>
                    </div>
                </div>

                <!-- === KOLOM KANAN === -->
                <div>
                    <div class="form-group">
                        <label for="account_number">Nomor Akun (No. Rek / No. HP)</label>
                        <input type="text" id="account_number" name="account_number" required value="<?php echo htmlspecialchars($edit_account['account_number']); ?>" placeholder="Cth: 123456789 atau 0812...">
                    </div>

                    <div class="form-group">
                        <label for="is_active">Status</label>
                        <select id="is_active" name="is_active" required>
                            <option value="1" <?php echo ($edit_account['is_active'] == 1) ? 'selected' : ''; ?>>Aktif (Tampilkan)</option>
                            <option value="0" <?php echo ($edit_account['is_active'] == 0) ? 'selected' : ''; ?>>Nonaktif (Sembunyikan)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="is_default">Jadikan Default?</label>
                        <select id="is_default" name="is_default" required>
                            <option value="0" <?php echo ($edit_account['is_default'] == 0) ? 'selected' : ''; ?>>Tidak</option>
                            <option value="1" <?php echo ($edit_account['is_default'] == 1) ? 'selected' : ''; ?>>Ya</option>
                        </select>
                    </div>
                    
                    <!-- === BARU: Field Keterangan === -->
                    <div class="form-group">
                        <label for="payment_notes">Keterangan (Opsional)</label>
                        <input type="text" id="payment_notes" name="payment_notes" value="<?php echo htmlspecialchars($edit_account['payment_notes'] ?? ''); ?>" placeholder="Cth: +PPN 11% atau Biaya Admin 1000">
                    </div>
                </div>
            </div> <!-- /end .form-grid-2-col -->

            <div class="full-width-buttons"> 
                <button type="submit" class="btn-submit">
                    <?php echo $is_edit_mode ? 'Simpan Perubahan' : 'Simpan Akun Baru'; ?>
                </button>
                <?php if ($is_edit_mode): ?>
                    <!-- Mengarahkan kembali ke daftar setelah batal edit -->
                    <a href="<?php echo $root_url; ?>/admin/daftar_payment.php" class="btn-cancel">Batal Edit</a>
                <?php endif; ?>
                <!-- Link ke halaman daftar -->
                <a href="<?php echo $root_url; ?>/admin/daftar_payment.php" class="btn-cancel">Lihat Daftar</a>
            </div>
        </form>
    </div>
</div>

<?php
// Path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>

