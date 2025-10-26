<?php
// public/store/checkout.php
// Halaman Checkout untuk Finalisasi Pembelian Limit (Versi Dinamis)

// --- 1. SESSION & INIT ---
$root_url = "/dev3phd"; 
$page_title = "Checkout Pembelian Limit";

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

// --- 2. AMBIL DATA PAKET DARI DATABASE ---
$packageName = $_GET['package'] ?? null;
$selectedPackage = null;
global $conn;

if ($packageName) {
    try {
        // Ambil detail paket yang spesifik dari database
        $sql_pkg = "SELECT name, limit_amount, price, color_hex 
                    FROM limit_packages 
                    WHERE name = ? AND is_active = 1 
                    LIMIT 1";
        
        $stmt_pkg = $conn->prepare($sql_pkg);
        if ($stmt_pkg) {
            $stmt_pkg->bind_param("s", $packageName);
            $stmt_pkg->execute();
            $result_pkg = $stmt_pkg->get_result();
            $selectedPackage = $result_pkg->fetch_assoc();
            $stmt_pkg->close();
        }
    } catch (Exception $e) {
        error_log("Gagal mengambil detail paket checkout: " . $e->getMessage());
        // $selectedPackage akan tetap null
    }
}

// Jika paket tidak valid (tidak ada di DB) atau tidak dipilih, redirect
if (!$selectedPackage) {
    header("Location: {$root_url}/public/store/beli_limit.php?error=invalid_package");
    exit();
}

// --- Persiapan Variabel Tampilan dari Data DB ---
$display_limit = ($selectedPackage['limit_amount'] == -1) ? 'Tak Terbatas' : $selectedPackage['limit_amount'];
$display_price = 'Rp ' . number_format($selectedPackage['price'], 0, ',', '.');
$package_color = $selectedPackage['color_hex'];
// ------------------------------------------------

// Data user (pastikan 'email' ada di session saat login)
$userEmail = $_SESSION['user']['email'] ?? 'user@example.com';

// --- 3. AMBIL DATA AKUN PEMBAYARAN AKTIF DARI DB ---
// (Kode ini sudah benar dan tidak perlu diubah)
$active_payment_accounts = [];
try {
    $sql_acc = "SELECT id, account_name, account_number, bank_or_provider, account_type 
                FROM payment_accounts 
                WHERE is_active = 1 
                ORDER BY is_default DESC, bank_or_provider ASC";
    
    $stmt_acc = $conn->prepare($sql_acc);
    
    if ($stmt_acc) {
        $stmt_acc->execute();
        $result_acc = $stmt_acc->get_result();
        $active_payment_accounts = $result_acc->fetch_all(MYSQLI_ASSOC);
        $stmt_acc->close();
    }
} catch (Exception $e) {
    error_log("Gagal mengambil akun pembayaran aktif: " . $e->getMessage());
}
// -------------------------------------------------------------------------
?>

<style>
/* ... (SEMUA STYLE CSS ANDA SAMA SEPERTI SEBELUMNYA) ... */
/* Menggunakan variabel warna dari style.css utama */
/* Pastikan body/font-family sudah dimuat dari header.php */

.checkout-container {
    display: flex;
    flex-direction: column;
    gap: 2rem;
    max-width: 1000px;
    margin: 0 auto;
    padding: 1rem;
}

/* Header Utama */
.checkout-header {
    text-align: center;
    border-bottom: 2px solid var(--border-color);
    padding-bottom: 1rem;
}
.checkout-header h1 {
    font-size: 3rem;
    color: var(--accent-blue);
}

/* Kontainer Utama (Flex/Grid untuk desktop) */
.checkout-main {
    display: grid;
    grid-template-columns: 1fr;
    gap: 2rem;
}
@media (min-width: 768px) {
    .checkout-main {
        grid-template-columns: 2fr 1fr; /* Form lebih lebar dari ringkasan */
    }
}

/* --- Kolom Kiri: Detail & Pembayaran --- */
.checkout-form-section {
    padding: 1.5rem;
    background: var(--content-bg);
    border: 2px solid var(--border-color);
    box-shadow: 6px 6px 0px 0px var(--border-color);
}
.checkout-form-section h2 {
    font-size: 2rem;
    color: var(--accent-brown);
    border-bottom: 2px dashed var(--border-color);
    padding-bottom: 0.5rem;
    margin-bottom: 1.5rem;
}

/* Style Form */
.form-group {
    margin-bottom: 1.5rem;
}
.form-group label {
    display: block;
    font-size: 1.3rem;
    color: var(--text-color);
    margin-bottom: 0.5rem;
    font-weight: bold;
}
.form-group input, .form-group select {
    width: 100%;
    padding: 0.75rem 1rem;
    font-size: 1.5rem;
    font-family: 'VT323', monospace;
    color: var(--text-color);
    background: var(--bg-color); /* Warna latar lebih soft */
    border: 2px solid var(--border-color);
    box-shadow: 2px 2px 0px 0px var(--text-secondary);
    box-sizing: border-box;
}

