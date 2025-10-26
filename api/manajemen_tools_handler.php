<?php
// api/manajemen_tools_handler.php
// Menangani operasi CREATE (Tambah) dan UPDATE (Edit) tools.

// KRITIS: Memulai sesi agar user role dapat dikenali oleh hasRole()
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd";

// Perbaikan PENTING: Menggunakan include_once yang mengarah ke root project (satu tingkat di atas folder 'api')
// ASUMSI: config.php berada di root project, sejajar dengan folder 'api'
include_once __DIR__ . '/../config.php'; 
// ASUMSI: functions.php berada di folder 'includes' yang ada di root project
include_once __DIR__ . '/../includes/functions.php'; 

// --- 2. OTORISASI ---
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php');
}

// --- 3. VALIDASI KONEKSI DINI (KRITIS) ---
$redirect_to = $root_url . '/admin/daftar-tools.php'; // Arahkan kembali ke halaman daftar tools
$redirect_to_form = $root_url . '/admin/manajemen_tools.php'; // Untuk error yang mengarahkan kembali ke form

// Jika koneksi tidak ada, hentikan segera dan beri error yang jelas
if (!isset($conn) || !$conn instanceof mysqli || ($conn->connect_error ?? false)) {
    $error_source = (isset($conn) && $conn->connect_error) ? $conn->connect_error : 'File config.php mungkin tidak terakses atau $conn tidak didefinisikan.';
    $error_msg = urlencode("Koneksi Database GAGAL diinisiasi di handler: " . $error_source);
    header('Location: ' . $redirect_to . '?error=' . $error_msg);
    exit;
}

// --- 4. VALIDASI METHOD DAN AKSI ---
$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? ''; // Ambil aksi dari POST form

// Hanya menerima POST
if ($method !== 'POST') {
    redirect($redirect_to . '?error=' . urlencode('Metode permintaan tidak valid.'));
}

// =======================================================
// --- LOGIKA FORM HANDLING ---
// =======================================================

// Pastikan semua input dasar ada
$name = $_POST['name'] ?? null;
$description = $_POST['description'] ?? null;
$url = $_POST['url'] ?? null;
$limit_cost = (int)($_POST['limit_cost'] ?? 1);
$is_active_string = $_POST['is_active'] ?? 'nonaktif'; // Menggunakan default 'nonaktif'
$tool_id = (int)($_POST['tool_id'] ?? 0); // Diperlukan untuk update

// --- PERBAIKAN URL OTOMATIS (PREFIX /tools/) ---
// Menghilangkan '/' di awal jika ada, lalu memastikan ada prefix '/tools/'
if (!empty($url)) {
    $clean_url = ltrim($url, '/'); // Hapus slash di depan (jika ada)
    
    // Periksa apakah sudah ada prefix tools/
    if (strpos($clean_url, 'tools/') !== 0) {
        $url = '/tools/' . $clean_url;
    } else {
        // Jika sudah ada 'tools/', pastikan hanya ada satu slash di depan
        $url = '/' . $clean_url;
    }
}
// ---------------------------------------------------

if (empty($name) || empty($url)) {
    // Tentukan ke mana redirect jika ada data yang hilang (ke form edit jika ID ada)
    $missing_data_redirect = $redirect_to_form;
    if ($action === 'update' && $tool_id > 0) {
        $missing_data_redirect .= "?action=edit&id={$tool_id}";
    }
    redirect($missing_data_redirect . '&error=' . urlencode('Nama Tool dan URL wajib diisi.'));
}

if ($action === 'create') {
    // --- CREATE LOGIC ---
    $default_usage = 0; 
    $default_icon = ""; 
    
    // Gunakan $is_active_string (string 'active' atau 'nonaktif')
    $sql = "INSERT INTO tools (name, description, url, limit_cost, is_active, usage_count, icon) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // BINDING 'sssiiss' (INI SUDAH BENAR UNTUK CREATE)
        $stmt->bind_param('sssiiss', $name, $description, $url, $limit_cost, $is_active_string, $default_usage, $default_icon);
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect($redirect_to . '?success=' . urlencode("Tool '{$name}' berhasil ditambahkan!"));
        } else {
            $error_msg = urlencode("Gagal menambahkan tool. Error MySQL: " . $stmt->error);
            $stmt->close();
            redirect($redirect_to_form . '?error=' . $error_msg);
        }
    } else {
        redirect($redirect_to_form . '?error=' . urlencode("Error persiapan query INSERT. Error MySQL: " . $conn->error));
    }
} 
elseif ($action === 'update') {
    // --- UPDATE LOGIC ---
    if ($tool_id === 0) {
        redirect($redirect_to . '?error=' . urlencode('ID Tool tidak ditemukan untuk aksi UPDATE.'));
    }

    // Gunakan $is_active_string (string 'active' atau 'nonaktif')
    $sql = "UPDATE tools SET name = ?, description = ?, url = ?, limit_cost = ?, is_active = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // ==================================================================
        // --- PERBAIKAN KRITIS ADA DI SINI ---
        // Tipe data yang benar adalah 'sssisi', bukan 'sssiis'
        // s = name (string)
        // s = description (string)
        // s = url (string)
        // i = limit_cost (integer)
        // s = is_active_string (string)
        // i = tool_id (integer)
        $stmt->bind_param('sssisi', $name, $description, $url, $limit_cost, $is_active_string, $tool_id);
        // ==================================================================
        
        if ($stmt->execute()) {
            $stmt->close();
            redirect($redirect_to . '?success=' . urlencode("Tool '{$name}' (ID: {$tool_id}) berhasil diperbarui!"));
        } else {
            $error_msg = urlencode("Gagal memperbarui tool. Error MySQL: " . $stmt->error);
            $stmt->close();
            redirect($redirect_to_form . "?action=edit&id={$tool_id}&error=" . $error_msg);
        }
    } else {
        redirect($redirect_to_form . '?error=' . urlencode("Error persiapan query UPDATE. Error MySQL: " . $conn->error));
    }
}
else {
    // Aksi yang tidak dikenali
    redirect($redirect_to . '?error=' . urlencode('Aksi handler tidak valid.'));
}
?>
