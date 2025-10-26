<?php
// public/store/payment_gateway_redirect.php
// Halaman perantara untuk memanggil API DANA dan mengarahkan pengguna ke halaman pembayaran.

// --- 1. INISIALISASI & KEAMANAN ---
session_start();
$root_url = "/dev3phd"; 

// Muat koneksi database ($conn) dan header (untuk layout)
require_once __DIR__ . '/../../config.php'; 
require_once __DIR__ . '/../../includes/header.php'; 

// Cek apakah user sudah login
function isLoggedIn() {
// ... (existing code) ...
    return isset($_SESSION['user']);
}
if (!isLoggedIn()) {
// ... (existing code) ...
    exit();
}

// --- 2. AMBIL DATA INVOICE ---
$invoice_id = $_GET['invoice_id'] ?? null;
// ... (existing code) ...
$user_id = $_SESSION['user']['user_id'] ?? null; // Pastikan menggunakan 'user_id'

if (empty($invoice_id) || empty($user_id)) {
// ... (existing code) ...
    header("Location: {$root_url}/public/store/beli_limit.php?error=invalid_access");
    exit();
}

global $conn;
// ... (existing code) ...
$invoice = null;
$customer_email = $_SESSION['user']['email'] ?? 'email@default.com'; // Ambil email dari sesi

try {
// ... (existing code) ...
    // Ambil detail invoice HANYA jika milik user yang sedang login DAN statusnya pending
    $sql = "SELECT p.invoice_id, p.package_name, p.amount, p.customer_name, p.user_id, u.email
// ... (existing code) ...
            FROM user_payments p
            JOIN users u ON p.user_id = u.id
            WHERE p.invoice_id = ? 
              AND p.user_id = ? 
              AND p.status = 'pending'
            LIMIT 1";
            
    $stmt = $conn->prepare($sql);
// ... (existing code) ...
    $stmt->bind_param("si", $invoice_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
// ... (existing code) ...
        $invoice = $result->fetch_assoc();
        $customer_email = $invoice['email']; // Ambil email yang lebih akurat dari DB
    }
    $stmt->close();

} catch (Exception $e) {
// ... (existing code) ...
    error_log("Gagal mengambil invoice DANA: " . $e->getMessage());
    // Redirect jika ada error DB
// ... (existing code) ...
    header("Location: {$root_url}/public/store/checkout.php?error=db_error&package=" . urlencode($_GET['package'] ?? ''));
    exit();
}

// Jika invoice tidak ditemukan (mungkin sudah dibayar atau milik orang lain)
if ($invoice === null) {
// ... (existing code) ...
    header("Location: {$root_url}/public/store/beli_limit.php?error=invoice_not_found_or_paid");
    exit();
}

// --- 3. PANGGIL API DANA (BAGIAN UTAMA) ---

// Variabel untuk menampung URL redirect dari DANA
$paymentUrl = null;

try {
// ... (existing code) ...
    // --- TODO: ISI SEMUA INFORMASI DANA ANDA DI SINI ---
    // Ini harus Anda dapatkan dari Portal Merchant DANA
    
    $DANA_API_URL = 'https://api-sandbox.dana.id/...'; // GANTI: URL Endpoint DANA (Sandbox/Produksi) untuk BUAT PEMBAYARAN
// ... (existing code) ...
    $DANA_CLIENT_ID = 'YOUR_CLIENT_ID';             // GANTI: Client ID Anda
    $DANA_SECRET_KEY = 'YOUR_SECRET_KEY';           // GANTI: Secret Key Anda (JANGAN TARUH DI SINI, simpan di config.php)
    
    $DANA_MERCHANT_ID = 'YOUR_MERCHANT_ID';         // GANTI: Merchant ID Anda
    
    // URL Notifikasi (Webhook) yang Anda buat sebelumnya
// ... (existing code) ...
    $notification_url = "https://{DOMAIN_ANDA}" . $root_url . "/api/webhook_dana.php";
    // URL Redirect setelah user selesai bayar (kembali ke situs Anda)
    $redirect_url_success = "https://{DOMAIN_ANDA}" . $root_url . "/public/store/payment_status.php?invoice_id=" . urlencode($invoice_id);

    // 1. Buat Timestamp (Format ISO 8601)
// ... (existing code) ...
    $timestamp = date('c');

    // 2. Siapkan Body Request (Sesuaikan dengan dokumentasi DANA)
// ... (existing code) ...
    // Ini adalah CONTOH berdasarkan webhook yang Anda kirim. Dokumentasi API DANA mungkin berbeda.
    $request_body = json_encode([
        'order' => [
// ... (existing code) ...
            'orderTitle' => 'Pembelian Paket ' . $invoice['package_name'],
            'orderAmount' => [
                'value' => (int)$invoice['amount'], // Kirim sebagai integer (atau string "10000.00")
// ... (existing code) ...
                'currency' => 'IDR'
            ]
        ],
        'merchant' => [
// ... (existing code) ...
            'merchantId' => $DANA_MERCHANT_ID
        ],
        'payment' => [
// ... (existing code) ...
            'paymentMethod' => 'DANA_WALLET', // Spesifik minta DANA
        ],
        'transaction' => [
// ... (existing code) ...
            // Gunakan invoice_id Anda sebagai "Partner Reference No"
            'partnerReferenceNo' => $invoice['invoice_id'], 
// ... (existing code) ...
            'merchantReferenceNo' => $invoice['invoice_id'] . '-M', // Atau ID unik lainnya
        ],
        'customer' => [
// ... (existing code) ...
             // DANA mungkin butuh info customer
            'name' => $invoice['customer_name'],
// ... (existing code) ...
            'email' => $customer_email
        ],
        'redirectUrl' => $redirect_url_success,
// ... (existing code) ...
        'notificationUrls' => [
            [
// ... (existing code) ...
                'type' => 'WEBHOOK',
                'url' => $notification_url
// ... (existing code) ...
            ]
        ]
    ]);

    // 3. Buat Signature (SANGAT PENTING - Baca dokumentasi DANA)
    // StringToSign = HTTPMethod + "\n" + RequestBody (minified) + "\n" + Timestamp
    // Pastikan $DANA_SECRET_KEY sudah diisi di atas dengan kunci asli Anda.
    $stringToSign = "POST\n" . $request_body . "\n" . $timestamp;
    $signature = base64_encode(hash_hmac('sha256', $stringToSign, $DANA_SECRET_KEY, true));
    // -----------------------------------------------------------


    // 4. Panggil API menggunakan cURL
// ... (existing code) ...
    $ch = curl_init($DANA_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// ... (existing code) ...
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $request_body);
// ... (existing code) ...
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-TIMESTAMP: ' . $timestamp,
// ... (existing code) ...
        'X-CLIENT-ID: ' . $DANA_CLIENT_ID,
        'X-SIGNATURE: ' . $signature
        // Tambahkan header lain jika DANA membutuhkannya
// ... (existing code) ...
    ]);

    $response_json = curl_exec($ch);
