<?php
// halaman-utama.php
// Dashboard utama untuk pengguna yang sudah login.
// File ini diasumsikan berada di root project, setara dengan config.php

// --- 1. PENGATURAN & HEADER ---
$is_public_page = true; // BARU: Izinkan halaman ini dimuat oleh publik
$root_url = "/dev3phd"; 
// Menggunakan CSS dari dashboard-klien agar tampilannya konsisten
$page_specific_css = $root_url . "/public/css/dashboard-klien.css"; 
$page_title = "Dashboard - dev3phd"; 

// Muat header (termasuk config & functions)
// Path ini benar: __DIR__ (root) . '/includes/header.php'
include_once __DIR__ . '/includes/header.php';

// --- 1B. VALIDASI LOGIN ---
// Setelah header dimuat, kita bisa cek login
// Jika TIDAK login, lempar ke free-area.php
if (!isLoggedIn()) {
    redirect($root_url . '/free-area.php');
    exit;
}

// --- 2. AMBIL DATA GABUNGAN UNTUK PENGGUNA LOGIN ---
// Kode di bawah ini hanya akan berjalan jika pengguna SUDAH LOGIN

$user_limit = 0;
$user_sejak = 'N/A';
$visit_count = 0;
$user_role = htmlspecialchars($_SESSION['user']['role'] ?? 'N/A');
$sapaan_username = htmlspecialchars($_SESSION['user']['username'] ?? 'Pengguna');
$current_user_id = (int)($_SESSION['user']['user_id'] ?? 0); // Menggunakan user_id dari session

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
// $is_public tidak diperlukan, header sudah tahu ini halaman privat
$is_public = false; 


// --- 3. LOGIKA PAGINASI & AMBIL DATA TOOLS ---

// Konfigurasi Paginasi (Sama seperti free-area)
$limit = 16; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $limit;

// Hitung total tools
$total_rows = 0;
$db_error = ''; 
if (isset($conn)) {
    $total_result = $conn->query("SELECT COUNT(id) AS total FROM tools WHERE is_active = 'active'");
    if ($total_result) {
        $total_rows = $total_result->fetch_assoc()['total'];
    } else {
        $db_error = "Error menghitung total tools: " . $conn->error;
    }
}

$total_pages = ceil($total_rows / $limit);
if ($total_pages < 1) {
    $total_pages = 1;
}

// Ambil data tools (dengan paginasi)
$tools = [];
if ($conn && $total_rows > 0) {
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

// (Koneksi $conn akan ditutup oleh footer.php)
?>

<!-- CSS Khusus untuk layout grid halaman ini -->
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
    <h1>Dashboard</h1>
    <p>Selamat datang kembali, <?php echo $sapaan_username; ?>!</p>
</div>

<?php if (!empty($db_error)): ?>
    <div class="content-box mb-1" style="background-color: #fdd; border-color: red; padding: 1.5rem; color: red; font-weight: bold;">
        Kesalahan Database: <?php echo $db_error; ?>
    </div>
<?php endif; ?>

<!-- GRID ATAS: Ringkasan & Status Limit -->
<div class="dashboard-top-grid">

    <!-- Kolom 1: Ringkasan Akun (Dari halaman-utama lama) -->
    <div class="content-box">
        <div class="content-box-header">
            Ringkasan Akun
        </div>
        <div class="account-summary-grid">
            <div class="summary-item">
                <label>Role Akun</label>
                <span><?php echo $user_role; ?></span>
            </div>
            <div class="summary-item">
                <label>Tanggal Dibuat</label>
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

    <!-- Kolom 2: Status Limit (Dari free-area) -->
    <div class="content-box limit-status-box">
        <div class="content-box-header">Status Limit Anda</div>
        <div class="limit-status-wrapper">
            <p class="limit-status-text">
                <?php echo $display_limit_message; ?>
            </p>
            <!-- Tombol Beli Limit (Hanya untuk pengguna terdaftar) -->
            <a href="<?php echo $root_url; ?>/public/store/beli_limit.php" class="btn-buy-limit btn-small">➕ Beli Limit Baru</a>
        </div>
    </div>

</div> <!-- Akhir .dashboard-top-grid -->


<!-- Daftar Tools (Dari free-area) -->
<div class="content-box">
    <div class="content-box-header">Tools Kami (Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?> - Total Tools Aktif: <?php echo $total_rows; ?>)</div>
    
    <div class="tool-grid <?php if(empty($tools)) echo 'empty'; ?>">
        <?php if (empty($tools)): ?>
            <!-- Tampilan "COMING SOON" -->
            <div class="coming-soon-message">
                <h2>COMING SOON!</h2>
                <p>Kami sedang menyiapkan tools baru yang luar biasa untuk Anda.</p>
                <p>Silakan cek kembali nanti.</p>
                <?php if (hasRole(['admin', 'superuser'])): ?>
                    <p style="color: #e67e22; font-weight: bold; margin-top: 1rem; font-size: 0.9em;">
                        [Admin Info: Pastikan tools sudah ditambahkan dan status 'is_active' di database adalah 'active'.]
                    </p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($tools as $tool): ?>
                <div class="tool-card">
                    <div class="tool-card-content">
                        <h2 class="tool-card-title">
                            <?php echo htmlspecialchars($tool['name']); ?>
                        </h2>
                        <p class="tool-description">
                            <?php echo htmlspecialchars(empty($tool['description']) ? 'Tidak ada deskripsi untuk tool ini.' : $tool['description']); ?>
                        </p>
                        <span class="tool-used">
                            Telah digunakan: <?php echo (int)$tool['usage_count']; ?>x
                        </span>
                    </div>
                    <div class="tool-card-footer">
                        <a 
                            href="<?php echo $root_url; ?>/api/use_tool_handler.php?tool_id=<?php echo $tool['id']; ?>" 
                            class="btn-launch"
                            data-tool-id="<?php echo $tool['id']; ?>"
                            data-limit-cost="<?php echo (int)$tool['limit_cost']; ?>"
                        >
                            Gunakan Tool
                            <span class="btn-cost-badge">
                                Biaya: <?php echo (int)$tool['limit_cost']; ?> Limit
                            </span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Kontrol Paginasi -->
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

<!-- JavaScript (Dari free-area) -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const rootUrl = '<?php echo $root_url; ?>';
    
    document.querySelectorAll('.tool-card-footer .btn-launch').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const limitCost = parseInt(this.getAttribute('data-limit-cost'));
            const currentLimit = <?php echo $user_limit; ?>; 
            const targetUrl = this.href;

            if (currentLimit < limitCost) {
                let message = `Limit Anda tidak cukup (<span style='font-weight: bold; color: var(--accent-red);'>${currentLimit}x</span> tersisa). Biaya tool ini ${limitCost}x.`;
                
                // Karena ini halaman login, kita tidak perlu cek $is_public
                message += `<br><br>Silakan <a href='${rootUrl}/public/store/beli_limit.php'>Beli Limit</a> untuk menambah kuota Anda.`;
                
                if (window.showModalNotif) {
                    window.showModalNotif(
                        'error', 
                        'Limit Tidak Cukup', 
                        message
                    );
                } else {
                    console.error('Modal function window.showModalNotif not found.');
                }
            } else {
                window.location.href = targetUrl;
            }
        });
    });
});
</script>

<?php
// Path untuk include footer
// Path ini benar: __DIR__ (root) . '/includes/footer.php'
include_once __DIR__ . '/includes/footer.php';
?>

