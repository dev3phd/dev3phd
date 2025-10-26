<?php
// public/dashboard-klien.php
// Halaman dashboard utama yang dapat diakses publik (dengan limit) atau oleh user terdaftar.

// --- 0. KONFIGURASI HALAMAN ---
// PENTING: Beri tahu header.php bahwa ini adalah halaman publik
$is_public_page = true; 

// --- 1. SESSION & INIT ---
// Definisikan ROOT URL dan properti halaman
$root_url = "/dev3phd"; 
$page_title = "Dashboard Tools";
$page_specific_css = $root_url . "/public/css/dashboard-klien.css"; 

// Muat header.php (Ini yang menjalankan session_start, require_once ke config.php dan functions.php)
// JALUR PENTING: /public/ -> /../includes/header.php
require_once __DIR__ . '/../includes/header.php'; 

// --- 2. LOGIKA LIMIT & DATA AKUN (Gabungan) ---
$is_logged_in = isLoggedIn();
$user_limit = 0; // Inisialisasi limit
$current_user_id = (int)($_SESSION['user']['user_id'] ?? 0); // Ambil ID user dari session

// Inisialisasi data akun (hanya untuk user login)
$user_sejak = 'N/A';
$visit_count = 0;
$user_role = htmlspecialchars($_SESSION['user']['role'] ?? 'N/A');

if ($is_logged_in) {
    // Pengguna Terdaftar: Ambil limit BARU dan data akun dari database
    if ($current_user_id > 0 && $conn) {
        // Query GABUNGAN: Ambil limit, tgl dibuat, dan visit count
        $stmt = $conn->prepare("SELECT limit_tools, tanggal_dibuat, visit_count FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $current_user_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $user_limit = (int)$row['limit_tools'];
                    $visit_count = (int)$row['visit_count'];
                    try {
                        $tanggal = new DateTime($row['tanggal_dibuat']);
                        $user_sejak = $tanggal->format('d M Y');
                    } catch (Exception $e) {
                        $user_sejak = 'N/A';
                    }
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
    // Kueri 1: Hitung total (HANYA 'active')
    $total_result = $conn->query("SELECT COUNT(id) AS total FROM tools WHERE is_active = 'active'");
    if ($total_result) {
        $total_rows = $total_result->fetch_assoc()['total'];
    } else {
        $db_error = "Error menghitung total tools: " . $conn->error;
    }
}

$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) $total_pages = 1; // Pastikan minimal 1 halaman

// Ambil data tools (dengan paginasi)
$tools = [];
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
// END PENGAMBILAN DATA TOOLS
?>

<!-- CSS Khusus untuk layout grid halaman ini (Sama seperti halaman-utama.php) -->
<style>
    .dashboard-top-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    /* 2 kolom di desktop */
    @media (min-width: 900px) {
        .dashboard-top-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .account-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr); /* 2 kolom di dalam box */
        gap: 1.5rem;
        padding: 1.5rem;
    }
    .summary-item {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        padding: 1rem;
        background: var(--page-bg);
        border: 2px solid var(--border-color);
    }
    .summary-item label {
        font-size: 1.1rem;
        color: var(--text-secondary);
        font-weight: bold;
    }
    .summary-item span {
        font-size: 1.5rem;
        color: var(--text-color);
        font-weight: bold;
    }
</style>

<div class="page-header">
    <h1>Dashboard Tools</h1>
    <p>Akses cepat ke semua tools yang tersedia di dev3phd.</p>
</div>

<?php if (!empty($db_error)): ?>
    <div class="content-box mb-1" style="background-color: #fdd; border-color: red; padding: 1.5rem; color: red; font-weight: bold;">
        Kesalahan Database: <?php echo $db_error; ?>
    </div>
<?php endif; ?>

<!-- KOTAK ATAS (KONDISIONAL) -->
<?php if ($is_logged_in): ?>
    <!-- TAMPILAN GRID UNTUK USER LOGIN (SAMA SEPERTI HALAMAN-UTAMA.PHP) -->
    <div class="dashboard-top-grid">
        
        <!-- Kolom 1: Ringkasan Akun -->
        <div class="content-box">
            <div class="content-box-header">Ringkasan Akun</div>
            <div class="account-summary-grid">
                <div class="summary-item">
                    <label>Role Akun</label>
                    <span><?php echo $user_role; ?></span>
                </div>
                <div class="summary-item">
                    <label>Tanggal Bergabung</label>
                    <span><?php echo $user_sejak; ?></span>
                </div>
                <div class="summary-item">
                    <label>Total Kunjungan</label>
                    <span><?php echo $visit_count; ?> Kali</span>
                </div>
                <div class="summary-item">
                    <label>ID Pengguna</label>
                    <span>#<?php echo $current_user_id; ?></span>
                </div>
            </div>
        </div>

        <!-- Kolom 2: Status Limit -->
        <div class="content-box limit-status-box">
            <div class="content-box-header">Status Limit Anda</div>
            <div class="limit-status-wrapper">
                <p class="limit-status-text">
                    <?php echo $display_limit_message; ?>
                </p>
                <a href="<?php echo $root_url; ?>/public/store/beli_limit.php" class="btn-buy-limit btn-small">➕ Beli Limit Baru</a>
            </div>
        </div>

    </div> <!-- Akhir .dashboard-top-grid -->

