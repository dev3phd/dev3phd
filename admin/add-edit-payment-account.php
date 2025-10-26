<?php
// admin/add-edit-payment-account.php

// Definisikan ROOT URL
$root_url = "/dev3phd";

// DEFINISIKAN CSS SPESIFIK DI SINI (path root-relative)
$page_specific_css = $root_url . "/css/add-edit-payment-account.css";

// Path untuk include header
include_once __DIR__ . '/../config.php'; // Ambil koneksi $conn
include_once __DIR__ . '/../includes/header.php';

// --- SIMULASI AUTENTIKASI ---
// Ganti dengan fungsi hasRole Anda yang sebenarnya
function hasRole($roles) { return true; }
function redirect($url) { header("Location: " . $url); exit; }

if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php');
}
// --- AKHIR SIMULASI AUTENTIKASI ---

$is_edit = isset($_GET['id']) && is_numeric($_GET['id']);
$account_id = $is_edit ? intval($_GET['id']) : null;

$page_title = $is_edit ? "Edit Akun Pembayaran" : "Tambah Akun Pembayaran Baru";
$form_action_text = $is_edit ? "Simpan Perubahan" : "Buat Akun Pembayaran";

// Data default untuk formulir
$data = [
    'account_name' => '',
    'account_number' => '',
    'bank_or_provider' => '',
    'account_type' => 'Bank', // Default ke Bank
    'is_active' => 1, // Default Aktif
    'is_default' => 0, // Default Tidak Default
];

// --- LOGIKA PENGAMBILAN DATA (Jika Mode Edit) ---
if ($is_edit) {
    global $conn;

    try {
        $sql = "SELECT * FROM payment_accounts WHERE id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Gagal menyiapkan query SQL: " . $conn->error);
        }

        $stmt->bind_param("i", $account_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $data = $result->fetch_assoc();
        } else {
            // Akun tidak ditemukan, redirect kembali
            redirect($root_url . '/admin/payment-accounts-list.php?error=' . urlencode('Akun tidak ditemukan.'));
        }
        $stmt->close();

    } catch (Exception $e) {
        // Log error dan tampilkan pesan
        error_log("Payment Account Edit Error: " . $e->getMessage());
        // Redirect dengan pesan error
        redirect($root_url . '/admin/payment-accounts-list.php?error=' . urlencode('Kesalahan saat mengambil data.'));
    }
}
?>

<!-- Judul halaman -->
<title><?php echo $page_title; ?> - dev3phd</title>

<div class="page-header">
    <h1>Manajemen Akun Pembayaran</h1>
    <p><?php echo $page_title; ?> bisnis Anda.</p>
</div>

