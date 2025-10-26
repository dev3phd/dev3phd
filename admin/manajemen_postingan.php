    <?php
    // admin/manajemen_postingan.php
    // Halaman untuk mengelola, memfilter, dan melihat postingan dari tabel 'post'

    // Definisikan ROOT URL dan properti halaman
    $root_url = "/dev3phd"; 
    $page_title = "Manajemen Postingan";
    $page_specific_css = $root_url . "/css/manajemen_postingan.css"; // CSS baru

    require_once __DIR__ . '/../includes/header.php'; // Memuat koneksi DB dan fungsi

    // Cek hak akses: Hanya Admin dan Superuser yang diizinkan
    if (!hasRole(['admin', 'superuser'])) {
        redirect($root_url . '/halaman-utama.php'); 
        exit;
    }

    $jenis_posts = ['page_login', 'berita', 'iklan', 'pengumuman'];
    $status_options = ['active', 'pending', 'nonaktif'];
    ?>
    <div class="page-header">
        <h1>Manajemen Postingan</h1>
        <p>Lihat, filter, dan kelola semua konten yang tayang di website.</p>
    </div>

    <div class="content-box">
        <!-- Filter Form -->
        <form id="filter-form" class="filter-form">
            <div class="filter-group">
                <label for="jenis_post">Jenis Postingan</label>
                <select id="jenis_post" name="jenis_post">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($jenis_posts as $jenis): ?>
                        <option value="<?php echo $jenis; ?>"><?php echo strtoupper(str_replace('_', ' ', $jenis)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua Status</option>
                    <?php foreach ($status_options as $stat): ?>
                        <option value="<?php echo $stat; ?>"><?php echo ucfirst($stat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="date_from">Tanggal Dibuat (Dari)</label>
                <input type="date" id="date_from" name="date_from">
            </div>

            <div class="filter-group">
                <label for="date_to">Tanggal Dibuat (Sampai)</label>
                <input type="date" id="date_to" name="date_to">
            </div>

            <button type="submit" class="btn-submit">Filter</button>
        </form>
        
        <!-- Kontainer Tabel Data -->
        <div class="post-table-container">
            <table class="post-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gambar</th>
                        <th>Nama Postingan</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Tgl Dibuat</th>
                        <th>Tgl Expired</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="post-list-body">
                    <tr><td colspan="8" style="text-align:center;">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Kontrol Pagination -->
        <div id="pagination-controls" class="pagination-controls">
            <button id="prev-page" disabled>Sebelumnya</button>
            <span id="page-info">Halaman 1 dari 1</span>
            <button id="next-page" disabled>Selanjutnya</button>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const rootUrl = '<?php echo $root_url; ?>';
        const postListBody = document.getElementById('post-list-body');
        const filterForm = document.getElementById('filter-form');
        const prevPageBtn = document.getElementById('prev-page');
        const nextPageBtn = document.getElementById('next-page');
        const pageInfoSpan = document.getElementById('page-info');

        let currentPage = 1;
        let totalPages = 1;
        const itemsPerPage = 10; 

        // FUNGSI UNTUK MENAMPILKAN MODAL KONFIRMASI KUSTOM (Mengganti confirm() bawaan)
        function showConfirmationModal(message, onConfirm) {
            const overlay = document.getElementById('global-modal-overlay');
            const box = overlay.querySelector('.modal-box');
            
            // Hapus elemen default modal (yang dipakai showModalNotif)
            box.innerHTML = ''; 

            // Isi konten konfirmasi kustom
            box.innerHTML = `
                <div class="modal-icon" style="color: var(--accent-brown); font-size: 2.5rem;">&#x2753;</div>
                <div class="modal-message" style="font-weight: bold;">${message}</div>
                <div class="modal-actions" style="display: flex; justify-content: space-around; gap: 1rem;">
                    <button class="modal-confirm-btn modal-action-btn" style="background: var(--accent-red); font-weight: bold;">Hapus</button>
                    <button class="modal-cancel-btn modal-action-btn" style="background: var(--accent-green); font-weight: bold;">Batal</button>
                </div>
            `;
            
            // Atur style box untuk konfirmasi
            box.className = 'modal-box confirmation';
            box.classList.add('is-visible'); // Pastikan box visible

            // Tampilkan overlay
            overlay.classList.add('is-visible');

            const confirmBtn = box.querySelector('.modal-confirm-btn');
            const cancelBtn = box.querySelector('.modal-cancel-btn');
            
            const closeAndCallback = (confirmed) => {
                overlay.classList.remove('is-visible');
                onConfirm(confirmed);
                // Bersihkan listener setelah dipakai
                confirmBtn.removeEventListener('click', confirmListener);
                cancelBtn.removeEventListener('click', cancelListener);
                overlay.removeEventListener('click', overlayListener);
            };
            
            const confirmListener = () => closeAndCallback(true);
            const cancelListener = () => closeAndCallback(false);
            const overlayListener = (e) => {
                if (e.target === overlay) {
                    closeAndCallback(false);
                }
            };

            confirmBtn.addEventListener('click', confirmListener); 
            cancelBtn.addEventListener('click', cancelListener); 
            overlay.addEventListener('click', overlayListener);
        }

        // Fungsi untuk memuat data dari API
        async function loadPosts() {
            // Ambil data filter dari form
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData);
            
            // Tambahkan parameter pagination
            params.set('page', currentPage);
            params.set('limit', itemsPerPage);

            // Tampilkan status loading
            postListBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Memuat data...</td></tr>';
            
            try {
                const response = await fetch(`${rootUrl}/api/manajemen_postingan_api.php?${params.toString()}`);
                const result = await response.json();

                if (result.success) {
                    renderPosts(result.data, result.total_count);
                } else {
                    postListBody.innerHTML = `<tr><td colspan="8" style="text-align:center; color: var(--accent-red);">${result.message}</td></tr>`;
                }
            } catch (error) {
                console.error('Error memuat postingan:', error);
                postListBody.innerHTML = '<tr><td colspan="8" style="text-align:center; color: var(--accent-red);">Terjadi kesalahan koneksi atau server.</td></tr>';
            }
        }

        // Fungsi untuk merender data ke dalam tabel
        function renderPosts(posts, totalCount) {
            postListBody.innerHTML = ''; // Kosongkan tabel
            
            if (posts.length === 0) {
                postListBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Tidak ada data postingan ditemukan.</td></tr>';
                totalPages = 1;
            } else {
                posts.forEach(post => {
                    const row = document.createElement('tr');
                    
                    // Tentukan warna badge status
                    let statusClass = '';
                    if (post.status === 'active') statusClass = 'status-active';
                    else if (post.status === 'pending') statusClass = 'status-pending';
                    else if (post.status === 'nonaktif') statusClass = 'status-nonaktif';
                    
                    // Tentukan gambar dan fallback
                    const imageUrl = post.link_gambar ? `${rootUrl}${post.link_gambar}` : `${rootUrl}/upload/foto-df/placeholder.png`;
                    
                    // Format tanggal
                    const dateCreated = post.tanggal_diupload ? new Date(post.tanggal_diupload).toLocaleDateString('id-ID') : '-';
                    const dateExpired = post.tanggal_expired ? new Date(post.tanggal_expired).toLocaleDateString('id-ID') : 'Tidak Ada';

                    row.innerHTML = `
                        <td>${post.id}</td>
                        <td><img src="${imageUrl}" alt="${post.nama_gambar}" class="table-img"></td>
                        <td>${post.nama_gambar}</td>
                        <td>${post.jenis_post.toUpperCase().replace('_', ' ')}</td>
                        <td><span class="status-badge ${statusClass}">${post.status.toUpperCase()}</span></td>
                        <td>${dateCreated}</td>
                        <td>${dateExpired}</td>
                        <td class="action-buttons">
                            <a href="${rootUrl}/admin/edit_postingan.php?id=${post.id}">Edit</a>
                            <a href="#" class="btn-delete" data-id="${post.id}" style="background: var(--accent-red);">Hapus</a>
                        </td>
                    `;
                    postListBody.appendChild(row);
                });
                
                // Perbarui kontrol pagination
                totalPages = Math.ceil(totalCount / itemsPerPage);
            }
            
            updatePaginationControls();
        }
        
        // Fungsi untuk memperbarui tombol dan info pagination
        function updatePaginationControls() {
            pageInfoSpan.textContent = `Halaman ${currentPage} dari ${totalPages}`;
            
            prevPageBtn.disabled = currentPage <= 1;
            nextPageBtn.disabled = currentPage >= totalPages;
        }

        // Event Listeners
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            currentPage = 1; // Reset ke halaman 1 saat filter
            loadPosts();
        });

        prevPageBtn.addEventListener('click', function() {
            if (currentPage > 1) {
                currentPage--;
                loadPosts();
            }
        });

        nextPageBtn.addEventListener('click', function() {
            if (currentPage < totalPages) {
                currentPage++;
                loadPosts();
            }
        });
        
        // PERBAIKAN: Event Listener untuk Tombol Hapus menggunakan modal kustom
        postListBody.addEventListener('click', async function(e) {
            const deleteBtn = e.target.closest('.btn-delete');
            if (!deleteBtn) return;
            
            e.preventDefault();
            const postId = deleteBtn.getAttribute('data-id');
            
            const message = `Apakah Anda yakin ingin menghapus Postingan ID: ${postId}? Tindakan ini tidak dapat dibatalkan.`;
            
            // Panggil modal konfirmasi kustom
            showConfirmationModal(message, async (confirmed) => {
                if (!confirmed) {
                    // User memilih Batal
                    return;
                }

                // Lanjutkan proses penghapusan jika confirmed = true
                try {
                    const response = await fetch(`${rootUrl}/api/berita/hapus_postingan.php`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `id=${postId}`
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Gunakan modal notifikasi global untuk pesan sukses
                        window.showModalNotif('success', result.message, loadPosts); 
                    } else {
                        window.showModalNotif('error', result.message);
                    }
                } catch (error) {
                    console.error('Error menghapus postingan:', error);
                    window.showModalNotif('error', 'Terjadi kesalahan koneksi saat menghapus data.');
                }
            });
        });

        // Muat data pertama kali
        loadPosts();
    });
    </script>

    <!-- Asumsi ada footer.php -->
    <?php 
    // require_once __DIR__ . '/../includes/footer.php'; 
    ?>
    </main>
    </div>
    </body>
    </html>