<?php else: ?>
    <!-- TAMPILAN STANDAR UNTUK PENGUNJUNG PUBLIK -->
    <div class="content-box mb-1 limit-status-box">
        <div class="content-box-header">Status Limit Anda</div>
        <div class="limit-status-wrapper">
            <p class="limit-status-text">
                <?php echo $display_limit_message; ?>
            </p>
            <a href="<?php echo $root_url; ?>/login.php" class="btn-launch btn-small">Login untuk Limit Lebih Besar!</a>
        </div>
    </div>
<?php endif; ?>


<!-- Daftar Tools (SAMA UNTUK KEDUA KONDISI) -->
<div class="content-box">
    <div class="content-box-header">Tools Kami (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?> - Total Tools Aktif: <?php echo $total_rows; ?>)</div>
    
    <!-- PERHATIAN: Kelas tool-grid dimuat dari css/dashboard_klien.css -->
    <!-- PERUBAHAN: Jika $tools kosong, .tool-grid akan berisi .coming-soon-message -->
    <div class="tool-grid <?php if(empty($tools)) echo 'empty'; ?>">
        <?php if (empty($tools)): ?>
            <!-- Pesan "Coming Soon" (Tidak berubah) -->
            <div class="coming-soon-message">
                <h2>COMING SOON!</h2>
                <p>Kami sedang menyiapkan tools baru yang luar biasa untuk Anda.</p>
                <p>Silakan cek kembali nanti.</p>
                
                <!-- Info untuk Admin, tetap ditampilkan jika admin login -->
                <?php if (hasRole(['admin', 'superuser'])): ?>
                    <p style="color: #e67e22; font-weight: bold; margin-top: 1rem; font-size: 0.9em;">
                        [Admin Info: Tidak ada tools berstatus 'active' yang ditemukan di database untuk halaman ini.]
                    </p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- ============================================== -->
            <!-- === LOOPING KARTU (SESUAI CSS BARU) === -->
            <!-- ============================================== -->
            <?php foreach ($tools as $tool): ?>
                <div class="tool-card">
                    
                    <!-- (Req 1, 2, 3) Konten Utama -->
                    <div class="tool-card-content">
                        <!-- (Req 1) NAMA TOOL (Tengah) -->
                        <h2 class="tool-card-title">
                            <?php echo htmlspecialchars($tool['name']); ?>
                        </h2>
                        
                        <!-- (Req 2) Deskripsi -->
                        <p class="tool-description">
                            <?php echo htmlspecialchars(empty($tool['description']) ? 'Tidak ada deskripsi untuk tool ini.' : $tool['description']); ?>
                        </p>
                        
                        <!-- (Req 3) Jumlah Digunakan -->
                        <span class="tool-used">
                            Telah digunakan: <?php echo (int)$tool['usage_count']; ?>x
                        </span>
                    </div>
                    
                    <!-- (Req 4, 5) Footer (Tombol + Biaya) -->
                    <div class="tool-card-footer">
                        <!-- Link Mengarah ke API Handler -->
                        <a 
                            href="<?php echo $root_url; ?>/api/use_tool_handler.php?tool_id=<?php echo $tool['id']; ?>" 
                            class="btn-launch"
                            data-tool-id="<?php echo $tool['id']; ?>"
                            data-limit-cost="<?php echo (int)$tool['limit_cost']; ?>"
                        >
                            <!-- (Req 4) Teks Tombol -->
                            Gunakan Tool
                            
                            <!-- (Req 5) Biaya digabung di tombol -->
                            <span class="btn-cost-badge">
                                Biaya: <?php echo (int)$tool['limit_cost']; ?> Limit
                            </span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
            <!-- ============================================ -->
            <!-- === AKHIR LOOPING KARTU === -->
            <!-- ============================================ -->
        <?php endif; ?>
    </div>
    
    <!-- Kontrol Paginasi (HANYA TAMPIL JIKA TOOLS ADA) -->
    <?php if (!empty($tools)): ?>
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
                    // PERBAIKAN: Arahkan ke halaman beli limit jika sudah login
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
                    // Fallback jika modal tidak ada
                    console.error('Modal function window.showModalNotif not found.');
                    // Sebaiknya jangan gunakan alert, tapi ini fallback darurat
                    // alert('Limit Anda tidak cukup.'); 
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
include_once __DIR__ . '/../includes/footer.php'; 
?>

