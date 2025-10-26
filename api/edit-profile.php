<?php
// api/edit-profile.php
// Halaman untuk mengedit data diri klien dan informasi rekening bank.

// --- 1. SESSION & INIT ---
$root_url = "/dev3phd"; 
$page_title = "Edit Profil";
// JALUR DIPERBAIKI: Ke luar dari /api/ lalu ke /includes/
require_once __DIR__ . '/../includes/header.php'; 
// JALUR DIPERBAIKI: Ke luar dari /api/ lalu ke /includes/
require_once __DIR__ . '/../includes/functions.php'; // Asumsikan fungsi seperti isLoggedIn ada di sini

// Cek apakah user sudah login, jika belum, redirect
if (!isLoggedIn()) {
    header("Location: {$root_url}/login.php");
    exit();
}

$current_user_id = (int)($_SESSION['user']['user_id'] ?? 0);
$user_data = [];
$feedback_message = null;
$feedback_type = null;

// --- 2. LOGIKA FETCH DATA (Sama seperti halaman-profile.php) ---
if ($current_user_id > 0 && $conn) {
    $stmt = $conn->prepare("SELECT username, email, no_hp, bank_name, bank_account_number FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $user_data = $row;
        } else {
            // Ini seharusnya tidak terjadi jika user sudah login
            $feedback_message = "Data pengguna tidak ditemukan.";
            $feedback_type = 'error';
        }
        $stmt->close();
    }
}

// --- 3. LOGIKA FORM SUBMISSION (UPDATE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $current_user_id > 0) {
    // Sanitasi dan validasi input
    $new_username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
    $new_no_hp = filter_input(INPUT_POST, 'no_hp', FILTER_SANITIZE_STRING);
    $new_bank_name = filter_input(INPUT_POST, 'bank_name', FILTER_SANITIZE_STRING);
    $new_bank_account_number = filter_input(INPUT_POST, 'bank_account_number', FILTER_SANITIZE_STRING);

    try {
        if ($conn) {
            $stmt_update = $conn->prepare("UPDATE users SET username = ?, no_hp = ?, bank_name = ?, bank_account_number = ? WHERE id = ?");
            if ($stmt_update) {
                // Bind parameter: ssss = string, string, string, string, i = integer
                $stmt_update->bind_param("ssssi", $new_username, $new_no_hp, $new_bank_name, $new_bank_account_number, $current_user_id);
                $stmt_update->execute();

                if ($stmt_update->affected_rows > 0) {
                    $feedback_message = "Data profil berhasil diperbarui!";
                    $feedback_type = 'success';
                    // Update sesi untuk username jika diperlukan
                    $_SESSION['user']['username'] = $new_username; 
                    // Ambil ulang data terbaru untuk mengisi formulir
                    $user_data['username'] = $new_username;
                    $user_data['no_hp'] = $new_no_hp;
                    $user_data['bank_name'] = $new_bank_name;
                    $user_data['bank_account_number'] = $new_bank_account_number;
                } else {
                    $feedback_message = "Tidak ada perubahan data.";
                    $feedback_type = 'info';
                }
                $stmt_update->close();
            } else {
                throw new Exception("Gagal menyiapkan statement UPDATE.");
            }
        } else {
            throw new Exception("Koneksi database hilang.");
        }
    } catch (Exception $e) {
        $feedback_message = "Gagal memperbarui data: " . $e->getMessage();
        $feedback_type = 'error';
    }
}
?>

<style>
/* --- STYLE UNTUK EDIT PROFIL --- */

.edit-profile-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 1rem;
}

.edit-form-card {
    background: var(--content-bg);
    border: 3px solid var(--border-color);
    box-shadow: 8px 8px 0px 0px var(--accent-brown);
    padding: 2rem;
    margin-bottom: 2rem;
}

.edit-form-card h2 {
    font-size: 2.2rem;
    color: var(--accent-blue);
    border-bottom: 2px dashed var(--accent-blue);
    padding-bottom: 0.5rem;
    margin-bottom: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}
