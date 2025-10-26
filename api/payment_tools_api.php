<?php
// api/payment_tools_api.php
// Handler untuk CRUD (Create, Update, Delete) tabel 'payment_accounts'

session_start();
$root_url = "/dev3phd"; 

// Muat koneksi database ($conn) dan functions (untuk redirect dan hasRole)
require_once __DIR__ . '/../config.php'; 
require_once __DIR__ . '/../includes/functions.php'; 

// Tentukan halaman redirect (untuk sukses atau error)
$redirect_page = $root_url . '/admin/payment_tools.php';

// --- 1. OTORISASI ---
// Pastikan hanya admin/superuser yang bisa mengakses
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php');
}

// --- 2. VALIDASI REQUEST ---
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect($redirect_page . '?error=' . urlencode('Metode tidak diizinkan.'));
}

global $conn;
$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        // --- CREATE ---
        case 'create':
            // Ambil data
            $account_name = trim($_POST['account_name'] ?? '');
            $account_number = trim($_POST['account_number'] ?? '');
            $bank_or_provider = trim($_POST['bank_or_provider'] ?? '');
            $account_type = $_POST['account_type'] ?? '';
            $is_active = (int)($_POST['is_active'] ?? 0);
            $is_default = (int)($_POST['is_default'] ?? 0);

            // Validasi
            if (empty($account_name) || empty($account_number) || empty($bank_or_provider) || empty($account_type)) {
                redirect($redirect_page . '?error=' . urlencode('Semua field wajib diisi.'));
            }

            // Query INSERT
            $sql = "INSERT INTO payment_accounts 
                        (account_name, account_number, bank_or_provider, account_type, is_active, is_default, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $stmt = $conn->prepare($sql);
            // s: string, i: integer
            $stmt->bind_param("ssssii", 
                $account_name, 
                $account_number, 
                $bank_or_provider, 
                $account_type, 
                $is_active, 
                $is_default
            );
            
            if ($stmt->execute()) {
                redirect($redirect_page . '?success=' . urlencode('Metode pembayaran baru berhasil ditambahkan.'));
            } else {
                redirect($redirect_page . '?error=' . urlencode('Gagal menyimpan ke database: ' . $stmt->error));
            }
            $stmt->close();
            break;

        // --- UPDATE ---
        case 'update':
            // Ambil data
            $account_id = (int)($_POST['account_id'] ?? 0);
            $account_name = trim($_POST['account_name'] ?? '');
            $account_number = trim($_POST['account_number'] ?? '');
            $bank_or_provider = trim($_POST['bank_or_provider'] ?? '');
            $account_type = $_POST['account_type'] ?? '';
            $is_active = (int)($_POST['is_active'] ?? 0);
            $is_default = (int)($_POST['is_default'] ?? 0);

            // Validasi
            if (empty($account_id) || empty($account_name) || empty($account_number) || empty($bank_or_provider) || empty($account_type)) {
                redirect($redirect_page . '?action=edit&id=' . $account_id . '&error=' . urlencode('Semua field wajib diisi.'));
            }

            // Query UPDATE
            $sql = "UPDATE payment_accounts SET 
                        account_name = ?,
                        account_number = ?,
                        bank_or_provider = ?,
                        account_type = ?,
                        is_active = ?,
                        is_default = ?,
                        updated_at = NOW()
                    WHERE id = ?";
            
            $stmt = $conn->prepare($sql);
            // s: string, i: integer
            $stmt->bind_param("ssssiii", 
                $account_name, 
                $account_number, 
                $bank_or_provider, 
                $account_type, 
                $is_active, 
                $is_default,
                $account_id
            );
            
            if ($stmt->execute()) {
                redirect($redirect_page . '?action=edit&id=' . $account_id . '&success=' . urlencode('Metode pembayaran berhasil diperbarui.'));
            } else {
                redirect($redirect_page . '?action=edit&id=' . $account_id . '&error=' . urlencode('Gagal memperbarui database: ' . $stmt->error));
            }
            $stmt->close();
            break;

        // --- DELETE ---
        // (Aksi ini bisa Anda panggil dari halaman daftar nantinya)
        case 'delete':
            $account_id = (int)($_POST['account_id'] ?? 0);

            if (empty($account_id)) {
                redirect($redirect_page . '?error=' . urlencode('ID Akun tidak ditemukan.'));
            }

            // TODO: Cek apakah akun ini dipakai di tabel user_payments
            // (Untuk saat ini, kita langsung hapus)

            $sql = "DELETE FROM payment_accounts WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $account_id);

            if ($stmt->execute()) {
                // Redirect ke halaman daftar (jika ada) atau halaman form
                redirect($redirect_page . '?success=' . urlencode('Akun berhasil dihapus.'));
            } else {
                redirect($redirect_page . '?error=' . urlencode('Gagal menghapus akun: ' . $stmt->error));
            }
            $stmt->close();
            break;

        default:
            redirect($redirect_page . '?error=' . urlencode('Aksi tidak valid.'));
            break;
    }

} catch (mysqli_sql_exception $e) {
    error_log("Error API Pembayaran: " . $e->getMessage());
    $error_msg = urlencode('Terjadi kesalahan database: ' . $e->getMessage());
    redirect($redirect_page . '?error=' . $error_msg);
} catch (Exception $e) {
    error_log("Error Umum API Pembayaran: " . $e->getMessage());
    $error_msg = urlencode('Terjadi kesalahan umum: ' . $e->getMessage());
    redirect($redirect_page . '?error=' . $error_msg);
}

// Tutup koneksi
$conn->close();
?>
