<?php
// api/webhook_dana.php
// Endpoint untuk menerima notifikasi pembayaran dari DANA (Webhook)

require_once __DIR__ . '/../config.php'; // Muat koneksi $conn
require_once __DIR__ . '/../includes/functions.php'; // Muat fungsi helper jika ada

// --- 1. Konfigurasi Awal ---
// TODO: Ganti dengan Secret Key DANA Anda (simpan di config.php lebih baik)
$DANA_SECRET_KEY = 'GANTI_DENGAN_SECRET_KEY_DANA_ANDA'; 
$log_file = __DIR__ . '/../logs/dana_webhook.log'; // Path untuk file log

// Fungsi logging sederhana
function log_message($message) {
    global $log_file;
    // Format: [Timestamp] Pesan \n
    error_log("[" . date('Y-m-d H:i:s') . "] " . $message . "\n", 3, $log_file);
}

// --- 2. Baca Request Body & Headers ---
$request_body_raw = file_get_contents('php://input');
$request_headers = getallheaders(); // Ambil semua header

// Log request mentah (berguna untuk debugging)
log_message("Request Diterima:\nHeaders: " . print_r($request_headers, true) . "\nBody: " . $request_body_raw);

// Decode JSON body
$data = json_decode($request_body_raw, true);

// Periksa jika JSON valid
if (json_last_error() !== JSON_ERROR_NONE) {
    log_message("Error: Request body bukan JSON valid.");
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON body']);
    exit;
}

// --- 3. Validasi Keamanan (Sangat Penting!) ---

// Ambil header yang diperlukan untuk validasi signature
$client_id = $request_headers['X-PARTNER-ID'] ?? null; // Sesuaikan nama header jika berbeda
$timestamp = $request_headers['X-TIMESTAMP'] ?? null;
$signature_from_dana = $request_headers['X-SIGNATURE'] ?? null;

// Validasi header dasar
if (empty($client_id) || empty($timestamp) || empty($signature_from_dana)) {
    log_message("Error: Header keamanan (X-PARTNER-ID, X-TIMESTAMP, X-SIGNATURE) tidak lengkap.");
    http_response_code(401); // Unauthorized
    echo json_encode(['status' => 'error', 'message' => 'Missing security headers']);
    exit;
}

// --- TODO: Validasi Signature ---
// Ini adalah bagian paling KRUSIAL. Anda HARUS mengimplementasikan
// logika validasi signature sesuai dokumentasi DANA.
// Biasanya melibatkan pembuatan string tertentu dari request body + timestamp + client id,
// lalu hashing menggunakan HMAC-SHA256 dengan DANA_SECRET_KEY.

$string_to_sign = $request_body_raw; // INI HANYA CONTOH, PASTI SALAH! Ganti sesuai doc DANA
// Contoh perhitungan signature (sesuaikan dengan dokumentasi DANA):
// $stringToSign = "POST:/v1.0/debit/notify:" . $timestamp . ":" . $request_body_raw; 
// $calculated_signature = hash_hmac('sha256', $stringToSign, $DANA_SECRET_KEY);

$calculated_signature = "CONTOH_SIGNATURE_YANG_BENAR"; // GANTI DENGAN PERHITUNGAN ANDA

if (!hash_equals($calculated_signature, $signature_from_dana)) {
    // Tanda tangan tidak cocok! Kemungkinan request palsu.
    log_message("Error: Signature tidak valid! Diterima: {$signature_from_dana}, Dihitung: {$calculated_signature}");
    http_response_code(401); // Unauthorized
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
    exit;
}
log_message("Signature valid.");

// --- 4. Proses Notifikasi ---

// Ambil data penting dari payload DANA
// Sesuaikan nama field berdasarkan contoh payload Anda
$invoice_id = $data['originalPartnerReferenceNo'] ?? null; // ID Invoice dari sistem Anda
$dana_transaction_id = $data['originalReferenceNo'] ?? null; // ID transaksi dari DANA
$status_code = $data['latestTransactionStatus'] ?? null; // Kode status (e.g., "00" untuk sukses)
$status_desc = $data['transactionStatusDesc'] ?? null; // Deskripsi status
$amount_value = $data['amount']['value'] ?? null;
$amount_currency = $data['amount']['currency'] ?? null;
$finished_time_str = $data['finishedTime'] ?? null; // Waktu selesai transaksi

// Validasi data dasar
if (empty($invoice_id) || empty($status_code)) {
    log_message("Error: Data penting (invoice_id/status) tidak ditemukan dalam payload.");
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required payload data']);
    exit;
}

// Konversi waktu selesai ke format DATETIME MySQL
$paid_at = null;
if ($finished_time_str) {
    try {
        $date = new DateTime($finished_time_str);
        $paid_at = $date->format('Y-m-d H:i:s');
    } catch (Exception $e) {
        log_message("Warning: Gagal mengurai finishedTime: {$finished_time_str}");
        $paid_at = date('Y-m-d H:i:s'); // Fallback ke waktu sekarang
    }
} else {
     $paid_at = date('Y-m-d H:i:s'); // Fallback jika tidak ada finishedTime
}


