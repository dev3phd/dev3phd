<?php
// api/payment_handler.php
// Menerima data POST dari checkout.php, memvalidasi, dan membuat transaksi.
// VERSI DINAMIS: Memvalidasi harga dari database 'limit_packages'
// MODIFIKASI: Menambahkan logika untuk memisahkan alur DANA dan Transfer Manual

// 1. INISIALISASI & KEAMANAN
session_start();
$root_url = "/dev3phd"; 

// Muat koneksi database ($conn)
require_once __DIR__ . '/../config.php'; 

// Fungsi helper (didefinisikan lokal agar konsisten dengan checkout.php)
function isLoggedIn() {
    return isset($_SESSION['user']);
}

// Redirect jika error
function redirect_with_error($location, $error_message, $package_name = null) {
    global $root_url;
    $url = $root_url . $location . "?error=" . urlencode($error_message);
    if ($package_name) {
        $url .= "&package=" . urlencode($package_name);
    }
    header("Location: " . $url);
    exit();
}


// --- 2. VALIDASI REQUEST ---

// Hanya izinkan metode POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405); // Method Not Allowed
    echo "Metode tidak diizinkan.";
    exit();
}

// Cek apakah user sudah login
if (!isLoggedIn()) {
    header("Location: {$root_url}/login.php?redirect=" . urlencode($root_url . "/public/store/beli_limit.php"));
    exit();
}

// --- 3. AMBIL & BERSIHKAN DATA POST ---

$packageName = $_POST['package_name'] ?? null;
// --- PERBAIKAN: BARIS YANG HILANG DITAMBAHKAN DI SINI ---
$packagePriceFromForm = $_POST['package_price'] ?? null; 
// ---------------------------------------------------
$customerName = trim($_POST['name'] ?? null);
$paymentAccountId = $_POST['payment_account_id'] ?? null; // ID dari tabel payment_accounts

// Ambil data user dari session
$userId = $_SESSION['user']['user_id'] ?? null; // Cocok dengan login_handler.php
$userEmail = $_SESSION['user']['email'] ?? null;

// Validasi data formulir
if (empty($packageName) || empty($packagePriceFromForm) || empty($customerName) || empty($paymentAccountId)) {
    redirect_with_error(
        '/public/store/checkout.php', 
        'Data formulir tidak lengkap. Silakan coba lagi.', 
        $packageName
    );
}

// Validasi Sesi Pengguna
if (empty($userId)) {
    error_log("Payment Handler Gagal: user_id kosong di SESSION. User email: " . ($userEmail ?? 'N/A'));
    redirect_with_error(
        '/public/store/checkout.php', 
        'Sesi Anda bermasalah (User ID tidak ditemukan). Silakan logout dan login kembali.', 
        $packageName
    );
}


// --- 4. VERIFIKASI PAKET & HARGA (SERVER-SIDE DARI DATABASE) ---
global $conn;
$serverPrice = null;
$limitAdded = null;

try {
    $sql_validate = "SELECT price, limit_amount 
                       FROM limit_packages 
                       WHERE name = ? AND is_active = 1 
                       LIMIT 1";
    
    $stmt_validate = $conn->prepare($sql_validate);
    $stmt_validate->bind_param("s", $packageName);
    $stmt_validate->execute();
    $result_validate = $stmt_validate->get_result();
    
    if ($result_validate->num_rows === 1) {
        $package_data = $result_validate->fetch_assoc();
        $serverPrice = (int)$package_data['price']; // Harga sebenarnya dari DB
        $limitAdded = (int)$package_data['limit_amount']; // Limit sebenarnya dari DB
    }
    $stmt_validate->close();

} catch (Exception $e) {
    error_log("Error validasi harga paket: " . $e->getMessage());
    redirect_with_error(
        '/public/store/checkout.php', 
        'Gagal memvalidasi paket. (DB_ERR)', 
        $packageName
    );
}

// Cek jika nama paket valid (ditemukan di DB)
if ($serverPrice === null) {
    redirect_with_error(
        '/public/store/beli_limit.php', 
        'Paket yang dipilih tidak valid atau sudah tidak aktif.',
        null
    );
}

