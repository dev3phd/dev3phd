<?php
// api/login_handler.php
session_start();

// Muat file config (untuk koneksi $conn) dan functions
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Ambil root URL (misal: "/dev3phd")
$root_url = $_SESSION['root_url'] ?? '/dev3phd';

// Cek apakah data form dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validasi dasar
    if (empty(trim($_POST['username'])) || empty(trim($_POST['password']))) {
        redirect($root_url . '/login.php?error=2'); // Error 2: Field kosong
        exit;
    }

    $username_or_email = trim($_POST['username']);
    $password_input = trim($_POST['password']);

    // Siapkan query untuk mencari user berdasarkan username ATAU email
    $sql = "SELECT id, username, email, password_hash, role, sub_role, foto_profil, status 
              FROM users 
              WHERE username = ? OR email = ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        error_log("Prepare statement failed: "." - ".$conn->error);
        
        // Tutup koneksi sebelum redirect
        if ($conn) $conn->close();
        redirect($root_url . '/login.php?error=db'); // Error database
        exit;
    }

    $stmt->bind_param("ss", $username_or_email, $username_or_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        // Verifikasi password
        if (password_verify($password_input, $user['password_hash'])) {
            
            // =======================================================
            // *** LOGIKA KRITIS: CEK STATUS AKUN (Verifikasi) ***
            if ($user['status'] !== 'active') {
                $stmt->close();
                $conn->close();
                redirect($root_url . '/login.php?error=3'); 
                exit;
            }
            // =======================================================

            // Akun sudah diverifikasi (status 'active')
            session_regenerate_id(true);

            // Simpan data user ke session
            $_SESSION['user'] = [
                'user_id' => $user['id'], // Ini adalah key yang benar
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
                'sub_role' => $user['sub_role'],
                'foto_profil' => $user['foto_profil']
            ];

            // Update status 'online' dan increment 'visit_count'
            $update_sql = "UPDATE users SET status_online = 1, visit_count = visit_count + 1 WHERE id = ?";
            
            $update_stmt = $conn->prepare($update_sql);
            
            if ($update_stmt) {
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                $update_stmt->close();
            } else {
                error_log("Gagal update status_online/visit_count: " . $conn->error);
            }
            
            // Tutup statement dan koneksi sebelum redirect
            $stmt->close();
            $conn->close();

            // Redirect ke halaman utama
            redirect($root_url . '/halaman-utama.php');
            exit;
            
        } else {
            // Password salah
            $stmt->close();
            $conn->close();
            redirect($root_url . '/login.php?error=1');
            exit;
        }
    } else {
        // User tidak ditemukan
        $stmt->close();
        $conn->close();
        redirect($root_url . '/login.php?error=1');
        exit;
    }

} else {
    // Bukan metode POST, tendang ke login
    if (isset($conn)) $conn->close(); // Tutup koneksi jika terbuka
    redirect($root_url . '/login.php');
    exit;
}
?>
