<?php
// admin/payment-accounts-list.php

// Definisikan ROOT URL (Asumsi folder Anda adalah /dev3phd/)
$root_url = "/dev3phd";

// DEFINISIKAN CSS SPESIFIK DI SINI (path root-relative)
$page_specific_css = $root_url . "/css/payment-accounts-list.css"; // Sesuaikan dengan path CSS Anda

// Path untuk include header
// __DIR__ akan menunjuk ke folder 'admin', jadi '../' akan naik ke folder 'dev3phd'
include_once __DIR__ . '/../config.php'; // Ambil koneksi $conn
include_once __DIR__ . '/../includes/header.php';

// --- SIMULASI AUTENTIKASI ---
// Hanya admin dan superuser yang boleh akses (GANTI dengan fungsi hasRole Anda yang sebenarnya)
function hasRole($roles) {
    // Fungsi dummy, ganti dengan logika otorisasi Anda
    return true; 
}
function redirect($url) {
    // Fungsi dummy
    header("Location: " . $url);
    exit;
}
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php');
}
// --- AKHIR SIMULASI AUTENTIKASI ---

// Variabel untuk menyimpan pesan (sukses/gagal) setelah operasi
$message = '';
$msg_type = '';
if (isset($_GET['success'])) {
    $message = htmlspecialchars($_GET['success']);
    $msg_type = 'success';
}
if (isset($_GET['error'])) {
    $message = htmlspecialchars($_GET['error']);
    $msg_type = 'error';
}

// --- LOGIKA PENGAMBILAN DATA ---
$payment_accounts = [];
global $conn; // Gunakan koneksi dari config.php

try {
    $sql = "SELECT 
                id, 
                account_name, 
                bank_or_provider, 
                account_number, 
                account_type, 
                is_active, 
                is_default, 
                updated_at 
            FROM payment_accounts 
            ORDER BY id DESC";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Gagal menyiapkan query SQL: " . $conn->error);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $payment_accounts = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} catch (Exception $e) {
    $message = "Gagal mengambil data akun pembayaran: " . $e->getMessage();
    $msg_type = 'error';
    error_log("Payment List Error: " . $e->getMessage());
}

?>

<!-- Judul halaman ini akan dimasukkan ke <head> oleh header.php -->
<title>Daftar Akun Pembayaran - dev3phd</title>

<div class="page-header">
    <h1>Manajemen Akun Pembayaran</h1>
    <p>Kelola semua rekening bank dan E-Wallet bisnis.</p>
</div>

<div class="content-box">
    <div class="content-box-header flex justify-between items-center">
        Daftar Akun
        <!-- Menggunakan kelas btn-primary yang gayanya didefinisikan di CSS baru -->
        <a href="<?php echo $root_url; ?>/admin/add-edit-payment-account.php" class="btn-primary">
            + Tambah Akun Baru
        </a>
    </div>

    <div id="feedback-message-container">
    <?php if (!empty($message)): ?>
        <div class="form-message <?php echo $msg_type; ?>" style="margin-bottom: 1rem;">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    </div>

    <div class="table-responsive">
        <?php if (empty($payment_accounts)): ?>
            <p class="text-center p-4">Belum ada Akun Pembayaran yang terdaftar.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Akun</th>
                        <th>Penyedia/Bank</th>
                        <th>Nomor Akun</th>
                        <th>Tipe</th>
                        <th>Status</th>
                        <th>Default</th>
                        <th>Terakhir Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payment_accounts as $akun): ?>
                    <tr data-id="<?php echo $akun['id']; ?>">
                        <td><?php echo $akun['id']; ?></td>
                        <td><?php echo htmlspecialchars($akun['account_name']); ?></td>
                        <td><?php echo htmlspecialchars($akun['bank_or_provider']); ?></td>
                        <td><code class="text-sm"><?php echo htmlspecialchars($akun['account_number']); ?></code></td>
                        <td><?php echo htmlspecialchars($akun['account_type']); ?></td>
                        <td>
                            <span class="status-badge <?php echo $akun['is_active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $akun['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($akun['is_default']): ?>
                                <span class="default-tag">YA</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d M Y H:i', strtotime($akun['updated_at'])); ?></td>
                        <td>
                            <a href="<?php echo $root_url; ?>/admin/add-edit-payment-account.php?id=<?php echo $akun['id']; ?>" class="btn-action btn-edit" title="Edit Akun">
                                Edit
                            </a>
                            <button class="btn-action btn-delete" data-id="<?php echo $akun['id']; ?>" title="Hapus Akun">
                                Hapus
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Konfirmasi Hapus (Menggantikan confirm()) -->
<div id="delete-modal-overlay" class="modal-overlay">
    <div class="modal-box">
        <h3>Konfirmasi Penghapusan</h3>
        <p id="modal-message">Apakah Anda yakin ingin menghapus akun pembayaran ini? Tindakan ini tidak dapat dibatalkan.</p>
        <div class="modal-actions">
            <button id="modal-cancel" class="btn-cancel">Batal</button>
            <button id="modal-confirm" class="btn-action btn-delete">Ya, Hapus</button>
        </div>
    </div>
