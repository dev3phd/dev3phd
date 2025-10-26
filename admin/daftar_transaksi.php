<?php
// admin/daftar_transaksi.php
// Halaman untuk melihat dan mengelola semua pembayaran pengguna

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
// Kita bisa gunakan CSS yang sama dengan daftar-tools untuk konsistensi
$page_specific_css = $root_url . "/css/manajemen_tools.css"; 
$page_title = "Daftar Transaksi - dev3phd"; 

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

// --- 4. LOGIKA FILTER DAN SORTING ---
global $conn;

// Ambil nilai filter dari URL
$filter_status = $_GET['status'] ?? 'all';
$sort_order = $_GET['sort'] ?? 'desc'; // Default: terbaru dulu

// Siapkan query dasar
// Kita JOIN dengan tabel users dan payment_accounts untuk info lebih lengkap
$sql = "SELECT p.*, u.username, u.email, pa.bank_or_provider, pa.account_type
        FROM user_payments p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN payment_accounts pa ON p.payment_account_id = pa.id";

$params = [];
$types = "";

// Tambahkan filter WHERE jika status dipilih
if ($filter_status !== 'all') {
    $sql .= " WHERE p.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

// Tambahkan ORDER BY
$sql .= " ORDER BY p.created_at " . ($sort_order === 'asc' ? 'ASC' : 'DESC');

// Eksekusi query
$transactions = [];
try {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} catch (Exception $e) {
    $message = "Gagal mengambil data transaksi: " . $e->getMessage();
    $msg_type = 'error';
}

?>

<!-- CSS Kustom untuk Daftar Transaksi -->
<style>
    .filter-bar {
        background: var(--content-bg);
        border: 2px solid var(--border-color);
        box-shadow: 4px 4px 0px 0px var(--border-color);
        padding: 1rem;
        margin-bottom: 2rem;
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: center;
    }
    .filter-bar .form-group {
        margin-bottom: 0;
    }
    .filter-bar label {
        font-size: 1.2rem;
        margin-right: 0.5rem;
    }
    .filter-bar select, .filter-bar .btn-submit {
        font-size: 1.2rem;
        padding: 0.5rem;
    }
    
    /* CSS untuk tabel data */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        border: 2px solid var(--border-color);
        box-shadow: 4px 4px 0px 0px var(--border-color);
        font-size: 1.1rem;
    }
    .data-table th, .data-table td {
        border: 2px solid var(--border-color);
        padding: 0.75rem;
        text-align: left;
    }
    .data-table th {
        background-color: var(--content-bg-dark);
        color: var(--text-color);
    }
    .data-table tr:nth-child(even) {
        background-color: var(--content-bg);
    }
    .data-table td.actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        border: none;
    }
    .data-table td.actions form {
        margin: 0;
    }
    
    /* Tombol Aksi (ACC, Cancel, Delete) */
    .btn-action {
        padding: 0.4rem 0.8rem;
        font-family: 'VT323', monospace;
        font-size: 1.1rem;
        border: 2px solid var(--border-color);
        box-shadow: 2px 2px 0px 0px var(--border-color);
        cursor: pointer;
        color: white;
    }
    .btn-action-approve { background-color: var(--accent-green); }
    .btn-action-cancel { background-color: var(--accent-orange); }
    .btn-action-delete { background-color: var(--accent-red); }

    .btn-action:hover {
        transform: translate(-1px, -1px);
        box-shadow: 3px 3px 0px 0px var(--border-color);
    }

    /* Badge Status */
    .status-badge {
        padding: 0.2rem 0.6rem;
        font-weight: bold;
        text-transform: uppercase;
        color: white;
        border: 2px solid #333;
        font-size: 1rem;
    }
    .status-pending { background-color: var(--accent-orange); }
    .status-completed { background-color: var(--accent-green); }
    .status-failed { background-color: var(--accent-red); }
    .status-cancelled { background-color: #888; }
</style>

<div class="page-header">
    <h1>Manajemen Daftar Transaksi</h1>
    <p>Setujui (ACC), batalkan, atau hapus transaksi pengguna.</p>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- FILTER BAR -->
<div class="filter-bar">
    <form method="GET" action="" style="display: flex; gap: 1rem; align-items: center;">
        <div class="form-group">
            <label for="status">Filter Status:</label>
            <select name="status" id="status">
                <option value="all" <?php echo ($filter_status == 'all') ? 'selected' : ''; ?>>Semua</option>
                <option value="pending" <?php echo ($filter_status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                <option value="completed" <?php echo ($filter_status == 'completed') ? 'selected' : ''; ?>>Completed</option>
                <option value="failed" <?php echo ($filter_status == 'failed') ? 'selected' : ''; ?>>Failed</option>
                <option value="cancelled" <?php echo ($filter_status == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        <div class="form-group">
            <label for="sort">Urutkan:</label>
            <select name="sort" id="sort">
                <option value="desc" <?php echo ($sort_order == 'desc') ? 'selected' : ''; ?>>Terbaru Dulu</option>
                <option value="asc" <?php echo ($sort_order == 'asc') ? 'selected' : ''; ?>>Terlama Dulu</option>
            </select>
        </div>
        <button type="submit" class="btn-submit" style="margin-left: 0.5rem;">Filter</button>
    </form>
</div>

<!-- TABEL DATA TRANSAKSI -->
<div class="content-box">
    <div class="content-box-header">
        Daftar Transaksi (Total: <?php echo count($transactions); ?>)
    </div>
    <div style="padding: 0.5rem; overflow-x: auto;"> <!-- Padding 0.5rem agar tabel tidak terlalu mepet -->
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice ID</th>
                    <th>Pengguna</th>
                    <th>Paket</th>
                    <th>Jumlah</th>
                    <th>Metode Pembayaran</th>
                    <th>Tgl Dibuat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">Tidak ada data transaksi yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($tx['invoice_id']); ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($tx['username'] ?? 'N/A'); ?><br>
                                <small><?php echo htmlspecialchars($tx['email'] ?? 'N/A'); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($tx['package_name']); ?></td>
                            <td>Rp <?php echo number_format($tx['amount'], 0, ',', '.'); ?></td>
                            <td>
                                <?php 
                                echo htmlspecialchars($tx['account_type'] ?? 'N/A'); 
                                if (!empty($tx['bank_or_provider'])) {
                                    echo ' (' . htmlspecialchars($tx['bank_or_provider']) . ')';
                                }
                                ?>
                            </td>
                            <td><?php echo date('d M Y, H:i', strtotime($tx['created_at'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo htmlspecialchars($tx['status']); ?>">
                                    <?php echo htmlspecialchars($tx['status']); ?>
                                </span>
                            </td>
                            <td class="actions">
                                <?php if ($tx['status'] === 'pending'): ?>
                                    <!-- Form untuk ACC (Approve) -->
                                    <form action="<?php echo $root_url; ?>/api/transaksi_handler.php" method="POST" onsubmit="return confirm('Anda yakin ingin MENYETUJUI transaksi ini? Limit akan ditambahkan ke pengguna.');">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="payment_id" value="<?php echo $tx['id']; ?>">
                                        <button type="submit" class="btn-action btn-action-approve">ACC</button>
                                    </form>
                                    <!-- Form untuk Cancel -->
                                    <form action="<?php echo $root_url; ?>/api/transaksi_handler.php" method="POST" onsubmit="return confirm('Anda yakin ingin MEMBATALKAN transaksi ini?');">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="payment_id" value="<?php echo $tx['id']; ?>">
                                        <button type="submit" class="btn-action btn-action-cancel">Cancel</button>
                                    </form>
                                <?php endif; ?>
                                
                                <!-- Form untuk Delete -->
                                <form action="<?php echo $root_url; ?>/api/transaksi_handler.php" method="POST" onsubmit="return confirm('PERINGATAN: Menghapus transaksi akan menghilangkannya permanen. Anda yakin?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="payment_id" value="<?php echo $tx['id']; ?>">
                                    <button type="submit" class="btn-action btn-action-delete">Delete</button>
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