// Cek jika harga yang dikirim dari form SAMA DENGAN harga di server
if ((int)$packagePriceFromForm !== $serverPrice) {
    // HARGA DIMANIPULASI!
    error_log("PERINGATAN: Upaya manipulasi harga oleh user ID: $userId. Form: $packagePriceFromForm, Server: $serverPrice");
    redirect_with_error(
        '/public/store/checkout.php', 
        'Terjadi kesalahan verifikasi harga. Silakan coba lagi.', 
        $packageName
    );
}

// --- 5. PERSIAPAN DATA UNTUK DATABASE ---

$invoiceId = 'INV-' . strtoupper(uniqid()) . '-' . $userId; // Buat ID Invoice unik
$status = 'pending'; // Status awal
$amount = $serverPrice; // Gunakan harga yang sudah divalidasi dari server

// --- 6. SIMPAN TRANSAKSI & TENTUKAN ALUR REDIRECT ---

try {
    $conn->begin_transaction();

    // Query untuk memasukkan data pembayaran baru
    $sql_insert = "INSERT INTO user_payments 
                       (user_id, invoice_id, package_name, amount, limit_added, status, payment_account_id, customer_name, created_at, updated_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
    
    $stmt_insert = $conn->prepare($sql_insert);
    
    // 'issdisis' = integer, string, string, double, integer, string, integer, string
    $stmt_insert->bind_param("issdisis", 
        $userId, 
        $invoiceId, 
        $packageName, 
        $amount, 
        $limitAdded, 
        $status, 
        $paymentAccountId, 
        $customerName
    );
    
    $stmt_insert->execute();
    
    if ($stmt_insert->affected_rows === 1) {
        // Insert berhasil, sekarang cek tipe pembayarannya
        $stmt_insert->close();

        // --- LOGIKA REDIRECT BARU ---
        // Ambil tipe akun dari payment_accounts
        $sql_check_type = "SELECT account_type, bank_or_provider FROM payment_accounts WHERE id = ? LIMIT 1";
        $stmt_check = $conn->prepare($sql_check_type);
        $stmt_check->bind_param("i", $paymentAccountId);
        $stmt_check->execute();
        $result_type = $stmt_check->get_result();
        $account_details = $result_type->fetch_assoc();
        $stmt_check->close();

        $account_type = $account_details['account_type'] ?? 'BANK'; // Default ke BANK jika tidak ditemukan
        $provider = $account_details['bank_or_provider'] ?? '';

        // Commit transaksi database
        $conn->commit();

        // --- 7. PENGALIHAN BERDASARKAN TIPE PEMBAYARAN ---
        
        // Cek apakah ini DANA (atau EWALLET/QRIS lain)
        // Ubah 'DANA' sesuai dengan isi 'bank_or_provider' di DB Anda
        if ($account_type === 'EWALLET' && strtoupper($provider) === 'DANA') {
            
            // Ini adalah pembayaran DANA
            // Kita arahkan ke halaman perantara yang akan memanggil API DANA
            // (Kita akan buat file ini di langkah selanjutnya)
            header("Location: {$root_url}/public/store/payment_gateway_redirect.php?invoice_id=" . urlencode($invoiceId));
            exit();

        } else {
            // Ini adalah transfer manual (BANK atau Ewallet lain yang manual)
            // Arahkan ke halaman status seperti biasa
            header("Location: {$root_url}/public/store/payment_status.php?invoice_id=" . urlencode($invoiceId));
            exit();
        }
        // --- AKHIR LOGIKA REDIRECT BARU ---
        
    } else {
        // Jika gagal insert (affected_rows bukan 1)
        $conn->rollback();
        $stmt_insert->close();
        redirect_with_error(
            '/public/store/checkout.php', 
            'Gagal membuat pesanan. Silakan coba lagi.', 
            $packageName
        );
    }

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    error_log("Error DB saat membuat pembayaran: " . $e->getMessage());
    redirect_with_error(
        '/public/store/checkout.php', 
        'Terjadi kesalahan pada sistem. (DB_ERR)', 
        $packageName
    );
} catch (Exception $e) {
    $conn->rollback();
    error_log("Error umum saat membuat pembayaran: " . $e->getMessage());
    redirect_with_error(
        '/public/store/checkout.php', 
        'Terjadi kesalahan pada sistem. (GEN_ERR)', 
        $packageName
    );
}
?>

