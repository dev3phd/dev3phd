<?php
// dev3phd/free-area.php
// Halaman dashboard utama yang dapat diakses publik (dengan limit) atau oleh user terdaftar.

// --- 0. KONFIGURASI HALAMAN ---
// PENTING: Beri tahu header.php bahwa ini adalah halaman publik
// Ini akan mencegah redirect otomatis ke login.php
$is_public_page = true; 

// --- 1. SESSION & INIT ---
// Definisikan ROOT URL dan properti halaman
$root_url = "/dev3phd"; 
$page_title = "Free Area Tools";

// CSS Khusus (menggunakan CSS yang sama dengan dashboard klien)
$page_specific_css = $root_url . "/public/css/dashboard-klien.css"; 

// Muat header.php (Ini yang menjalankan session_start, require_once ke config.php dan functions.php)
// JALUR PENTING: /dev3phd/ -> /includes/header.php
require_once __DIR__ . '/includes/header.php'; 

// --- 2. LOGIKA LIMIT (Setelah header dimuat) ---
$is_logged_in = isLoggedIn();
$user_limit = 0; // Inisialisasi limit
$current_user_id = (int)($_SESSION['user']['user_id'] ?? 0); // Ambil ID user dari session

// Logika Limit Utama
if ($is_logged_in) {
    // Pengguna Terdaftar: Ambil limit BARU dari database
    if ($current_user_id > 0 && $conn) {
        $stmt = $conn->prepare("SELECT limit_tools FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $current_user_id);
            if ($stmt->execute()) { // Tambahkan pengecekan eksekusi
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $user_limit = (int)$row['limit_tools'];
                }
            }
            $stmt->close();
        }
    }
    
    $display_limit_message = "Limit Anda saat ini: {$user_limit}x penggunaan.";
    $is_public = false;
} else {
    // Pengunjung Publik: Gunakan session limit
    $initial_public_limit = 3;
    if (!isset($_SESSION['public_limit'])) {
        $_SESSION['public_limit'] = $initial_public_limit;
    }
    $user_limit = (int)$_SESSION['public_limit'];
    // Gunakan span dengan class CSS untuk styling
    $display_limit_message = "Anda memiliki <span class='public-limit-count'>{$user_limit}x</span> limit testing.";
    $is_public = true;
}

// --- 3. LOGIKA PAGINASI & AMBIL DATA TOOLS ---

// Konfigurasi Paginasi (4 kolom x 4 baris = 16 item)
$limit = 16; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $limit;

// Hitung total tools
$total_rows = 0;
$db_error = ''; // Variabel untuk menyimpan error database
// Tambahkan pengecekan koneksi sebelum query
if (isset($conn)) {
    // Kueri 1: Hitung total (Hanya yang 'active')
    $total_result = $conn->query("SELECT COUNT(id) AS total FROM tools WHERE is_active = 'active'");
    if ($total_result) {
        $total_rows = $total_result->fetch_assoc()['total'];
    } else {
        $db_error = "Error menghitung total tools: " . $conn->error;
    }
}

// Pastikan total halaman minimal 1, meskipun 0 tools
$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) {
    $total_pages = 1;
}


// Ambil data tools (dengan paginasi)
$tools = [];
// Kueri ini akan mencoba mengambil tools yang 'active'
if ($conn && $total_rows > 0) {
    // Query untuk mengambil tools yang aktif berdasarkan LIMIT dan OFFSET
    $sql_select_active = "SELECT id, name, description, url, limit_cost, usage_count 
                          FROM tools 
                          WHERE is_active = 'active'
                          ORDER BY name ASC LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql_select_active);
    
    if ($stmt) {
        $stmt->bind_param("ii", $limit, $offset);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
    
            if ($result) {
                while($row = $result->fetch_assoc()) {
                    $tools[] = $row;
                }
            }
        } else {
            $db_error = "Error saat eksekusi kueri tools: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $db_error = "Error saat menyiapkan kueri tools: " . $conn->error;
    }
}
?>

<div class="page-header">
    <h1>Free Area Tools</h1>
    <p>Akses cepat ke semua tools yang tersedia di dev3phd.</p>
</div>

<?php if (!empty($db_error)): ?>
    <div class="content-box mb-1 limit-status-box" style="background-color: #fdd; border-color: red;">
        <div class="limit-status-wrapper">
            <p class="limit-status-text" style="color: red; font-weight: bold;">
                Kesalahan Database: <?php echo $db_error; ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<!-- Kotak Limit & Pesan (Struktur Bersih) -->
<div class="content-box mb-1 limit-status-box">
    <div class="content-box-header">Status Limit Anda</div>
    <!-- Kelas limit-status-wrapper menggantikan inline style -->
    <div class="limit-status-wrapper">
        <p class="limit-status-text">
            <?php echo $display_limit_message; ?>
        </p>

        <?php if ($is_logged_in): ?>
            <!-- Tombol Beli Limit (Hanya untuk pengguna terdaftar) -->
            <a href="<?php echo $root_url; ?>/public/store/beli_limit.php" class="btn-buy-limit btn-small">➕ Beli Limit Baru</a>
        <?php else: ?>
            <!-- Tombol ke halaman login (Hanya untuk pengunjung publik) -->
            <a href="<?php echo $root_url; ?>/login.php" class="btn-launch btn-small">Login untuk Limit Lebih Besar!</a>
        <?php endif; ?>
    </div>
