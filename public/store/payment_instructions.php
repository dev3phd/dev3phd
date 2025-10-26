<?php
// public/store/payment_instructions.php
// Halaman yang menampilkan instruksi pembayaran setelah checkout.

// --- 1. SESSION & INIT ---
// Asumsi: Variabel seperti $root_url, $conn, isLoggedIn(), dsb., dimuat dari header.php
$root_url = "/dev3phd";
$page_title = "Instruksi Pembayaran";
$page_specific_css = $root_url . "/public/css/dashboard-klien.css"; // Menggunakan CSS yang sama
require_once __DIR__ . '/../../includes/header.php';

// Pastikan hanya user yang login yang bisa mengakses, atau setidaknya proses harus memiliki invoice_id
if (!isset($_GET['invoice_id'])) {
    header('Location: ' . $root_url . '/public/dashboard-klien.php?msg=Invoice%20ID%20tidak%20ditemukan.');
    exit;
}

$invoice_id = htmlspecialchars($_GET['invoice_id']);
$transaction_data = null;
$error_message = "";

// --- 2. AMBIL DATA TRANSAKSI DARI DATABASE ---
if ($conn) {
    $stmt = $conn->prepare("SELECT id, user_id, package_name, price, payment_method, status, created_at FROM transactions WHERE invoice_id = ?");
    if ($stmt) {
        $stmt->bind_param("s", $invoice_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $transaction_data = $row;
            // Ambil ID transaksi untuk Kode Unik
            $transaction_id = (int)$row['id'];
        } else {
            $error_message = "Invoice tidak ditemukan atau sudah kadaluwarsa.";
        }
        $stmt->close();
    } else {
        $error_message = "Kesalahan koneksi database saat mencari invoice.";
    }
} else {
    $error_message = "Koneksi database tidak tersedia.";
}

// Jika data ditemukan, hitung harga final termasuk kode unik
if ($transaction_data) {
    $transaction_id = (int)$transaction_data['id']; // Pastikan ID ini tersedia untuk kode unik
    $unique_code = $transaction_id % 1000;
    $final_price = $transaction_data['price'] + $unique_code;
    $formatted_price = "Rp " . number_format($final_price, 0, ',', '.');
    $status_text = htmlspecialchars($transaction_data['status']);
    
    // Simulasikan nomor VA/Rekening
    $va_number = "08129999" . str_pad($transaction_id, 4, '0', STR_PAD_LEFT);
}

// --- 3. FUNGSI UNTUK MENGHASILKAN INSTRUKSI HTML ---

function getPaymentInstructionsHtml($method, $invoice_id, $price, $transaction_id, $va_number) {
    // Hitung Kode Unik dan Harga Final
    $unique_code = $transaction_id % 1000;
    $final_price = $price + $unique_code; // Harga + Kode Unik
    $formatted_price = "Rp " . number_format($final_price, 0, ',', '.');

    // Default instruction
    $title = "Detail Pembayaran Anda";
    $content = "<p class='instruction-text'>Instruksi pembayaran untuk metode '{$method}' tidak ditemukan. Mohon hubungi layanan pelanggan.</p>";

    if ($method === 'qris') {
        $title = "QRIS - Pembayaran Instan";
        $content = "
            <div class='qris-instruction'>
                <p class='instruction-text'>
                    Scan QR Code di bawah menggunakan aplikasi E-Wallet (Gopay, OVO, DANA) atau Mobile Banking (BCA, Mandiri, dll.) Anda.
                </p>
                <div class='qr-code-box'>
                    <!-- Placeholder QR Code. Ganti dengan kode QR yang valid dari PG -->
                    <img src='https://placehold.co/200x200/4C7F2F/FFFFFF?text=QRIS+CODE' alt='QR Code Pembayaran' class='qr-code-img' onerror=\"this.onerror=null; this.src='https://placehold.co/200x200/854F2B/FFFFFF?text=ERROR';\">
                </div>
                <p class='final-price-qris'>Jumlah Tagihan: <span class='price-highlight'>{$formatted_price}</span></p>
                <p class='instruction-note'>Tagihan harus dibayar tepat sebesar jumlah di atas sebelum batas waktu. Pembayaran akan terverifikasi otomatis.</p>
            </div>
        ";
    } elseif ($method === 'bank_transfer') {
        $title = "Transfer Bank / Virtual Account (VA)";
        $content = "
            <div class='bank-instruction'>
                <p class='instruction-text'>
                    Lakukan transfer bank ke rekening Virtual Account di bawah ini.
                    Wajib menyertakan <span class='unique-code-highlight'>Kode Unik ({$unique_code})</span> untuk verifikasi pembayaran otomatis.
                </p>

                <div class='bank-info-box'>
                    <div class='bank-detail'>
                        <span class='bank-label'>VIRTUAL ACCOUNT (Simulasi)</span>
                        <span class='bank-number' id='va-number'>{$va_number}</span>
                        <span class='bank-name'>a.n. PT DEV3PHD PAYMENT</span>
                    </div>
                    <button class='btn-launch copy-button' onclick=\"copyToClipboard('{$va_number}', this)\">SALIN</button>
                </div>

                <div class='bank-transfer-details'>
                    <p class='final-price-qris'>Total Bayar (Wajib Tepat): <span class='price-highlight'>{$formatted_price}</span></p>
                </div>
                
                <h3 class='step-title'>Langkah-Langkah Transfer:</h3>
                <ol class='instruction-list'>
                    <li>Buka aplikasi Mobile Banking atau ATM Anda.</li>
                    <li>Pilih menu Transfer ke **Bank Lain** atau **Pembayaran Virtual Account**.</li>
                    <li>Masukkan nomor VA: <span class='unique-code-highlight'>{$va_number}</span></li>
                    <li>Pastikan jumlah transfer adalah **{$formatted_price}** (Wajib Tepat).</li>
                    <li>Limit akan otomatis ditambahkan setelah pembayaran terverifikasi.</li>
                </ol>
            </div>
        ";
    }

    $html = "
        <div class='payment-instructions-card'>
            <h2>{$title}</h2>
            <div class='instruction-body'>
                {$content}
            </div>
        </div>
    ";
    return $html;
}

