<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkLogin() {
    if (!isset($_SESSION['id_user'])) {
        header("Location: /si-kasir/modules/auth/login.php");
        exit();
    }
}

/**
 * Fungsi untuk memvalidasi hak akses berdasarkan role 
 * @param string $role (Admin atau Kasir)
 */
function checkRole($role) {
    if ($_SESSION['role'] !== $role) {
        echo "<script>
                alert('Akses Ditolak! Halaman ini hanya untuk $role.');
                window.location.href = '/si-kasir/index.php';
              </script>";
        exit();
    }
}

?>