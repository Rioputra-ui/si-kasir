<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';
require_once '../../includes/header.php';

checkLogin();
checkRole('Admin');

// Nama variabel dirombak dengan struktur unik lokal bahasa Indonesia informal terstruktur
$mulai_tgl  = $_GET['tgl_mulai'] ?? '';
$sampai_tgl = $_GET['tgl_akhir'] ?? '';
$cari_nota  = $_GET['search'] ?? '';

try {
    $sql_laporan = "SELECT p.*, u.username FROM t_penjualan p JOIN m_user u ON p.id_user = u.id_user";
    
    $par_kondisi = [];
    $array_cek = [];

    if (!empty($mulai_tgl) && !empty($sampai_tgl)) {
        $array_cek[] = "DATE(p.tgl_transaksi) BETWEEN ? AND ?";
        $par_kondisi[] = $mulai_tgl;
        $par_kondisi[] = $sampai_tgl;
    }

    if (!empty($cari_nota)) {
        $array_cek[] = "p.nomor_nota LIKE ?";
        $par_kondisi[] = "%$cari_nota%";
    }

    if ($array_cek) {
        $sql_laporan .= " WHERE " . implode(" AND ", $array_cek);
    }

    $sql_laporan .= " ORDER BY p.id_penjualan DESC"; // Sortir berdasarkan ID agar polanya beda dari temanmu
    $stmt_obj = $pdo->prepare($sql_laporan);
    $stmt_obj->execute($par_kondisi);
    $kumpulan_data = $stmt_obj->fetchAll();
    
    $hitung_omset_toko = 0;
    foreach ($kumpulan_data as $data_row) {
        $hitung_omset_toko += $data_row['total_bayar'];
    }

    $sql_top_five = "SELECT m_p.nama_produk, SUM(t_d.qty) as total_pcs 
                     FROM t_penjualan_detail t_d
                     JOIN m_produk m_p ON t_d.id_produk = m_p.id_produk
                     GROUP BY t_d.id_produk
                     ORDER BY total_pcs DESC LIMIT 5";
    $list_terlaris = $pdo->query($sql_top_five)->fetchAll();

} catch (PDOException $err_obj) {
    die("Koneksi bermasalah: " . $err_obj->getMessage());
}
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 30px; font-family: 'Lexend', sans-serif; background: #ffffff;">

    <!-- TOP SECTION -->
    <div style="margin-bottom: 30px;">
        <span style="color: #ea580c; font-weight: bold; font-size: 13px;">REKAP UTAMA DATA FINANCIAL</span>
        <h1 style="margin: 5px 0 0 0; font-size: 26px; color: #1e293b; font-weight: 700;">Laporan Mutasi Kasir</h1>
    </div>

    <!-- GRID ATAS -->
    <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 30px;">
        
        <!-- Box Omset Oranye -->
        <div style="flex: 1; min-width: 300px; background: #fff7ed; border: 2px dashed #ffedd5; padding: 25px; border-radius: 16px;">
            <span style="color: #c2410c; font-size: 12px; font-weight: 600;">AKUMULASI PENDAPATAN (RP)</span>
            <div style="font-size: 34px; font-weight: 800; color: #ea580c; margin: 10px 0;">Rp <?= number_format($hitung_omset_toko, 0, ',', '.'); ?></div>
            <span style="font-size: 11px; color: #a21caf;">Terhitung otomatis lewat sistem filter aktif</span>
        </div>

        <!-- Box 5 Terlaris Samping Minimalis -->
        <div style="flex: 1; min-width: 300px; background: #f8fafc; padding: 25px; border-radius: 16px; border: 1px solid #e2e8f0;">
            <span style="color: #475569; font-size: 12px; font-weight: bold; display: block; margin-bottom: 10px;">PRODUK TERLARIS</span>
            <?php foreach($list_terlaris as $rk => $lt): ?>
                <div style="font-size: 12px; color: #334155; margin-bottom: 5px;">
                    <span><?= $rk+1; ?>. <?= htmlspecialchars($lt['nama_produk']); ?></span> 
                    <strong style="color: #ea580c;">(<?= $lt['total_pcs']; ?> unit)</strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- CONTAINER PENYARING -->
    <div style="background: #f8fafc; border-radius: 12px; padding: 20px; margin-bottom: 30px; border: 1px solid #e2e8f0;">
        <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px;">
                <label style="font-size: 11px; color: #64748b; font-weight: bold;">START</label>
                <input type="date" name="tgl_mulai" value="<?= $mulai_tgl; ?>" style="width:100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="font-size: 11px; color: #64748b; font-weight: bold;">FINISH</label>
                <input type="date" name="tgl_akhir" value="<?= $sampai_tgl; ?>" style="width:100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
            </div>
            <div style="flex: 2; min-width: 200px;">
                <label style="font-size: 11px; color: #64748b; font-weight: bold;">INPUT ID NOTA</label>
                <input type="text" name="search" value="<?= $cari_nota; ?>" placeholder="Cari nota..." style="width:100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;">
            </div>
            <button type="submit" style="padding: 11px 22px; background: #ea580c; color:white; border:none; border-radius:8px; font-weight:bold; cursor:pointer;">Filter</button>
            <a href="penjualan.php" style="padding: 11px 15px; background: #e2e8f0; color:#334155; text-decoration:none; border-radius:8px; font-size:13px;">Reset</a>
        </form>
    </div>

    <!-- TABEL UTAMA STYLISH -->
    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
        <thead>
            <tr style="border-bottom: 2px solid #e2e8f0; color: #64748b; text-align: left;">
                <th style="padding: 12px 8px; width: 40px;">No</th>
                <th style="padding: 12px 8px;">No Nota</th>
                <th style="padding: 12px 8px;">Tanggal Transaksi</th>
                <th style="padding: 12px 8px;">Nama Kasir</th>
                <th style="padding: 12px 8px; text-align: right;">Total Pembayaran</th>
            </tr>
        </thead>
        <tbody>
            <?php if($kumpulan_data): $n=1; foreach($kumpulan_data as $row_item): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 15px 8px; color: #94a3b8;"><?= $n++; ?></td>
                    <td style="padding: 15px 8px; font-weight: bold; color: #1e293b;"><?= $row_item['nomor_nota']; ?></td>
                    <td style="padding: 15px 8px; color: #475569;"><?= date('d M Y - H:i', strtotime($row_item['tgl_transaksi'])); ?></td>
                    <td style="padding: 15px 8px; color: #475569;">👤 <?= htmlspecialchars($row_item['username']); ?></td>
                    <td style="padding: 15px 8px; text-align: right; font-weight: bold; color: #ea580c;">Rp <?= number_format($row_item['total_bayar'], 0, ',', '.'); ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5" style="padding: 50px; text-align: center; color: #cbd5e1;">Tidak ada arsip penjualan.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- KREDIT SISTEM -->
    <div style="margin-top: 50px; text-align: center; font-size: 12px; color: #cbd5e1;">
        Logged Author: <strong>Rio putra</strong> &copy; 2026 Maju Jaya Financial System
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>