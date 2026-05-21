<?php
/**
 * 1. LOGIKA PHP DI PALING ATAS
 */
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

checkLogin();
checkRole('Admin');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // Validasi input kosong
    if (empty($username) || empty($password) || empty($role)) {
        $error = "Semua kolom wajib diisi!";
    } else {
        try {
            // Cek apakah username sudah digunakan
            $check = $pdo->prepare("SELECT COUNT(*) FROM m_user WHERE username = ?");
            $check->execute([$username]);
            
            if ($check->fetchColumn() > 0) {
                $error = "Nama akun '$username' sudah terdaftar, silakan gunakan nama lain.";
            } else {
                // Proses Hash Password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert ke Database
                $stmt = $pdo->prepare("INSERT INTO m_user (username, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hashed_password, $role]);

                header("Location: index.php");
                exit();
            }
        } catch (PDOException $e) {
            $error = "Kesalahan Sistem: " . $e->getMessage();
        }
    }
}

/**
 * 2. TAMPILAN HTML
 */
require_once '../../includes/header.php';
?>

<div style="max-width: 550px; margin: 50px auto; padding: 0 20px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #334155;">
    
    <!-- MINIMALIST BACK LINK -->
    <div style="margin-bottom: 24px;">
        <a href="index.php" style="text-decoration: none; color: #64748b; font-weight: 500; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;" onmouseover="this.style.color='#0f766e'" onmouseout="this.style.color='#64748b'">
            <span>←</span> Kembali ke Direktori
        </a>
    </div>

    <!-- ERROR BOX (MATCHING THE THEME) -->
    <?php if (isset($error)): ?>
        <div style="background: #fef2f2; color: #b91c1c; padding: 14px 18px; border-radius: 6px; border-left: 4px solid #ef4444; margin-bottom: 24px; font-size: 13px; font-weight: 500; border-top: 1px solid #fee2e2; border-right: 1px solid #fee2e2; border-bottom: 1px solid #fee2e2;">
            ⚠️ <?= $error; ?>
        </div>
    <?php endif; ?>

    <!-- MAIN FORM CONTAINER -->
    <div style="background: #ffffff; padding: 35px; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);">
        
        <div style="margin-bottom: 28px; border-bottom: 2px solid #f1f5f9; padding-bottom: 16px;">
            <h2 style="margin: 0; color: #0f766e; font-size: 22px; font-weight: 600; letter-spacing: -0.5px;">Registrasi Akun Baru</h2>
            <p style="margin: 6px 0 0; color: #64748b; font-size: 13px; font-weight: 400;">Buat kredensial otoritas baru ke dalam basis data sistem.</p>
        </div>

        <form method="POST">
            <!-- INPUT USERNAME -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">Username</label>
                <input type="text" name="username" placeholder="" 
                       style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                       onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                       onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                       required>
            </div>

            <!-- INPUT PASSWORD -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">password</label>
                <input type="password" name="password" placeholder="" 
                       style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; transition: all 0.2s;"
                       onfocus="this.style.borderColor='#0f766e'; this.style.background='#fff'; this.style.boxShadow='0 0 0 3px rgba(15, 118, 110, 0.1)';" 
                       onblur="this.style.borderColor='#cbd5e1'; this.style.background='#f8fafc'; this.style.boxShadow='none';"
                       required>
            </div>

            <!-- SELECT ROLE -->
            <div style="margin-bottom: 32px;">
                <label style="display: block; margin-bottom: 8px; color: #475569; font-weight: 500; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">(Role)</label>
                <select name="role" required 
                        style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 14px; color: #0f172a; outline: none; background: #f8fafc; cursor: pointer; transition: all 0.2s;"
                        onfocus="this.style.borderColor='#0f766e';"
                        onblur="this.style.borderColor='#cbd5e1';">
                    <option value="">-- Pilih Akses Kontrol --</option>
                    <option value="Admin">Admin (Akses Penuh)</option>
                    <option value="Kasir">Kasir  (Hanya Transaksi)</option>
                </select>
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
                     Simpan Data Akun
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>