/* --- Kolom Kanan: Ringkasan Pesanan --- */
.order-summary {
    background: var(--content-bg);
    /* DIUBAH: Menggunakan $package_color dari DB */
    border: 3px solid <?php echo $package_color; ?>;
    box-shadow: 8px 8px 0px 0px <?php echo $package_color; ?>;
    padding: 1.5rem;
    min-height: 300px;
}
.order-summary h2 {
    font-size: 2.5rem;
    /* DIUBAH: Menggunakan $package_color dari DB */
    color: <?php echo $package_color; ?>;
    border-bottom: 2px solid var(--border-color);
    padding-bottom: 0.5rem;
    margin-bottom: 1.5rem;
    text-align: center;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    font-size: 1.5rem;
    margin-bottom: 0.75rem;
}
.summary-label {
    color: var(--accent-brown);
}
.summary-value {
    font-weight: bold;
    color: var(--text-color);
}

.summary-total {
    border-top: 3px dashed var(--border-color);
    padding-top: 1rem;
    margin-top: 1.5rem;
}
.summary-total .summary-label {
    font-size: 2rem;
    color: var(--text-color);
}
.summary-total .summary-value {
    font-size: 2.2rem;
    color: var(--accent-red);
}

/* Tombol Pembayaran */
.btn-pay-now {
    width: 100%;
    margin-top: 2rem;
    /* Gunakan gaya tombol universal */
}
</style>

<div class="main-content">
    <div class="checkout-container">
        
        <div class="checkout-header">
            <h1>Finalisasi Pembelian</h1>
            <p>Selesaikan langkah-langkah berikut untuk mengaktifkan limit Anda.</p>
        </div>

        <div class="checkout-main">
            
            <!-- Kolom Kiri: Detail & Pembayaran -->
            <div class="checkout-form-section">
                <h2>1. Detail Pengiriman Limit</h2>
                <form action="<?php echo $root_url; ?>/api/payment_handler.php" method="POST">
                    
                    <!-- DIUBAH: Nilai diambil dari $selectedPackage (DB) -->
                    <input type="hidden" name="package_name" value="<?php echo htmlspecialchars($selectedPackage['name']); ?>">
                    <input type="hidden" name="package_price" value="<?php echo $selectedPackage['price']; // Kirim harga mentah (e.g., 20000) ?>">
                    
                    <div class="form-group">
                        <label for="email">Email Akun Anda</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userEmail); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="name">Nama Lengkap</label>
                        <input type="text" id="name" name="name" placeholder="Nama Anda" required>
                    </div>

                    <div class="form-group">
                        <h2>2. Pilih Metode Pembayaran</h2>
                        <select id="payment_method" name="payment_account_id" required>
                            <option value="">-- Pilih Akun Pembayaran --</option>
                            <?php if (!empty($active_payment_accounts)): ?>
                                <?php foreach ($active_payment_accounts as $account): ?>
                                    <option value="<?php echo $account['id']; ?>">
                                        <?php 
                                            // Format tampilan: [Tipe] Bank/Provider - Nama Akun (Nomor/Rekening)
                                            $display_name = $account['account_type'] . ' ' . 
                                                            htmlspecialchars($account['bank_or_provider']) . 
                                                            ' - ' . 
                                                            htmlspecialchars($account['account_name']) . 
                                                            ' (' . 
                                                            htmlspecialchars($account['account_number']) . 
                                                            ')';
                                            echo $display_name;
                                        ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>-- Tidak ada metode pembayaran aktif di sistem --</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-launch btn-pay-now" style="background: var(--accent-red);">
                        BAYAR SEKARANG
                    </button>
                    
                </form>
            </div>

            <!-- Kolom Kanan: Ringkasan Pesanan -->
            <div class="order-summary">
                <h2>Ringkasan Pesanan</h2>
                
                <div class="summary-item">
                    <span class="summary-label">Paket:</span>
                    <!-- DIUBAH: Menggunakan $package_color dari DB -->
                    <span class="summary-value" style="color: <?php echo $package_color; ?>;">
                        <?php echo htmlspecialchars($selectedPackage['name']); ?>
                    </span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Limit Tambahan:</span>
                    <span class="summary-value">
                        <!-- DIUBAH: Menggunakan $display_limit -->
                        <?php echo htmlspecialchars($display_limit); ?>x
                    </span>
                </div>

                <div class="summary-item summary-total">
                    <span class="summary-label">Total Pembayaran:</span>
                    <span class="summary-value">
                        <!-- DIUBAH: Menggunakan $display_price -->
                        <?php echo htmlspecialchars($display_price); ?>
                    </span>
                </div>
                
                <p style="font-size: 1.1rem; color: var(--text-secondary); margin-top: 1rem; text-align: center;">
                    Limit akan diaktifkan otomatis setelah pembayaran terverifikasi.
                </p>
            </div>

        </div>

    </div>
</div>

<?php
// Pastikan footer.php dimuat
include_once __DIR__ . '/../../includes/footer.php'; 
?>
