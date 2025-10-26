<?php
// Tentukan header agar browser menginterpretasikan respons sebagai JSON
header('Content-Type: application/json');
// Izinkan akses dari origin tertentu jika diperlukan (untuk CORS), sesuaikan dengan lingkungan Anda
// header('Access-Control-Allow-Origin: *'); 
session_start();

// --- 1. INCLUDE FILE KONFIGURASI DATABASE ---
// Asumsi: config.php berada satu level di atas folder 'api'.
include_once __DIR__ . '/../config.php';
// Variabel koneksi $conn (mysqli object) sekarang tersedia secara global.

// Fungsi helper untuk mengirimkan respons JSON
function kirimResponsJson($status, $pesan, $data = []) {
    echo json_encode(['status' => $status, 'pesan' => $pesan, 'data' => $data]);
    exit;
}

// Pastikan hanya menerima permintaan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimResponsJson('gagal', 'Metode permintaan tidak valid. Hanya POST yang diizinkan.');
}

// Pastikan koneksi database berhasil dibuat
global $conn;
if ($conn->connect_error) {
    // Jika $conn gagal terhubung (meskipun sudah di-handle di config.php, ini adalah safety net)
    kirimResponsJson('gagal', 'Koneksi database gagal. Silakan periksa config.php.');
}

// Ambil data yang dikirim melalui POST
$data_post = $_POST;
$aksi = $data_post['action'] ?? ''; // Tentukan aksi (save, delete)

// Cek apakah aksi telah ditentukan
if (empty($aksi)) {
    kirimResponsJson('gagal', 'Aksi (action) harus ditentukan.');
}

// Cek autentikasi & otorisasi admin (PENTING! Ganti dengan mekanisme autentikasi Anda)
// if (!isset($_SESSION['user_id']) || !hasRole(['admin', 'superuser'])) {
//     kirimResponsJson('gagal', 'Akses ditolak. Anda tidak memiliki izin yang diperlukan.');
// }

try {
    switch ($aksi) {
        case 'save':
            // --- Aksi Simpan (untuk Tambah dan Edit) ---
            
            $id_akun = $data_post['id'] ?? null; // ID akan ada jika ini adalah operasi EDIT
            // Sanitasi dan pembersihan data. Variabel disamakan dengan kolom tabel.
            $account_name = trim($data_post['account_name'] ?? '');
            $account_number = trim($data_post['account_number'] ?? '');
            $bank_or_provider = trim($data_post['bank_or_provider'] ?? ''); // Menyesuaikan dengan kolom tabel
            $account_type = trim($data_post['account_type'] ?? '');         // Kolom baru
            $is_active = (int)($data_post['is_active'] ?? 0);               // 1 atau 0
            $is_default = (int)($data_post['is_default'] ?? 0);             // Kolom baru, 1 atau 0

            // Validasi input minimum
            if (empty($account_name) || empty($bank_or_provider) || empty($account_number) || empty($account_type)) {
                kirimResponsJson('gagal', 'Semua bidang Akun Pembayaran (Nama, Penyedia/Bank, Nomor, dan Tipe) wajib diisi.');
            }

            if ($id_akun) {
                // UPDATE (EDIT)
                $sql = "UPDATE payment_accounts SET 
                            account_name = ?, 
                            bank_or_provider = ?, 
                            account_number = ?,
                            account_type = ?,
                            is_active = ?,
                            is_default = ?,
                            updated_at = NOW()
                        WHERE id = ?";
                
                $stmt = $conn->prepare($sql);
                // Bind parameter: ssssiis (account_name, bank_or_provider, account_number, account_type, is_active, is_default, id_akun)
                $stmt->bind_param("ssssiii", $account_name, $bank_or_provider, $account_number, $account_type, $is_active, $is_default, $id_akun);
                $pesan_sukses = 'Akun Pembayaran berhasil diperbarui.';

            } else {
                // INSERT (TAMBAH BARU)
                $sql = "INSERT INTO payment_accounts (
                            account_name, 
                            bank_or_provider, 
                            account_number, 
                            account_type, 
                            is_active, 
                            is_default,
                            created_at,
                            updated_at
                        )
                        VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
                
                $stmt = $conn->prepare($sql);
                // Bind parameter: ssssii (account_name, bank_or_provider, account_number, account_type, is_active, is_default)
                $stmt->bind_param("ssssii", $account_name, $bank_or_provider, $account_number, $account_type, $is_active, $is_default);
                $pesan_sukses = 'Akun Pembayaran baru berhasil ditambahkan.';
            }
            
            // Cek jika prepared statement gagal
            if (!$stmt) {
                 kirimResponsJson('gagal', 'Gagal menyiapkan query SQL: ' . $conn->error);
            }

            // Eksekusi query
            if ($stmt->execute()) {
                kirimResponsJson('sukses', $pesan_sukses);
            } else {
                kirimResponsJson('gagal', 'Eksekusi query gagal: ' . $stmt->error);
            }

            $stmt->close();

            break;

        case 'delete':
            // --- Aksi Hapus ---
            $id_akun = $data_post['id'] ?? null;
            
            if (empty($id_akun)) {
                kirimResponsJson('gagal', 'ID akun pembayaran yang akan dihapus tidak ditemukan.');
            }

            // DELETE
            $sql = "DELETE FROM payment_accounts WHERE id = ?";
            $stmt = $conn->prepare($sql);
            
            if (!$stmt) {
                 kirimResponsJson('gagal', 'Gagal menyiapkan query SQL: ' . $conn->error);
            }
            
            // Bind parameter: id (i)
            $stmt->bind_param("i", $id_akun);

            // Eksekusi query
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    kirimResponsJson('sukses', 'Akun Pembayaran berhasil dihapus.');
                } else {
                    kirimResponsJson('gagal', 'Akun Pembayaran tidak ditemukan atau sudah terhapus.');
                }
            } else {
                kirimResponsJson('gagal', 'Eksekusi query gagal: ' . $stmt->error);
            }
            
            $stmt->close();
            
            break;

        default:
            kirimResponsJson('gagal', 'Aksi yang ditentukan tidak valid (' . htmlspecialchars($aksi) . ').');
            break;
    }

} catch (\Exception $e) {
    // Tangani error umum yang mungkin terjadi di luar mysqli
    error_log("General Error: " . $e->getMessage());
    kirimResponsJson('gagal', 'Terjadi kesalahan server: ' . $e->getMessage());
}
?>