?>

<style>
/* PENYESUAIAN GAYA KHUSUS HALAMAN INI (Profesional & Retro) */

/* Tata Letak Utama - Menggunakan Grid */
.payment-container {
    display: grid;
    gap: 1.5rem;
    grid-template-columns: 1fr; /* Default 1 kolom untuk Mobile */
    padding: 1rem 0;
}
@media (min-width: 768px) {
    .payment-container {
        grid-template-columns: 2fr 1fr; /* 2:1 ratio untuk Desktop */
    }
}

/* Status Indicator */
.status-indicator {
    grid-column: 1 / -1; /* Ambil lebar penuh */
    padding: 1rem 1.5rem;
    font-size: 1.8rem;
    font-weight: bold;
    text-align: center;
    border: 3px solid var(--border-color);
    box-shadow: 4px 4px 0px 0px var(--border-color);
    margin-bottom: 0.5rem;
}
.status-indicator.pending {
    background: #FFEDED; /* Merah Muda */
    color: var(--accent-red);
    border-color: var(--accent-red);
    box-shadow-color: var(--accent-red);
}
.status-indicator.success {
    background: #EBFDEF; /* Hijau Muda */
    color: var(--accent-green);
    border-color: var(--accent-green);
    box-shadow-color: var(--accent-green);
}

/* Kotak Instruksi & Ringkasan */
.payment-instructions-card {
    /* Menggunakan content-box styling */
    border: 2px solid var(--border-color);
    background: var(--content-bg);
    box-shadow: 6px 6px 0px 0px var(--border-color);
    padding: 1.5rem;
}
.payment-instructions-card h2 {
    font-size: 2rem;
    border-bottom: 2px dashed var(--text-secondary);
    padding-bottom: 0.75rem;
    margin-bottom: 1.5rem;
}

/* Kotak Detail Bank/QR */
.bank-info-box, .qr-code-box {
    border: 2px dashed var(--accent-blue);
    background: #F0F9FF; /* Background biru muda */
    padding: 1rem;
    margin: 1.5rem 0;
    text-align: center;
}
.bank-info-box {
    display: flex;
    flex-direction: column;
    align-items: center;
}
.bank-detail .bank-label {
    font-size: 1.1rem;
    color: var(--text-secondary);
    display: block;
    margin-bottom: 0.25rem;
}
.bank-detail .bank-number {
    font-size: 2.2rem;
    font-weight: bold;
    color: var(--accent-blue);
    display: block;
    user-select: all; /* Memudahkan copy-paste */
}
.bank-detail .bank-name {
    font-size: 1.3rem;
    color: var(--text-color);
    display: block;
    margin-top: 0.5rem;
}
.copy-button { /* Tombol Copy */
    margin-top: 0.75rem;
    font-size: 1.1rem;
    padding: 0.5rem 1rem;
    width: 100%;
    max-width: 250px;
}

/* Teks dan List Instruksi */
.instruction-text {
    font-size: 1.2rem;
    margin-bottom: 1rem;
}
.instruction-list {
    list-style-type: none;
    padding-left: 0;
    margin-top: 1rem;
    border: 1px dashed #CCC;
    padding: 1rem;
}
.instruction-list li {
    font-size: 1.1rem;
    margin-bottom: 0.5rem;
    text-align: left;
}
.step-title {
    font-size: 1.5rem;
    color: var(--accent-brown);
    margin-top: 1.5rem;
}

.unique-code-highlight, .price-highlight {
    font-weight: bold;
    font-size: 1.3rem;
    color: var(--accent-red);
}
.final-price-qris {
    font-size: 1.5rem;
    font-weight: bold;
    margin-top: 1rem;
}

