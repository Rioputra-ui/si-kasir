<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';
require_once '../../includes/header.php';

// Proteksi: Hanya Admin yang bisa melihat riwayat mutasi stok
checkLogin();
checkRole('Admin'); 

// Inisialisasi parameter filter
$tgl_mulai = $_GET['tgl_mulai'] ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';

// FIX: Inisialisasi variabel logs untuk menghilangkan warning kuning
$logs = []; 

try {
    $query = "SELECT l.*, p.nama_produk 
              FROM t_log_stok l 
              INNER JOIN m_produk p ON l.id_produk = p.id_produk";
    
    $params = [];
    if (!empty($tgl_mulai) && !empty($tgl_akhir)) {
        $query .= " WHERE DATE(l.waktu_log) BETWEEN ? AND ?";
        $params[] = $tgl_mulai;
        $params[] = $tgl_akhir;
    }

    $query .= " ORDER BY l.waktu_log DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error_db = $e->getMessage();
}
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 25px; font-family: '-apple-system', BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #fafafa; color: #2c3e50; min-height: 100vh;">

    <!-- TOP NAV / BANNER RINGKAS -->
    <div style="background: #ffffff; padding: 20px 30px; border-radius: 6px; margin-bottom: 25px; border: 1px solid #eef2f5; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div>
            <span style="font-size: 11px; font-weight: 700; color: #00b894; letter-spacing: 1px; text-transform: uppercase; display: block; margin-bottom: 2px;">LOG MANAJEMEN</span>
            <h2 style="margin: 0; color: #2d3748; font-size: 22px; font-weight: 600; letter-spacing: -0.5px;">Pemeriksaan Regulasi Stok</h2>
        </div>
        <div style="background: #f1f5f9; padding: 8px 20px; border-radius: 4px; text-align: center; border: 1px solid #e2e8f0;">
            <span style="color: #64748b; font-size: 11px; font-weight: 500; display: block;">Kalkulasi Baris</span>
            <span style="color: #0f172a; font-size: 18px; font-weight: 700;"><?= count($logs); ?> <span style="font-size: 11px; color: #64748b; font-weight: 400;">Entri</span></span>
        </div>
    </div>

    <!-- NORDIC COMPACT FILTER FORM -->
    <div style="background: #ffffff; padding: 20px; border-radius: 6px; margin-bottom: 25px; border: 1px solid #eef2f5;">
        <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; font-size: 11px; font-weight: 600; color: #718096; margin-bottom: 6px; letter-spacing: 0.3px;">RANGKUMAN MULAI</label>
                <input type="date" name="tgl_mulai" value="<?= $tgl_mulai; ?>" style="width: 100%; padding: 8px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; color: #334155; outline: none; font-size: 13px;">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; font-size: 11px; font-weight: 600; color: #718096; margin-bottom: 6px; letter-spacing: 0.3px;">RANGKUMAN AKHIR</label>
                <input type="date" name="tgl_akhir" value="<?= $tgl_akhir; ?>" style="width: 100%; padding: 8px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 4px; color: #334155; outline: none; font-size: 13px;">
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="submit" style="padding: 9px 22px; background: #00b894; color: white; border: none; border-radius: 4px; font-weight: 600; font-size: 13px; cursor: pointer; letter-spacing: 0.3px;">Cari Log</button>
                <a href="riwayat_stok.php" style="padding: 9px 16px; background: #edf2f7; color: #4a5568; text-decoration: none; border-radius: 4px; font-weight: 500; font-size: 13px; text-align: center; border: 1px solid #e2e8f0;">Reset</a>
            </div>
        </form>
    </div>

    <!-- LIGHT MINIMALIST DATA TABLE -->
    <div style="background: #ffffff; border-radius: 6px; overflow: hidden; border: 1px solid #eef2f5;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 14px 20px; color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase;">Tanggal Catat</th>
                    <th style="padding: 14px 20px; color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase;"> Detail Produk</th>
                    <th style="padding: 14px 20px; color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; text-align: center; width: 100px;">Volume</th>
                    <th style="padding: 14px 20px; color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; width: 130px;">Kategori Log</th>
                    <th style="padding: 14px 20px; color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase;"> Rincian Sistem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $log): 
                        $tipe_raw = strtolower($log['tipe'] ?? $log['Tipe'] ?? '');
                        $is_masuk = ($tipe_raw === 'masuk');
                        $jumlah   = (int)($log['jumlah'] ?? $log['Jumlah'] ?? 0);
                        $is_price_update = ($jumlah === 0);
                    ?>
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 14px 20px;">
                                <div style="color: #334155; font-weight: 600; font-size: 13px;"><?= date('d/m/Y', strtotime($log['waktu_log'])); ?></div>
                                <div style="font-size: 11px; color: #94a3b8; margin-top: 2px;">
                                    <?= date('H:i', strtotime($log['waktu_log'])); ?> WIB
                                </div>
                            </td>
                            <td style="padding: 14px 20px;">
                                <div style="color: #1e293b; font-weight: 600; font-size: 14px;"><?= htmlspecialchars($log['nama_produk']); ?></div>
                                <div style="font-size: 11px; color: #94a3b8; margin-top: 1px;">ID Barang: #<?= $log['id_produk']; ?></div>
                            </td>
                            <td style="padding: 14px 20px; text-align: center;">
                                <?php if ($is_price_update): ?>
                                    <span style="color: #cbd5e1; font-weight: bold;">-</span>
                                <?php else: ?>
                                    <div style="font-size: 14px; font-weight: 700; color: <?= $is_masuk ? '#00b894' : '#d63031'; ?>;">
                                        <?= $is_masuk ? '[+]' : '[-]'; ?> <?= abs($jumlah); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 14px 20px;">
                                <?php 
                                    $bg = $is_masuk ? '#e6f4ea' : '#fce8e6';
                                    $cl = $is_masuk ? '#137333' : '#c5221f';
                                    if ($is_price_update) { $bg = '#e8f0fe'; $cl = '#1a73e8'; }
                                ?>
                                <span style="display: inline-block; padding: 3px 10px; border-radius: 4px; font-size: 11px; font-weight: 500; 
                                    background: <?= $bg; ?>; color: <?= $cl; ?>;">
                                    <?= $is_price_update ? 'Update Harga' : ($log['Tipe'] ?? $log['tipe']); ?>
                                </span>
                            </td>
                            <td style="padding: 14px 20px;">
                                <div style="color: #475569; font-size: 13px; line-height: 1.4;">
                                    <?= htmlspecialchars($log['Keterangan'] ?? $log['keterangan']); ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 60px 20px;">
                            <div style="font-size: 32px; margin-bottom: 10px; color: #94a3b8;">📋</div>
                            <h4 style="color: #475569; margin: 0; font-size: 15px; font-weight: 600;">Riwayat Kosong</h4>
                            <p style="color: #94a3b8; font-size: 12px; margin-top: 4px;">Tidak ditemukan data mutasi pada periode penanggalan ini.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- FOOTER SIGNATURE -->
    <div style="margin-top: 40px; padding-top: 15px; border-top: 1px solid #eef2f5; text-align: center;">
        <p style="margin: 0; color: #94a3b8; font-size: 11px; letter-spacing: 0.3px;">
            Secured Audit System &copy; 2026 | Penanggung Jawab: <span style="color: #475569; font-weight: 600;">Rio putra</span>
        </p>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>