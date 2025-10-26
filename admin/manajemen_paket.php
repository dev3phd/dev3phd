<?php
// admin/manajemen_paket.php - Halaman untuk Tambah/Edit Paket Limit

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
// Menggunakan CSS yang sama dengan manajemen_tools untuk gaya yang konsisten
$page_specific_css = $root_url . "/css/manajemen_tools.css";
$page_title = "Manajemen Paket - dev3phd"; 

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
$edit_package = [
    'name' => '', 
    'limit_amount' => 100, 
    'price' => 10000, 
    'description' => '', 
    'color_hex' => '#4C7F2F', 
    'tag_text' => 'Populer', 
    'is_active' => 1, 
    'sort_order' => 0
];

// Asumsi $conn sudah tersedia dari includes/header.php
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) && isset($conn)) {
    $edit_id = (int)$_GET['id'];
    
    // Ambil data paket yang spesifik untuk diedit
    $sql_edit = "SELECT id, name, limit_amount, price, description, color_hex, tag_text, is_active, sort_order 
                 FROM limit_packages 
                 WHERE id = ? 
                 LIMIT 1";
    $stmt_edit = $conn->prepare($sql_edit);

    if ($stmt_edit) {
        $stmt_edit->bind_param('i', $edit_id);
        $stmt_edit->execute();
        $result_edit = $stmt_edit->get_result();
        $fetched_package = $result_edit->fetch_assoc();
        $stmt_edit->close();

        if ($fetched_package) {
            $is_edit_mode = true;
            $edit_package = $fetched_package;
        } else {
            // Paket tidak ditemukan, redirect kembali ke halaman daftar
            redirect($root_url . '/admin/daftar-paket.php?error=' . urlencode('Paket tidak ditemukan.'));
        }
    }
}
?>

<!-- === CSS KUSTOM UNTUK GRID 2-KOLOM === -->
<style>
.form-grid-columns {
    display: grid;
    /* Buat 2 kolom dengan lebar yang sama */
    grid-template-columns: repeat(2, 1fr); 
    /* Beri jarak antar elemen */
    gap: 1.5rem; 
}

/* Untuk field yang ingin dibuat lebar penuh (seperti textarea) */
.form-group.full-width {
    grid-column: 1 / -1; /* Span dari kolom 1 sampai terakhir */
}

/* Saat di layar kecil (mobile), buat jadi 1 kolom lagi */
@media (max-width: 768px) {
    .form-grid-columns {
        grid-template-columns: 1fr;
    }
}
</style>
<!-- === AKHIR CSS KUSTOM === -->


<div class="page-header">
    <h1><?php echo $is_edit_mode ? 'Edit Paket Limit' : 'Tambah Paket Baru'; ?></h1>
    <p><?php echo $is_edit_mode ? 'Ubah detail paket yang dipilih.' : 'Tambahkan paket baru untuk dijual.'; ?></p>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH/EDIT PAKET -->
<div class="content-box">
    <div class="content-box-header">
        Form Paket Limit
    </div>
    
    <div style="padding: 1.5rem;">
        <!-- Handler menunjuk ke file di Canvas Anda (api/manajemen_paket_handler.php) -->
        <form action="<?php echo $root_url; ?>/api/manajemen_paket_handler.php" method="POST">
            
            <?php if ($is_edit_mode): ?>
                <input type="hidden" name="package_id" value="<?php echo (int)$edit_package['id']; ?>">
                <input type="hidden" name="action" value="update">
            <?php else: ?>
                <input type="hidden" name="action" value="create">
            <?php endif; ?>
            
            <!-- === MULAI GRID FORM === -->
            <div class="form-grid-columns">

                <div class="form-group">
                    <label for="name">Nama Paket (e.g., Paket Hemat)</label>
                    <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($edit_package['name']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="tag_text">Teks Tag (e.g., Best Value, Populer)</label>
                    <input type="text" id="tag_text" name="tag_text" required value="<?php echo htmlspecialchars($edit_package['tag_text']); ?>">
                </div>

                <div class="form-group">
                    <label for="limit_amount">Jumlah Limit (Gunakan -1 untuk Unlimited)</label>
                    <input type="number" id="limit_amount" name="limit_amount" required value="<?php echo (int)$edit_package['limit_amount']; ?>">
                </div>

                <div class="form-group">
                    <label for="price">Harga (e.g., 20000 untuk Rp 20.000)</label>
                    <input type="number" id="price" name="price" required value="<?php echo (int)$edit_package['price']; ?>">
                </div>
                
                <div class="form-group">
                    <label for="color_hex">Warna Hex (e.g., #4C7F2F)</label>
                    <input type="text" id="color_hex" name="color_hex" required value="<?php echo htmlspecialchars($edit_package['color_hex']); ?>">
                </div>

                <div class="form-group">
                    <label for="sort_order">Urutan Tampil (Angka kecil tampil dulu)</label>
                    <input type="number" id="sort_order" name="sort_order" required value="<?php echo (int)$edit_package['sort_order']; ?>">
                </div>

                <!-- Field ini dibuat lebar penuh -->
                <div class="form-group full-width">
                    <label for="description">Deskripsi Singkat</label>
                    <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($edit_package['description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="is_active">Status Aktif (Tampilkan di halaman pembelian?)</label>
                    <select id="is_active" name="is_active" required>
                        <!-- Menggunakan 1 dan 0 untuk TINYINT -->
                        <option value="1" <?php echo ($edit_package['is_active'] == 1) ? 'selected' : ''; ?>>Aktif (Tampilkan)</option>
                        <option value="0" <?php echo ($edit_package['is_active'] == 0) ? 'selected' : ''; ?>>Nonaktif (Sembunyikan)</option>
                    </select>
                </div>

            </div>
            <!-- === AKHIR GRID FORM === -->


            <div style="margin-top: 1.5rem;"> <!-- Beri jarak dari grid ke tombol -->
                <button type="submit" class="btn-submit">
                    <?php echo $is_edit_mode ? 'Simpan Perubahan' : 'Simpan Paket Baru'; ?>
                </button>
                <?php if ($is_edit_mode): ?>
                    <!-- Asumsi Anda akan membuat daftar-paket.php -->
                    <a href="<?php echo $root_url; ?>/admin/daftar-paket.php" class="btn-cancel">Batal Edit</a>
                <?php endif; ?>
                <a href="<?php echo $root_url; ?>/admin/daftar-paket.php" class="btn-cancel">Lihat Daftar Paket</a>
            </div>
        </form>
    </div>
</div>

<?php
// Path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>

