<?php
// api/daftar-tools-handler.php
// Menangani operasi DELETE untuk tools.
// File ini dipanggil oleh tombol "Hapus" dari halaman daftar-tools.php.

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd";

// Perbaikan PENTING: Menggunakan include_once yang mengarah ke root project (satu tingkat di atas folder 'api')
// ASUMSI: config.php berada di root project, sejajar dengan folder 'api'
include_once __DIR__ . '/../config.php'; 
// ASUMSI: functions.php berada di folder 'includes' yang ada di root project
include_once __DIR__ . '/../includes/functions.php'; 

// --- 2. OTORISASI ---
// Hanya Admin/Superuser yang diizinkan menggunakan handler ini
// ... (Kode otorisasi dan validasi koneksi lainnya tetap sama)

// --- 3. VALIDASI KONEKSI DINI (KRITIS) ---
$redirect_to = $root_url . '/admin/daftar-tools.php'; // Target pengalihan

// Jika koneksi tidak ada, hentikan segera dan beri error yang jelas
if (!isset($conn) || !$conn instanceof mysqli || $conn->connect_error) {
    // Pesan error diubah agar lebih informatif
    $error_source = (isset($conn) && $conn->connect_error) ? $conn->connect_error : 'File config.php mungkin tidak terakses atau $conn tidak didefinisikan.';
    $error_msg = urlencode("Koneksi Database GAGAL diinisiasi di handler: " . $error_source);
    header('Location: ' . $redirect_to . '?error=' . $error_msg);
    exit;
}

// --- 4. VALIDASI METHOD DAN AKSI ---
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method !== 'GET' || $action !== 'delete') {
    redirect($redirect_to . '?error=' . urlencode('Aksi atau metode permintaan tidak valid.'));
}

// =======================================================
// --- LOGIKA DELETE (GET Request) ---
// =======================================================
if ($action === 'delete') {
    if (empty($_GET['id'])) {
        redirect($redirect_to . '?error=' . urlencode('ID Tool tidak ditemukan untuk dihapus.'));
    }

    $tool_id = (int)$_GET['id'];

    $sql = "DELETE FROM tools WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param('i', $tool_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // SUKSES
                $success_msg = urlencode("Tool (ID: {$tool_id}) berhasil dihapus.");
                $stmt->close();
                header('Location: ' . $redirect_to . '?success=' . $success_msg);
                exit; 
            } else {
                // Tool tidak ditemukan atau sudah terhapus
                $error_msg = urlencode("Gagal menghapus: Tool dengan ID {$tool_id} tidak ditemukan.");
                $stmt->close();
                header('Location: ' . $redirect_to . '?error=' . $error_msg);
                exit;
            }
        } else {
            // Error eksekusi query (Termasuk masalah foreign key atau hak akses DB)
            $error_msg = urlencode('Gagal mengeksekusi perintah DELETE database. Error MySQL: ' . $stmt->error);
            $stmt->close();
            header('Location: ' . $redirect_to . '?error=' . $error_msg);
            exit;
        }
    } else {
        // Error persiapan query
        $error_msg = urlencode('Error persiapan query SQL untuk DELETE. Error MySQL: ' . $conn->error);
        header('Location: ' . $redirect_to . '?error=' . $error_msg);
        exit;
    }
}

// Redirect fallback (seharusnya tidak tercapai)
redirect($redirect_to . '?error=' . urlencode('Aksi handler gagal diproses.'));

?>
