<?php
/**
 * 1. LOGIKA PHP DI PALING ATAS
 */
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

checkLogin();
checkRole('Admin');

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: index.php");
    exit();
}

// Ambil data user yang akan diedit
$stmt = $pdo->prepare("SELECT * FROM m_user WHERE id_user = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $role     = $_POST['role'];
    $password = $_POST['password']; // Password baru jika ingin diubah

    try {
        // Validasi username tidak boleh kembar dengan user lain
        $check = $pdo->prepare("SELECT COUNT(*) FROM m_user WHERE username = ? AND id_user != ?");
        $check->execute([$username, $id]);
        
        if ($check->fetchColumn() > 0) {
            $error = "Username '$username' sudah digunakan oleh akun lain.";
        } else {
            // Jika password diisi, maka update dengan password baru (hash)
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE m_user SET username=?, password=?, role=? WHERE id_user=?");
                $update->execute([$username, $hashed_password, $role, $id]);
            } else {
                // Jika password kosong, update username dan role saja
                $update = $pdo->prepare("UPDATE m_user SET username=?, role=? WHERE id_user=?");
                $update->execute([$username, $role, $id]);
            }

            header("Location: index.php");
            exit();
        }
    } catch (PDOException $e) {
        $error = "Gagal memperbarui: " . $e->getMessage();
    }
}

/**
 * 2. TAMPILAN HTML
 */
require_once '../../includes/header.php';
?>

<div style="max-width: 650px; margin: 40px auto; padding: 0 20px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #2d3748;">
    
    <!-- TOP BACK ACTION -->
    <div style="margin-bottom: 20px;">
        <a href="index.php" style="text-decoration: none; color: #718096; font-weight: 500; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 6px;">
            ✕ Batalkan Operasi
        </a>
    </div>

    <?php if (isset($error)): ?>
        <div style="background: #fff5f5; color: #c53030; padding: 14px 20px; border-radius: 4px; border: 1px solid #feb2b2; margin-bottom: 25px; font-size: 13px; font-weight: 500; display: flex; align-items: center; gap: 10px;">
            <span>[ERROR]</span> <?= $error; ?>
        </div>
    <?php endif; ?>

    <!-- MAIN CARD BOX -->
    <div style="background: #ffffff; padding: 35px; border-radius: 6px; border: 1px solid #e2e8f0; border-left: 5px solid #e53e3e;">
        
        <div style="margin-bottom: 30px; padding-bottom: 15px; border-bottom: 1px solid #edf2f7;">
            <h2 style="margin: 0; color: #1a202c; font-size: 22px; font-weight: 600; letter-spacing: -0.3px;">Konfigurasi Data Pengguna</h2>
            <div style="display: inline-block; background: #edf2f7; color: #4a5568; font-size: 11px; padding: 3px 8px; border-radius: 3px; font-family: monospace; margin-top: 6px; font-weight: bold;">
                UUID: SYSTEM_ID_<?= $user['id_user']; ?>
            </div>
        </div>

        <form method="POST">
            <!-- INPUT FIELD: USERNAME -->
            <div style="margin-bottom: 24px;">
                <label style="display: block; margin-bottom: 8px; color: #4a5568; font-weight: 600; font-size: 12px; letter-spacing: 0.3px;">NAMA IDENTITAS (USERNAME)</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']); ?>" 
                       style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; font-size: 14px; color: #2d3748; outline: none; background: #fafafa; font-family: monospace;"
                       onfocus="this.style.borderColor='#e53e3e'; this.style.background='#fff';" required>
            </div>

            <!-- INPUT FIELD: ROLE -->
            <div style="margin-bottom: 24px;">
                <label style="display: block; margin-bottom: 8px; color: #4a5568; font-weight: 600; font-size: 12px; letter-spacing: 0.3px;">HAK OTORISASI (ROLE)</label>
                <div style="position: relative;">
                    <select name="role" required style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; font-size: 14px; color: #2d3748; outline: none; background: #fafafa; appearance: none;-webkit-appearance: none;">
                        <option value="Admin" <?= $user['role'] == 'Admin' ? 'selected' : ''; ?>> Admin</option>
                        <option value="Kasir" <?= $user['role'] == 'Kasir' ? 'selected' : ''; ?>> Kasir</option>
                    </select>
                </div>
            </div>

            <!-- INPUT FIELD: PASSWORD -->
            <div style="margin-bottom: 10px;">
                <label style="display: block; margin-bottom: 8px; color: #4a5568; font-weight: 600; font-size: 12px; letter-spacing: 0.3px;">GANTI KUNCI SANDI (TIDAK WAJIB)</label>
                <input type="password" name="password" placeholder="Biarkan kosong jika tetap menggunakan kunci lama" 
                       style="width: 100%; padding: 11px 14px; border: 1px solid #cbd5e0; border-radius: 4px; box-sizing: border-box; font-size: 14px; color: #2d3748; outline: none; background: #fafafa;"
                       onfocus="this.style.borderColor='#4a5568';">
            </div>
            
            <div style="background: #f7fafc; padding: 10px 14px; border-radius: 4px; border: 1px solid #e2e8f0; margin-bottom: 35px;">
                <p style="font-size: 11px; color: #718096; margin: 0; line-height: 1.5;">
                    * <strong>Catatan Sistem:</strong> Mengisi kolom kunci sandi di atas otomatis akan mematikan fungsi enkripsi password lama Anda.
                </p>
            </div>

            <!-- BUTTON ACTIONS RE-STRUCTURED -->
            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <a href="index.php" style="padding: 11px 20px; background: #ffffff; color: #4a5568; text-decoration: none; border-radius: 4px; font-weight: 600; font-size: 13px; text-align: center; border: 1px solid #cbd5e0;">
                    Kembali
                </a>
                <button type="submit" style="padding: 11px 26px; background: #e53e3e; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 13px; letter-spacing: 0.3px;"
                        onmouseover="this.style.background='#c53030';"
                        onmouseout="this.style.background='#e53e3e';">
                    Perbarui Akun
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>