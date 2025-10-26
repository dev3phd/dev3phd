<?php
// api/tambah_postingan_handler.php
// Menangani INSERT data ke tabel 'post' dan UPLOAD file gambar

session_start();

// Mengatur Content-Type ke JSON untuk AJAX
header('Content-Type: application/json');

// Memuat file inti (koneksi database dan fungsi helper)
require_once __DIR__ . '/../config.php'; 
require_once __DIR__ . '/../includes/functions.php'; 

// --- BARU: Definisikan $root_url untuk menyimpan path absolut di DB ---
// Ini harus konsisten dengan $root_url yang didefinisikan di header/login.php
$root_url = "/dev3phd"; 

// Cek hak akses: Hanya Admin dan Superuser yang diizinkan
if (!isLoggedIn() || !hasRole(['admin', 'superuser'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Peran tidak mencukupi.']);
    exit;
}

// Hanya proses jika metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak valid.']);
    exit;
}

// Ambil dan validasi jenis_post dulu, karena akan digunakan untuk path upload
$jenis_post = $conn->real_escape_string($_POST['jenis_post'] ?? '');
// PERUBAHAN: Menambahkan 'sidebar_header' ke array validasi
$valid_jenis = ['page_login', 'sidebar_header', 'berita', 'iklan', 'pengumuman'];

if (!in_array($jenis_post, $valid_jenis)) {
    echo json_encode(['success' => false, 'message' => 'Jenis postingan tidak valid.']);
    exit;
}

// --- 1. PROSES UPLOAD FILE ---
$link_gambar = ''; // Inisialisasi path gambar yang akan disimpan ke DB
$sub_dir = str_replace('_', '-', $jenis_post); // Contoh: page_login -> page-login | sidebar_header -> sidebar-header
// Target folder fisik: /dev3phd/upload/page-login/
$upload_dir = __DIR__ . "/../../upload/{$sub_dir}/"; 

// Path URL yang disimpan di database (RELATIF terhadap $root_url)
// Contoh: /upload/page-login/
// PERBAIKAN UTAMA: MENGHAPUS $root_url DARI PATH DB
$base_url_dir = "/upload/{$sub_dir}/"; 

// Pastikan folder upload ada (dan spesifik untuk jenis_post)
if (!is_dir($upload_dir)) {
    // Coba buat folder jika belum ada (izin 0777 untuk development, true untuk recursive)
    if (!mkdir($upload_dir, 0777, true)) {
        echo json_encode(['success' => false, 'message' => "Gagal membuat folder upload di server: {$sub_dir}. Cek izin folder induk."]);
        exit;
    }
}

if (!isset($_FILES['image_file']) || $_FILES['image_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Gagal mengunggah file. Pastikan file telah dipilih.']);
    exit;
}

$file = $_FILES['image_file'];

// Validasi Tipe File (MIME Type)
$allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($file['type'], $allowed_mimes)) {
    echo json_encode(['success' => false, 'message' => 'Format file tidak didukung. Harap gunakan JPG, PNG, atau WEBP.']);
    exit;
}

// Validasi Ukuran File (5MB = 5 * 1024 * 1024 bytes)
$max_size = 5 * 1024 * 1024;
if ($file['size'] > $max_size) {
    echo json_encode(['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 5MB.']);
    exit;
}

// Membuat nama file yang unik dan aman (sesuai permintaan: jenis_post + tanggal upload + unik ID)
$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$timestamp = date('YmdHis'); // Tanggal dan waktu upload
// Nama file: jenis_post_YYYYMMDDHHmmss_uniqueID.ext
$new_file_name = "{$jenis_post}_" . $timestamp . '_' . uniqid() . '.' . $file_extension;

$target_file = $upload_dir . $new_file_name;
$link_gambar = $base_url_dir . $new_file_name; // Path URL RELATIF untuk DB

// Pindahkan file dari temporary location ke folder target
if (!move_uploaded_file($file['tmp_name'], $target_file)) {
    echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file yang diunggah. Cek izin folder server.']);
    exit;
}

// --- 2. AMBIL DATA FORM & SIMPAN KE DB ---
$nama_gambar = $conn->real_escape_string($_POST['nama_gambar'] ?? '');
$tanggal_expired_raw = $_POST['tanggal_expired'] ?? null;
$status = $conn->real_escape_string($_POST['status'] ?? 'pending');

// Validasi data lain
if (empty($nama_gambar) || empty($status)) {
    // Jika upload berhasil tapi data form kosong, kita hapus file yang sudah terunggah
    if (!empty($target_file) && file_exists($target_file)) {
        unlink($target_file);
    }
    echo json_encode(['success' => false, 'message' => 'Semua field wajib diisi (Nama, Jenis, Status).']);
    exit;
}

// Konversi tanggal expired
$tanggal_expired_db = null; // Default NULL
if (!empty($tanggal_expired_raw)) {
    $tanggal_expired_db = date('Y-m-d H:i:s', strtotime($tanggal_expired_raw));
}


// Validasi Status
$valid_status = ['active', 'pending', 'nonaktif'];

if (!in_array($status, $valid_status)) {
    // Jika validasi ENUM gagal, hapus juga file
    if (!empty($target_file) && file_exists($target_file)) {
        unlink($target_file);
    }
    echo json_encode(['success' => false, 'message' => 'Status postingan tidak valid.']);
    exit;
}

// Query INSERT menggunakan Prepared Statement
$sql = "INSERT INTO post (nama_gambar, link_gambar, jenis_post, tanggal_expired, status) VALUES (?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    // Hapus file jika query gagal disiapkan
    if (!empty($target_file) && file_exists($target_file)) {
        unlink($target_file);
    }
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan statement SQL: ' . $conn->error]);
    exit;
}

// Bind parameter (Semua sebagai string 's' untuk kompatibilitas, termasuk tanggal)
$stmt->bind_param("sssss", $nama_gambar, $link_gambar, $jenis_post, $tanggal_expired_db, $status);


if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Postingan dan Gambar berhasil diunggah dan disimpan!']);
} else {
    http_response_code(500);
    // Hapus file jika INSERT ke database gagal
    if (!empty($target_file) && file_exists($target_file)) {
        unlink($target_file);
    }
    echo json_encode(['success' => false, 'message' => 'Gagal mengeksekusi query database: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
