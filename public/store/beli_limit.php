<?php
// public/store/beli_limit.php
// Halaman untuk membeli paket limit tools (Versi Dinamis dari DB)

// --- 1. SESSION & INIT ---
$is_public_page = true; 
$root_url = "/dev3phd"; 
$page_title = "Beli Limit Tools";

// Memuat header
require_once __DIR__ . '/../../includes/header.php'; 
// Memuat koneksi DB ($conn)
require_once __DIR__ . '/../../config.php'; 

// Cek status login setelah header dimuat
$is_logged_in = isLoggedIn();

// --- 2. AMBIL DATA PAKET DARI DATABASE ---
$packages = [];
global $conn;

try {
    // Ambil paket yang aktif, urutkan berdasarkan sort_order
    $sql = "SELECT 
                name, 
                limit_amount, 
                price, 
                description, 
                color_hex, 
                tag_text 
            FROM 
                limit_packages 
            WHERE 
                is_active = 1 
            ORDER BY 
                sort_order ASC";

    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        $packages = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Gagal mengambil paket limit: " . $e->getMessage());
    // Biarkan $packages kosong, halaman akan menampilkan pesan "tidak ada paket"
}
// ------------------------------------------

?>

<style>
/* Menggunakan variabel warna dari style.css utama */
/* Pastikan body/font-family sudah dimuat dari header.php */

.pricing-header {
    text-align: center;
    margin-bottom: 2.5rem;
    padding: 1rem 0;
    border-bottom: 2px solid var(--border-color);
}
.pricing-header h1 {
    font-size: 3.5rem;
    color: var(--accent-blue);
    margin-bottom: 0.5rem;
}
.pricing-header p {
    font-size: 1.5rem;
    color: var(--text-secondary);
}

.pricing-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
    padding: 0 1rem;
}

/* 2 kolom di tablet */
@media (min-width: 640px) {
    .pricing-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* 4 kolom di desktop */
@media (min-width: 1024px) {
    .pricing-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}

.package-card {
    background: var(--content-bg);
    border: 3px solid var(--border-color);
    box-shadow: 6px 6px 0px 0px var(--border-color);
    padding: 1.5rem;
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 400px;
    position: relative;
    transition: all 0.2s ease;
}

.package-card:hover {
    box-shadow: 8px 8px 0px 0px var(--border-color);
    transform: translate(-2px, -2px);
}

.package-header {
    margin-bottom: 1.5rem;
}

.package-tag {
    position: absolute;
    top: -15px;
    right: -15px;
    background: var(--accent-red);
    color: white;
    padding: 0.3rem 1rem;
    font-size: 1.1rem;
    font-weight: bold;
    border: 2px solid var(--border-color);
    box-shadow: 2px 2px 0px 0px var(--border-color);
    /* Rotasi Ringan */
    transform: rotate(5deg); 
}

.package-name {
    font-size: 2.5rem;
    margin: 0;
    color: var(--accent-blue);
    text-shadow: 1px 1px 0px #DDD;
}

.package-limit {
    font-size: 3.5rem;
    font-weight: bold;
    margin: 1rem 0;
    line-height: 1;
}

.package-price {
    font-size: 2.2rem;
    font-weight: bold;
    color: var(--accent-green);
    margin-bottom: 1rem;
}

.package-desc {
    font-size: 1.3rem;
    color: var(--text-secondary);
    flex-grow: 1; /* Deskripsi mengisi ruang */
    margin-bottom: 2rem;
}

.btn-buy-package {
    /* Menggunakan gaya tombol universal yang sudah kita definisikan */
    width: 100%;
    margin-top: auto; /* Dorong ke bawah */
}
</style>

<div class="main-content">

    <div class="pricing-header">
        <h1>Pilih Paket Limit Anda</h1>
        <p>Tingkatkan batas penggunaan tools Anda dan maksimalkan produktivitas.</p>
    </div>

    <div class="pricing-grid">
        
        <?php 
        // Cek apakah query database menghasilkan paket
        if (!empty($packages)):
            foreach ($packages as $pkg): 
                
                // --- PERSIAPAN DATA DARI DB ---
                // Ganti 'color' -> 'color_hex', 'tag' -> 'tag_text', 'desc' -> 'description'
                
                $tag_style = "background: {$pkg['color_hex']}; border-color: {$pkg['color_hex']};";
                $limit_color = $pkg['color_hex'];
                
                // Format data untuk tampilan
                // Ganti -1 menjadi 'Tak Terbatas'
                $display_limit = ($pkg['limit_amount'] == -1) ? 'Tak Terbatas' : $pkg['limit_amount'];
                // Format harga dari 20000 -> Rp 20.000
                $display_price = 'Rp ' . number_format($pkg['price'], 0, ',', '.');

                
                // --- LOGIKA LINK (Sama seperti sebelumnya) ---
                // 1. Tentukan URL tujuan (checkout)
                $checkout_url = $root_url . '/public/store/checkout.php?package=' . urlencode($pkg['name']);
                
                // 2. Tentukan URL jika belum login (ke login, lalu redirect ke checkout)
                $login_url = $root_url . '/login.php?redirect=' . urlencode($checkout_url);
                
                // 3. Pilih URL berdasarkan status login
                $button_url = $is_logged_in ? $checkout_url : $login_url;
                // --- AKHIR LOGIKA LINK BARU ---
        ?>
                <div class="package-card" style="border-color: <?php echo $limit_color; ?>; box-shadow: 6px 6px 0px 0px <?php echo $limit_color; ?>;">
                    
                    <span class="package-tag" style="<?php echo $tag_style; ?>">
                        <?php echo htmlspecialchars($pkg['tag_text']); // DIUBAH DARI 'tag' ?>
                    </span>
                    
                    <div class="package-header">
                        <h2 class="package-name" style="color: <?php echo $limit_color; ?>;">
                            <?php echo htmlspecialchars($pkg['name']); ?>
                        </h2>
                    </div>

                    <div class="package-body">
                        <div class="package-limit" style="color: <?php echo $limit_color; ?>;">
                            <?php echo htmlspecialchars($display_limit); // DIUBAH (memakai $display_limit) ?>
                            <span style="font-size: 1.5rem; font-weight: normal;">Limit</span>
                        </div>
                        <div class="package-price" style="color: var(--accent-green);">
                            <?php echo htmlspecialchars($display_price); // DIUBAH (memakai $display_price) ?>
                        </div>
                        <p class="package-desc">
                            <?php echo htmlspecialchars($pkg['description']); // DIUBAH DARI 'desc' ?>
                        </p>
                    </div>
                    
                    <!-- Tombol Beli (URL sudah dinamis) -->
                    <a href="<?php echo $button_url; ?>" 
                       class="btn-launch btn-buy-package" style="background: <?php echo $limit_color; ?>;">
                        Beli Sekarang!
                    </a>
                </div>
        
        <?php 
            endforeach; 
        else:
            // Tampilkan pesan jika tidak ada paket di database
        ?>
            <p style="font-size: 1.5rem; color: var(--text-secondary); text-align: center; grid-column: 1 / -1; min-height: 200px;">
                Saat ini tidak ada paket yang tersedia. Silakan cek kembali nanti.
            </p>
        <?php
        endif; 
        ?>

    </div>

</div>

<?php
// Pastikan footer.php dimuat
include_once __DIR__ . '/../../includes/footer.php'; 
?>
