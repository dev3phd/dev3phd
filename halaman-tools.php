<?php
// halaman-tools.php

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd";
$page_title = "Semua Tools - dev3phd";
$page_specific_css = $root_url . "/css/halaman-tools.css";

// Muat header (ini akan memuat config.php & functions.php)
// Catatan: Halaman ini memerlukan login, karena tidak berada di folder 'public'
require_once __DIR__ . '/includes/header.php';

// --- AMBIL CURRENT USER LIMIT ---
$user_limit = 0;
if (isLoggedIn() && $conn) {
    // Ambil ID user dari session
    $user_id = $_SESSION['user']['user_id'] ?? 0;
    
    // Perbaikan: Ambil limit terbaru dari DB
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

// --- 2. LOGIKA PAGINASI ---
// Tentukan berapa tool per halaman (4 kolom x 4 baris = 16)
$limit = 16; 

// Ambil nomor halaman saat ini dari URL (?page=...)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1; // Halaman tidak boleh kurang dari 1
}

// Hitung offset untuk query SQL
$offset = ($page - 1) * $limit;

// --- 3. HITUNG TOTAL TOOLS (untuk total halaman) ---
// Kita butuh $conn dari header.php
$total_result = $conn->query("SELECT COUNT(id) AS total FROM tools WHERE is_active = 'active'");
$total_rows = 0;
if ($total_result) {
    $total_rows = $total_result->fetch_assoc()['total'];
}
$total_pages = ceil($total_rows / $limit);


// --- 4. AMBIL DATA TOOLS DARI DB (sesuai halaman) ---
$tools = [];
$stmt = $conn->prepare("SELECT id, name, description, url, limit_cost, usage_count FROM tools WHERE is_active = 'active' ORDER BY name ASC LIMIT ? OFFSET ?");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $tools[] = $row; // Masukkan data tool ke array
    }
}
$stmt->close();

?>

<div class="page-header">
    <h1>Semua Tools</h1>
    <p>Pilih tool yang ingin Anda gunakan (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>). Sisa Limit Anda: <?php echo $user_limit; ?>x</p>
</div>

<div class="content-box">
    <div class="content-box-header">
        Daftar Tools (<?php echo $total_rows; ?> total)
    </div>
    
    <!-- Padding untuk isi konten box -->
    <div style="padding: 1.5rem;">
        <div class="grid-container">
            
            <?php if ($total_rows < 1): ?>
                <!-- Jika tidak ada tools, tampilkan kartu Cooming Soon -->
                <div class="tool-card coming-soon-card">
                    <h3>🛠️ Tools Segera Hadir!</h3>
                    <p>Saat ini belum ada tools yang aktif. Kami sedang bekerja keras untuk menambahkannya. Silakan kembali lagi nanti!</p>
                </div>
            <?php else: ?>
                <!-- 5. LOOP DATA TOOLS DARI DATABASE -->
                <?php foreach ($tools as $tool): ?>
                    <div class="tool-card">
                        <div class="tool-info-top">
                            <h3><?php echo htmlspecialchars($tool['name']); ?></h3>
                            <p><?php echo htmlspecialchars($tool['description']); ?></p>
                        </div>
                        
                        <?php 
                            $tool_path = $tool['url'] ?? '#';
                            // Kita tidak perlu memodifikasi $tool_path di sini, karena JS akan menggunakan href dari API handler.
                        ?>
                        <a href="<?php echo $root_url; ?>/api/use_tool_handler.php?tool_id=<?php echo $tool['id']; ?>" 
                            class="btn-launch" 
                            data-tool-id="<?php echo $tool['id']; ?>" 
                            data-limit-cost="<?php echo $tool['limit_cost']; ?>"
                            data-target-url="<?php echo htmlspecialchars($tool_path); ?>"
                        >
                            Gunakan (<?php echo (int)$tool['limit_cost']; ?> Limit)
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- Kartu "Tambah Tool" untuk Admin -->
            <?php if (hasRole(['admin', 'superuser'])): ?>
            <div class="tool-card add-tool-card">
                <a href="<?php echo $root_url; ?>/admin/manajemen_tools.php">
                    <h3>+ Tambah Tool Baru</h3>
                </a>
            </div>
            <?php endif; ?>

        </div>

        <!-- 6. TAMPILKAN TOMBOL PAGINASI -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>">Sebelumnya</a>
            <?php else: ?>
                <a class="disabled">Sebelumnya</a>
            <?php endif; ?>

            <span>Halaman <?php echo $page; ?> / <?php echo $total_pages; ?></span>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>">Selanjutnya</a>
            <?php else: ?>
                <a class="disabled">Selanjutnya</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
    </div> <!-- Akhir .padding -->
</div>

<!-- Logika Konfirmasi Limit via Modal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ambil limit pengguna dari PHP
    const userLimit = <?php echo $user_limit; ?>;
    const rootUrl = '<?php echo $root_url; ?>';

    document.querySelectorAll('.tool-card .btn-launch').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const limitCost = parseInt(this.getAttribute('data-limit-cost'));
            const targetApiUrl = this.href;
            
            // Cek apakah limit mencukupi
            if (userLimit < limitCost) {
                window.showModalNotif(
                    'error',
                    'Limit Tidak Cukup', 
                    `Limit Anda tidak cukup (${userLimit}x tersisa). Biaya tool ini ${limitCost}x.<br><br>Silakan hubungi Admin untuk penambahan limit.`
                );
            } else {
                // Tampilkan konfirmasi modal
                window.showModalNotif(
                    'confirm',
                    'Konfirmasi Penggunaan',
                    `Anda akan menggunakan tool ini dengan biaya ${limitCost}x limit. Lanjutkan?`,
                    function(confirmed) {
                        if (confirmed) {
                            // Redirect ke API handler untuk mengurangi limit dan redirect ke tool
                            window.location.href = targetApiUrl;
                        }
                    },
                    'Gunakan'
                );
            }
        });
    });
});
</script>

<?php
include_once __DIR__ . '/includes/footer.php';
?>
