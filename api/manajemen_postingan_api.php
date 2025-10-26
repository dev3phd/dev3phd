<?php
// api/manajemen_postingan_api.php
// Mengambil data postingan dari tabel 'post' dengan filter, sorting, dan pagination

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Cek hak akses
if (!isLoggedIn() || !hasRole(['admin', 'superuser'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Peran tidak mencukupi.']);
    exit;
}

// Hanya proses metode GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak valid.']);
    exit;
}

// --- 1. Ambil & Sanitasi Parameter ---
$page = (int)($_GET['page'] ?? 1);
$limit = (int)($_GET['limit'] ?? 10);
$jenis_post = $_GET['jenis_post'] ?? '';
$status = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Hitung offset untuk pagination
$offset = ($page - 1) * $limit;
if ($offset < 0) $offset = 0;
if ($limit <= 0) $limit = 10; 

// --- 2. Bangun Klausa WHERE dan Parameter Binding ---
$where_clauses = [];
$bind_params = '';
$bind_values = [];

// Filter Jenis Post
if (!empty($jenis_post)) {
    $where_clauses[] = "jenis_post = ?";
    $bind_params .= 's';
    $bind_values[] = $jenis_post;
}

// Filter Status
if (!empty($status)) {
    $where_clauses[] = "status = ?";
    $bind_params .= 's';
    $bind_values[] = $status;
}

// Filter Tanggal Dibuat (Dari)
if (!empty($date_from)) {
    // Gunakan DATE() untuk membandingkan tanggal saja, tidak termasuk waktu
    $where_clauses[] = "DATE(tanggal_diupload) >= ?";
    $bind_params .= 's';
    $bind_values[] = $date_from;
}

// Filter Tanggal Dibuat (Sampai)
if (!empty($date_to)) {
    $where_clauses[] = "DATE(tanggal_diupload) <= ?";
    $bind_params .= 's';
    $bind_values[] = $date_to;
}

$where_sql = count($where_clauses) > 0 ? " WHERE " . implode(" AND ", $where_clauses) : "";


// --- 3. Hitung Total Data (untuk Pagination) ---
$count_sql = "SELECT COUNT(*) as total FROM post" . $where_sql;
$stmt_count = $conn->prepare($count_sql);

if ($stmt_count === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan hitungan data.']);
    exit;
}

// Bind parameter untuk query count
if (count($bind_values) > 0) {
    $stmt_count->bind_param($bind_params, ...$bind_values);
}

$stmt_count->execute();
$count_result = $stmt_count->get_result()->fetch_assoc();
$total_count = $count_result['total'];
$stmt_count->close();


// --- 4. Ambil Data Postingan Sebenarnya ---
$data_sql = "SELECT id, nama_gambar, link_gambar, jenis_post, status, tanggal_diupload, tanggal_expired 
             FROM post 
             " . $where_sql . "
             ORDER BY tanggal_diupload DESC 
             LIMIT ? OFFSET ?";

// Tambahkan parameter untuk LIMIT dan OFFSET
$bind_params_data = $bind_params . 'ii';
$bind_values_data = array_merge($bind_values, [$limit, $offset]);

$stmt_data = $conn->prepare($data_sql);

if ($stmt_data === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query data: ' . $conn->error]);
    exit;
}

// Bind parameter untuk query data
$stmt_data->bind_param($bind_params_data, ...$bind_values_data);
$stmt_data->execute();
$data_result = $stmt_data->get_result();

$posts = [];
while ($row = $data_result->fetch_assoc()) {
    $posts[] = $row;
}

$stmt_data->close();
$conn->close();

// --- 5. Keluarkan Hasil ---
echo json_encode([
    'success' => true,
    'data' => $posts,
    'total_count' => $total_count,
    'message' => 'Data berhasil dimuat.'
]);
?>
