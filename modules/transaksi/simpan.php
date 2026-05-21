<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// Proteksi akses
checkLogin();
checkRole('Kasir');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_transaksi'])) {
    
    // 1. Validasi Awal: Pastikan keranjang tidak kosong
    if (empty($_SESSION['cart'])) {
        echo "<script>alert('Keranjang masih kosong!'); window.location.href='index.php';</script>";
        exit();
    }

    $uang_bayar  = (float)$_POST['uang_bayar'];
    $grand_total = (float)$_POST['grand_total'];

    // 2. Validasi Nominal Pembayaran
    if ($uang_bayar < $grand_total) {
        echo "<script>alert('Uang bayar kurang!'); window.location.href='index.php';</script>";
        exit();
    }

    try {
        // Pembuatan Nomor Nota unik berdasarkan waktu
        $nomor_nota = "PJN-" . date('YmdHis');
        $id_user    = $_SESSION['id_user'];

        /**
         * 3. PROTEKSI DATA INTEGRITY
         * Cek apakah nomor nota ini sudah ada di database untuk mencegah Double Submit.
         */
        $cek_nota = $pdo->prepare("SELECT COUNT(*) FROM t_penjualan WHERE nomor_nota = ?");
        $cek_nota->execute([$nomor_nota]);
        if ($cek_nota->fetchColumn() > 0) {
            echo "<script>alert('Sistem mendeteksi Double Submit. Transaksi ini sudah diproses sebelumnya.'); window.location.href='index.php';</script>";
            exit();
        }

        // 4. MEMULAI TRANSAKSI ATOMIK
        $pdo->beginTransaction();

        // A. Simpan Header Penjualan
        $stmt_header = $pdo->prepare("INSERT INTO t_penjualan (nomor_nota, tgl_transaksi, total_bayar, id_user) VALUES (?, NOW(), ?, ?)");
        $stmt_header->execute([$nomor_nota, $grand_total, $id_user]);
        $id_penjualan = $pdo->lastInsertId();

        // B. Proses Detail Barang & Update Stok
        foreach ($_SESSION['cart'] as $item) {
            $cek_stok = $pdo->prepare("SELECT stok, nama_produk FROM m_produk WHERE id_produk = ? FOR UPDATE");
            $cek_stok->execute([$item['id_produk']]);
            $p = $cek_stok->fetch();

            if ($p['stok'] < $item['qty']) {
                throw new Exception("Stok produk [" . $p['nama_produk'] . "] tidak mencukupi.");
            }

            // Simpan Detail Transaksi
            $stmt_detail = $pdo->prepare("INSERT INTO t_penjualan_detail (id_penjualan, id_produk, qty, subtotal) VALUES (?, ?, ?, ?)");
            $stmt_detail->execute([$id_penjualan, $item['id_produk'], $item['qty'], $item['subtotal']]);

            // Update Stok Master
            $stmt_update = $pdo->prepare("UPDATE m_produk SET stok = stok - ? WHERE id_produk = ?");
            $stmt_update->execute([$item['qty'], $item['id_produk']]);

            // C. Audit Trail: Catat ke Log Mutasi Stok
            $stmt_log = $pdo->prepare("INSERT INTO t_log_stok (id_produk, jumlah, tipe, keterangan) VALUES (?, ?, 'Keluar', ?)");
            $stmt_log->execute([$item['id_produk'], $item['qty'], "Penjualan Nota $nomor_nota"]);
        }

        $pdo->commit();
        $kembalian = $uang_bayar - $grand_total;
        
        // Kosongkan keranjang belanja kasir
        unset($_SESSION['cart']);

        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Struk Pembayaran #<?= $nomor_nota ?></title>
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
            <style>
                :root {
                    --receipt-success: #27ae60;
                    --receipt-dark: #2d3436;
                    --receipt-blue: #0984e3;
                    --receipt-bg: #f4f7f6;
                    --receipt-border: #f1f2f6;
                }

                body { 
                    font-family: 'Inter', sans-serif; 
                    background: var(--receipt-bg); 
                    display: flex; 
                    justify-content: center; 
                    align-items: center; 
                    min-height: 100vh; 
                    margin: 0; 
                    color: var(--receipt-dark);
                }

                .receipt-card { 
                    background: white; 
                    padding: 40px; 
                    border-radius: 28px; 
                    text-align: center; 
                    box-shadow: 0 25px 60px rgba(0,0,0,0.06); 
                    width: 100%; 
                    max-width: 400px; 
                    border-top: 12px solid var(--receipt-success);
                    box-sizing: border-box;
                    animation: slideUp 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
                }

                @keyframes slideUp {
                    from { transform: translateY(20px); opacity: 0; }
                    to { transform: translateY(0); opacity: 1; }
                }

                .icon-success {
                    width: 75px; 
                    height: 75px; 
                    background: #e8f5e9; 
                    color: var(--receipt-success);
                    border-radius: 50%; 
                    display: flex; 
                    align-items: center; 
                    justify-content: center;
                    margin: 0 auto 20px; 
                    border: 2px solid #c8e6c9;
                }

                /* Pengaturan khusus agar warna background lingkaran ceklis ikut tercetak di PDF */
                @media print {
                    .icon-success {
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                }

                h2 { margin: 0 0 6px 0; font-weight: 800; font-size: 24px; letter-spacing: -0.5px; }
                .sub-status { color: #b2bec3; font-size: 14px; font-weight: 500; display: block; }

                /* Efek Potongan Kertas Kasir (Teared Paper Visual Effect) */
                .divider { border-top: 2px dashed #d1d9e6; margin: 25px 0; position: relative; }
                .divider::before, .divider::after {
                    content: ''; 
                    width: 20px; 
                    height: 20px; 
                    background: var(--receipt-bg);
                    position: absolute; 
                    top: -11px; 
                    border-radius: 50%;
                }
                .divider::before { left: -51px; }
                .divider::after { right: -51px; }

                .info-table { width: 100%; margin-bottom: 5px; }
                .info-row { 
                    display: flex; 
                    justify-content: space-between; 
                    padding: 10px 0; 
                    font-size: 14px; 
                    border-bottom: 1px dashed #f1f2f6;
                }
                .info-row:last-child { border-bottom: none; }
                .info-label { color: #636e72; font-weight: 600; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
                .info-value { color: var(--receipt-dark); font-weight: 700; font-family: 'JetBrains Mono', monospace; }

                /* Kotak Fokus Finansial Kembalian */
                .change-box {
                    background: #f8fbfd; 
                    padding: 22px; 
                    border-radius: 18px; 
                    margin: 25px 0; 
                    border: 2px solid #e3f2fd;
                }
                .change-label { font-size: 11px; color: #91d5ff; text-transform: uppercase; font-weight: 800; letter-spacing: 1.5px; }
                .change-amount { font-size: 30px; color: var(--receipt-blue); font-weight: 900; margin-top: 6px; letter-spacing: -0.5px; }

                /* Buttons & Actions Styling */
                .btn-back {
                    display: block; 
                    width: 100%; 
                    box-sizing: border-box; 
                    padding: 16px; 
                    background: var(--receipt-dark); 
                    color: white; 
                    text-decoration: none;
                    border-radius: 14px; 
                    font-weight: 800; 
                    font-size: 15px; 
                    transition: all 0.2s ease;
                    margin-bottom: 15px;
                    box-shadow: 0 4px 12px rgba(45, 52, 54, 0.15);
                }
                .btn-back:hover { background: #000; transform: translateY(-2px); }

                .btn-print {
                    background: none; 
                    border: none; 
                    color: var(--receipt-blue); 
                    font-family: inherit; 
                    font-weight: 700; 
                    font-size: 13px;
                    cursor: pointer; 
                    text-decoration: underline; 
                    opacity: 0.85;
                    transition: 0.2s;
                    padding: 5px;
                }
                .btn-print:hover { opacity: 1; letter-spacing: 0.2px; }

                /* CSS ATURAN OPTIMASI PENCETAKAN THERMAL (MEDIA PRINT) */
                @media print {
                    .no-print { display: none !important; }
                    body { background: white; background-image: none; }
                    .receipt-card { box-shadow: none; border: none; padding: 0; width: 100%; max-width: 100%; }
                    .divider::before, .divider::after { display: none; }
                    .change-box { background: transparent; border: 1px solid #000; }
                    .change-amount { color: #000; }
                }
            </style>
        </head>
        <body>
            <div class="receipt-card">
                <!-- PERBAIKAN: Menghapus kelas 'no-print' dan mengganti teks ✓ dengan SVG aman -->
                <div class="icon-success">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <h2>Transaksi Berhasil</h2>
                <span class="sub-status">Laporan Keuangan Telah Diperbarui</span>
                
                <div class="divider"></div>
                
                <div class="info-table">
                    <div class="info-row">
                        <span class="info-label">No. Nota</span>
                        <span class="info-value" style="color: var(--receipt-blue);"><?= $nomor_nota; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Tagihan</span>
                        <span class="info-value">Rp <?= number_format($grand_total, 0, ',', '.'); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Tunai Dibayar</span>
                        <span class="info-value">Rp <?= number_format($uang_bayar, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <div class="change-box">
                    <div class="change-label">Uang Kembali (Cash)</div>
                    <div class="change-amount">Rp <?= number_format($kembalian, 0, ',', '.'); ?></div>
                </div>

                <div class="divider"></div>
                
                <p style="font-size: 12px; color: #b2bec3; line-height: 1.6; margin-bottom: 30px; font-weight: 500;">
                    Terima kasih telah berbelanja!<br>
                    <strong>Toko Maju Jaya - Rio putra</strong>
                </p>

                <div class="no-print">
                    <a href="index.php" class="btn-back">Buat Transaksi Baru</a>
                    <button class="btn-print" onclick="window.print()">Cetak Struk Pembayaran</button>
                </div>
            </div>
        </body>
        </html>
        <?php

    } catch (Exception $e) {
        if ($pdo->inTransaction()) { 
            $pdo->rollBack(); 
        }
        echo "<script>alert('Gagal: " . $e->getMessage() . "'); window.location.href='index.php';</script>";
    }
} else {
    header("Location: index.php");
    exit();
}
?>