<?php
// admin/manajemen_tools.php - Halaman untuk Tambah/Edit Tool

// --- 1. PENGATURAN & HEADER ---
$root_url = "/dev3phd"; 

// --- Memuat CSS ---
$page_specific_css = $root_url . "/css/manajemen_tools.css";
$page_title = "Manajemen Tools - dev3phd"; 

// Muat header (termasuk config & functions)
include_once __DIR__ . '/../includes/header.php';

// --- 2. OTORISASI ---
if (!hasRole(['admin', 'superuser'])) {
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

// --- 4. LOGIKA UNTUK MODE EDIT ---
// Inisialisasi data default
$is_edit_mode = false;
$edit_tool = [
    'name' => '', 
    'description' => '', 
    'url' => '', 
    'limit_cost' => 1, 
    'is_active' => 'active'
];

// Asumsi $conn sudah tersedia dari includes/header.php
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) && isset($conn)) {
    $edit_id = (int)$_GET['id'];
    
    // Ambil data tool yang spesifik untuk diedit
    $sql_edit = "SELECT id, name, description, url, limit_cost, is_active FROM tools WHERE id = ? LIMIT 1";
    $stmt_edit = $conn->prepare($sql_edit);

    if ($stmt_edit) {
        $stmt_edit->bind_param('i', $edit_id);
        $stmt_edit->execute();
        $result_edit = $stmt_edit->get_result();
        $fetched_tool = $result_edit->fetch_assoc();
        $stmt_edit->close();

        if ($fetched_tool) {
            $is_edit_mode = true;
            $edit_tool = $fetched_tool;
        } else {
            // Tool tidak ditemukan, redirect kembali ke halaman daftar
            redirect($root_url . '/admin/daftar-tools.php?error=' . urlencode('Tool tidak ditemukan.'));
        }
    }
}
?>

<div class="page-header">
    <h1><?php echo $is_edit_mode ? 'Edit Tool' : 'Tambah Tool Baru'; ?></h1>
    <p><?php echo $is_edit_mode ? 'Ubah detail tool yang dipilih.' : 'Tambahkan tool baru ke website.'; ?></p>
</div>

<!-- TAMPILKAN PESAN STATUS -->
<?php if (!empty($message)): ?>
    <div class="form-message <?php echo $msg_type; ?> mb-4">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH/EDIT TOOL -->
<div class="content-box">
    <div class="content-box-header">
        Form Tool
    </div>
    
    <div style="padding: 1.5rem;">
        <form action="<?php echo $root_url; ?>/api/manajemen_tools_handler.php" method="POST">
            
            <?php if ($is_edit_mode): ?>
                <input type="hidden" name="tool_id" value="<?php echo (int)$edit_tool['id']; ?>">
                <input type="hidden" name="action" value="update">
            <?php else: ?>
                <input type="hidden" name="action" value="create">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="name">Nama Tool</label>
                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($edit_tool['name']); ?>">
            </div>
            
            <div class="form-group">
                <!-- PERBAIKAN LABEL URL -->
                <label for="url">URL Tools (Contoh: nama-tool.php) - Otomatis ditambahkan prefix /tools/</label>
                <input type="text" id="url" name="url" required value="<?php echo htmlspecialchars($edit_tool['url']); ?>">
            </div>

            <div class="form-group">
                <label for="description">Deskripsi Singkat</label>
                <textarea id="description" name="description" rows="3"><?php echo htmlspecialchars($edit_tool['description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="limit_cost">Limit Cost (Biaya penggunaan per request/unit)</label>
                <input type="number" id="limit_cost" name="limit_cost" required value="<?php echo (int)$edit_tool['limit_cost']; ?>">
            </div>
            
            <div class="form-group">
                <label for="is_active">Status Aktif</label>
                <select id="is_active" name="is_active" required>
                    <option value="active" <?php echo ($edit_tool['is_active'] === 'active') ? 'selected' : ''; ?>>Active</option>
                    <!-- PERBAIKAN KRITIS: Menggunakan 'nonaktif' sebagai value yang dikirim dan untuk pengecekan -->
                    <option value="nonaktif" <?php echo ($edit_tool['is_active'] === 'nonaktif') ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>

            <div> 
                <button type="submit" class="btn-submit">
                    <?php echo $is_edit_mode ? 'Simpan Perubahan' : 'Simpan Tool Baru'; ?>
                </button>
                <?php if ($is_edit_mode): ?>
                    <a href="<?php echo $root_url; ?>/admin/daftar-tools.php" class="btn-cancel">Batal Edit</a>
                <?php endif; ?>
                <!-- Link ke halaman daftar tools -->
                <a href="<?php echo $root_url; ?>/admin/daftar-tools.php" class="btn-cancel">Lihat Daftar</a>
            </div>
        </form>
    </div>
</div>

<?php
// Path untuk include footer
include_once __DIR__ . '/../includes/footer.php';
?>
