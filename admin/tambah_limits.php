<?php
// Tentukan judul halaman
$page_title = 'Tambah Limit Pengguna';

// --- PERBAIKAN: Definisikan $root_url di sini sebelum digunakan ---
// Catatan: Ini harus konsisten dengan definisi di includes/header.php
$root_url = "/dev3phd"; 

// Tentukan CSS khusus halaman
$page_specific_css = $root_url . '/css/tambah_limits.css';

// Memuat header (otomatis menjalankan cek login & peran)
// Asumsi $root_url, hasRole(), $conn, isLoggedIn() ada dari header
require_once __DIR__ . '/../includes/header.php';

// Pastikan hanya Admin atau Superuser yang bisa mengakses halaman ini
if (!hasRole(['admin', 'superuser'])) {
    // Tampilkan pesan error dan hentikan eksekusi
    echo '<div class="page-header"><h1>Akses Ditolak</h1></div>';
    echo '<div class="content-box"><div class="content-box-content message-error">Anda tidak memiliki izin untuk mengakses halaman ini.</div></div>';
    // Asumsi file footer.php ada
    // require_once __DIR__ . '/../includes/footer.php'; 
    exit;
}

$users = [];
$error_message = '';

// Ambil semua pengguna dari database untuk dropdown
if ($conn) {
    // Ambil data penting untuk identifikasi dan limit saat ini
    $sql = "SELECT id, username, email, role, limit_tools FROM users ORDER BY username ASC";
    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $result->free();
    } else {
        $error_message = "Error saat mengambil data pengguna: " . $conn->error;
    }
} else {
    $error_message = "Koneksi database tidak tersedia.";
}
?>

<div class="page-header">
    <h1><?php echo $page_title; ?></h1>
    <p>Kelola batas penggunaan tools (`limit_tools`) untuk setiap pengguna.</p>
</div>

<div class="content-box">
    <div class="content-box-header">Atur Limit Tools</div>
    <div class="content-box-content">
        
        <!-- Area untuk menampilkan pesan sukses atau error dari AJAX -->
        <div id="message-area" class="message-box" style="display:none;"></div>
        
        <?php if (!empty($error_message)): ?>
            <div class="message-box message-error"><?php echo $error_message; ?></div>
        <?php else: ?>

            <form id="limit-form" class="form-limits">
                <div class="form-group">
                    <label for="user_id">Pilih Pengguna:</label>
                    <select id="user_id" name="user_id" required>
                        <option value="" data-limit="-1">-- Pilih Pengguna --</option>
                        <?php foreach ($users as $user): ?>
                            <option 
                                value="<?php echo (int)$user['id']; ?>
                                " 
                                data-limit="<?php echo (int)$user['limit_tools']; ?>"
                                data-role="<?php echo htmlspecialchars($user['role']); ?>"
                            >
                                <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['role']); ?>) [Limit: <?php echo (int)$user['limit_tools']; ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Limit Saat Ini:</label>
                    <p id="current_limit" class="current-limit-display">-</p>
                </div>

                <div class="form-group">
                    <label for="new_limit">Limit Baru (Angka):</label>
                    <input type="number" id="new_limit" name="new_limit" min="0" required placeholder="Contoh: 50 atau 0 untuk tak terbatas">
                    <small>Masukkan 0 untuk limit tak terbatas (jika sesuai kebijakan). Nilai default adalah 10.</small>
                </div>

                <button type="submit" class="btn-submit">Simpan Limit Baru</button>
            </form>

        <?php endif; ?>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('limit-form');
    const userIdSelect = document.getElementById('user_id');
    const currentLimitDisplay = document.getElementById('current_limit');
    const newLimitInput = document.getElementById('new_limit');
    const submitButton = document.querySelector('.btn-submit');
    const messageArea = document.getElementById('message-area');

    // Fungsi untuk menampilkan pesan (sukses/error)
    function showMessage(msg, type) {
        messageArea.textContent = msg;
        messageArea.className = 'message-box'; // Reset class
        messageArea.classList.add(`message-${type}`);
        messageArea.style.display = 'block';
    }

    // 1. Update Tampilan Limit Saat Ini ketika pengguna dipilih
    userIdSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const currentLimit = selectedOption.getAttribute('data-limit');
        
        if (currentLimit && currentLimit !== '-1') {
            currentLimitDisplay.textContent = `${currentLimit} tools`;
            newLimitInput.value = currentLimit; // Isi otomatis dengan limit saat ini
        } else {
            currentLimitDisplay.textContent = '-';
            newLimitInput.value = '';
        }
        messageArea.style.display = 'none'; // Sembunyikan pesan saat pilihan berubah
    });
    
    // 2. Handler Pengiriman Form (AJAX)
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const userId = userIdSelect.value;
        const newLimit = newLimitInput.value;

        if (!userId) {
            showMessage('Pilih pengguna terlebih dahulu.', 'error');
            return;
        }

        // Tampilkan status loading
        submitButton.textContent = 'Memproses...';
        submitButton.disabled = true;
        messageArea.style.display = 'none';

        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('new_limit', newLimit);
        
        // Kirim request ke API handler
        fetch('<?php echo $root_url; ?>/api/tambah_limits_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                showMessage(data.message, 'success');
                
                // Update tampilan limit saat ini dan dropdown secara lokal
                currentLimitDisplay.textContent = `${newLimit} tools`;
                const selectedOption = userIdSelect.options[userIdSelect.selectedIndex];
                const username = selectedOption.textContent.split('(')[0].trim();
                const role = selectedOption.getAttribute('data-role');
                
                selectedOption.setAttribute('data-limit', newLimit);
                selectedOption.textContent = `${username} (${role}) [Limit: ${newLimit}]`;

            } else {
                showMessage(`Error: ${data.message}`, 'error');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showMessage('Terjadi kesalahan koneksi.', 'error');
        })
        .finally(() => {
            submitButton.textContent = 'Simpan Limit Baru';
            submitButton.disabled = false;
        });
    });

    // Inisialisasi tampilan limit saat halaman dimuat
    userIdSelect.dispatchEvent(new Event('change'));
});
</script>

<?php
// require_once __DIR__ . '/../includes/footer.php';
?>
<!-- Anggap penutup main-content dan app-container ada di footer.php -->
<!-- Jika tidak ada footer.php, tutup tag di sini: -->
</main>
</div>
</body>
</html>