// ... (existing code) ...
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
// ... (existing code) ...
    curl_close($ch);

    if ($response_json === false) {
// ... (existing code) ...
        throw new Exception("cURL Error: " . $curl_error);
    }
    
    $response_data = json_decode($response_json, true);

    // 5. Proses Respons
// ... (existing code) ...
    if ($http_code == 200 || $http_code == 201) {
        // Cek jika DANA mengembalikan URL redirect
        // GANTI 'checkoutUrl' dengan key yang benar dari respons DANA
// ... (existing code) ...
        if (isset($response_data['data']['checkoutUrl'])) { 
            $paymentUrl = $response_data['data']['checkoutUrl'];
            
            // (Opsional) Simpan ID transaksi DANA ke tabel user_payments Anda
// ... (existing code) ...
            // $dana_tx_id = $response_data['data']['transactionId'] ?? null;
            // UPDATE user_payments SET external_tx_id = $dana_tx_id WHERE invoice_id = $invoice_id;

        } else {
// ... (existing code) ...
            // API sukses tapi tidak mengembalikan URL
            throw new Exception("Respon DANA tidak valid: " . $response_json);
// ... (existing code) ...
        }
    } else {
        // API DANA mengembalikan error
// ... (existing code) ...
        throw new Exception("Error API DANA ($http_code): " . $response_json);
    }


} catch (Exception $e) {
// ... (existing code) ...
    // Tangani jika GAGAL memanggil API DANA
    error_log("Gagal membuat pembayaran DANA: " . $e->getMessage());
    
    // Kembalikan user ke checkout dengan pesan error
// ... (existing code) ...
    header("Location: {$root_url}/public/store/checkout.php?error=" . urlencode("Gagal terhubung ke DANA. Silakan coba lagi nanti.") . "&package=" . urlencode($invoice['package_name']));
    exit();
}


// --- 4. REDIRECT JIKA SUKSES ---
if ($paymentUrl) {
// ... (existing code) ...
    // Redirect pengguna ke halaman pembayaran DANA
    header("Location: " . $paymentUrl);
// ... (existing code) ...
    exit();
} else {
    // Fallback jika terjadi sesuatu yang aneh
// ... (existing code) ...
    header("Location: {$root_url}/public/store/checkout.php?error=" . urlencode("Terjadi kesalahan tidak diketahui.") . "&package=" . urlencode($invoice['package_name']));
    exit();
}

?>

<!-- Tampilkan halaman loading jika proses di atas butuh waktu -->
<div class="main-content">
// ... (existing code) ...
    <div style="text-align: center; padding: 4rem 1rem;">
        <h1 style="font-size: 2.5rem; color: var(--accent-blue);">Harap Tunggu...</h1>
        <p style="font-size: 1.5rem; color: var(--text-secondary);">
// ... (existing code) ...
            Anda sedang diarahkan ke halaman pembayaran DANA.
        </p>
        <p style="font-size: 1.2rem; color: var(--text-secondary); margin-top: 2rem;">
// ... (existing code) ...
            (Invoice: <?php echo htmlspecialchars($invoice_id); ?>)
        </p>
        
        <!-- Fallback jika redirect gagal -->
// ... (existing code) ...
        <p style="margin-top: 2rem; font-size: 1.2rem;">
            Jika Anda tidak diarahkan secara otomatis, 
            <a href="<?php echo htmlspecialchars($paymentUrl ?? '#'); ?>" style="color: var(--accent-blue); text-decoration: underline;">klik di sini</a>.
// ... (existing code) ...
        </p>
    </div>
</div>

<?php
// Pastikan footer.php dimuat
// ... (existing code) ...
include_once __DIR__ . '/../../includes/footer.php'; 
?>

