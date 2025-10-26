<?php
// includes/send_email.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Muat autoload Composer untuk memuat PHPMailer
require_once __DIR__ . '/../vendor/autoload.php';
// Pastikan config.php sudah mendefinisikan konstanta SMTP (diperlukan)
require_once __DIR__ . '/../config.php';

/**
 * Mengirim email verifikasi ke pengguna baru.
 *
 * @param string $recipient_email Alamat email tujuan.
 * @param string $username Nama pengguna.
 * @param string $verification_code Kode verifikasi yang unik.
 * @param string $root_url Root URL aplikasi Anda.
 * @return bool True jika berhasil dikirim, False jika gagal.
 */
function sendVerificationEmail($recipient_email, $username, $verification_code, $root_url) {
    $mail = new PHPMailer(true);

    try {
        // Konfigurasi Server SMTP
        $mail->isSMTP();
        // Ganti dengan konfigurasi SMTP Anda:
        $mail->Host       = SMTP_HOST;          // Contoh: 'smtp.gmail.com'
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;          // Email SMTP Anda
        $mail->Password   = SMTP_PASS;          // Kata sandi/App Password SMTP Anda
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Atau PHPMailer::ENCRYPTION_SMTPS untuk port 465
        $mail->Port       = SMTP_PORT;          // Contoh: 587 (TLS) atau 465 (SSL/SMTPS)
        
        // Pengaturan Pengirim dan Penerima
        $mail->setFrom(SMTP_USER, 'Admin dev3phd');
        $mail->addAddress($recipient_email, $username);

        // Konten Email (Link Verifikasi)
        $verification_link = "http://" . $_SERVER['HTTP_HOST'] . $root_url . "/otp_verification.php?code=" . urlencode($verification_code);

        $mail->isHTML(true);
        $mail->Subject = 'Verifikasi Akun Anda di dev3phd';
        $mail->Body    = "
            <html>
            <head>
                <style>
                    body { font-family: 'VT323', monospace; background-color: #f0f0f0; padding: 20px; }
                    .container { background-color: #fff; padding: 30px; border: 3px solid #222; box-shadow: 6px 6px 0px 0px #222; max-width: 600px; margin: 0 auto; }
                    h2 { color: #4C7F2F; font-size: 24px; }
                    .button { display: inline-block; padding: 10px 20px; margin-top: 20px; background-color: #4C7F2F; color: white; text-decoration: none; border: 2px solid #222; box-shadow: 3px 3px 0px 0px #222; font-size: 18px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2>Halo, $username!</h2>
                    <p>Terima kasih telah mendaftar di dev3phd. Silakan klik tombol di bawah ini untuk mengaktifkan akun Anda:</p>
                    <a href='{$verification_link}' class='button'>Aktifkan Akun Saya</a>
                    <p>Jika tombol tidak berfungsi, salin dan tempelkan link berikut ke browser Anda:</p>
                    <p><small>{$verification_link}</small></p>
                    <p>Salam,<br>Tim dev3phd</p>
                </div>
            </body>
            </html>
        ";
        $mail->AltBody = "Halo, {$username}! Terima kasih telah mendaftar. Silakan klik link ini untuk mengaktifkan akun Anda: {$verification_link}";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email gagal dikirim. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>
