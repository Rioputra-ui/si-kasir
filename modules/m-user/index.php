<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// Proteksi: Hanya Admin yang bisa mengelola user
checkLogin();
checkRole('Admin');

// Mengambil daftar user, kecuali sistem tidak boleh menampilkan password (keamanan)
$stmt = $pdo->query("SELECT id_user, username, role FROM m_user ORDER BY role ASC, username ASC");
$users = $stmt->fetchAll();

require_once '../../includes/header.php';
?>

<div style="max-width: 960px; margin: 60px auto; padding: 0 24px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; color: #334155; background: #ffffff;">

    <!-- ELEGANT HEADER WITH MINT ACCENT -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 32px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
        <div>
            <h2 style="margin: 0; color: #0f766e; font-size: 24px; font-weight: 600; letter-spacing: -0.5px;">Manajemen Anggota</h2>
            <p style="margin: 4px 0 0; color: #64748b; font-size: 13px; font-weight: 400;">
                Daftar akun terdaftar beserta konfigurasi hak akses masing-masing tingkatan.
            </p>
        </div>
        <a href="tambah.php" style="padding: 10px 18px; background: #0f766e; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 13px; box-shadow: 0 2px 4px rgba(15, 118, 110, 0.15); transition: background 0.2s;" onmouseover="this.style.background='#115e59'" onmouseout="this.style.background='#0f766e'">
            + Tambah Akun
        </a>
    </div>

    <!-- PREMIUM SLATE TABLE WITH SUBTLE COLORS -->
    <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; width: 60px; text-align: center;">No.</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600;">Profil Pengguna</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; width: 200px;">Hak Peran</th>
                    <th style="padding: 14px 20px; color: #475569; font-weight: 600; text-align: center; width: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                foreach ($users as $row): 
                ?>
                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                    
                    <!-- NO INDEX -->
                    <td style="padding: 16px 20px; text-align: center; color: #94a3b8; font-size: 13px; font-family: monospace;">
                        <?= str_pad($no++, 2, "0", STR_PAD_LEFT); ?>
                    </td>
                    
                    <!-- USERNAME & ID -->
                    <td style="padding: 16px 20px;">
                        <div style="color: #0f172a; font-weight: 500; font-size: 14px;"><?= htmlspecialchars($row['username']); ?></div>
                        <div style="color: #94a3b8; font-size: 11px; margin-top: 2px; font-family: monospace;">ID: #<?= $row['id_user']; ?></div>
                    </td>
                    
                    <!-- ROLE PILLS (SOFT PASTEL) -->
                    <td style="padding: 16px 20px;">
                        <?php if ($row['role'] === 'Admin'): ?>
                            <span style="display: inline-block; background: #f0fdfa; color: #0f766e; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 500; border: 1px solid #ccfbf1;">
                                 Admin
                            </span>
                        <?php else: ?>
                            <span style="display: inline-block; background: #f0f9ff; color: #0369a1; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 500; border: 1px solid #e0f2fe;">
                                 Kasir 
                            </span>
                        <?php endif; ?>
                    </td>
                    
                    <!-- ACTION BUTTONS -->
                    <td style="padding: 16px 20px; text-align: center;">
                        <div style="display: flex; gap: 14px; justify-content: center; font-size: 13px;">
                            <a href="edit.php?id=<?= $row['id_user']; ?>" style="text-decoration: none; color: #0ea5e9; font-weight: 500;" onmouseover="this.style.color='#0284c7'; this.style.textDecoration='underline'" onmouseout="this.style.color='#0ea5e9'; this.style.textDecoration='none'">
                                Edit
                            </a>
                            
                            <?php if ($row['id_user'] != $_SESSION['id_user']): ?>
                                <a href="hapus.php?id=<?= $row['id_user']; ?>" onclick="return confirm('Hapus user ini? Akun yang sudah memiliki transaksi tidak bisa dihapus.')" style="text-decoration: none; color: #ef4444; font-weight: 500;" onmouseover="this.style.color='#dc2626'; this.style.textDecoration='underline'" onmouseout="this.style.color='#ef4444'; this.style.textDecoration='none'">
                                    Hapus
                                </a>
                            <?php else: ?>
                                <span style="color: #94a3b8; font-size: 12px; font-style: italic; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">Sesi Aktif</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- INFO NOTE MINIMALIS YANG MENONJOL -->
    <div style="margin-top: 32px; padding: 16px 20px; background: #f8fafc; border-left: 4px solid #0f766e; border-radius: 0 8px 8px 0; font-size: 13px; color: #475569; line-height: 1.6; border-top: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;">
        <div style="font-weight: 600; color: #0f766e; margin-bottom: 4px; display: flex; align-items: center; gap: 6px;">
            ℹ️ Proteksi Kebijakan Internal
        </div>
        Seluruh enkripsi kredensial dilindungi oleh algoritma hash searah. Kata sandi sengaja tidak ditampilkan pada lembar tabel utama demi mematuhi standar privasi data operasional.
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>