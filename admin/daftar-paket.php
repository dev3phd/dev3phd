<?php
// admin/daftar-paket.php - Halaman untuk Melihat Semua Paket Limit

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
// Menggunakan CSS yang sama dengan manajemen_tools untuk gaya form yang konsisten
$page_specific_css = $root_url . "/css/manajemen_tools.css";
// Kita akan tambahkan style kustom untuk tabel di bawah
$page_title = "Daftar Paket - dev3phd"; 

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

// --- 4. AMBIL SEMUA PAKET DARI DB ---
$all_packages = [];
// Asumsi $conn sudah tersedia dari includes/header.php
if (isset($conn)) {
    $sql_fetch = "SELECT id, name, limit_amount, price, tag_text, is_active, sort_order 
                  FROM limit_packages 
                  ORDER BY sort_order ASC, name ASC";
    $result_fetch = $conn->query($sql_fetch);

    if ($result_fetch) {
        $all_packages = $result_fetch->fetch_all(MYSQLI_ASSOC);
    } else {
        // Tampilkan error jika query gagal
        $message = 'Gagal mengambil data paket dari database: ' . $conn->error;
        $msg_type = 'error';
    }
}
?>

<!-- === CSS KUSTOM UNTUK TABEL === -->
<style>
.admin-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
    /* Gunakan font-family dari body jika ada */
    font-family: var(--font-body, 'VT323', monospace); 
}
.admin-table th, .admin-table td {
    border: 2px solid var(--border-color, #e0e0e0);
    padding: 0.75rem 1rem;
    text-align: left;
    font-size: 1.2rem;
    vertical-align: middle;
}
.admin-table th {
    background-color: var(--content-bg-dark, #f4f4f4);
    color: var(--text-color, #333);
}
.admin-table tr:nth-child(even) {
    background-color: var(--content-bg, #fff);
}
.admin-table tr:nth-child(odd) {
    background-color: var(--bg-color, #f9f9f9);
}
.admin-table .col-aksi {
    width: 200px;
    text-align: center;
}
.admin-table .col-status {
    width: 120px;
    text-align: center;
}
.admin-table .col-harga, .admin-table .col-limit, .admin-table .col-order {
    width: 100px;
    text-align: right;
}

/* Badge untuk status */
.status-badge {
    padding: 0.3rem 0.6rem;
    border-radius: 4px;
    font-weight: bold;
    font-size: 1rem;
    border: 2px solid;
}
.status-badge.active {
    background-color: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
}
.status-badge.inactive {
    background-color: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

/* Tombol Aksi (Edit/Hapus) */
.btn-aksi {
    display: inline-block;
    padding: 0.5rem 0.8rem;
    margin: 0 0.2rem;
    font-size: 1.1rem;
    font-weight: bold;
    text-decoration: none;
    color: #fff;
    border: 2px solid var(--border-color, #333);
    box-shadow: 2px 2px 0px 0px var(--border-color, #333);
    text-align: center;
    cursor: pointer;
    /* Samakan font */
    font-family: var(--font-body, 'VT323', monospace); 
}
.btn-aksi.edit {
    background-color: var(--accent-blue, #3498db);
}
.btn-aksi.delete {
    background-color: var(--accent-red, #e74c3c);
    color: #fff;
    border-radius: 0;
}
.btn-aksi:hover {
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0px 0px var(--border-color, #333);
}
.form-delete {
    display: inline-block;
    margin: 0;
}
</style>
<!-- === AKHIR CSS KUSTOM === -->

<div class="page-header">
    <h1>Daftar Paket Limit</h1>
    <p>Kelola semua paket pembelian limit yang tersedia di website.</p>
    <!-- Tombol Tambah Baru (Mengarah ke file di Canvas Anda) -->
    <a href="<?php echo $root_url; ?>/admin/manajemen_paket.php" class="btn-submit" style="text-decoration: none; display: inline-block; margin-top: 1rem;">
        + Tambah Paket Baru
    </a>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- DAFTAR PAKET DALAM BENTUK TABEL -->
<div class="content-box">
    <div class="content-box-header">
        Semua Paket (<?php echo count($all_packages); ?>)
    </div>
    
    <div style="padding: 1.5rem; overflow-x: auto;"> <!-- overflow-x untuk responsif di tabel kecil -->
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nama Paket</th>
                    <th class="col-limit">Limit</th>
                    <th class="col-harga">Harga (IDR)</th>
                    <th>Tag</th>
                    <th class="col-status">Status</th>
                    <th class="col-order">Urutan</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($all_packages)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Belum ada paket yang ditambahkan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($all_packages as $pkg): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($pkg['name']); ?></strong></td>
                            <td class="col-limit">
                                <?php echo ($pkg['limit_amount'] == -1) ? 'Unlimited' : number_format($pkg['limit_amount']); ?>
                            </td>
                            <td class="col-harga">
                                <?php echo number_format($pkg['price']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($pkg['tag_text']); ?></td>
                            <td class="col-status">
                                <?php if ($pkg['is_active'] == 1): ?>
                                    <span class="status-badge active">Aktif</span>
                                <?php else: ?>
                                    <span class="status-badge inactive">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="col-order"><?php echo (int)$pkg['sort_order']; ?></td>
                            <td class="col-aksi">
                                <!-- Tombol Edit (Link ke file di Canvas Anda) -->
                                <a href="<?php echo $root_url; ?>/admin/manajemen_paket.php?action=edit&id=<?php echo $pkg['id']; ?>" class="btn-aksi edit">Edit</a>
                                
                                <!-- Tombol Hapus (Form ke API Anda) -->
                                <form action="<?php echo $root_url; ?>/api/manajemen_paket_handler.php" method="POST" class="form-delete">
                                    <input type="hidden" name="package_id" value="<?php echo $pkg['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    
                                    <!-- 
                                        PENTING: Sesuai aturan, kita tidak menggunakan 'confirm()'.
                                        Admin harus sadar saat mengklik tombol ini.
                                        Jika perlu konfirmasi, Anda harus membuat modal kustom.
                                    -->
                                    <button type="submit" class="btn-aksi delete">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>
