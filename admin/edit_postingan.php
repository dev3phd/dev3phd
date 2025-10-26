<?php
// admin/edit_postingan.php
// Halaman untuk mengedit postingan yang sudah ada

// Definisikan ROOT URL dan properti halaman
$root_url = "/dev3phd"; 
$page_title = "Edit Postingan";
$page_specific_css = $root_url . "/css/tambah_postingan.css"; // Menggunakan CSS yang sama

require_once __DIR__ . '/../includes/header.php'; 

// Cek hak akses: Hanya Admin dan Superuser yang diizinkan
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php'); 
    exit;
}

// Ambil ID Postingan dari URL
$post_id = (int)($_GET['id'] ?? 0);

if ($post_id === 0) {
    // Tampilkan pesan error jika ID tidak valid atau hilang
    $page_content = '<div class="content-box"><div class="content-box-header">Error</div><div style="padding: 1.5rem; color: var(--accent-red);">ID Postingan tidak ditemukan.</div></div>';
    $post_data = false;
} else {
    // Query untuk mengambil data postingan berdasarkan ID
    $sql = "SELECT id, nama_gambar, link_gambar, jenis_post, tanggal_expired, status 
            FROM post 
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $post_data = $result->fetch_assoc();
        $stmt->close();
    } else {
        $page_content = '<div class="content-box"><div class="content-box-header">Error</div><div style="padding: 1.5rem; color: var(--accent-red);">Gagal menyiapkan query database.</div></div>';
        $post_data = false;
    }
}

// PERBAIKAN: Tambahkan 'sidebar_header' ke array ini
$jenis_posts = ['page_login', 'sidebar_header', 'berita', 'iklan', 'pengumuman'];
$status_options = ['active', 'pending', 'nonaktif'];

?>
<div class="page-header">
    <h1>Edit Postingan</h1>
    <p>Ubah detail postingan #<?php echo $post_id; ?>.</p>
</div>

<?php if ($post_data): 
    // Format tanggal untuk input datetime-local
    $current_expired = $post_data['tanggal_expired'] ? date('Y-m-d\TH:i', strtotime($post_data['tanggal_expired'])) : '';
    // Pastikan link gambar relatif ke root project
    // PERBAIKAN: Cek jika link_gambar sudah mengandung $root_url
    $current_link_gambar = $post_data['link_gambar'];
    if (strpos($current_link_gambar, $root_url) !== 0) {
        $current_link_gambar = $root_url . $current_link_gambar;
    }
