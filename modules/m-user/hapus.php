<?php
/**
 * File Hapus User
 * Mengimplementasikan keamanan multi-lapis untuk integritas sistem.
 */
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// Proteksi akses
checkLogin();
checkRole('Admin');

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 1. CEK: Apakah user mencoba menghapus dirinya sendiri?
    if ($id == $_SESSION['id_user']) {
        $error_title = "Aksi Ditolak!";
        $error_msg = "Anda tidak diperbolehkan menghapus akun yang sedang Anda gunakan sendiri.";
    } else {
        try {
            // 2. PROSES: Mencoba menghapus user
            $stmt = $pdo->prepare("DELETE FROM m_user WHERE id_user = ?");
            $stmt->execute([$id]);
            
            // Jika berhasil, kembali ke index
            header("Location: index.php");
            exit();

        } catch (PDOException $e) {
            // 3. ERROR HANDLER: Biasanya karena Constraint Integrity (sudah ada transaksi)
            $error_title = "Gagal Menghapus!";
            $error_msg = "User ini tidak bisa dihapus karena sudah memiliki riwayat transaksi penjualan. <br><br> Untuk alasan keamanan data laporan, akun yang pernah bertransaksi harus tetap ada dalam sistem.";
        }
    }
} else {
    header("Location: index.php");
    exit();
}

// Tampilkan Halaman Error yang Cantik jika gagal
require_once '../../includes/header.php';
?>

<div style="max-width: 500px; margin: 80px auto; padding: 20px; font-family: 'Inter', sans-serif;">
    <div style="background: white; padding: 40px; border-radius: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); border-top: 8px solid #e74c3c; text-align: center;">
        
        <div style="width: 80px; height: 80px; background: #fff5f5; color: #e74c3c; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 25px;">
            🚫
        </div>

        <h2 style="color: #2d3436; margin: 0 0 15px 0; font-size: 24px; font-weight: 800;"><?= $error_title; ?></h2>
        
        <p style="color: #636e72; line-height: 1.6; margin-bottom: 30px; font-size: 15px;">
            <?= $error_msg; ?>
        </p>

        <div style="display: flex; gap: 15px; flex-direction: column;">
            <a href="index.php" style="padding: 15px; background: #3498db; color: white; text-decoration: none; border-radius: 12px; font-weight: 700; transition: 0.3s; box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);" onmouseover="this.style.background='#2980b9'" onmouseout="this.style.background='#3498db'">
                Kembali ke Manajemen User
            </a>
            <p style="font-size: 12px; color: #b2bec3;">Sistem KASIR Maju Jaya</p>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>