</div>

<script>
    const rootUrl = '<?php echo $root_url; ?>';
    const handlerUrl = rootUrl + '/api/payment-management-handler.php';
    const feedbackContainer = document.getElementById('feedback-message-container');

    /**
     * Menampilkan pesan feedback (menggantikan alert()).
     */
    function showFeedbackMessage(message, type = 'success') {
        // Hapus pesan lama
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

    /**
     * Menampilkan modal konfirmasi (menggantikan confirm()).
     */
    function showConfirmModal(message, callback) {
        const modalOverlay = document.getElementById('delete-modal-overlay');
        const modalMessage = document.getElementById('modal-message');
        const confirmButton = document.getElementById('modal-confirm');
        const cancelButton = document.getElementById('modal-cancel');

        modalMessage.innerHTML = message;
        modalOverlay.classList.add('active');

        // Reset listeners
        confirmButton.onclick = null;
        cancelButton.onclick = null;

        // Set action for confirm button
        confirmButton.onclick = function() {
            modalOverlay.classList.remove('active');
            callback(true);
        };

        // Set action for cancel button
        cancelButton.onclick = function() {
            modalOverlay.classList.remove('active');
            callback(false);
        };
        
        // Close on overlay click
        modalOverlay.onclick = function(e) {
            if (e.target === modalOverlay) {
                modalOverlay.classList.remove('active');
                callback(false);
            }
        };
    }

    document.addEventListener('DOMContentLoaded', function() {
        const deleteButtons = document.querySelectorAll('.btn-delete');
        
        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const accountId = this.getAttribute('data-id');
                const message = `Apakah Anda yakin ingin menghapus akun pembayaran ID <strong>${accountId}</strong> ini? Tindakan ini tidak dapat dibatalkan.`;
                
                showConfirmModal(message, function(confirmed) {
                    if (confirmed) {
                        // Lakukan permintaan penghapusan ke API Handler
                        const formData = new FormData();
                        formData.append('action', 'delete');
                        formData.append('id', accountId);

                        fetch(handlerUrl, {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'sukses') {
                                showFeedbackMessage(data.pesan, 'success');
                                
                                // Hapus baris dari DOM tanpa reload
                                const row = document.querySelector(`tr[data-id="${accountId}"]`);
                                if (row) {
                                    row.remove();
                                }
                            } else {
                                showFeedbackMessage('Gagal menghapus: ' + data.pesan, 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showFeedbackMessage('Terjadi kesalahan koneksi saat menghapus.', 'error');
                        });
                    }
                });
            });
        });
    });
</script>

<?php
// Perhatikan path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>