?>
    <div class="content-box">
        <div class="content-box-header">Form Edit Postingan ID: <?php echo $post_id; ?></div>
        
        <!-- Pesan status akan ditampilkan via Modal Global -->

        <form id="edit-post-form" class="form-grid" enctype="multipart/form-data" style="padding: 1.5rem;">
            <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">

            <!-- Nama Postingan - FULL WIDTH -->
            <div class="form-group full-width">
                <label for="nama_gambar">Nama Postingan/Deskripsi Gambar</label>
                <input type="text" id="nama_gambar" name="nama_gambar" value="<?php echo htmlspecialchars($post_data['nama_gambar']); ?>" required>
            </div>

            <!-- Jenis Postingan (Kiri) -->
            <div class="form-group">
                <label for="jenis_post">Jenis Postingan</label>
                <select id="jenis_post" name="jenis_post" required>
                    <?php foreach ($jenis_posts as $jenis): ?>
                        <option value="<?php echo $jenis; ?>" <?php echo ($post_data['jenis_post'] === $jenis) ? 'selected' : ''; ?>>
                            <?php echo strtoupper(str_replace('_', ' ', $jenis)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Status (Kanan) -->
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <?php foreach ($status_options as $stat): ?>
                        <option value="<?php echo $stat; ?>" <?php echo ($post_data['status'] === $stat) ? 'selected' : ''; ?>>
                            <?php echo ucfirst($stat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tanggal Kedaluwarsa (Kiri) -->
            <div class="form-group">
                <label for="tanggal_expired">Tanggal Kedaluwarsa (Opsional)</label>
                <input type="datetime-local" id="tanggal_expired" name="tanggal_expired" value="<?php echo $current_expired; ?>">
                <small>Kosongkan jika tidak ada batas waktu.</small>
            </div>
            
            <!-- Ubah Gambar (Kanan) -->
            <div class="form-group">
                <label for="image_file">Ubah Gambar (Biarkan kosong untuk mempertahankan gambar lama)</label>
                <input type="file" id="image_file" name="image_file" accept=".jpg, .jpeg, .png, .webp">
                <small>Maks. 5MB. Format yang didukung: JPG, PNG, WEBP.</small>
            </div>
            
            <!-- Gambar Saat Ini - FULL WIDTH -->
            <div class="form-group full-width">
                <label>Gambar Saat Ini:</label>
                <!-- Menggunakan kelas img-preview dari CSS baru -->
                <img src="<?php echo $current_link_gambar; ?>" alt="Gambar Saat Ini" class="img-preview" onerror="this.style.display='none'; this.nextElementSibling.textContent='Gagal memuat gambar.';">
                <small>Path: <?php echo htmlspecialchars($post_data['link_gambar']); ?></small>
            </div>

            <!-- Tombol Simpan - FULL WIDTH -->
            <div class="form-group full-width">
                <button type="submit" class="btn-submit" style="width: 100%;">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const rootUrl = '<?php echo $root_url; ?>';
        const form = document.getElementById('edit-post-form');
        const submitButton = form.querySelector('.btn-submit');

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            submitButton.disabled = true;
            submitButton.textContent = 'Memproses...';
            // Tampilkan loading/info via modal global
            if (window.showModalNotif) {
                window.showModalNotif('info', 'Sedang memproses perubahan...', null, true); 
            }

            const formData = new FormData(form);
            
            // Ambil file yang diunggah
            const imageFile = document.getElementById('image_file').files[0];

            // Jika file tidak dipilih, hapus field 'image_file' dari FormData
            // agar API tahu bahwa gambar tidak perlu diubah.
            if (!imageFile) {
                 formData.delete('image_file');
            }
            
            try {
                // PERBAIKAN: Path API handler disesuaikan
                const response = await fetch(`${rootUrl}/api/berita/edit_postingan_handler.php`, { // Ganti jika path API Anda berbeda
                    method: 'POST',
                    body: formData
                });

                const responseText = await response.text();
                let result;
                
                try {
                    result = JSON.parse(responseText);
                } catch (jsonError) {
                    console.error("Fetch error: API tidak mengembalikan JSON yang valid.", jsonError);
                    console.log("Response Mentah dari server:", responseText);
                    if (window.showModalNotif) {
                        window.showModalNotif('error', 'Terjadi kesalahan server (bukan JSON). Cek konsol browser untuk error PHP.');
                    }
                    return; 
                }

                
                // Tampilkan pesan dari API melalui modal global
                if (result.success) {
                    if (window.showModalNotif) {
                        window.showModalNotif('success', result.message, () => {
                            // Refresh halaman setelah sukses jika ada perubahan gambar (untuk update preview)
                            if (result.new_link_gambar) {
                                window.location.reload();
                            }
                        });
                    }
                } else {
                    if (window.showModalNotif) {
                        window.showModalNotif('error', result.message);
                    }
                }

            } catch (error) {
                console.error('Fetch error:', error);
                if (window.showModalNotif) {
                    window.showModalNotif('error', 'Terjadi kesalahan koneksi saat mengirim data.');
                }
            } finally {
                 // Aktifkan kembali tombol setelah modal ditutup
                 submitButton.disabled = false;
                 submitButton.textContent = 'Simpan Perubahan';
            }
        });
    });
    </script>

<?php else: ?>
    <?php echo $page_content; // Tampilkan pesan error jika data tidak ditemukan ?>
<?php endif; ?>

<!-- Asumsi ada footer.php -->
<?php 
// require_once __DIR__ . '/../includes/footer.php'; 
?>
</main>
</div>
</body>
</html>

