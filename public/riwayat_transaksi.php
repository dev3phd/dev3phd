<?php
// public/riwayat_transaksi.php
// Halaman untuk pengguna melihat riwayat pembelian limit mereka

// --- 1. SESSION & INIT ---
$root_url = "/dev3phd"; 
$page_title = "Riwayat Transaksi";

// Muat header (termasuk config & functions)
// Pastikan header.php memulai session_start()
include_once __DIR__ . '../../includes/header.php';

// --- 2. OTENTIKASI ---
// Cek apakah user sudah login, jika belum, redirect ke halaman login
if (!isLoggedIn()) {
    // Redirect ke login, dengan parameter redirect kembali ke halaman ini
    $current_url = $_SERVER['REQUEST_URI'];
    header("Location: {$root_url}/login.php?redirect=" . urlencode($current_url));
    exit();
}

// Ambil user ID dari session (sesuaikan key jika berbeda)
$user_id = $_SESSION['user']['user_id'] ?? null; 

// Jika user_id tidak ada di session (seharusnya tidak terjadi jika isLoggedIn lolos)
if (!$user_id) {
     // Mungkin logout paksa atau tampilkan error
     header("Location: {$root_url}/login.php?error=session_invalid");
     exit();
}


// --- 3. AMBIL DATA RIWAYAT TRANSAKSI DARI DB ---
global $conn;
$transactions = [];
$message = ''; // Untuk pesan error jika ada
$msg_type = '';

try {
    // Ambil data dari tabel 'transactions' untuk user yang sedang login
    // Urutkan berdasarkan tanggal pembayaran terbaru
    $sql = "SELECT id, invoice_id, package_name, limit_purchased, price, payment_method, status, created_at, paid_at 
            FROM transactions 
            WHERE user_id = ? 
            ORDER BY paid_at DESC, created_at DESC"; 
            
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $user_id); // 'i' untuk integer
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        throw new Exception("Gagal menyiapkan statement: " . $conn->error);
    }
} catch (Exception $e) {
    // Tangani error pengambilan data
    error_log("Error fetching transaction history for user {$user_id}: " . $e->getMessage());
    $message = "Terjadi kesalahan saat mengambil riwayat transaksi Anda.";
    $msg_type = 'error';
}

?>

<!-- CSS Kustom (Mirip daftar_transaksi admin tapi lebih simpel) -->
<style>
    /* Gunakan CSS dari manajemen_tools jika sudah di-load global */
    /* Jika belum, tambahkan style dasar di sini */

    .page-header {
        text-align: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--border-color);
    }
    .page-header h1 {
        font-size: 2.5rem;
        color: var(--accent-blue);
    }
    .page-header p {
        font-size: 1.3rem;
        color: var(--text-secondary);
    }

    .download-button-container {
        text-align: right;
        margin-bottom: 1rem;
    }

     /* CSS untuk tabel data (sama seperti admin) */
    .data-table {
        width: 100%;
        border-collapse: collapse;
        border: 2px solid var(--border-color);
        box-shadow: 4px 4px 0px 0px var(--border-color);
        font-size: 1.1rem;
        margin-bottom: 2rem;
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
    
    /* Badge Status (Hanya SUCCESS) */
    .status-badge {
        padding: 0.2rem 0.6rem;
        font-weight: bold;
        text-transform: uppercase;
        color: white;
        border: 2px solid #333;
        font-size: 1rem;
    }
    .status-success { background-color: var(--accent-green); }
    /* Tambahkan style untuk status lain jika perlu ditampilkan */
    .status-pending { background-color: var(--accent-orange); }
    .status-failed { background-color: var(--accent-red); }
    .status-expired { background-color: #888; }


</style>

<div class="main-content"> <!-- Pastikan class ini ada untuk layout utama -->
    <div class="page-header">
        <h1>Riwayat Transaksi Anda</h1>
        <p>Berikut adalah daftar pembelian limit tools yang telah Anda lakukan.</p>
    </div>

    <!-- TAMPILKAN PESAN ERROR JIKA ADA -->
    <?php if (!empty($message)): ?>
        <div class="form-message <?php echo $msg_type; ?> mb-4">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Tombol Download (Akan ditambahkan fungsinya nanti) -->
    <div class="download-button-container">
        <!-- **** PERUBAHAN DI SINI **** -->
        <!-- Mengarah ke skrip PDF baru -->
        <a href="<?php echo $root_url; ?>/api/download_riwayat_pdf.php" class="btn-submit" style="text-decoration: none;" target="_blank"> 
        <!-- target="_blank" opsional, agar download tidak mengganggu halaman -->
            Unduh Riwayat (PDF) <!-- Teksnya sudah PDF -->
        </a>
        <!-- **** AKHIR PERUBAHAN **** -->
    </div>

    <!-- TABEL RIWAYAT TRANSAKSI -->
    <div class="content-box">
        <div class="content-box-header">
            Riwayat Pembelian
        </div>
        <div style="padding: 0.5rem; overflow-x: auto;"> 
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Paket</th>
                        <th>Limit</th>
                        <th>Harga</th>
                        <th>Metode Pembayaran</th>
                        <th>Tanggal Bayar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">Anda belum memiliki riwayat transaksi.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $tx): 
                            // Tampilkan 'Unlimited' jika limit_purchased = 0 (konvensi kita)
                            $display_limit = ($tx['limit_purchased'] == 0 && strpos(strtolower($tx['package_name']), 'unlimited') !== false) 
                                             ? 'Unlimited' 
                                             : $tx['limit_purchased'];
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($tx['invoice_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($tx['package_name']); ?></td>
                                <td><?php echo htmlspecialchars($display_limit); ?></td>
                                <td>Rp <?php echo number_format($tx['price'], 0, ',', '.'); ?></td>
                                <td><?php echo htmlspecialchars($tx['payment_method']); ?></td>
                                <td>
                                    <?php echo $tx['paid_at'] ? date('d M Y, H:i', strtotime($tx['paid_at'])) : 'Belum Dibayar'; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(htmlspecialchars($tx['status'])); ?>">
                                        <?php echo htmlspecialchars($tx['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div> <!-- Akhir main-content -->

<?php
// Path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>