/* Ringkasan Pesanan */
.order-summary-card {
    box-shadow: none;
    border: 2px solid var(--border-color);
}
.order-summary-card .content-box-header {
    background: var(--accent-blue);
    color: white;
    border-bottom-color: white;
    box-shadow: none;
}
.summary-body {
    padding: 1.5rem;
}
.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem 0;
    border-bottom: 1px dotted #CCC;
}
.summary-item:last-child {
    border-bottom: none;
}
.summary-label {
    font-size: 1.3rem;
    color: var(--text-secondary);
}
.summary-value {
    font-size: 1.3rem;
    font-weight: bold;
}
.total-price {
    border-top: 2px solid var(--border-color) !important;
    margin-top: 1rem;
    padding-top: 1rem !important;
}
.highlight-red { color: var(--accent-red); font-size: 1.5rem !important; }
.highlight-green { color: var(--accent-green); }

/* Tombol Refresh Status */
.refresh-status-button {
    text-align: center;
    padding-top: 1.5rem;
    border-top: 1px dotted #CCC;
}
</style>

<script>
// Fungsi untuk menyalin teks
function copyToClipboard(text, buttonElement) {
    if (!navigator.clipboard) {
        // Fallback for older browsers (iframe restriction fix)
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed'; // Agar tidak mengganggu layout
        textarea.style.opacity = 0;
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        try {
            const success = document.execCommand('copy');
            if (success) {
                buttonElement.textContent = 'TERKOPI!';
            } else {
                buttonElement.textContent = 'Gagal Copy';
            }
        } catch (err) {
            console.error('Failed to copy text: ', err);
            buttonElement.textContent = 'Gagal Copy';
        }
        document.body.removeChild(textarea);
    } else {
        // Modern approach
        navigator.clipboard.writeText(text).then(() => {
            buttonElement.textContent = 'TERKOPI!';
        }).catch(err => {
            console.error('Async: Could not copy text: ', err);
            buttonElement.textContent = 'Gagal Copy';
        });
    }
    setTimeout(() => {
        buttonElement.textContent = 'SALIN';
    }, 2000);
}
</script>

<div class="page-header">
    <h1>Instruksi Pembayaran</h1>
    <p>Mohon selesaikan pembayaran sebelum batas waktu yang ditentukan.</p>
</div>

<?php if ($error_message): ?>
    <!-- Tampilkan Pesan Error -->
    <div class="content-box">
        <div class="content-box-header error">Kesalahan!</div>
        <div class="p-4">
            <p class="text-lg text-red-500 font-bold"><?php echo $error_message; ?></p>
            <a href="<?php echo $root_url; ?>/public/store/beli_limit.php" class="btn-launch mt-4">Pesan Ulang Limit</a>
        </div>
    </div>
<?php else: // Data Transaksi Ditemukan ?>

<div class="payment-container">
    <!-- Status Transaksi -->
    <div class="status-indicator <?php echo strtolower($status_text); ?>">
        Status Pembayaran: <?php echo strtoupper($status_text); ?>
    </div>

    <!-- Kotak Instruksi Pembayaran (Sisi Kiri) -->
    <?php 
        echo getPaymentInstructionsHtml(
            $transaction_data['payment_method'],
            $invoice_id,
            $transaction_data['price'],
            $transaction_id,
            $va_number // Meneruskan nomor VA simulasi
        ); 
    ?>

    <!-- Ringkasan Pesanan (Sisi Kanan) -->
    <div class="content-box order-summary-card">
        <div class="content-box-header">Ringkasan Pesanan</div>
        <div class="summary-body">
            <div class="summary-item">
                <span class="summary-label">Invoice ID</span>
                <span class="summary-value"><?php echo $invoice_id; ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Paket Dibeli</span>
                <span class="summary-value highlight-green"><?php echo htmlspecialchars($transaction_data['package_name']); ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Metode Bayar</span>
                <span class="summary-value"><?php echo strtoupper(str_replace('_', ' ', $transaction_data['payment_method'])); ?></span>
            </div>
            <div class="summary-item total-price">
                <span class="summary-label">Total Tagihan</span>
                <span class="summary-value highlight-red"><?php echo $formatted_price; ?></span>
            </div>
            
            <div class="summary-footer">
                <p class="small-note">Pembayaran harus diselesaikan dalam waktu 24 jam. Jangan lupa menyertakan Kode Unik.</p>
            </div>
        </div>
        <!-- Tambahkan Tombol Refresh Status Manual -->
        <div class="summary-body refresh-status-button">
            <a href="?invoice_id=<?php echo $invoice_id; ?>" class="btn-launch btn-small">Refresh Status</a>
        </div>
    </div>
</div>

<?php endif; ?>

<?php
// Pastikan footer.php di-include jika file Anda memiliki struktur penuh
require_once __DIR__ . '/../../includes/footer.php';
?>
