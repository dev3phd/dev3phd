<?php
// api/transaksi_handler.php
// Memproses aksi admin (Approve, Cancel, Delete) pada user_payments
// VERSI UPDATE: Menyimpan notif ke Session & Mencatat ke tabel transactions

session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Tentukan URL redirect (ke halaman daftar transaksi)
$redirect_url = $_SESSION['root_url'] . '/admin/daftar_transaksi.php';

// Fungsi helper untuk menyimpan notifikasi ke session
function set_notification($type, $message) {
    $_SESSION['global_notif'] = ['type' => $type, 'message' => $message];
}

// --- 1. KEAMANAN ---
// Cek jika ini adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $redirect_url);
    exit;
}

// Cek jika admin sudah login
if (!isLoggedIn() || !hasRole(['admin', 'superuser'])) {
    set_notification('error', 'Akses ditolak.');
    header("Location: " . $redirect_url);
    exit;
}

// Ambil data
$action = $_POST['action'] ?? null;
$payment_id = (int)($_POST['payment_id'] ?? 0);

if (empty($action) || empty($payment_id)) {
    set_notification('error', 'Aksi atau ID tidak valid.');
    header("Location: " . $redirect_url);
    exit;
}

global $conn;

// --- 2. PROSES AKSI ---
switch ($action) {
    
    // --- AKSI: SETUJUI (ACC) ---
    case 'approve':
        // Ini adalah operasi kritis, gunakan TRANSACTION
        $conn->begin_transaction();
        try {
            // 1. Ambil data transaksi (terutama user_id dan limit_added, invoice_id, package_name, amount, payment_account_id)
            $sql_get = "SELECT user_id, limit_added, status, invoice_id, package_name, amount, payment_account_id, created_at 
                        FROM user_payments 
                        WHERE id = ? AND status = 'pending' 
                        FOR UPDATE"; // Kunci baris untuk transaksi
            
            $stmt_get = $conn->prepare($sql_get);
            $stmt_get->bind_param("i", $payment_id);
            $stmt_get->execute();
            $result = $stmt_get->get_result();
            $payment_data = $result->fetch_assoc();
            $stmt_get->close(); // Tutup statement setelah fetch

            if (!$payment_data) {
                // Transaksi tidak ditemukan atau statusnya bukan pending
                $conn->rollback();
                set_notification('error', 'Transaksi tidak ditemukan atau sudah diproses.');
                header("Location: " . $redirect_url);
                exit;
            }
            
            $user_id_to_update = $payment_data['user_id'];
            $limit_to_add = (int)$payment_data['limit_added'];
            $paid_at = date('Y-m-d H:i:s'); // Waktu saat ACC

            // 2. Update status transaksi di user_payments
            $sql_update_payment = "UPDATE user_payments 
                                   SET status = 'completed', updated_at = ? 
                                   WHERE id = ?";
            $stmt_update_payment = $conn->prepare($sql_update_payment);
            $stmt_update_payment->bind_param("si", $paid_at, $payment_id);
            $stmt_update_payment->execute();
            $stmt_update_payment->close(); // Tutup statement

            // 3. Update limit di tabel users
            if ($limit_to_add != -1) {
                $sql_update_user = "UPDATE users 
                                    SET limit_tools = limit_tools + ? 
                                    WHERE id = ?";
                $stmt_update_user = $conn->prepare($sql_update_user);
                // PERHATIAN: Pastikan tipe data user_id cocok (misal: INT)
                $stmt_update_user->bind_param("ii", $limit_to_add, $user_id_to_update); 
                $stmt_update_user->execute();
                $stmt_update_user->close(); // Tutup statement
            }
            // Logika untuk limit -1 (unlimited) bisa ditambahkan di sini jika perlu

            // --- BARU: Mencatat ke tabel transactions ---
            // 4. Ambil detail metode pembayaran
            $payment_method_str = "MANUAL_ADMIN"; // Default jika tidak ditemukan
            $sql_get_pa = "SELECT account_type, bank_or_provider FROM payment_accounts WHERE id = ?";
            $stmt_get_pa = $conn->prepare($sql_get_pa);
            if ($stmt_get_pa) {
                $stmt_get_pa->bind_param("i", $payment_data['payment_account_id']);
                $stmt_get_pa->execute();
                $res_pa = $stmt_get_pa->get_result();
                if ($pa_data = $res_pa->fetch_assoc()) {
                    $payment_method_str = $pa_data['account_type'] . ($pa_data['bank_or_provider'] ? ' (' . $pa_data['bank_or_provider'] . ')' : '');
                }
                $stmt_get_pa->close();
            }

            // 5. Insert ke tabel transactions
            $sql_insert_tx = "INSERT INTO transactions 
                              (invoice_id, user_id, package_name, limit_purchased, price, payment_method, status, created_at, paid_at, pg_data)
                              VALUES (?, ?, ?, ?, ?, ?, 'SUCCESS', ?, ?, ?)";
            $stmt_insert_tx = $conn->prepare($sql_insert_tx);
            
            // Konversi limit -1 menjadi 0 (karena transactions.limit_purchased adalah unsigned)
            $limit_purchased_for_tx = ($limit_to_add == -1) ? 0 : $limit_to_add; 
            // Konversi amount (DECIMAL) ke INT (asumsi price di transactions adalah INT)
            $price_for_tx = (int)$payment_data['amount']; 
            $pg_data_json = json_encode(["approved_by" => $_SESSION['user']['username'] ?? 'admin']); // Contoh data PG untuk manual

            // PERHATIAN: Pastikan tipe data user_id cocok (misal: INT)
            // Bind: s, i, s, i, i, s, s, s, s 
            // invoice_id, user_id, package_name, limit_purchased, price, payment_method, created_at, paid_at, pg_data
            $stmt_insert_tx->bind_param("sisiiisss", 
                $payment_data['invoice_id'], 
                $user_id_to_update, 
                $payment_data['package_name'], 
                $limit_purchased_for_tx, 
                $price_for_tx,
                $payment_method_str, 
                $payment_data['created_at'], // Gunakan created_at dari user_payments
                $paid_at,                   // Waktu saat ACC
                $pg_data_json
            );
            $stmt_insert_tx->execute();
            $stmt_insert_tx->close(); // Tutup statement
            // --- AKHIR BLOK BARU ---

            // 6. Commit transaksi
            $conn->commit();
            set_notification('success', 'Transaksi berhasil disetujui (ACC). Limit telah ditambahkan & riwayat dicatat.');

        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log("Gagal ACC Transaksi: " . $e->getMessage());
            set_notification('error', 'Gagal memproses persetujuan: ' . $e->getMessage());
        }
        header("Location: " . $redirect_url);
        exit;
        break; // break tidak akan tercapai karena ada exit()

    // --- AKSI: BATALKAN ---
    case 'cancel':
        try {
            $sql_cancel = "UPDATE user_payments SET status = 'cancelled', updated_at = NOW() WHERE id = ?";
            $stmt_cancel = $conn->prepare($sql_cancel);
            $stmt_cancel->bind_param("i", $payment_id);
            $stmt_cancel->execute();
            $stmt_cancel->close(); // Tutup statement
            
            set_notification('success', 'Transaksi berhasil dibatalkan.');
        } catch (mysqli_sql_exception $e) {
            set_notification('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
        header("Location: " . $redirect_url);
        exit;
        break; // break tidak akan tercapai

    // --- AKSI: HAPUS ---
    case 'delete':
        try {
            $sql_delete = "DELETE FROM user_payments WHERE id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("i", $payment_id);
            $stmt_delete->execute();
            $affected_rows = $stmt_delete->affected_rows; // Simpan affected rows
            $stmt_delete->close(); // Tutup statement
            
            if ($affected_rows > 0) {
                set_notification('success', 'Transaksi berhasil dihapus permanen.');
            } else {
                set_notification('error', 'Transaksi tidak ditemukan untuk dihapus.');
            }
        } catch (mysqli_sql_exception $e) {
            set_notification('error', 'Gagal menghapus: ' . $e->getMessage());
        }
        header("Location: " . $redirect_url);
        exit;
        break; // break tidak akan tercapai

    default:
        set_notification('error', 'Aksi tidak valid.');
        header("Location: " . $redirect_url);
        exit;
        break; // break tidak akan tercapai
}

$conn->close(); // Tutup koneksi di akhir (jika belum ditutup oleh exit())
?>

