<?php
// halaman-statistik.php

// --- 1. PENGATURAN & HEADER ---
$is_public_page = true; // BARU: Izinkan halaman ini diakses publik
$root_url = "/dev3phd"; 
$page_specific_css = $root_url . "/css/halaman-statistik.css";
$page_title = "Statistik Tools - dev3phd"; 

// Muat header (termasuk config & functions)
include_once __DIR__ . '/includes/header.php';

// --- 2. AMBIL DATA UNTUK HALAMAN INI ---

// Ambil SEMUA data tools dari DB, diurutkan dari yang paling populer
$all_tools = [];
$sql_all_tools = "SELECT name, description, url, usage_count 
                  FROM tools 
                  ORDER BY usage_count DESC";

$result_all_tools = $conn->query($sql_all_tools);

if ($result_all_tools && $result_all_tools->num_rows > 0) {
    while($row = $result_all_tools->fetch_assoc()) {
        $all_tools[] = $row;
    }
}

// (Koneksi $conn akan ditutup oleh footer.php)
?>

<!-- Judul sudah dikirim ke header.php -->

<div class="page-header">
    <h1>Statistik Tools</h1>
    <p>Peringkat semua tools berdasarkan total penggunaan publik.</p>
</div>

<div class="content-box">
    <div class="content-box-header">
        Peringkat Tools Publik
    </div>
    
    <!-- Kontainer untuk tabel agar responsif -->
    <div class="stats-table-container">
        
        <table class="stats-table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Nama Tool</th>
                    <th>Deskripsi</th>
                    <th>Total Penggunaan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($all_tools)): ?>
                    <tr>
                        <td colspan="4" class="empty-cell">Belum ada data tools atau data penggunaan.</td>
                    </tr>
                <?php else: ?>
                    <?php $rank = 1; ?>
                    <?php foreach ($all_tools as $tool): ?>
                        <tr>
                            <td class="rank-cell">
                                <strong>#<?php echo $rank++; ?></strong>
                            </td>
                            <td class="name-cell">
                                <?php echo htmlspecialchars($tool['name']); ?>
                            </td>
                            <td class="desc-cell">
                                <?php echo htmlspecialchars($tool['description']); ?>
                            </td>
                            <td class="count-cell">
                                <strong><?php echo $tool['usage_count']; ?></strong> Klik
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

    </div> <!-- Akhir .stats-table-container -->
</div>

<?php
// Path untuk include footer (Gunakan __DIR__ agar lebih aman)
include_once __DIR__ . '/includes/footer.php';
?>
