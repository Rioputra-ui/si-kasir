<?php 
require_once 'auth_helper.php'; 
checkLogin(); 

$lokasi_link = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Kasir</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --hijau-utama: #0f766e;
            --hijau-muda: #f0fdf4;
            --abu-bg: #f8fafc;
            --teks-gelap: #1e293b;
            --teks-biasa: #64748b;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            margin: 0; 
            background-color: var(--abu-bg); 
            color: var(--teks-gelap);
        }

        /* Header Gaya Rata Kiri Kanan */
        .navigasi-container { 
            background: #ffffff; 
            padding: 15px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            border-bottom: 2px solid var(--hijau-utama);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
        }

        .logo-area {
            font-weight: 700;
            font-size: 22px;
            color: var(--hijau-utama);
            text-decoration: none;
        }

        .grup-menu-utama {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .grup-menu-utama a { 
            color: var(--teks-biasa); 
            text-decoration: none; 
            font-weight: 500; 
            font-size: 14px;
            padding-bottom: 4px;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }

        .grup-menu-utama a:hover { 
            color: var(--hijau-utama);
        }

        .grup-menu-utama a.link-aktif {
            color: var(--hijau-utama);
            font-weight: 700;
            border-bottom: 2px solid var(--hijau-utama);
        }

        .akun-area {
            display: flex;
            align-items: center;
            gap: 15px;
            border-left: 1px solid #e2e8f0;
            padding-left: 20px;
        }

        .nama-user { 
            font-size: 13px;
            font-weight: 600;
        }

        .label-role {
            font-size: 10px;
            background: #ccfbf1;
            color: #115e59;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .tombol-signout {
            color: #dc2626;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #fee2e2;
            padding: 6px 12px;
            border-radius: 6px;
            background: #fff5f5;
        }
        
        .tombol-signout:hover {
            background: #fee2e2;
        }

        .halaman-utama { 
            max-width: 1200px; 
            margin: 30px auto; 
            padding: 0 15px; 
        }
    </style>
</head>
<body>

<nav class="navigasi-container">
    <a href="/si-kasir/index.php" class="logo-area">
        ■ KASIR MAJU JAYA RIO 
    </a>
    
    <div class="grup-menu-utama">
        <a href="/si-kasir/index.php" 
           class="<?= (strpos($lokasi_link, 'index.php') !== false || $lokasi_link == '/si-kasir/') ? 'link-aktif' : ''; ?>">Dashboard</a>
        
        <?php if ($_SESSION['role'] === 'Admin'): ?>
            <a href="/si-kasir/modules/produk/index.php" 
               class="<?= strpos($lokasi_link, 'modules/produk/') !== false ? 'link-aktif' : ''; ?>">Master Produk</a>
            
            <a href="/si-kasir/modules/m-user/index.php" 
               class="<?= strpos($lokasi_link, 'modules/m-user/') !== false ? 'link-aktif' : ''; ?>">Manajemen User</a>
            
            <a href="/si-kasir/modules/laporan/penjualan.php" 
               class="<?= strpos($lokasi_link, 'penjualan.php') !== false ? 'link-aktif' : ''; ?>">Laporan Penjualan</a>
            
            <a href="/si-kasir/modules/laporan/riwayat_stok.php" 
               class="<?= strpos($lokasi_link, 'riwayat_stok.php') !== false ? 'link-aktif' : ''; ?>">Log Stok</a>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'Kasir'): ?>
            <a href="/si-kasir/modules/transaksi/index.php" 
               class="<?= strpos($lokasi_link, 'modules/transaksi/') !== false ? 'link-aktif' : ''; ?>">Transaksi Baru</a>
        <?php endif; ?>
    </div>
    
    <div class="akun-area">
        <div class="nama-user">
            <?= htmlspecialchars($_SESSION['username']); ?>
            <span class="label-role"><?= $_SESSION['role']; ?></span>
        </div>
        <a href="/si-kasir/modules/auth/logout.php" class="tombol-signout" onclick="return confirm('Ingin keluar sistem?')">Keluar</a>
    </div>
</nav>

<div class="halaman-utama">