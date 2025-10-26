<?php
// public/store/payment_status.php
// Halaman untuk menampilkan instruksi pembayaran berdasarkan invoice_id

// --- 1. SESSION & INIT ---
$root_url = "/dev3phd"; 
$page_title = "Status Pembayaran";

// Ambil koneksi database ($conn) dan fungsi helper (isLoggedIn, dll)
require_once __DIR__ . '/../../config.php'; 
require_once __DIR__ . '/../../includes/header.php'; 

// Cek apakah user sudah login, jika belum, redirect ke halaman login
function isLoggedIn() {
    return isset($_SESSION['user']);
}
if (!isLoggedIn()) {
    header("Location: {$root_url}/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// --- 2. AMBIL DATA DARI URL & SESSION ---
$invoiceId = $_GET['invoice_id'] ?? null;
$userId = $_SESSION['user']['user_id'] ?? null;

// Jika tidak ada invoice_id, user tidak seharusnya ada di sini
if (empty($invoiceId)) {
    header("Location: {$root_url}/public/store/beli_limit.php?error=invalid_invoice");
    exit();
}

// --- 3. AMBIL DATA TRANSAKSI & AKUN PEMBAYARAN DARI DB ---
global $conn;
$paymentData = null;

try {
    // Kita gunakan JOIN untuk mengambil data transaksi (user_payments)
    // DAN data rekening tujuan (payment_accounts) dalam satu query
    
    $sql = "SELECT 
                p.invoice_id, p.package_name, p.amount, p.status, p.created_at,
                pa.account_name, pa.account_number, pa.bank_or_provider, pa.account_type
            FROM 
                user_payments AS p
            JOIN 
                payment_accounts AS pa ON p.payment_account_id = pa.id
            WHERE 
                p.invoice_id = ? AND p.user_id = ?
            LIMIT 1";
            
    // PENTING: Kita juga memfilter berdasarkan p.user_id = ?
    // Ini adalah langkah keamanan agar user A tidak bisa melihat invoice user B
            
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        // 's' for invoice_id (string), 'i' for user_id (integer)
        $stmt->bind_param("si", $invoiceId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $paymentData = $result->fetch_assoc();
        $stmt->close();
    }

} catch (Exception $e) {
    error_log("Gagal mengambil data status pembayaran: " . $e->getMessage());
    // Biarkan $paymentData null, akan ditangani di bawah
}

// --- 4. TANGANI JIKA DATA TIDAK DITEMUKAN ---
if (!$paymentData) {
    // Ini terjadi jika invoice_id tidak ada ATAU bukan milik user yang login
    // Kita redirect ke halaman riwayat (jika ada) atau halaman beli limit
    header("Location: {$root_url}/public/store/beli_limit.php?error=invoice_not_found");
    exit();
}

// --- 5. PERSIAPAN DATA UNTUK DITAMPILKAN ---
$status = $paymentData['status'];
$totalAmount = (float)$paymentData['amount'];
$displayAmount = 'Rp ' . number_format($totalAmount, 0, ',', '.');
$accountType = htmlspecialchars($paymentData['account_type']);
$bankName = htmlspecialchars($paymentData['bank_or_provider']);
$accountNumber = htmlspecialchars($paymentData['account_number']);
$accountName = htmlspecialchars($paymentData['account_name']);

// Tentukan pesan berdasarkan status
$statusMessage = "Silakan selesaikan pembayaran Anda untuk mengaktifkan paket.";
$statusClass = "pending";
$statusTitle = "Menunggu Pembayaran";

if ($status == 'completed') {
    $statusTitle = "Pembayaran Berhasil";
    $statusMessage = "Pembayaran Anda telah kami terima. Limit telah ditambahkan ke akun Anda.";
    $statusClass = "completed";
} elseif ($status == 'failed' || $status == 'cancelled') {
    $statusTitle = "Pembayaran Gagal";
    $statusMessage = "Pembayaran Anda gagal atau dibatalkan. Silakan coba lakukan pemesanan baru.";
    $statusClass = "failed";
}

?>

<style>
/* Style untuk halaman status pembayaran */
.payment-status-container {
    max-width: 700px;
    margin: 1rem auto;
    padding: 1.5rem;
    background: var(--content-bg);
    border: 3px solid var(--border-color);
    box-shadow: 6px 6px 0px 0px var(--border-color);
}

.status-header {
    text-align: center;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 2px dashed var(--border-color);
}
.status-header h1 {
    font-size: 3rem;
    margin-bottom: 0.5rem;
}
.status-header p {
    font-size: 1.5rem;
    color: var(--text-secondary);
}

/* Status specific styling */
.status-header.pending h1 { color: var(--accent-blue); }
.status-header.completed h1 { color: var(--accent-green); }
.status-header.failed h1 { color: var(--accent-red); }

/* Instruksi Box (hanya tampil jika pending) */
.instructions-box {
    margin-bottom: 2rem;
}
.instructions-box h2 {
    font-size: 2rem;
    color: var(--accent-brown);
    margin-bottom: 1rem;
    text-align: center;
}
.instructions-box p {
    font-size: 1.4rem;
    text-align: center;
    color: var(--text-color);
}

.total-amount-box {
    padding: 1.5rem;
    background: var(--bg-color);
    border: 2px dashed var(--accent-red);
    text-align: center;
    margin: 1.5rem 0;
}
.total-amount-box .amount-label {
    font-size: 1.5rem;
    color: var(--text-secondary);
}
.total-amount-box .amount-value {
    font-size: 3.5rem;
    font-weight: bold;
    color: var(--accent-red);
    line-height: 1.2;
}

.account-details {
    padding: 1.5rem;
    border: 2px solid var(--border-color);
    background: var(--bg-color);
}
.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    font-size: 1.5rem;
    border-bottom: 1px solid var(--border-color);
}
.detail-item:last-child {
    border-bottom: none;
}
.detail-label {
    color: var(--text-secondary);
    font-weight: bold;
}
.detail-value {
    color: var(--text-color);
    font-weight: bold;
}

/* Detail Pesanan */
.order-details {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 2px dashed var(--border-color);
}
.order-details h3 {
    font-size: 1.8rem;
    color: var(--accent-brown);
    margin-bottom: 1rem;
}
</style>

<div class="main-content">
    <div class="payment-status-container">

        <div class="status-header <?php echo $statusClass; ?>">
            <h1><?php echo $statusTitle; ?></h1>
            <p><?php echo $statusMessage; ?></p>
        </div>

        <?php if ($status == 'pending'): ?>
        <!-- Tampilkan instruksi hanya jika pembayaran masih pending -->
        <div class="instructions-box">
            <h2>Instruksi Pembayaran</h2>
            <p>Silakan transfer sejumlah:</p>
            
            <div class="total-amount-box">
                <span class="amount-label">Jumlah Total Pembayaran</span>
                <div class="amount-value"><?php echo $displayAmount; ?></div>
            </div>

            <p style="margin-bottom: 1rem;">Ke rekening tujuan di bawah ini:</p>

            <div class="account-details">
                <div class="detail-item">
                    <span class="detail-label">Tujuan (<?php echo $accountType; ?>)</span>
                    <span class="detail-value"><?php echo $bankName; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Nomor Rekening/VA</span>
                    <span class="detail-value"><?php echo $accountNumber; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Atas Nama</span>
                    <span class="detail-value"><?php echo $accountName; ?></span>
                </div>
            </div>
            
            <p style="font-size: 1.2rem; color: var(--text-secondary); margin-top: 2rem; text-align: center;">
                Penting: Pastikan Anda mentransfer jumlah yang tepat. Pembayaran akan diverifikasi secara otomatis (atau manual oleh admin).
            </p>
        </div>
        <?php endif; ?>


        <!-- Selalu tampilkan detail pesanan -->
        <div class="order-details">
            <h3>Detail Pesanan</h3>
            <div class="detail-item">
                <span class="detail-label">Invoice ID</span>
                <span class="detail-value"><?php echo htmlspecialchars($paymentData['invoice_id']); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Paket</span>
                <span class="detail-value"><?php echo htmlspecialchars($paymentData['package_name']); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Tanggal Pesanan</span>
                <span class="detail-value"><?php echo date('d M Y, H:i', strtotime($paymentData['created_at'])); ?></span>
            </div>
        </div>

    </div>
</div>

<?php
// Pastikan footer.php dimuat
include_once __DIR__ . '/../../includes/footer.php'; 
?>