.form-group label {
    display: block;
    font-size: 1.3rem;
    color: var(--accent-brown);
    margin-bottom: 0.5rem;
    font-weight: bold;
}
.form-group input {
    width: 100%;
    padding: 0.75rem 1rem;
    font-size: 1.5rem;
    font-family: 'VT323', monospace;
    color: var(--text-color);
    background: var(--bg-color); 
    border: 2px solid var(--border-color);
    box-shadow: 2px 2px 0px 0px var(--text-secondary);
    box-sizing: border-box;
    transition: all 0.1s ease;
}
.form-group input:focus {
    outline: none;
    box-shadow: 4px 4px 0px 0px var(--accent-green);
}

.form-section-separator {
    font-size: 1.8rem;
    color: var(--accent-green);
    border-top: 3px solid var(--accent-green);
    padding-top: 1.5rem;
    margin-top: 2rem;
    margin-bottom: 1.5rem;
}

/* Pesan Feedback */
.feedback-message {
    padding: 1rem;
    margin-bottom: 1.5rem;
    border: 2px solid;
    font-size: 1.4rem;
    text-align: center;
}
.feedback-message.success {
    border-color: var(--accent-green);
    background: #EBFDEF;
    color: var(--accent-green);
    box-shadow: 4px 4px 0px 0px var(--accent-green);
}
.feedback-message.error {
    border-color: var(--accent-red);
    background: #FFEDED;
    color: var(--accent-red);
    box-shadow: 4px 4px 0px 0px var(--accent-red);
}
.feedback-message.info {
    border-color: var(--accent-blue);
    background: #F0F9FF;
    color: var(--accent-blue);
    box-shadow: 4px 4px 0px 0px var(--accent-blue);
}

</style>

<div class="page-header">
    <h1>Ubah Profil & Rekening</h1>
    <p>Perbarui data diri dan informasi bank Anda.</p>
</div>

<div class="edit-profile-container">
    
    <?php if ($feedback_message): ?>
        <div class="feedback-message <?php echo $feedback_type; ?>">
            <?php echo htmlspecialchars($feedback_message); ?>
        </div>
    <?php endif; ?>

    <div class="edit-form-card">
        <form method="POST">
            
            <h2>Data Diri</h2>

            <!-- USERNAME -->
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" 
                       value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" 
                       required>
            </div>
            
            <!-- EMAIL (Readonly) -->
            <div class="form-group">
                <label for="email">Email (Tidak dapat diubah)</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" 
                       readonly style="background-color: #EEE; cursor: not-allowed;">
            </div>
            
            <!-- NOMOR HP -->
            <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input type="text" id="no_hp" name="no_hp" 
                       value="<?php echo htmlspecialchars($user_data['no_hp'] ?? ''); ?>" 
                       placeholder="Masukkan nomor HP Anda" >
            </div>

            <h2 class="form-section-separator">Detail Rekening Bank (Untuk Refund)</h2>
            
            <!-- NAMA BANK -->
            <div class="form-group">
                <label for="bank_name">Nama Bank (e.g., BCA, Mandiri)</label>
                <input type="text" id="bank_name" name="bank_name" 
                       value="<?php echo htmlspecialchars($user_data['bank_name'] ?? ''); ?>" 
                       placeholder="Contoh: BCA atau Mandiri">
            </div>
            
            <!-- NOMOR REKENING -->
            <div class="form-group">
                <label for="bank_account_number">Nomor Rekening</label>
                <input type="text" id="bank_account_number" name="bank_account_number" 
                       value="<?php echo htmlspecialchars($user_data['bank_account_number'] ?? ''); ?>" 
                       placeholder="Masukkan nomor rekening lengkap Anda">
            </div>

            <!-- BUTTON SUBMIT -->
            <button type="submit" class="btn-launch" style="background: var(--accent-red); margin-top: 1.5rem;">
                SIMPAN PERUBAHAN
            </button>
            
            <div style="margin-top: 1rem;">
                <!-- TAUTAN KEMBALI DIPERBAIKI -->
                <a href="<?php echo $root_url; ?>/public/halaman-profile.php" style="font-size: 1.3rem;">← Kembali ke Profil</a>
            </div>

        </form>
    </div>

</div>

<?php
// JALUR DIPERBAIKI: Ke luar dari /api/ lalu ke /includes/
include_once __DIR__ . '/../includes/footer.php'; 
?>
