<?php
// admin/tambah_postingan.php
// Halaman untuk menambah postingan baru ke tabel 'post'

// Definisikan ROOT URL dan properti halaman
$root_url = "/dev3phd"; 
$page_title = "Tambah Postingan Baru";
$page_specific_css = $root_url . "/css/tambah_postingan.css"; // CSS baru

require_once __DIR__ . '/../includes/header.php'; // Memuat koneksi DB dan fungsi

// Cek hak akses: Hanya Admin dan Superuser yang diizinkan
if (!hasRole(['admin', 'superuser'])) {
    redirect($root_url . '/halaman-utama.php'); 
    exit;
}

// PERUBAHAN: Menambahkan 'sidebar_header' ke ENUM
$jenis_posts = ['page_login', 'sidebar_header', 'berita', 'iklan', 'pengumuman'];
$status_options = ['active', 'pending', 'nonaktif'];

?>
<div class="page-header">
    <h1>Tambah Postingan Baru</h1>
    <p>Kelola gambar dan konten yang ditampilkan di berbagai bagian website.</p>
</div>

<!-- Menggunakan content-box yang sesuai dengan style.css -->
<div class="content-box">
    <div class="content-box-header">Detail Postingan</div>
    <div style="padding: 1.5rem;">

        <!-- Form menggunakan enctype untuk upload file -->
        <form id="post-form" enctype="multipart/form-data">
            
            <!-- Menggunakan form-grid yang didefinisikan di tambah_postingan.css -->
            <div class="form-grid">
                
                <!-- KOLOM KIRI (Data Utama) -->
                <div>
                    <!-- Form Group 1 -->
                    <div class="form-group">
                        <label for="nama_gambar">Nama Postingan/Gambar</label>
                        <input type="text" id="nama_gambar" name="nama_gambar" required placeholder="Contoh: Background Login Musim Hujan">
                    </div>

                    <!-- Form Group 2 -->
                    <div class="form-group">
                        <label for="image_file">Pilih File Gambar</label>
                        <input type="file" id="image_file" name="image_file" accept="image/png, image/jpeg, image/webp" required>
                        <small>Maks. 5MB. Format yang didukung: JPG, PNG, WEBP.</small>
                    </div>

                    <!-- Form Group 3 -->
                    <div class="form-group">
                        <label for="jenis_post">Jenis Postingan</label>
                        <select id="jenis_post" name="jenis_post" required>
                            <option value="">-- Pilih Jenis Postingan --</option>
                            <?php foreach ($jenis_posts as $jenis): ?>
                                <option value="<?php echo $jenis; ?>"><?php echo strtoupper(str_replace('_', ' ', $jenis)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- KOLOM KANAN (Status & Tanggal) -->
                <div>
                    <!-- Form Group 4 -->
                    <div class="form-group">
                        <label for="tanggal_expired">Tanggal Kadaluarsa (Opsional)</label>
                        <input type="datetime-local" id="tanggal_expired" name="tanggal_expired">
                        <small>Kosongkan jika tidak ada batas waktu.</small>
                    </div>
                    
                    <!-- Form Group 5 -->
                    <div class="form-group">
                        <label for="status">Status Awal</label>
                        <select id="status" name="status" required>
                            <?php foreach ($status_options as $stat): ?>
                                <option value="<?php echo $stat; ?>" <?php echo ($stat == 'pending' ? 'selected' : ''); ?>>
                                    <?php echo ucfirst($stat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Tombol submit di kolom KANAN. margin-top diatur oleh CSS submit -->
                    <button type="submit" class="btn-submit" style="width: 100%;">Simpan Postingan</button>
                </div>

            </div>
        </form>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('post-form');
    const submitButton = form.querySelector('.btn-submit');

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Nonaktifkan tombol dan tampilkan loading melalui modal
        submitButton.disabled = true;
        submitButton.textContent = 'Memproses...';
        // PERBAIKAN: Memanggil modal info
        if (window.showModalNotif) {
             // Parameter ke-4 (true) menunjukkan ini adalah modal 'loading'
            window.showModalNotif('info', 'Sedang mengunggah dan menyimpan data...', null, true);
        }

        const formData = new FormData(form);
        
        try {
            const response = await fetch('<?php echo $root_url; ?>/api/tambah_postingan_handler.php', {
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

            if (result.success) {
                // Gunakan modal sukses
                if (window.showModalNotif) {
                    window.showModalNotif('success', result.message, () => {
                        form.reset(); 
                    });
                }
            } else {
                // Gunakan modal error
                if (window.showModalNotif) {
                    window.showModalNotif('error', result.message);
                }
            }

        } catch (error) {
            console.error('Fetch error:', error);
            if (window.showModalNotif) {
                window.showModalNotif('error', 'Terjadi kesalahan koneksi.');
            }
        } finally {
            // Aktifkan kembali tombol setelah semua proses selesai (termasuk modal)
            submitButton.disabled = false;
            submitButton.textContent = 'Simpan Postingan';
        }
    });
});
</script>

<?php 
// require_once __DIR__ . '/../includes/footer.php'; 
?>
</main>
</div>
</body>
</html>
