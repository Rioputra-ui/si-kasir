<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// 1. Proteksi Akses: Hanya Admin yang boleh mengelola Master Produk
checkLogin();
checkRole('Admin');

/**
 * LOGIKA QUERY:
 * Mengurutkan berdasarkan id_produk ASC agar barang yang baru diinput
 * (ID terbesar) selalu berada di urutan paling bawah tabel.
 */
try {
    $stmt = $pdo->query("SELECT * FROM m_produk ORDER BY id_produk ASC");
    $produk = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil data produk: " . $e->getMessage());
}

require_once '../../includes/header.php';
?>

<div style="max-width: 1100px; margin: 60px auto; padding: 0 24px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #334155; background: #ffffff;">

    <!-- ELEGANT HEADER WITH MINT ACCENT -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 32px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
        <div>
            <h2 style="margin: 0; color: #0f766e; font-size: 24px; font-weight: 600; letter-spacing: -0.5px;">Katalog Master Produk</h2>
            <p style="margin: 4px 0 0; color: #64748b; font-size: 13px; font-weight: 400;">Manajemen inventaris, parameter harga jual, dan kontrol ambang stok kritis.</p>
        </div>
        <a href="tambah.php" style="padding: 10px 18px; background: #0f766e; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 13px; box-shadow: 0 2px 4px rgba(15, 118, 110, 0.15); transition: background 0.2s;" onmouseover="this.style.background='#115e59'" onmouseout="this.style.background='#0f766e'">
            + Tambah Produk Baru
        </a>
    </div>

    <!-- PREMIUM SLATE TABLE WITH SUBTLE COLORS -->
    <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; width: 60px; text-align: center;">No.</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600;">Informasi Produk</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; text-align: right; width: 180px;">Harga Jual</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; text-align: center; width: 160px;">Status Stok</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; text-align: center; width: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                foreach ($produk as $row): 
                    $is_critical = ($row['stok'] < 5);
                ?>
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                    
                    <!-- NO INDEX -->
                    <td style="padding: 16px 20px; text-align: center; color: #94a3b8; font-size: 13px; font-family: monospace;">
                        <?= str_pad($no++, 2, "0", STR_PAD_LEFT); ?>
                    </td>
                    
                    <!-- PRODUCT INFO -->
                    <td style="padding: 16px 20px;">
                        <div style="color: #0f172a; font-weight: 500; font-size: 14px;"><?= htmlspecialchars($row['nama_produk']); ?></div>
                        <div style="color: #94a3b8; font-size: 11px; margin-top: 2px; font-family: monospace;">PID: #<?= $row['id_produk']; ?></div>
                    </td>
                    
                    <!-- PRICE -->
                    <td style="padding: 16px 20px; color: #0f172a; font-weight: 500; text-align: right;">
                        Rp <?= number_format($row['harga_jual'], 0, ',', '.'); ?>
                    </td>
                    
                    <!-- STOCKS BADGE -->
                    <td style="padding: 16px 20px; text-align: center;">
                        <?php if ($is_critical): ?>
                            <span style="display: inline-block; background: #fef2f2; color: #b91c1c; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; border: 1px solid #fee2e2; letter-spacing: 0.3px;">
                                ⚠️ <?= $row['stok']; ?> <span style="font-size: 9px; font-weight: 700; margin-left: 2px; opacity: 0.85;">CRITICAL</span>
                            </span>
                        <?php else: ?>
                            <span style="display: inline-block; background: #f0fdf4; color: #166534; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; border: 1px solid #dcfce7;">
                                <?= $row['stok']; ?> Unit
                            </span>
                        <?php endif; ?>
                    </td>
                    
                    <!-- ACTION LINKS -->
                    <td style="padding: 16px 20px; text-align: center;">
                        <div style="display: flex; gap: 14px; justify-content: center; font-size: 13px;">
                            <a href="edit.php?id=<?= $row['id_produk']; ?>" style="text-decoration: none; color: #0ea5e9; font-weight: 500;" onmouseover="this.style.color='#0284c7'; this.style.textDecoration='underline'" onmouseout="this.style.color='#0ea5e9'; this.style.textDecoration='none'">
                                Edit
                            </a>
                            <a href="hapus.php?id=<?= $row['id_produk']; ?>" onclick="return confirm('Hapus produk ini? Pastikan barang tidak memiliki riwayat transaksi.')" style="text-decoration: none; color: #ef4444; font-weight: 500;" onmouseover="this.style.color='#dc2626'; this.style.textDecoration='underline'" onmouseout="this.style.color='#ef4444'; this.style.textDecoration='none'">
                                Hapus
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- EMPTY STATE DISPLAY -->
        <?php if (empty($produk)): ?>
            <div style="padding: 60px; text-align: center; color: #94a3b8; background: #ffffff;">
                <div style="font-size: 40px; margin-bottom: 12px;">📊</div>
                <p style="margin: 0; font-weight: 500; color: #475569;">Belum ada data produk terdaftar.</p>
                <p style="font-size: 12px; margin-top: 4px; color: #94a3b8;">Silakan klik tombol "Tambah Produk Baru" untuk mengisi inventaris.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- CLEAN SYSTEM FOOTER -->
    <div style="margin-top: 48px; text-align: center; color: #94a3b8; font-size: 12px; border-top: 1px solid #f1f5f9; padding-top: 20px; letter-spacing: 0.3px;">
        MAJU JAYA Inventory System &copy; 2026 | Logged in as Internal Administrator
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>