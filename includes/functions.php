<?php
// includes/functions.php
// File ini berisi semua fungsi helper global

// --- FUNGSI REDIRECT ---
if (!function_exists('redirect')) {
    /**
     * Redirect ke halaman lain menggunakan header Location.
     * Selalu panggil exit() setelah fungsi ini.
     */
    function redirect($url) {
        // Pastikan tidak ada output sebelum header
        if (!headers_sent()) {
            // Gunakan tanda TITIK (.) untuk penggabungan string, bukan (+)
            header('Location: ' . $url);
            exit;
        } else {
            // Fallback jika header sudah terkirim
            echo "<script>window.location.href='" . $url . "';</script>";
            echo "<noscript><meta http-equiv='refresh' content='0;url=" . $url . "' /></noscript>";
            exit;
        }
    }
}

// --- FUNGSI CEK LOGIN ---
if (!function_exists('isLoggedIn')) {
    /**
     * Cek apakah user sudah login berdasarkan session.
     */
    function isLoggedIn() {
        // Cek apakah 'user' (array) dan 'user_id' (di dalam array) ada di session
        return isset($_SESSION['user']) && isset($_SESSION['user']['user_id']);
    }
}

// --- FUNGSI CEK ROLE ---
if (!function_exists('hasRole')) {
    /**
     * Cek apakah user yang sedang login memiliki salah satu role yang diizinkan.
     * @param array $roles Role yang diizinkan (e.g., ['admin', 'superuser'])
     */
    function hasRole($roles = []) {
        if (!isLoggedIn()) {
            return false;
        }
        
        $current_role = $_SESSION['user']['role'] ?? 'user';
        
        return in_array($current_role, $roles);
    }
}
?>

