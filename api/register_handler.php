<?php
// api/register_handler.php
session_start();

// Muat file-file inti
// config.php akan membuat variabel $conn
require_once __DIR__ . '/../config.php'; 
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/send_email.php'; // PENTING: Muat fungsi pengiriman email

// Ambil root_url
$root_url = $_SESSION['root_url'] ?? '/dev3phd';

// Langsung gunakan variabel koneksi $conn dari config.php
// Hapus baris $conn = getDbConnection();

// Cek apakah permintaan adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($root_url . '/login.php');
}

// 1. Ambil data dari POST
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// 2. Validasi Input
if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
    redirect($root_url . '/login.php?show=register&error_register=1'); // Error 1: Field kosong
}
if (strlen($password) < 8) {
    redirect($root_url . '/login.php?show=register&error_register=5'); // Error 5: Password pendek
}
if ($password !== $confirm_password) {
    redirect($root_url . '/login.php?show=register&error_register=4'); // Error 4: Password tidak cocok
}

// 3. Cek Duplikasi
// Cek apakah email sudah ada
$stmt_check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt_check_email->bind_param("s", $email);
$stmt_check_email->execute();
$result_check_email = $stmt_check_email->get_result();

if ($result_check_email->num_rows > 0) {
    $stmt_check_email->close();
    $conn->close();
    redirect($root_url . '/login.php?show=register&error_register=2'); // Error 2: Email terdaftar
}
$stmt_check_email->close();

// Cek apakah username sudah ada
$stmt_check_username = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt_check_username->bind_param("s", $username);
$stmt_check_username->execute();
$result_check_username = $stmt_check_username->get_result();

if ($result_check_username->num_rows > 0) {
    $stmt_check_username->close();
    $conn->close();
    redirect($root_url . '/login.php?show=register&error_register=3'); // Error 3: Username terdaftar
}
$stmt_check_username->close();


// 4. Buat User Baru (dengan status 'pending' dan verification_code)
$password_hash = password_hash($password, PASSWORD_BCRYPT);
$role = 'user'; // Otomatis jadi user

// --- LOGIKA BARU UNTUK limit_tools BERDASARKAN ROLE ---
$limit_tools = 100; // Default (fallback)

if ($role === 'user') {
    $limit_tools = 20; // Jika role adalah 'user', batasi menjadi 20
} 
// Anda bisa menambahkan logika lain di sini (misal: if ($role === 'admin') $limit_tools = 9999;)
// --------------------------------------------------------

$foto_profil = 'default.png'; // Default foto
// Kolom Verifikasi
$status = 'pending'; // Status awal: menunggu verifikasi
// Menggunakan random_bytes(20) menghasilkan 40 karakter hex string, cukup unik.
$verification_code = bin2hex(random_bytes(20)); 

$stmt_insert = $conn->prepare("INSERT INTO users 
    (username, email, password_hash, role, limit_tools, foto_profil, status, verification_code, tanggal_dibuat) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
$stmt_insert->bind_param("ssssisss", 
    $username, 
    $email, 
    $password_hash, 
    $role, 
    $limit_tools, // Sekarang nilainya 20 jika role = user
    $foto_profil,
    $status, // 'pending'
    $verification_code // Kode Verifikasi
);

if ($stmt_insert->execute()) {
    // 5. Registrasi berhasil - KIRIM EMAIL VERIFIKASI
    
    $email_sent = sendVerificationEmail($email, $username, $verification_code, $root_url);
    
    if ($email_sent) {
        // Email berhasil terkirim
        redirect($root_url . '/login.php?success=1'); 
    } else {
        // Email gagal terkirim (Akun tetap dibuat, tapi user harus diberitahu)
        error_log("Gagal mengirim verifikasi email untuk user: " . $email);
        // Kita tetap arahkan ke sukses, tapi mungkin nanti ditambahkan parameter warning
        redirect($root_url . '/login.php?success=1&warning=email_fail'); 
    }
    
} else {
    // Gagal insert (error database)
    error_log("Insert user failed: " . $conn->error);
    redirect($root_url . '/login.php?show=register&error_register=99'); // Error 99: DB Error
}

$stmt_insert->close();
$conn->close();

?>
