<?php
// API Handler Penggunaan Tools
// Logika ini bertugas memverifikasi limit pengguna (publik/login), 
// mengurangi limit yang sesuai, dan mengarahkan pengguna ke URL tool.

// Tambahkan Output Buffering di baris paling atas untuk memastikan header redirect berfungsi
ob_start();

// Pastikan sesi aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php'; 
require_once __DIR__ . '/../includes/functions.php'; 

// Mengatur Content-Type ke HTML/Redirect, bukan JSON
header('Content-Type: text/html');

$root_url = "/dev3phd"; 
$tool_id = (int)($_GET['tool_id'] ?? 0);

if ($tool_id === 0) {
    redirect($root_url . '/public/dashboard-klien.php?error=Tool%20ID%20tidak%20valid.');
    exit;
}

// --- Ambil info tool (Tambahkan is_active ke SELECT) ---
$tool_data = null;
if ($conn) {
    // Memastikan tools aktif dan mengambil limit_cost
    $stmt = $conn->prepare("SELECT id, name, url, limit_cost, usage_count FROM tools WHERE id = ? AND is_active = 'active'");
    if ($stmt) {
        $stmt->bind_param("i", $tool_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $tool_data = $result->fetch_assoc();
        $stmt->close();
    }
}

if (!$tool_data) {
    redirect($root_url . '/public/dashboard-klien.php?error=Tool%20tidak%20ditemukan%20atau%20tidak%20aktif.');
    exit;
}

$limit_cost = (int)$tool_data['limit_cost'];
$destination_url = $tool_data['url'];
$is_logged_in = isLoggedIn();

// --- 1. Tentukan Limit Saat Ini ---
if ($is_logged_in) {
    // Pengguna Terdaftar
    $user_id = (int)($_SESSION['user']['user_id'] ?? 0);
    $user_limit = 0; // Default
    
    // Ambil limit dari database menggunakan Prepared Statement (Keamanan)
    if ($user_id > 0 && $conn) {
        $stmt_limit = $conn->prepare("SELECT limit_tools FROM users WHERE id = ?");
        if ($stmt_limit) {
            $stmt_limit->bind_param("i", $user_id);
            $stmt_limit->execute();
            $result_limit = $stmt_limit->get_result();
            if ($row = $result_limit->fetch_assoc()) {
                $user_limit = (int)$row['limit_tools'];
            }
            $stmt_limit->close();
        }
    }
} else {
    // Pengunjung Publik
    if (!isset($_SESSION['public_limit'])) {
        $_SESSION['public_limit'] = 3; 
    }
    $user_limit = (int)$_SESSION['public_limit'];
}

// --- 2. Cek Limit ---
if ($user_limit < $limit_cost) {
    // Tambahkan pesan error yang lebih jelas
    $error_message = urlencode("Limit Anda ({$user_limit}x) tidak cukup. Biaya tool ini {$limit_cost}x.");
    redirect($root_url . '/public/dashboard-klien.php?error=' . $error_message);
    exit;
}

// --- 3. Kurangi Limit & Catat Penggunaan ---
try {
    if ($is_logged_in) {
        // Kurangi limit di database
        $update_sql = "UPDATE users SET limit_tools = limit_tools - ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ii", $limit_cost, $user_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Kurangi limit di session
        $_SESSION['public_limit'] -= $limit_cost;
    }

    // Catat penggunaan tool (untuk semua user, baik login maupun publik)
    $usage_sql = "UPDATE tools SET usage_count = usage_count + 1 WHERE id = ?";
    $usage_stmt = $conn->prepare($usage_sql);
    $usage_stmt->bind_param("i", $tool_id);
    $usage_stmt->execute();
    $usage_stmt->close();

} catch (Exception $e) {
    // Log error, tetapi jangan hentikan redirect (biarkan pengguna tetap menggunakan tool)
    error_log("Gagal mengurangi limit atau mencatat penggunaan: " . $e->getMessage());
}

// --- 4. REDIRECT KE URL TOOL YANG SEBENARNYA ---
// Pastikan URL tujuan memiliki $root_url jika itu adalah path relatif
if (substr($destination_url, 0, 1) === '/') {
    // Jika path sudah absolut dari root web (/tools/file.php)
    $final_url = $destination_url;
} elseif (substr($destination_url, 0, 4) === 'http') {
     // Jika ini adalah URL eksternal
    $final_url = $destination_url;
} else {
    // Jika ini adalah path relatif (e.g., tools/file.php), tambahkan root
    $final_url = $root_url . '/' . $destination_url;
}

// Lakukan redirect
redirect($final_url);
exit;
?>
