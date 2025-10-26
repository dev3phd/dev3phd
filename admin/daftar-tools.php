<?php
// admin/daftar-tools.php - Halaman untuk Daftar Tools dengan Pagination dan Grid Card

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
// Asumsi halaman ini tetap menggunakan css/manajemen_tools.css
$page_specific_css = $root_url . "/css/daftar-tools.css";
$page_title = "Daftar Tools - dev3phd"; 

// Muat header (asumsi includes/header.php memuat sidebar, config, dan fungsi)
include_once __DIR__ . '/../includes/header.php';

// --- 2. OTORISASI ---
if (!function_exists('hasRole') || !hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php'); 
}

// --- 3. PESAN STATUS ---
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

// --- 4. LOGIKA PAGINATION ---
$limit = 16; // Jumlah tools per halaman (sesuai grid 4x4)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

if (!isset($conn) || !$conn instanceof mysqli) {
    $total_tools = 0;
    $tools = [];
    $message = "Error: Koneksi database tidak ditemukan.";
    $msg_type = "error";
    $total_pages = 1;
} else {
    // Query untuk menghitung total baris (termasuk non-aktif, karena ini halaman Admin)
    $sql_count = "SELECT COUNT(id) AS total FROM tools";
    $count_result = $conn->query($sql_count);
    $total_tools = 0;
    
    if ($count_result) {
        $total_tools = $count_result->fetch_assoc()['total'];
    }
    
    $total_pages = ceil($total_tools / $limit);
    if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
    } elseif ($total_pages == 0) {
        $page = 1;
    }

    $offset = ($page - 1) * $limit;

    // Query untuk mengambil data tools
    $tools = [];
    $sql_select = "SELECT id, name, description, url, is_active, limit_cost, usage_count FROM tools ORDER BY name ASC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql_select);

    if ($stmt) {
        $stmt->bind_param('ii', $limit, $offset); 
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $tools[] = $row;
            }
        }
        $stmt->close();
    }
}

?>

<div class="page-header">
    <h1>Manajemen Tools</h1>
    <p>Kelola semua tools yang tersedia di website Anda (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>).</p>
    <!-- Tombol untuk menuju ke halaman Tambah Tool -->
    <p><a href="<?php echo $root_url; ?>/admin/manajemen_tools.php" class="btn-add-new">
        + Tambah Tool Baru
    </a></p>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- GRID DAFTAR TOOLS -->
<div class="content-box">
    <div class="content-box-header">
        Tools Aktif dan Non-Aktif (Total: <?php echo $total_tools; ?>)
    </div>
    
    <div style="padding: 1.5rem;">
        <div class="grid-container">
            
            <?php if (empty($tools)): ?>
                <!-- Tampilan Card saat kosong -->
                <div class="tool-card empty-card">
                    <h3>Belum Ada Tools</h3>
                    <p>Silakan gunakan tombol "Tambah Tool Baru" di atas untuk mulai menambahkan tool.</p>
                </div>
            <?php else: ?>
                <?php foreach ($tools as $tool): ?>
                    <div class="tool-card admin-card">
                        <div class="tool-info-top">
                            <h3><?php echo htmlspecialchars($tool['name']); ?></h3>
                            <!-- Status badge -->
                            <span class="status-badge status-<?php echo htmlspecialchars($tool['is_active']); ?>">
                                <?php echo $tool['is_active'] === 'active' ? 'Aktif' : 'Non-Aktif'; ?>
                            </span>
                            <p><?php echo htmlspecialchars($tool['description']); ?></p>
                            <!-- Detail tambahan untuk Admin -->
                            <div class="tool-details">
                                <small>URL: <code><?php echo htmlspecialchars($tool['url']); ?></code></small>
                                <small>Biaya: <?php echo (int)$tool['limit_cost']; ?> Limit</small>
                            </div>
                        </div>
                        
                        <!-- BAR AKSI KHUSUS ADMIN - Memastikan tata letak konsisten -->
                        <div class="tool-actions">
                            <!-- Tombol Edit: MENGGUNAKAN KELAS .edit -->
                            <a href="<?php echo $root_url; ?>/admin/manajemen_tools.php?action=edit&id=<?php echo $tool['id']; ?>" class="edit">
                                Edit
                            </a>
                            
                            <!-- Tombol Hapus: MENGGUNAKAN KELAS .delete dan kelas baru untuk JS -->
                            <a href="#" 
                                class="delete btn-delete-tool" 
                                data-tool-name="<?php echo htmlspecialchars($tool['name']); ?>"
                                data-delete-url="<?php echo $root_url; ?>/api/daftar-tools-handler.php?action=delete&id=<?php echo $tool['id']; ?>">
                                Hapus
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
        
        <!-- PAGINATION SECTION - Menggunakan kelas 'pagination' dari halaman-tools.php -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <!-- Tombol Sebelumnya -->
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>">
                    &laquo; Sebelumnya
                </a>
            <?php else: ?>
                <span class="disabled">&laquo; Sebelumnya</span>
            <?php endif; ?>

            <span class="page-info">Halaman <?php echo $page; ?> / <?php echo $total_pages; ?></span>

            <!-- Tombol Berikutnya -->
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>">
                    Selanjutnya &raquo;
                </a>
            <?php else: ?>
                <span class="disabled">Selanjutnya &raquo;</span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <!-- END PAGINATION SECTION -->

    </div>