</div>

<!-- Daftar Tools -->
<div class="content-box">
    <!-- PERHATIAN: Tampilkan pesan spesifik tentang status tools -->
    <div class="content-box-header">Tools Kami (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?> - Total Tools Aktif: <?php echo $total_rows; ?>)</div>
    
    <!-- PERHATIAN: Kelas tool-grid dimuat dari css/dashboard_klien.css -->
    <div class="tool-grid">
        <?php if (empty($tools)): ?>
            <!-- Tampilan "COMING SOON" yang lebih rapi -->
            <div class="coming-soon-box">
                <h2 class="coming-soon-title">COMING SOON</h2>
                <p>Kami sedang menyiapkan tools baru yang luar biasa untuk Anda.</p>
                <p>Silakan cek kembali nanti!</p>
                
                <?php if (hasRole(['admin', 'superuser'])): ?>
                    <p class="admin-info-text">[Admin Info: Pastikan tools sudah ditambahkan dan status 'is_active' di database adalah 'active'.]</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($tools as $tool): ?>
                <div class="tool-card">
                    <!-- PERUBAHAN TATA LETAK: Header di tengah -->
                    <div class="tool-card-header text-center">
                        <h2><?php echo htmlspecialchars($tool['name']); ?></h2>
                    </div>

                    <div class="tool-card-content">
                        <p class="tool-description"><?php echo htmlspecialchars($tool['description']); ?></p>
                        <!-- PERUBAHAN TATA LETAK: Info Penggunaan -->
                        <span class="tool-used">Telah digunakan: <?php echo (int)$tool['usage_count']; ?>x</span>
                    </div>
                    
                    <div class="tool-card-footer">
                        <!-- PERUBAHAN TATA LETAK: Tombol menggabungkan Biaya -->
                        <a 
                            href="<?php echo $root_url; ?>/api/use_tool_handler.php?tool_id=<?php echo $tool['id']; ?>" 
                            class="btn-launch"
                            data-tool-id="<?php echo $tool['id']; ?>"
                            data-limit-cost="<?php echo (int)$tool['limit_cost']; ?>"
                        >
                            Gunakan Tool (Biaya: <?php echo (int)$tool['limit_cost']; ?>)
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Kontrol Paginasi (Sembunyikan jika tidak ada tools) -->
    <?php if ($total_rows > 0 && $total_pages > 1): ?>
        <div class="pagination-controls-container">
            <div class="pagination-controls">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="btn-paginate">Sebelumnya</a>
                <?php else: ?>
                    <span class="disabled-link btn-paginate">Sebelumnya</span>
                <?php endif; ?>

                <span class="page-status-text">Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="btn-paginate">Selanjutnya</a>
                <?php else: ?>
                    <span class="disabled-link btn-paginate">Selanjutnya</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Logic JavaScript untuk Pengecekan Limit dan Modal Konfirmasi (HANYA JIKA LIMIT KURANG)
document.addEventListener('DOMContentLoaded', function() {
    const rootUrl = '<?php echo $root_url; ?>';
    
    // Asumsi: window.showModalNotif tersedia dari includes/header.php
    
    document.querySelectorAll('.tool-card-footer .btn-launch').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const limitCost = parseInt(this.getAttribute('data-limit-cost'));
            // Ambil limit saat ini dari PHP
            const currentLimit = <?php echo $user_limit; ?>; 
            const targetUrl = this.href;

            if (currentLimit < limitCost) {
                let message = `Limit Anda tidak cukup (<span style='font-weight: bold; color: var(--accent-red);'>${currentLimit}x</span> tersisa). Biaya tool ini ${limitCost}x.`;
                const isPublic = <?php echo $is_public ? 'true' : 'false'; ?>;

                if (isPublic) {
                    message += `<br><br>Sebagai pengunjung, Anda hanya memiliki limit testing. Silakan <a href='${rootUrl}/login.php'>Login</a> untuk mendapatkan limit yang lebih besar!`;
                } else {
                    // PERBAIKAN: Arahkan user login ke halaman beli limit
                    message += `<br><br>Silakan <a href='${rootUrl}/public/store/beli_limit.php'>Beli Limit</a> untuk menambah kuota Anda.`;
                }
                
                // Tampilkan Modal Error/Informasi (Limit Kurang)
                if (window.showModalNotif) {
                    window.showModalNotif(
                        'error', 
                        'Limit Tidak Cukup', 
                        message
                    );
                } else {
                    // Fallback jika modal gagal dimuat
                    alert('Limit Tidak Cukup!');
                }
            } else {
                // JIKA LIMIT CUKUP: LANGSUNG REDIRECT ke API Handler (use_tool_handler.php)
                window.location.href = targetUrl;
            }
        });
    });
});
</script>

<?php
// Path untuk include footer (Gunakan __DIR__ agar lebih aman)
include_once __DIR__ . '/includes/footer.php'; 
?>

