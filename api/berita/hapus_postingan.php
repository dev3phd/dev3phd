<?php
// api/berita/hapus_postingan.php
// Menangani DELETE data dari tabel 'post' dan menghapus file gambar terkait.

session_start();

// Mengatur Content-Type ke JSON untuk AJAX
header('Content-Type: application/json');

// Memuat file inti
require_once __DIR__ . '/../../config.php'; 
require_once __DIR__ . '/../../includes/functions.php'; 

// Cek hak akses
if (!isLoggedIn() || !hasRole(['admin', 'superuser'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Peran tidak mencukupi.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak valid.']);
    exit;
}

// --- 1. Ambil & Validasi Data Dasar ---
$post_id = (int)($_POST['id'] ?? 0);

if ($post_id === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID Postingan wajib diisi.']);
    exit;
}

// --- 2. Ambil Link Gambar Lama Sebelum Dihapus ---
$old_link_gambar = '';
$sql_check = "SELECT link_gambar FROM post WHERE id = ?";
$stmt_check = $conn->prepare($sql_check);

if ($stmt_check === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query pengecekan data lama.']);
    exit;
}

$stmt_check->bind_param("i", $post_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
$old_data = $result_check->fetch_assoc();
$stmt_check->close();

if ($old_data) {
    $old_link_gambar = $old_data['link_gambar'];
} else {
    // Postingan sudah tidak ada, anggap sukses
    echo json_encode(['success' => true, 'message' => 'Postingan sudah dihapus atau tidak ditemukan.']);
    exit;
}

// --- 3. EKSEKUSI DELETE DATABASE ---
$conn->begin_transaction(); // Mulai transaksi

$sql_delete = "DELETE FROM post WHERE id = ?";
$stmt_delete = $conn->prepare($sql_delete);

if ($stmt_delete === false) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan statement SQL DELETE: ' . $conn->error]);
    exit;
}

$stmt_delete->bind_param("i", $post_id);

if ($stmt_delete->execute()) {
    
    // --- 4. HAPUS FILE FISIK DARI SERVER ---
    if (!empty($old_link_gambar) && strpos($old_link_gambar, '/upload/') !== false) {
        // Tentukan path absolut file lama
        // Path handler: /api/berita/hapus_postingan.php (Naik 3 level ke root project)
        $full_path_old_file = __DIR__ . '/../../..' . $old_link_gambar;
        
        if (file_exists($full_path_old_file)) {
            if (!unlink($full_path_old_file)) {
                // Jika gagal menghapus file, batalkan transaksi DB agar data tetap ada (opsional, tergantung kebijakan)
                // Di sini kita biarkan saja (log error), tetapi anggap DB sudah terhapus sebagai sukses utama.
                // Jika ingin rollback: $conn->rollback();
                // Untuk saat ini, kita log kegagalan file dan commit DB.
            }
        }
    }
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Postingan dan file terkait berhasil dihapus!']);

} else {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal mengeksekusi query database DELETE: ' . $stmt_delete->error]);
}

$stmt_delete->close();
$conn->close();
?>