<div class="content-box">
    <div class="content-box-header">
        <?php echo $page_title; ?>
    </div>

    <!-- Feedback message container -->
    <div id="feedback-message-container">
        <!-- Pesan Sukses/Error akan ditampilkan di sini oleh JavaScript -->
    </div>

    <!-- Form action dihandle oleh JavaScript -->
    <form id="payment-account-form" method="POST" data-id="<?php echo $account_id; ?>">
        <input type="hidden" name="id" value="<?php echo $account_id; ?>">
        <input type="hidden" name="action" value="<?php echo $is_edit ? 'update' : 'save'; ?>">

        <div class="form-grid">
            <!-- Kolom Kiri -->
            <div>
                <div class="form-group">
                    <label for="account_name">Nama Akun/Pemilik</label>
                    <input type="text" id="account_name" name="account_name" value="<?php echo htmlspecialchars($data['account_name']); ?>" required>
                    <small>Contoh: PT dev3phd atau Nama Pribadi.</small>
                </div>
                <div class="form-group">
                    <label for="bank_or_provider">Bank atau Penyedia E-Wallet</label>
                    <input type="text" id="bank_or_provider" name="bank_or_provider" value="<?php echo htmlspecialchars($data['bank_or_provider']); ?>" required>
                    <small>Contoh: BCA, Mandiri, DANA, OVO.</small>
                </div>
                <div class="form-group">
                    <label for="account_number">Nomor Rekening/Telepon E-Wallet</label>
                    <input type="text" id="account_number" name="account_number" value="<?php echo htmlspecialchars($data['account_number']); ?>" required>
                    <small>Masukkan nomor rekening atau nomor HP yang terdaftar pada E-Wallet.</small>
                </div>
            </div>
            
            <!-- Kolom Kanan -->
            <div>
                <div class="form-group">
                    <label for="account_type">Tipe Akun</label>
                    <select id="account_type" name="account_type" required>
                        <option value="Bank" <?php if ($data['account_type'] == 'Bank') echo 'selected'; ?>>Bank (Rekening)</option>
                        <option value="E-Wallet" <?php if ($data['account_type'] == 'E-Wallet') echo 'selected'; ?>>E-Wallet (Dana, OVO, dll)</option>
                        <option value="Virtual Account" <?php if ($data['account_type'] == 'Virtual Account') echo 'selected'; ?>>Virtual Account</option>
                        <option value="Lainnya" <?php if ($data['account_type'] == 'Lainnya') echo 'selected'; ?>>Lainnya</option>
                    </select>
                </div>
                
                <div class="form-group-checkbox">
                    <input type="checkbox" id="is_active" name="is_active" value="1" <?php if ($data['is_active']) echo 'checked'; ?>>
                    <label for="is_active">Akun Aktif (Dapat digunakan untuk pembayaran)</label>
                </div>
                
                <div class="form-group-checkbox">
                    <input type="checkbox" id="is_default" name="is_default" value="1" <?php if ($data['is_default']) echo 'checked'; ?>>
                    <label for="is_default">Jadikan Metode Pembayaran Utama</label>
                </div>
                
                <?php if ($is_edit): ?>
                    <p class="text-secondary mt-4">ID Akun: <strong><?php echo $account_id; ?></strong></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="margin-top: 1.5rem; border-top: 2px solid #ccc; padding-top: 1.5rem;">
            <button type="submit" class="btn-submit"><?php echo $form_action_text; ?></button>
            <a href="<?php echo $root_url; ?>/admin/payment-accounts-list.php" class="btn-cancel">Kembali ke Daftar</a>
        </div>
    </form>
</div>

<script>
    const rootUrl = '<?php echo $root_url; ?>';
    const handlerUrl = rootUrl + '/api/payment-management-handler.php';
    const form = document.getElementById('payment-account-form');
    const feedbackContainer = document.getElementById('feedback-message-container');
    const isEditMode = <?php echo json_encode($is_edit); ?>;

    /**
     * Menampilkan pesan feedback (menggantikan alert()).
     */
    function showFeedbackMessage(message, type = 'success') {
        feedbackContainer.innerHTML = ''; 
        
        const msgDiv = document.createElement('div');
        msgDiv.className = `form-message ${type}`;
        msgDiv.style.marginBottom = '1rem';
        msgDiv.textContent = message;

        feedbackContainer.appendChild(msgDiv);

        // Hapus pesan setelah 5 detik
        setTimeout(() => {
            if (feedbackContainer.contains(msgDiv)) {
                feedbackContainer.removeChild(msgDiv);
            }
        }, 5000); 
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Ambil semua data dari form
        const formData = new FormData(form);

        // Checkbox yang tidak dicentang tidak terkirim, tambahkan secara manual
        if (!formData.has('is_active')) {
            formData.append('is_active', '0');
        }
        if (!formData.has('is_default')) {
            formData.append('is_default', '0');
        }

        // Tampilkan loading/disable tombol
        const submitButton = form.querySelector('.btn-submit');
        submitButton.textContent = isEditMode ? 'Menyimpan...' : 'Membuat...';
        submitButton.disabled = true;

        fetch(handlerUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'sukses') {
                showFeedbackMessage(data.pesan, 'success');
                
                if (!isEditMode) {
                    // Jika mode Tambah, redirect ke halaman edit atau list setelah sukses
                    const newId = data.id || ''; // Ambil ID baru jika dikembalikan
                    const redirectUrl = rootUrl + '/admin/payment-accounts-list.php?success=' + encodeURIComponent(data.pesan);
                    window.location.href = redirectUrl;
                } else {
                    // Di mode Edit, update tombol dan biarkan user di halaman
                    submitButton.textContent = 'Simpan Perubahan';
                }

            } else {
                showFeedbackMessage('Gagal: ' + data.pesan, 'error');
                submitButton.textContent = isEditMode ? 'Simpan Perubahan' : 'Buat Akun Pembayaran';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showFeedbackMessage('Terjadi kesalahan koneksi.', 'error');
            submitButton.textContent = isEditMode ? 'Simpan Perubahan' : 'Buat Akun Pembayaran';
        })
        .finally(() => {
            submitButton.disabled = false;
        });
    });
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
