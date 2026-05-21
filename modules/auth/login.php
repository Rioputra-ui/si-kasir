<?php
ob_start(); 
require_once '../../config/database.php';
session_start();

$msg_error = ""; 

if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = 0;
if (!isset($_SESSION['lockout_time'])) $_SESSION['lockout_time'] = null;

if ($_SESSION['lockout_time'] !== null) {
    $now = time();
    if (($now - $_SESSION['lockout_time']) < 300) {
        $rest = ceil((300 - ($now - $_SESSION['lockout_time'])) / 60);
        $msg_error = "Akses dibekukan. Coba lagi dalam " . $rest . " menit.";
    } else {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['lockout_time'] = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u = trim($_POST['username']);
    $p = $_POST['password'];

    if (empty($u) || empty($p)) {
        $msg_error = "Semua kolom autentikasi wajib diisi.";
    } elseif ($_SESSION['lockout_time'] !== null) {
        $msg_error = "Sistem masih dalam masa penguncian.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM m_user WHERE username = ?");
            $stmt->execute([$u]);
            $res = $stmt->fetch();

            if ($res && password_verify($p, $res['password'])) {
                $_SESSION['login_attempts'] = 0;
                $_SESSION['lockout_time'] = null;
                $_SESSION['id_user']  = $res['id_user'];
                $_SESSION['username'] = $res['username'];
                $_SESSION['role']     = $res['role'];

                header("Location: ../../index.php");
                ob_end_flush();
                exit();
            } else {
                $_SESSION['login_attempts']++;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['lockout_time'] = time();
                    $msg_error = "Terlalu banyak kegagalan. Akun ditangguhkan 5 menit.";
                } else {
                    // DI SINI: Pesan error diubah sesuai instruksi tugasmu
                    $msg_error = "Username atau Password salah!";
                }
            }
        } catch (PDOException $ex) {
            $msg_error = "Gagal memuat basis data.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Kasir Maju Jaya</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --teal-deep: #0f766e;
            --teal-soft: #ccfbf1;
            --neutral-bg: #f8fafc;
            --border-color: #e2e8f0;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background-color: var(--neutral-bg);
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0;
        }

        .card-eco { 
            background: #ffffff; 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); 
            width: 100%; 
            max-width: 410px;
            border-top: 4px solid var(--teal-deep);
        }

        .header-eco {
            text-align: center;
            margin-bottom: 30px;
        }

        .header-eco h1 { 
            color: #0f172a; 
            margin: 0; 
            font-size: 24px;
            font-weight: 700;
        }

        .header-eco p {
            color: #64748b;
            font-size: 13px;
            margin: 4px 0 0 0;
        }

        .panel-notif { 
            background: #fef2f2; 
            color: #991b1b; 
            padding: 12px; 
            border-radius: 6px; 
            margin-bottom: 20px; 
            font-size: 13px; 
            font-weight: 500;
            text-align: center;
        }

        .field-group { margin-bottom: 18px; }

        .field-group label { 
            display: block; 
            margin-bottom: 6px; 
            color: #334155; 
            font-size: 13px;
            font-weight: 500;
        }

        .field-group input { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid var(--border-color); 
            border-radius: 6px; 
            box-sizing: border-box; 
            font-size: 14px;
            transition: all 0.2s;
        }

        .field-group input:focus { 
            border-color: var(--teal-deep); 
            outline: none;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
        }

        .btn-eco-submit { 
            width: 100%; 
            padding: 14px; 
            background: var(--teal-deep); 
            border: none; 
            color: white; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 15px; 
            font-weight: 600;
            margin-top: 10px;
        }

        .btn-eco-submit:hover { background: #115e59; }
        .btn-eco-submit:disabled { background: #94a3b8; cursor: not-allowed; }

        .footer-eco { 
            text-align: center; 
            margin-top: 30px; 
            font-size: 12px; 
            color: #94a3b8;
        }
    </style>
</head>
<body>

<div class="card-eco">
    <div class="header-eco">
        <h1>■ KASIR MAJU JAYA</h1>
        <p>Gunakan akun terdaftar untuk mengelola toko</p>
    </div>
    
    <?php if ($msg_error): ?>
        <div class="panel-notif">
            <?= htmlspecialchars($msg_error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="field-group">
            <label>Username</label>
            <input type="text" name="username" required autocomplete="off" <?= ($_SESSION['lockout_time'] !== null) ? 'disabled' : ''; ?>>
        </div>
        <div class="field-group">
            <label>Password</label>
            <input type="password" name="password" required <?= ($_SESSION['lockout_time'] !== null) ? 'disabled' : ''; ?>>
        </div>
        <button type="submit" class="btn-eco-submit" <?= ($_SESSION['lockout_time'] !== null) ? 'disabled' : ''; ?>>LOGIN</button>
    </form>

    <div class="footer-eco">
        Aplikasi Kasir Maju Jaya &bull; By <b>Rio Putra</b>
    </div>
</div>

</body>
</html>