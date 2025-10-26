<?php
// admin/daftar_payment.php - Halaman untuk Melihat & Menghapus Metode Pembayaran

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
// Kita gunakan CSS yang sama dengan manajemen_tools untuk konsistensi
$page_specific_css = $root_url . "/css/manajemen_tools.css";
$page_title = "Daftar Metode Pembayaran - dev3phd"; 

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

// --- 4. AMBIL SEMUA DATA AKUN ---
global $conn;
$payment_accounts = [];
try {
    // Ambil semua akun, urutkan berdasarkan tipe
    $sql = "SELECT id, account_name, account_number, bank_or_provider, account_type, is_active, is_default, payment_notes
            FROM payment_accounts 
            ORDER BY account_type ASC, bank_or_provider ASC";
    
    $result = $conn->query($sql);
    if ($result) {
        $payment_accounts = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $message = 'Gagal mengambil data dari database: ' . $e->getMessage();
    $msg_type = 'error';
}
?>

<!-- === CSS KUSTOM UNTUK TABEL === -->
<style>
.table-wrapper {
    width: 100%;
    overflow-x: auto; /* Memastikan tabel responsif di mobile */
}
.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}
.data-table th, .data-table td {
    border: 2px solid var(--border-color);
    padding: 0.75rem 1rem;
    font-size: 1.2rem;
    text-align: left;
}
.data-table th {
    background-color: var(--bg-color);
    color: var(--accent-brown);
}
.data-table tr:nth-child(even) {
    background-color: var(--content-bg-alt);
}
.data-table td .btn-edit, 
.data-table td .btn-delete {
    display: inline-block;
    padding: 5px 10px;
    font-size: 1.1rem;
    margin-right: 5px;
    text-decoration: none;
    color: white;
    border-radius: 0;
    box-shadow: 2px 2px 0px 0px var(--border-color);
}
.btn-edit {
    background-color: var(--accent-blue);
}
.btn-delete {
    background-color: var(--accent-red);
    border: none;
    cursor: pointer;
    font-family: 'VT323', monospace;
}
.status-active {
    color: var(--accent-green);
    font-weight: bold;
}
.status-inactive {
    color: var(--accent-red);
}
.notes {
    font-style: italic;
    color: var(--text-secondary);
    font-size: 1.1rem;
}
</style>
<!-- === AKHIR CSS KUSTOM === -->

<div class="page-header">
    <h1>Daftar Metode Pembayaran</h1>
    <p>Kelola semua akun bank, e-wallet, dan QRIS yang tersedia untuk pembayaran.</p>
    <a href="<?php echo $root_url; ?>/admin/payment_tools.php" class="btn-submit" style="display: inline-block; text-decoration: none;">+ Tambah Akun Baru</a>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- TABEL DAFTAR AKUN -->
<div class="content-box">
    <div class="content-box-header">
        Daftar Akun Pembayaran (<?php echo count($payment_accounts); ?>)
    </div>
    
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Provider/Bank</th>
                    <th>Atas Nama</th>
                    <th>Nomor Akun</th>
                    <th>Tipe</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payment_accounts)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Belum ada metode pembayaran yang ditambahkan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payment_accounts as $acc): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($acc['bank_or_provider']); ?></strong></td>
                            <td><?php echo htmlspecialchars($acc['account_name']); ?></td>
                            <td><?php echo htmlspecialchars($acc['account_number']); ?></td>
                            <td><?php echo htmlspecialchars($acc['account_type']); ?></td>
                            <td>
                                <?php if ($acc['is_active']): ?>
                                    <span class="status-active">Aktif</span>
                                <?php else: ?>
                                    <span class="status-inactive">Nonaktif</span>
                                <?php endif; ?>
                                <?php if ($acc['is_default']): ?>
                                    <br>(Default)
                                <?php endif; ?>
                            </td>
                            <td class="notes"><?php echo htmlspecialchars($acc['payment_notes'] ?? ''); ?></td>
                            <td>
                                <!-- Tombol Edit -->
                                <a href="<?php echo $root_url; ?>/admin/payment_tools.php?action=edit&id=<?php echo $acc['id']; ?>" class="btn-edit">Edit</a>
                                
                                <!-- Tombol Hapus (dalam form) -->
                                <form action="<?php echo $root_url; ?>/api/payment_tools_api.php" method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun <?php echo htmlspecialchars($acc['bank_or_provider']); ?> ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="account_id" value="<?php echo $acc['id']; ?>">
                                    <button type="submit" class="btn-delete">Hapus</button>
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
