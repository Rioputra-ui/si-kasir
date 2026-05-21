<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// 1. Proteksi Akses
checkLogin();
checkRole('Admin');

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Ambil nama produk dulu sebelum dihapus untuk keperluan pesan/informasi
        $stmt_info = $pdo->prepare("SELECT nama_produk FROM m_produk WHERE id_produk = ?");
        $stmt_info->execute([$id]);
        $produk = $stmt_info->fetch();

        if (!$produk) {
            header("Location: index.php");
            exit();
        }

        /**
         * 2. PROSES HAPUS
         * Jika produk sudah ada di t_penjualan_detail atau t_log_stok, 
         * maka PDO akan melempar Exception (PDOException) secara otomatis
         * karena batasan FOREIGN KEY di database (Restrict).
         */
        $stmt = $pdo->prepare("DELETE FROM m_produk WHERE id_produk = ?");
        $stmt->execute([$id]);
        
        // Berhasil hapus
        header("Location: index.php");
        exit();

    } catch (PDOException $e) {
        // 3. TAMPILAN ERROR (Jika Integritas Terlanggar)
        require_once '../../includes/header.php';
        ?>

        <div style="max-width: 500px; margin: 80px auto; padding: 20px; font-family: 'Inter', sans-serif;">
            <div style="background: white; padding: 40px; border-radius: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); border-top: 8px solid #eb4d4b; text-align: center;">
                
                <div style="width: 80px; height: 80px; background: #fff5f5; color: #eb4d4b; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 25px;">
                    ⚠️
                </div>

                <h2 style="color: #2d3436; margin: 0 0 15px 0; font-size: 24px; font-weight: 800;">Gagal Menghapus!</h2>
                
                <p style="color: #636e72; line-height: 1.6; margin-bottom: 30px; font-size: 15px;">
                    Produk <strong style="color: #2d3436;">"<?= htmlspecialchars($produk['nama_produk']); ?>"</strong> tidak dapat dihapus karena sudah memiliki riwayat di:
                    <br><br>
                    <span style="display: inline-block; background: #f8f9fa; padding: 5px 12px; border-radius: 6px; font-size: 13px; color: #2d3436; border: 1px solid #dfe6e9;">
                         Riwayat Transaksi Penjualan<br>
                         Log Mutasi Stok (Audit Trail)
                    </span>
                    <br><br>
                    Menghapus data ini akan merusak validitas laporan keuangan dan audit stok toko.
                </p>

                <div style="display: flex; gap: 15px; flex-direction: column;">
                    <a href="index.php" style="padding: 15px; background: #3498db; color: white; text-decoration: none; border-radius: 12px; font-weight: 700; transition: 0.3s; box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);" 
                       onmouseover="this.style.background='#2980b9'" 
                       onmouseout="this.style.background='#3498db'">
                        Kembali ke Daftar Produk
                    </a>
                    <div style="font-size: 12px; color: #b2bec3; background: #f1f2f6; padding: 10px; border-radius: 8px;">
                        <strong>Saran:</strong> Jika produk tidak lagi dijual, cukup ubah statusnya atau biarkan stoknya 0 tanpa menghapus datanya.
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; text-align: center; color: #b2bec3; font-size: 11px;">
                DATABASE INTEGRITY PROTECTOR &copy;  | <strong>Rio putra</strong>
            </div>
        </div>

        <?php
        require_once '../../includes/footer.php';
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}