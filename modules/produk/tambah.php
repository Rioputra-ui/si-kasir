<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// Proteksi Akses
checkLogin();
checkRole('Admin');

// Inisialisasi variabel untuk menghindari warning "Undefined Variable"
$error = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama  = trim($_POST['nama_produk']);
    $harga = $_POST['harga_jual'];
    $stok  = $_POST['stok'];

    // Validasi Input
    if (empty($nama) || $harga === "" || $stok === "") {
        $error = "Data produk tidak lengkap, semua kolom wajib diisi!";
    } elseif ($harga < 0 || $stok < 0) {
        $error = "Harga dan stok harus berupa angka positif!";
    } else {
        try {
            // Memulai Transaksi (Integritas Data)
            $pdo->beginTransaction();
            
            // 1. Simpan ke tabel master produk
            $stmt = $pdo->prepare("INSERT INTO m_produk (nama_produk, harga_jual, stok) VALUES (?, ?, ?)");
            $stmt->execute([$nama, $harga, $stok]);
            
            // Ambil ID produk yang baru saja dibuat
            $id_baru = $pdo->lastInsertId();

            // 2. Catat riwayat ke log mutasi stok sebagai Saldo Awal
            // Sesuai ERD: Kolom adalah id_produk, jumlah, tipe, keterangan
            $log = $pdo->prepare("INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (?, ?, 'Masuk', ?)");
            $log->execute([$id_baru, $stok, "Saldo Awal Produk Baru"]);

            // Commit jika semua proses berhasil
            $pdo->commit();
            
            header("Location: index.php");
            exit();
        } catch (Exception $e) {
            // Batalkan semua jika ada salah satu yang gagal
            $pdo->rollBack();
            $error = "Gagal menyimpan data: " . $e->getMessage();
        }
    }
}

require_once '../../includes/header.php';
?>

<div style="max-width: 550px; margin: 50px auto; padding: 0 20px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #334155;">
    
    <!-- MINIMALIST BACK LINK -->
    <div style="margin-bottom: 24px;">
        <a href="index.php" style="text-decoration: none; color: #64748b; font-weight: 500; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;" onmouseover="this.style.color='#0f766e'" onmouseout="this.style.color='#64748b'">
            <span>←</span> Kembali ke Daftar Produk
        </a>
    </div>

    <!-- ERROR BOX -->
    <?php if ($error): ?>
        <div style="background: #fef2f2; color: #b91c1c; padding: 14px 18px; border-radius: 6px; border-left: 4px solid #ef4444; margin-bottom: 24px; font-size: 13px; font-weight: 500; border-top: 1px solid #fee2e2; border-right: 1px solid #fee2e2; border-bottom: 1px solid #fee2e2;">
            ⚠️ <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- MAIN FORM CONTAINER -->
    <div style="background: #ffffff; padding: 35px; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);">
        
        <div style="margin-bottom: 28px; border-bottom: 2px solid #f1f5f9; padding-bottom: 16px;">
            <h2 style="margin: 0; color: #0f766e; font-size: 22px; font-weight: 600; letter-spacing: -0.5px;">Registrasi Komoditas Baru</h2>
            <p style="margin: 6px 0 0; color: #64748b; font-size: 13px; font-weight: 400;">Masukkan entri data barang baru ke dalam sistem pergudangan.</p>
        </div>

        <form method="POST">
            <!-- INPUT NAMA PRODUK -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Nama Produk / Barang</label>
                <input type="text" name="nama_produk" placeholder="Masukkan nama barang unik..." 
                       style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                       onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                       onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                       value="<?= isset($_POST['nama_produk']) ? htmlspecialchars($_POST['nama_produk']) : ''; ?>"
                       required autofocus>
            </div>

            <!-- ROW INPUT HARGA & STOK -->
            <div style="display: flex; gap: 16px; margin-bottom: 32px;">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" placeholder="0"
                           style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                           onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                           onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                           value="<?= isset($_POST['harga_jual']) ? htmlspecialchars($_POST['harga_jual']) : ''; ?>"
                           required>
                </div>
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Kuantitas Stok Awal</label>
                    <input type="number" name="stok" placeholder="0"
                           style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                           onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                           onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                           value="<?= isset($_POST['stok']) ? htmlspecialchars($_POST['stok']) : ''; ?>"
                           required>
                </div>
            </div>

            <!-- ACTION BUTTONS -->
            <div style="display: flex; gap: 12px; align-items: center;">
                <a href="index.php" style="flex: 1; text-align: center; padding: 11px; background: #ffffff; color: #64748b; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 14px; transition: all 0.2s; border: 1px solid #e2e8f0;"
                   onmouseover="this.style.background='#f1f5f9'; this.style.color='#334155';"
                   onmouseout="this.style.background='#ffffff'; this.style.color='#64748b';">
                    Batal
                </a>
                <button type="submit" style="flex: 2; padding: 11px; background: #0f766e; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; font-size: 14px; transition: all 0.2s; box-shadow: 0 2px 4px rgba(15, 118, 110, 0.15);"
                        onmouseover="this.style.background='#115e59'; this.style.transform='translateY(-1px)';"
                        onmouseout="this.style.background='#0f766e'; this.style.transform='translateY(0)';"
                        onmousedown="this.style.transform='translateY(0)';">
                     Simpan Entri Produk
                </button>
            </div>
        </form>
    </div>

    <!-- MINIMALIST AUDIT DISCLOSURE -->
    <div style="text-align: center; margin-top: 32px; padding: 16px; background: #f8fafc; border-radius: 6px; border: 1px dashed #e2e8f0;">
        <p style="margin: 0; font-size: 12px; color: #64748b; line-height: 1.5; font-weight: 400;">
            <strong>Sistem Audit Trail:</strong> Penyimpanan data baru akan memicu pencatatan otomatis ke dalam log mutasi persediaan sebagai <span style="color: #0f766e; font-weight: 600;">Saldo Awal</span> demi akuntabilitas inventaris.
        </p>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>