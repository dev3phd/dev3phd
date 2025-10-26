<?php
// api/download_riwayat_pdf.php
// Skrip untuk menghasilkan dan mengunduh riwayat transaksi pengguna sebagai PDF
// VERSI BARU: Layout Spreadsheet Style (Cell-based) - LANDSCAPE A4

// --- Mulai Output Buffering ---
ob_start(); 

// DEBUG: NONAKTIFKAN PELAPORAN ERROR KARENA DIAGNOSA SELESAI
error_reporting(0); 
@ini_set('display_errors', 0); 

session_start(); 

// Muat Composer Autoloader, config, dan functions
require_once __DIR__ . '/../vendor/autoload.php'; 
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// --- 1. OTENTIKASI ---
if (!isLoggedIn()) {
    ob_end_clean(); 
    header("HTTP/1.1 403 Forbidden");
    echo "Akses ditolak. Silakan login terlebih dahulu.";
    exit();
}

// Ambil user ID dan username
$user_id = $_SESSION['user']['user_id'] ?? null;
$username = $_SESSION['user']['username'] ?? 'Pengguna'; 
if (!$user_id) {
    ob_end_clean(); 
    header("HTTP/1.1 403 Forbidden");
    echo "Sesi tidak valid.";
    exit();
}

// --- 2. AMBIL DATA TRANSAKSI DARI DB ---
global $conn;
$transactions = [];
$db_error = null; 
try {
    $sql = "SELECT invoice_id, package_name, limit_purchased, price, payment_method, status, created_at, paid_at, pg_data 
            FROM transactions 
            WHERE user_id = ? 
            ORDER BY paid_at DESC, created_at DESC"; 
            
    $stmt = $conn->prepare($sql);
    if (!$stmt) { throw new Exception("Prepare failed: " . $conn->error); }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $transactions = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Error generating PDF history for user {$user_id}: " . $e->getMessage());
    $db_error = "Gagal mengambil data transaksi: " . $e->getMessage();
}

// --- 2a. Hitung Ringkasan Data (TIDAK DIPAKAI DI LAYOUT BARU, tapi tetap dipertahankan) ---
$totalSpent = 0;
$totalSuccessTransactions = 0;
if (!empty($transactions)) {
    foreach ($transactions as $tx) {
        if ($tx['status'] === 'SUCCESS') {
            $totalSpent += (float)$tx['price'];
            $totalSuccessTransactions++;
        }
    }
}
$totalSpentFormatted = number_format($totalSpent, 0, ',', '.');


// --- 3. BUAT KELAS PDF KUSTOM UNTUK FOOTER ---
// Footernya disederhanakan karena kita menggunakan Cell-based styling di body
class MyPDF extends TCPDF {
    // Page footer kustom
    public function Footer() {
        // TCPDF Footer sudah otomatis memanggil footer di setiap halaman.
        $this->SetY(-15); 
        $this->SetFont('dejavusans', 'I', 8); 
        $this->SetTextColor(150, 150, 150); 
        
        // Nomor halaman
        $pageText = 'Halaman ' . $this->getAliasNumPage() . ' dari ' . $this->getAliasNbPages();
        $this->Cell(0, 5, $pageText, 0, 0, 'R');
    }
}

