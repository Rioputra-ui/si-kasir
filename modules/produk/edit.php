<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// 1. Proteksi & Validasi Awal
checkLogin();
checkRole('Admin');

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// 2. Ambil Data Lama (Sebagai baseline untuk audit)
$stmt = $pdo->prepare("SELECT * FROM m_produk WHERE id_produk = ?");
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    header("Location: index.php");
    exit();
}

// Inisialisasi variabel error agar tidak muncul warning di VS Code
$error = null;

// 3. Proses Update Data
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_baru  = trim($_POST['nama_produk']);
    $harga_baru = $_POST['harga_jual'];
    $stok_baru  = $_POST['stok'];

    // Data lama untuk perbandingan
    $stok_lama  = $p['stok'];
    $harga_lama = $p['harga_jual'];

    if ($harga_baru < 0 || $stok_baru < 0) {
        $error = "Harga dan stok harus berupa angka positif!";
    } else {
        try {
            $pdo->beginTransaction();

            // A. Update tabel master produk
            $update = $pdo->prepare("UPDATE m_produk SET nama_produk=?, harga_jual=?, stok=? WHERE id_produk=?");
            $update->execute([$nama_baru, $harga_baru, $stok_baru, $id]);

            // B. Log Audit Perubahan Stok
            if ($stok_baru != $stok_lama) {
                $selisih = $stok_baru - $stok_lama;
                $tipe = ($selisih > 0) ? 'Masuk' : 'Keluar';
                $keterangan = "Penyesuaian Stok (Koreksi Admin)";
                
                $logStok = $pdo->prepare("INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (?, ?, ?, ?)");
                $logStok->execute([$id, abs($selisih), $tipe, $keterangan]);
            }

            // C. Log Audit Perubahan Harga
            if ($harga_baru != $harga_lama) {
                $ket_harga = "Update Harga: Rp " . number_format($harga_lama, 0, ',', '.') . " ➜ Rp " . number_format($harga_baru, 0, ',', '.');
                
                // Perubahan harga dicatat dengan jumlah 0 karena tidak mempengaruhi fisik stok
                $logHarga = $pdo->prepare("INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (?, ?, 'Masuk', ?)");
                $logHarga->execute([$id, 0, $ket_harga]);
            }

            $pdo->commit();
            header("Location: index.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Gagal memperbarui: " . $e->getMessage();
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
            <h2 style="margin: 0; color: #0f766e; font-size: 22px; font-weight: 600; letter-spacing: -0.5px;">Perbarui Data Produk</h2>
            <p style="margin: 6px 0 0; color: #64748b; font-size: 13px; font-weight: 400;">
                Modifikasi parameter komoditas untuk <span style="background: #f1f5f9; color: #334155; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-weight: 600;">ID: #<?= $p['id_produk']; ?></span>
            </p>
        </div>

        <form method="POST">
            <!-- INPUT NAMA PRODUK -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Nama Produk / Barang</label>
                <input type="text" name="nama_produk" value="<?= htmlspecialchars($p['nama_produk']); ?>" 
                       style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                       onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                       onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                       required>
            </div>

            <!-- ROW INPUT HARGA & STOK -->
            <div style="display: flex; gap: 16px; margin-bottom: 32px;">
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Harga Jual (Rp)</label>
                    <input type="number" name="harga_jual" value="<?= $p['harga_jual']; ?>"
                           style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                           onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                           onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                           required>
                </div>
                <div style="flex: 1;">
                    <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Jumlah Stok</label>
                    <input type="number" name="stok" value="<?= $p['stok']; ?>"
                           style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                           onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                           onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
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
                     Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>