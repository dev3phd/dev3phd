<?php
// MESTI ADA: Mulai session agar isLoggedIn() dan hasRole() bisa bekerja
session_start(); 

// Mengatur header agar response berupa JSON
header('Content-Type: application/json');

// Memuat file inti (koneksi database dan fungsi helper)
// PASTIKAN PATH INI BENAR: Dari api/ ke direktori utama (../)
// File config.php dan includes/functions.php harus ada di direktori utama
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Cek apakah koneksi database ada (dari config.php)
if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Koneksi database gagal.']);
    exit;
}

// Pastikan request menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan.']);
    exit;
}

// Pastikan user sudah login dan memiliki peran yang sesuai (Admin/Superuser)
// Asumsi fungsi isLoggedIn() dan hasRole() tersedia dari includes/functions.php
if (!isLoggedIn() || !hasRole(['admin', 'superuser'])) {
    // KESALAHAN OTENTIKASI: Jika gagal, berikan respon JSON, JANGAN REDIRECT
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak. Silakan login kembali.']);
    exit;
}

// Ambil dan sanitasi input
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$new_limit = filter_input(INPUT_POST, 'new_limit', FILTER_VALIDATE_INT);

// Validasi input
if ($user_id === false || $user_id === null || $new_limit === false || $new_limit === null || $new_limit < 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID pengguna atau nilai limit baru tidak valid. Pastikan nilainya adalah angka positif atau nol (0).']);
    exit;
}

// Lakukan update database
try {
    // 1. Cek dulu apakah user_id ada
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Pengguna tidak ditemukan.']);
        exit;
    }
    $check_stmt->close();

    // 2. Persiapkan statement UPDATE
    $stmt = $conn->prepare("UPDATE users SET limit_tools = ? WHERE id = ?");
    
    if ($stmt) {
        // Bind parameter: "i" untuk integer
        $stmt->bind_param("ii", $new_limit, $user_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $response = ['status' => 'success', 'message' => "Limit tools berhasil diperbarui menjadi {$new_limit}."];
            } else {
                $response = ['status' => 'success', 'message' => 'Limit tools tidak berubah. Nilai yang dimasukkan sama dengan nilai sebelumnya.'];
            }
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal mengeksekusi update database: ' . $stmt->error];
        }
        $stmt->close();
    } else {
        $response = ['status' => 'error', 'message' => 'Gagal mempersiapkan statement database.'];
    }

} catch (Exception $e) {
    // Tangani error umum
    $response = ['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()];
}

// Kirim respons dalam format JSON
echo json_encode($response);
exit;
?>
class="page-header">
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
        .then(response => {
            // Check HTTP status. If response is not OK, log the error status
            if (!response.ok) {
                console.error("HTTP Status Error:", response.status, response.statusText);
            }
            // Read the response as text first
            return response.text();
        })
        .then(text => {
            let data;
            try {
                // Try to parse the text as JSON
                data = JSON.parse(text);
            } catch (e) {
                // If parsing fails (likely due to PHP Fatal Error outputting HTML/plain text)
                console.error("Kesalahan parsing JSON. Kemungkinan terjadi error PHP di backend.");
                console.error("Response Mentah dari server:", text);
                // Throw an error to stop execution and trigger the catch block below
                throw new Error('JSON_PARSE_FAILED'); 
            }

            // Handle the parsed JSON data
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
            // Handle network errors or the custom JSON_PARSE_FAILED error
            if (error.message === 'JSON_PARSE_FAILED') {
                 showMessage('Terjadi kesalahan koneksi. (Tolong cek Console Browser untuk pesan error PHP).', 'error');
            } else {
                console.error('Fetch error:', error);
                showMessage('Terjadi kesalahan koneksi.', 'error');
            }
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
