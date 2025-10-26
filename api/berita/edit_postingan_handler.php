<?php
// api/berita/edit_postingan_handler.php
// Menangani UPDATE data ke tabel 'post' dan UPLOAD/REPLACE file gambar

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
$post_id = (int)($_POST['post_id'] ?? 0);
$nama_gambar = $conn->real_escape_string($_POST['nama_gambar'] ?? '');
$jenis_post = $conn->real_escape_string($_POST['jenis_post'] ?? '');
$tanggal_expired_raw = $_POST['tanggal_expired'] ?? null;
$status = $conn->real_escape_string($_POST['status'] ?? 'pending');

if ($post_id === 0 || empty($nama_gambar) || empty($jenis_post) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Data wajib (ID, Nama, Jenis, Status) tidak boleh kosong.']);
    exit;
}

// PERBAIKAN: Tambahkan 'sidebar_header' ke array validasi
$valid_jenis = ['page_login', 'sidebar_header', 'berita', 'iklan', 'pengumuman'];
$valid_status = ['active', 'pending', 'nonaktif'];

if (!in_array($jenis_post, $valid_jenis) || !in_array($status, $valid_status)) {
    echo json_encode(['success' => false, 'message' => 'Jenis postingan atau Status tidak valid.']);
    exit;
}

// Konversi tanggal expired
$tanggal_expired_db = !empty($tanggal_expired_raw) ? date('Y-m-d H:i:s', strtotime($tanggal_expired_raw)) : NULL;

// --- 2. Ambil Data Gambar Lama (Penting untuk Hapus Jika Ada Update) ---
$old_link_gambar = '';
$sql_check = "SELECT link_gambar, jenis_post FROM post WHERE id = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("i", $post_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
$old_data = $result_check->fetch_assoc();
$stmt_check->close();

if (!$old_data) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Postingan dengan ID tersebut tidak ditemukan.']);
    exit;
}

$old_link_gambar = $old_data['link_gambar'];
$old_jenis_post = $old_data['jenis_post'];

// --- 3. PROSES UPLOAD/UPDATE FILE GAMBAR (Jika file baru diunggah) ---
$new_link_gambar = $old_link_gambar; // Default: pertahankan link lama
$new_link_gambar_for_response = false; // Untuk konfirmasi refresh frontend

if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['image_file'];
    
    // Konfigurasi Upload
    $sub_dir = str_replace('_', '-', $jenis_post); 
    $upload_dir = __DIR__ . "/../../../upload/{$sub_dir}/"; // Naik 3 level: /api/berita/ -> / -> /upload/page-login/
    $base_url_dir = "/upload/{$sub_dir}/"; 

    // Validasi & Keamanan (Sama seperti tambah_postingan)
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
    $max_size = 5 * 1024 * 1024;
    
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
        echo json_encode(['success' => false, 'message' => "Gagal membuat folder upload di server: {$sub_dir}."]);
        exit;
    }
    if (!in_array($file['type'], $allowed_mimes) || $file['size'] > $max_size) {
        echo json_encode(['success' => false, 'message' => 'File tidak valid (tipe/ukuran). Maks: 5MB (JPG/PNG/WEBP).']);
        exit;
    }

    // Buat nama file baru yang unik
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $new_file_name = uniqid('post_edit_') . '.' . $file_extension;
    $target_file = $upload_dir . $new_file_name;
    
    // Pindahkan file baru
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        
        // **BERHASIL UPLOAD BARU:** Update link di DB dan hapus gambar lama.
        $new_link_gambar = $base_url_dir . $new_file_name;
        $new_link_gambar_for_response = true;
        
        // Hapus gambar lama HANYA JIKA link_gambar lama ada dan BUKAN gambar default
        if (!empty($old_link_gambar)) {
            $full_path_old_file = __DIR__ . '/../../..' . $old_link_gambar;
            // Cek apakah file lama adalah file yang sama (misal: jika link_gambar di DB sama dengan link_gambar default)
            // Asumsi link gambar default BUKAN di folder /upload/...
            if (file_exists($full_path_old_file) && strpos($old_link_gambar, '/upload/') !== false) {
                unlink($full_path_old_file);
            }
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file baru yang diunggah. Cek izin folder server.']);
        exit;
    }
}
// --- 4. EKSEKUSI UPDATE DATABASE ---
$sql_update = "UPDATE post SET 
                nama_gambar = ?, 
                link_gambar = ?, 
                jenis_post = ?, 
                tanggal_expired = ?, 
                status = ?
               WHERE id = ?";

$stmt_update = $conn->prepare($sql_update);

if ($stmt_update === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan statement SQL UPDATE: ' . $conn->error]);
    exit;
}

// Bind parameter (s: string, i: integer)
$stmt_update->bind_param("sssssi", 
    $nama_gambar, 
    $new_link_gambar, 
    $jenis_post, 
    $tanggal_expired_db, 
    $status,
    $post_id
);


if ($stmt_update->execute()) {
    echo json_encode([
        'success' => true, 
        'message' => 'Postingan berhasil diperbarui!',
        'new_link_gambar' => $new_link_gambar_for_response // Kirim flag untuk refresh
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal mengeksekusi query database UPDATE: ' . $stmt_update->error]);
}

$stmt_update->close();
$conn->close();
?>
