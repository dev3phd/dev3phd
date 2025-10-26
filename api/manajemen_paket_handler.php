<?php
// api/manajemen_paket_handler.php
// Menerima data POST dari admin/manajemen_paket.php untuk Create, Update, dan Delete

session_start();

// Muat file config (untuk koneksi $conn) dan functions
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Ambil root URL
$root_url = $_SESSION['root_url'] ?? '/dev3phd';
$admin_page_url = $root_url . '/admin/manajemen_paket.php';
// --- BARU: URL Halaman Daftar ---
$admin_list_url = $root_url . '/admin/daftar-paket.php'; // Asumsi halaman daftar paket

// --- 1. OTORISASI ---
// Pastikan hanya admin/superuser yang bisa mengakses
if (!hasRole(['admin', 'superuser'])) {
    // Redirect ke halaman login jika tidak ada izin
    redirect($root_url . '/login.php');
}

// --- 2. VALIDASI REQUEST ---
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    // Hanya izinkan POST
    redirect($admin_page_url . '?error=' . urlencode('Metode tidak diizinkan.'));
}

// Ambil aksi (create, update, atau delete)
$action = $_POST['action'] ?? '';

// Global $conn dari config.php
global $conn;

// --- Variabel untuk redirect error ---
$package_id_for_error = null;

try {
    // --- 3. AMBIL DAN SANITASI DATA UMUM ---
    // Data ini hanya diperlukan untuk create dan update
    if ($action === 'create' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $limit_amount = (int)($_POST['limit_amount'] ?? 0);
        $price = (int)($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $color_hex = trim($_POST['color_hex'] ?? '#CCCCCC');
        $tag_text = trim($_POST['tag_text'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active = (int)($_POST['is_active'] ?? 0);

        // Validasi Sederhana
        if (empty($name) || empty($description) || empty($color_hex) || empty($tag_text)) {
            redirect($admin_page_url . '?error=' . urlencode('Semua bidang wajib diisi.'));
        }
    }
    

    if ($action === 'create') {
        // --- 4. AKSI: CREATE (TAMBAH BARU) ---
        
        $sql = "INSERT INTO limit_packages (
                    name, limit_amount, price, description, color_hex, tag_text, is_active, sort_order
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        // ssisssii (string, int, int, string, string, string, int, int)
        $stmt->bind_param("ssisssii", 
            $name, $limit_amount, $price, $description, $color_hex, $tag_text, $is_active, $sort_order
        );
        
        if ($stmt->execute()) {
            redirect($admin_page_url . '?success=' . urlencode('Paket baru berhasil ditambahkan.'));
        } else {
            throw new Exception('Gagal mengeksekusi query create: ' . $stmt->error);
        }
        $stmt->close();

    } elseif ($action === 'update') {
        // --- 5. AKSI: UPDATE (EDIT) ---
        
        $package_id = (int)($_POST['package_id'] ?? 0);
        $package_id_for_error = $package_id; // Simpan untuk blok catch

        if (empty($package_id)) {
            redirect($admin_page_url . '?error=' . urlencode('ID Paket tidak valid untuk update.'));
        }

        $sql = "UPDATE limit_packages SET 
                    name = ?, 
                    limit_amount = ?, 
                    price = ?, 
                    description = ?, 
                    color_hex = ?, 
                    tag_text = ?, 
                    is_active = ?, 
                    sort_order = ?
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        // ssisssiii (8 fields + 1 id)
        $stmt->bind_param("ssisssiii", 
            $name, $limit_amount, $price, $description, $color_hex, $tag_text, $is_active, $sort_order, $package_id
        );

        if ($stmt->execute()) {
            // Redirect kembali ke halaman edit dengan pesan sukses
            redirect($admin_page_url . '?action=edit&id=' . $package_id . '&success=' . urlencode('Paket berhasil diperbarui.'));
        } else {
            throw new Exception('Gagal mengeksekusi query update: ' . $stmt->error);
        }
        $stmt->close();

    } elseif ($action === 'delete') {
        // --- 6. AKSI: DELETE (HAPUS) ---
        
        $package_id = (int)($_POST['package_id'] ?? 0);
        $package_id_for_error = $package_id; // Simpan untuk blok catch

        if (empty($package_id)) {
            // Jika ID tidak ada, redirect ke daftar paket dengan error
            redirect($admin_list_url . '?error=' . urlencode('ID Paket tidak valid untuk dihapus.'));
        }

        $sql = "DELETE FROM limit_packages WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $package_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                // Redirect ke halaman daftar paket dengan sukses
                redirect($admin_list_url . '?success=' . urlencode('Paket berhasil dihapus.'));
            } else {
                // ID tidak ditemukan
                redirect($admin_list_url . '?error=' . urlencode('Paket tidak ditemukan atau sudah dihapus.'));
            }
        } else {
            throw new Exception('Gagal mengeksekusi query delete: ' . $stmt->error);
        }
        $stmt->close();

    } else {
        // Aksi tidak valid
        redirect($admin_page_url . '?error=' . urlencode('Aksi tidak diketahui.'));
    }

} catch (Exception $e) {
    // Tangani error database
    error_log("Error di manajemen_paket_handler.php: " . $e->getMessage());
    $error_msg = 'Terjadi kesalahan pada sistem. (DB_ERR)';
    
    // Sesuaikan redirect berdasarkan mode
    if ($action === 'update' && !empty($package_id_for_error)) {
        redirect($admin_page_url . '?action=edit&id=' . $package_id_for_error . '&error=' . urlencode($error_msg));
    } elseif ($action === 'delete') {
        redirect($admin_list_url . '?error=' . urlencode($error_msg));
    } else {
        redirect($admin_page_url . '?error=' . urlencode($error_msg));
    }
}

// Tutup koneksi
$conn->close();
?>