// --- 4. BUAT DOKUMEN PDF ---
try {
    // Ubah ke 'L' (Landscape)
    $pdf = new MyPDF('L', 'mm', 'A4', true, 'UTF-8', false);

    // Set informasi dokumen
    $pdf->SetCreator('dev3phd');
    $pdf->SetAuthor('dev3phd');
    $pdf->SetTitle('Riwayat Transaksi - ' . $username);
    $pdf->SetSubject('Riwayat Transaksi Pembelian Limit');

    // Hapus header default
    $pdf->setPrintHeader(false); 
    // Aktifkan footer kustom untuk nomor halaman
    $pdf->setPrintFooter(true); 

    // Set margin (Margin 15mm di semua sisi)
    $pdf->SetMargins(15, 15, 15); 
    // Margin bawah 20mm untuk footer
    $pdf->SetAutoPageBreak(TRUE, 20); 

    // Set Font utama (dejavusans sebagai pengganti Yu Gothic)
    $pdf->SetFont('dejavusans', '', 11); 

    // Tambah halaman
    $pdf->AddPage();

    // --- Definisi Warna & Posisi ---
    $margin = 15; // Margin kiri dan kanan
    $width = 297 - (2 * $margin); // Lebar A4 Landscape (297mm) - 30mm margin = 267mm
    
    // Warna
    $colorGreen = [78, 167, 46]; // #4EA72E (A3-I4 Background)
    $colorBrown = [190, 80, 20]; // #BE5014 (A5-I14 Background)
    $colorBlack = [0, 0, 0];
    $colorWhite = [255, 255, 255];
    $colorTextSecondary = [150, 150, 150];

    // Tinggi Baris standar
    $rowHeight = 6; 

    // --- Area A3-I14 (Background Coklat dan Border Luar) ---
    // A3-I14 = BACKGROUND COKLAT #BE5014, BORDER LUAR
    $pdf->SetFillColor($colorBrown[0], $colorBrown[1], $colorBrown[2]);
    $pdf->Rect(
        $margin, // X: A3
        10,     // Y: Baris 3 
        $width, // Lebar sampai I (267mm)
        (48 * $rowHeight) + 40, // Tinggi hingga baris 48
        'F' // F = Fill
    );
    // Border luar A3-I14
    $pdf->Rect($margin, 10, $width, (48 * $rowHeight) + 40, 'D'); // D = Border

    // --- Area A3-I4 (Background Hijau) ---
    // A3-I4 = BACKGROUND COLOR HIJAU #4EA72E
    $pdf->SetFillColor($colorGreen[0], $colorGreen[1], $colorGreen[2]);
    $pdf->Rect($margin, 10, $width, 14, 'F'); // Tinggi 14mm dari Baris 3 ke Baris 4

    // --- C3-G4 = RIWAYAT TRANASAKSI (MERGE + FONT 18, Warna Putih) ---
    // Posisi X di tengah C dan G
    $pdf->SetXY(($width / 2) - 40 + $margin, 12); // Posisikan di tengah kertas
    $pdf->SetTextColor($colorWhite[0], $colorWhite[1], $colorWhite[2]);
    $pdf->SetFont('dejavusans', 'B', 18); 
    $pdf->Cell(80, 10, 'RIWAYAT TRANSAKSI', 0, 1, 'C', 0); // Lebar 80mm
    
    // --- Posisi Mulai Baris Konten (Baris 5) ---
    $currentY = 25; // Mulai di Y=25 (Baris 5)
    
    // --- A6-B6 = Invoice ID (MERGE + Font 11, Putih) ---
    $pdf->SetXY($margin, $currentY);
    $pdf->SetTextColor($colorWhite[0], $colorWhite[1], $colorWhite[2]);
    $pdf->SetFont('dejavusans', 'B', 11);
    $pdf->Cell(40, $rowHeight, 'INVOICE ID:', 0, 0, 'L', 0); // Lebar A ke B (40mm)
    
    // --- B6 ke I6 (Nomor Invoice) ---
    $pdf->SetFont('dejavusans', '', 11);
    $pdf->Cell($width - 40, $rowHeight, $transactions[0]['invoice_id'] ?? 'N/A', 0, 1, 'L', 0); // Merge sisanya (B6 ke I6)

    // --- A7 = SPASI KOSONG ---
    $currentY += $rowHeight; // Geser ke Baris 7

    // --- A8-I8 = BORDER (HEADER DATA) ---
    $currentY += $rowHeight; // Geser ke Baris 8

    // Lebar kolom yang disesuaikan ke MM (Total 267mm)
    $colWidths = [
        29.59, // A8: Tanggal (CREATED AT) ~ 94px
        17.31, // B8: ID (User ID) ~ 55px
        29.59, // C8: USERNAME ~ 94px
        33.05, // D8: NAMA PAKET ~ 105px
        25.18, // E8: HARGA (PRICE) ~ 80px
        47.22, // F8: METODE PEMBAYARAN ~ 150px
        20.46, // G8: STATUS ~ 65px
        39.35, // H8: TANGGAL BAYAR (PAID AT) ~ 125px
        25.25, // I8: GATEWAY (PG DATA) ~ 80px (Disesuaikan agar total 267mm)
    ];

    // Header Baris 8 (Wajib Center)
    $pdf->SetXY($margin, $currentY);
    $pdf->SetTextColor($colorWhite[0], $colorWhite[1], $colorWhite[2]);
    $pdf->SetFont('dejavusans', 'B', 10);
    $pdf->SetDrawColor(255, 255, 255); // Border Putih
    
    // A8: TANGGAL
    $pdf->Cell($colWidths[0], $rowHeight, 'TANGGAL', 'LRTB', 0, 'C', 0);
    // B8: ID
    $pdf->Cell($colWidths[1], $rowHeight, 'ID', 'LRTB', 0, 'C', 0);
    // C8: USERNAME
    $pdf->Cell($colWidths[2], $rowHeight, 'USERNAME', 'LRTB', 0, 'C', 0);
    // D8: NAMA PAKET
    $pdf->Cell($colWidths[3], $rowHeight, 'PAKET', 'LRTB', 0, 'C', 0);
    // E8: HARGA
    $pdf->Cell($colWidths[4], $rowHeight, 'HARGA', 'LRTB', 0, 'C', 0);
    // F8: METODE PEMBAYARAN
    $pdf->Cell($colWidths[5], $rowHeight, 'METODE', 'LRTB', 0, 'C', 0);
    // G8: STATUS
    $pdf->Cell($colWidths[6], $rowHeight, 'STATUS', 'LRTB', 0, 'C', 0);
    // H8: TANGGAL BAYAR
    $pdf->Cell($colWidths[7], $rowHeight, 'BAYAR', 'LRTB', 0, 'C', 0);
    // I8: GATEWAY
    $pdf->Cell($colWidths[8], $rowHeight, 'GATEWAY', 'LRTB', 1, 'C', 0); // 1 = pindah baris
    
    $currentY += $rowHeight; // Geser ke Baris 9

    // --- Tampilkan Data (Baris 9 dan seterusnya) ---
    $pdf->SetFont('dejavusans', '', 10); // Font 10 untuk data detail
    foreach ($transactions as $i => $tx) {
        $created_at = date('d M Y H:i', strtotime($tx['created_at']));
        $paid_at = $tx['paid_at'] ? date('d M Y H:i', strtotime($tx['paid_at'])) : '-';
        // Potong PG Data agar tidak terlalu panjang
        $pg_data_display = $tx['pg_data'] ? substr(htmlspecialchars($tx['pg_data']), 0, 10) . '...' : '-';
        $price_display = 'Rp ' . number_format($tx['price'], 0, ',', '.');

        // Set Warna dan Posisi
        $pdf->SetXY($margin, $currentY);
        $pdf->SetTextColor($colorWhite[0], $colorWhite[1], $colorWhite[2]); // Warna Putih
        
        // Data
        // A9: CREATED AT
        $pdf->Cell($colWidths[0], $rowHeight, $created_at, 'LR', 0, 'C', 0); 
        // B9: ID USER
        $pdf->Cell($colWidths[1], $rowHeight, $user_id, 'LR', 0, 'C', 0);
        // C9: USERNAME
        $pdf->Cell($colWidths[2], $rowHeight, $username, 'LR', 0, 'L', 0);
        // D9: NAMA PAKET
        $pdf->Cell($colWidths[3], $rowHeight, $tx['package_name'], 'LR', 0, 'L', 0);
        // E9: PRICE (Rata Kanan)
        $pdf->Cell($colWidths[4], $rowHeight, $price_display, 'LR', 0, 'R', 0);
        // F9: PAYMENT METHOD
        $pdf->Cell($colWidths[5], $rowHeight, $tx['payment_method'], 'LR', 0, 'L', 0);
        // G9: STATUS (Rata Tengah)
        $pdf->Cell($colWidths[6], $rowHeight, strtoupper($tx['status']), 'LR', 0, 'C', 0);
        // H9: PAID AT
        $pdf->Cell($colWidths[7], $rowHeight, $paid_at, 'LR', 0, 'C', 0);
        // I9: PG DATA
        $pdf->Cell($colWidths[8], $rowHeight, $pg_data_display, 'LR', 1, 'L', 0);
        
        $currentY += $rowHeight;
        
        // Pindah halaman jika diperlukan
        if ($currentY > 180) { // Sesuaikan untuk landscape
            $pdf->AddPage();
            $currentY = 15; // Setel ulang Y setelah pindah halaman
        }
    }
    
    // --- Penutup Baris Data ---
    $pdf->SetXY($margin, $currentY);
    $pdf->Cell($width, 0, '', 'T', 1, 'L'); // Border bawah penutup

    // --- F13-I13 (MERGE + ITALIC "TERIMA KASIH...") ---
    // Letakkan 2 baris di bawah data
    $currentY += 2 * $rowHeight; 
    
    // F13-I13 (Merge)
    // Teks dimulai dari 1/3 kertas
    $xStartThankYou = $margin + ($width * 0.60); // Mulai di F
    $widthThankYou = $width - ($width * 0.60); // Lebar F ke I
    
    $pdf->SetXY($xStartThankYou, $currentY); 
    $pdf->SetTextColor($colorWhite[0], $colorWhite[1], $colorWhite[2]);
    $pdf->SetFont('dejavusans', 'I', 11); // I = Italic
    $pdf->Cell($widthThankYou, $rowHeight, 'TERIMA KASIH TELAH MENGGUNAKAN HALAMAN KAMI <3', 0, 1, 'R', 0); 
    
    // --- A14-I14 (BACKGROUND HITAM + TULISAN www.dev3phd.my.id) ---
    // Kita tempatkan ini di bagian paling bawah
    $finalY = 190; // Posisi mendekati margin bawah (sekitar 20mm dari bawah kertas)
    
    $pdf->SetFillColor($colorBlack[0], $colorBlack[1], $colorBlack[2]);
    $pdf->Rect($margin, $finalY, $width, 8, 'F'); 
    
    $pdf->SetXY($margin, $finalY + 1); // Y + 1mm dari atas kotak hitam
    $pdf->SetTextColor($colorWhite[0], $colorWhite[1], $colorWhite[2]);
    $pdf->SetFont('dejavusans', 'I', 11); 
    // Wajib Center
    $pdf->Cell($width, 6, 'www.dev3phd.my.id', 0, 1, 'C', 0); 


    // --- 5. OUTPUT PDF KE BROWSER ---
    // Nama file yang akan diunduh
    $filename = 'Riwayat_Transaksi_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $username) . '_' . date('Ymd') . '.pdf';
    
    // --- Hentikan dan bersihkan SEMUA output buffering secara agresif ---
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // KEMBALI KE MODE 'D' (Download)
    $pdf->Output($filename, 'D');

} catch (Exception $e) { // Tangani error TCPDF
    // Pastikan buffer dibersihkan jika ada error
    while (ob_get_level()) {
        ob_end_clean();
    }
    error_log("TCPDF Error for user {$user_id}: " . $e->getMessage());
    header("HTTP/1.1 500 Internal Server Error");
    echo "Gagal membuat PDF: Terjadi kesalahan internal: " . $e->getMessage();
} finally {
     // Pastikan koneksi ditutup
    if ($conn && $conn->ping()) {
        $conn->close(); 
    }
}

exit; 
?>