// --- 5. Update Database (Gunakan Transaction) ---
global $conn;
$conn->begin_transaction();
try {
    // 1. Ambil data user_payments berdasarkan invoice_id
    // Kunci query dengan "status = 'pending'" untuk mencegah update ganda
    $sql_get_payment = "SELECT id, user_id, limit_added, amount, package_name, status, created_at
                        FROM user_payments 
                        WHERE invoice_id = ? AND status = 'pending' 
                        FOR UPDATE"; 
    
    $stmt_get_payment = $conn->prepare($sql_get_payment);
    $stmt_get_payment->bind_param("s", $invoice_id);
    $stmt_get_payment->execute();
    $result_payment = $stmt_get_payment->get_result();
    $payment_data = $result_payment->fetch_assoc();
    $stmt_get_payment->close();

    if (!$payment_data) {
        // Invoice tidak ditemukan ATAU sudah tidak pending (mungkin sudah diproses?)
        // Ini bisa terjadi jika notifikasi datang terlambat atau double.
        // Sebaiknya log sebagai warning dan kirim response sukses ke DANA agar tidak retry.
        log_message("Warning: Invoice '{$invoice_id}' tidak ditemukan atau status bukan 'pending'. Mungkin sudah diproses.");
        $conn->rollback(); // Batalkan transaksi (meskipun tidak ada perubahan)
        http_response_code(200); // Kirim OK ke DANA
        echo json_encode(['status' => 'success', 'message' => 'Invoice not found or already processed']);
        exit;
    }

    $payment_id_db = $payment_data['id'];
    $user_id_to_update = $payment_data['user_id'];
    $limit_to_add = (int)$payment_data['limit_added'];
    $amount_db = (float)$payment_data['amount']; // Ambil amount dari DB sebagai float

    // Tentukan status baru berdasarkan kode dari DANA
    $new_status = 'failed'; // Default jika kode tidak dikenal
    if ($status_code === '00' || strtolower($status_desc) === 'success') {
         // Validasi Jumlah Pembayaran (PENTING!)
         $amount_dana = (float)str_replace(['.', ','], ['', '.'], $amount_value); // Bersihkan format DANA
         if ($amount_dana < $amount_db) {
             // Jumlah tidak cocok! Tandai sebagai failed atau butuh investigasi.
             log_message("Error: Jumlah pembayaran tidak cocok untuk Invoice '{$invoice_id}'. DB: {$amount_db}, DANA: {$amount_dana}. Status diubah ke 'failed'.");
             $new_status = 'failed'; 
         } else {
             $new_status = 'completed'; // Pembayaran Sukses!
         }
    } elseif (in_array($status_code, ['01', '02', '03'])) { // Sesuaikan kode gagal dari DANA
        $new_status = 'failed';
    } else {
        log_message("Warning: Kode status DANA '{$status_code}' tidak dikenal untuk Invoice '{$invoice_id}'. Status diubah ke 'failed'.");
        $new_status = 'failed';
    }
    
    // 2. Update status di user_payments
    $sql_update_payment = "UPDATE user_payments 
                           SET status = ?, updated_at = ? 
                           WHERE id = ?";
    $stmt_update_payment = $conn->prepare($sql_update_payment);
    $stmt_update_payment->bind_param("ssi", $new_status, $paid_at, $payment_id_db);
    $stmt_update_payment->execute();
    $stmt_update_payment->close();

    // 3. Jika Sukses ('completed'), tambahkan limit dan catat ke transactions
    if ($new_status === 'completed') {
        // Tambahkan limit ke user (jika bukan unlimited)
        if ($limit_to_add != -1) {
            $sql_update_user = "UPDATE users SET limit_tools = limit_tools + ? WHERE id = ?";
            $stmt_update_user = $conn->prepare($sql_update_user);
            $stmt_update_user->bind_param("ii", $limit_to_add, $user_id_to_update);
            $stmt_update_user->execute();
            $stmt_update_user->close();
        }

        // Catat ke tabel transactions
        $sql_insert_tx = "INSERT INTO transactions 
                          (invoice_id, user_id, package_name, limit_purchased, price, payment_method, status, created_at, paid_at, pg_data)
                          VALUES (?, ?, ?, ?, ?, ?, 'SUCCESS', ?, ?, ?)";
        $stmt_insert_tx = $conn->prepare($sql_insert_tx);
        
        $limit_purchased_for_tx = ($limit_to_add == -1) ? 0 : $limit_to_add;
        $price_for_tx = (int)$payment_data['amount'];
        $payment_method_str = "DANA"; // Atau ambil dari data DANA jika perlu
        $pg_data_json = $request_body_raw; // Simpan seluruh payload DANA

        $stmt_insert_tx->bind_param("sisiiisss", 
            $invoice_id, 
            $user_id_to_update, 
            $payment_data['package_name'], 
            $limit_purchased_for_tx, 
            $price_for_tx,
            $payment_method_str, 
            $payment_data['created_at'], 
            $paid_at, 
            $pg_data_json
        );
        $stmt_insert_tx->execute();
        $stmt_insert_tx->close();
        log_message("Invoice '{$invoice_id}' berhasil diproses. Status: completed. Limit ditambahkan (jika berlaku). Riwayat dicatat.");
    } else {
        log_message("Invoice '{$invoice_id}' diproses. Status akhir: {$new_status}. Deskripsi DANA: {$status_desc}");
    }

    // 4. Commit transaksi
    $conn->commit();

    // --- 6. Kirim Respons Sukses ke DANA ---
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Notification processed']);
    exit;

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    log_message("Error DB saat proses webhook Invoice '{$invoice_id}': " . $e->getMessage());
    // Kirim error server ke DANA agar mereka coba lagi nanti (jika sistem retry DANA aktif)
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
    exit;
} catch (Exception $e) {
    $conn->rollback();
    log_message("Error Umum saat proses webhook Invoice '{$invoice_id}': " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'General processing error']);
    exit;
} finally {
    // Pastikan koneksi ditutup
    if ($conn) {
        $conn->close();
    }
}
?>