</div>

<!-- Logika Konfirmasi Hapus via Modal (LOCAL IMPLEMENTATION) -->
<!-- Struktur Modal Lokal untuk memastikan tombol Batal dan OK ada -->
<div id="local-delete-modal" class="custom-modal-overlay" style="display:none;">
    <div class="custom-modal-box">
        <div class="modal-content-area">
            <h3 id="local-modal-title" class="modal-title">Konfirmasi Hapus Tool</h3>
            <p id="local-modal-message" class="modal-message"></p>
        </div>
        <div class="modal-actions-footer">
            <button class="btn-cancel" id="local-modal-cancel">Batal</button>
            <button class="btn-submit delete-confirm-btn" id="local-modal-confirm">Hapus Permanen</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalOverlay = document.getElementById('local-delete-modal');
    const modalTitle = document.getElementById('local-modal-title');
    const modalMessage = document.getElementById('local-modal-message');
    const btnCancel = document.getElementById('local-modal-cancel');
    const btnConfirm = document.getElementById('local-modal-confirm');

    // Function untuk menampilkan modal konfirmasi lokal
    function showLocalConfirmationModal(toolName, deleteUrl) {
        // Set pesan
        modalMessage.innerHTML = `Anda yakin ingin menghapus tool <strong>${toolName}</strong>? Aksi ini tidak dapat dibatalkan.`;
        // Tampilkan modal
        modalOverlay.style.display = 'flex';

        // Hapus event listener lama
        btnCancel.onclick = null;
        btnConfirm.onclick = null;
        
        // Setup Aksi Batal
        btnCancel.onclick = function() {
            modalOverlay.style.display = 'none';
        };

        // Setup Aksi Konfirmasi (Hapus)
        btnConfirm.onclick = function() {
            modalOverlay.style.display = 'none';
            // Lakukan redirect ke URL API delete. Ini akan memicu proses hapus di server 
            // dan me-refresh halaman, sehingga tool yang terhapus tidak akan muncul lagi.
            window.location.href = deleteUrl;
        };
    }

    // Event listener untuk tombol Hapus
    document.querySelectorAll('.btn-delete-tool').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const toolName = this.getAttribute('data-tool-name');
            const deleteUrl = this.getAttribute('data-delete-url');

            // Panggil modal lokal
            showLocalConfirmationModal(toolName, deleteUrl);
        });
    });
    
    // Tutup modal jika overlay di klik (di luar modal box)
    modalOverlay.addEventListener('click', function(e) {
        if (e.target === modalOverlay) {
            modalOverlay.style.display = 'none';
        }
    });
});
</script>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>
