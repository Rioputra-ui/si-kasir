<?php
require_once 'config/database.php';
require_once 'includes/auth_helper.php';

checkLogin(); 

require_once 'includes/header.php';
?>

<style>
    /* ASYMMETRIC SYSTEM DESIGNS */
    :root {
        --panel-dark: #1e293b;
        --panel-emerald: #0284c7; /* Switch tone to Ocean Blue for fresher vibes */
        --panel-border: #e2e8f0;
        --panel-bg: #ffffff;
    }

    .split-dash-wrapper {
        margin-top: 30px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: #334155;
    }

    /* New Structure: Split Header Row */
    .split-header-area {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 35px;
    }

    .identity-block {
        flex: 2;
        background: var(--panel-bg);
        padding: 30px;
        border-radius: 16px;
        border: 1px solid var(--panel-border);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.01);
    }

    .widget-clock-block {
        flex: 1;
        min-width: 250px;
        background: var(--panel-dark);
        color: white;
        padding: 30px;
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
    }

    /* ALTERNATIVE KASIR LAYOUT: 2-COLUMN SIDEBAR SYSTEM */
    .pos-workspace-split {
        display: flex;
        gap: 30px;
        flex-wrap: wrap;
    }

    .pos-sidebar-control {
        flex: 1;
        min-width: 320px;
        background: var(--panel-bg);
        padding: 35px 25px;
        border-radius: 20px;
        border: 1px solid var(--panel-border);
        height: fit-content;
    }

    .pos-main-feed {
        flex: 2;
        min-width: 450px;
        background: var(--panel-bg);
        padding: 40px;
        border-radius: 20px;
        border: 1px solid var(--panel-border);
        text-align: center;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.02);
    }

    /* ALTERNATIVE ADMIN LAYOUT: ROW LIST PATTERN (NOT CARDS) */
    .admin-row-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .admin-strip-item {
        background: var(--panel-bg);
        border: 1px solid var(--panel-border);
        border-radius: 16px;
        padding: 25px 35px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 30px;
        transition: all 0.3s ease;
    }

    .admin-strip-item:hover {
        border-color: #cbd5e1;
        transform: translateX(5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.02);
    }

    .strip-icon {
        font-size: 32px;
        background: #f8fafc;
        width: 65px;
        height: 65px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
    }

    .strip-content {
        flex: 1;
    }

    .btn-flat-action {
        padding: 12px 28px;
        background: var(--panel-dark);
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 700;
        font-size: 13px;
        white-space: nowrap;
        transition: opacity 0.2s;
    }
    .btn-flat-action:hover {
        opacity: 0.9;
    }

    .btn-pos-start {
        display: inline-block;
        padding: 18px 50px;
        background: #0284c7;
        color: white;
        text-decoration: none;
        border-radius: 12px;
        font-weight: 700;
        font-size: 16px;
        margin-top: 20px;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);
    }
</style>

<div class="split-dash-wrapper">
    
    <!-- HEADER BARU (TERPISAH MENJADI DUA BLOK BESAR) -->
    <div class="split-header-area">
        <div class="identity-block">
            <span style="font-size: 12px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px;">Sistem Otentikasi</span>
            <h2 style="margin: 5px 0 0; font-size: 24px; color: var(--panel-dark); font-weight: 800;">
                Selamat datang Rio : <?= htmlspecialchars($_SESSION['username']); ?>
            </h2>
            <p style="margin: 6px 0 0; color: #64748b; font-size: 14px;">
                Anda masuk sebagai otoritas tingkat <strong style="color: #0284c7;">[<?= $_SESSION['role']; ?>]</strong>
            </p>
        </div>
        
        <div class="widget-clock-block">
            <span style="font-size: 11px; font-weight: 700; opacity: 0.7; letter-spacing: 1px; text-transform: uppercase;">Runtime Engine</span>
            <div id="clock-txt-engine" style="font-size: 20px; font-weight: 700; font-family: monospace; margin: 4px 0;">00:00:00</div>
            <span style="font-size: 12px; opacity: 0.6;"><?= date('d M Y'); ?></span>
        </div>
    </div>

    <!-- TATA LETAK UTAMA BERDASARKAN HAK AKSES -->
    <?php if ($_SESSION['role'] === 'Admin'): ?>
        <!-- TAMPILAN ADMIN BARU: MODEL STRIP LISTING (Bukan Kotak Grid Lagi) -->
        <div class="admin-row-list">
            
            <div class="admin-strip-item" style="border-left: 5px solid #64748b;">
                <div class="strip-icon">📦</div>
                <div class="strip-content">
                    <h4 style="margin: 0 0 4px; font-size: 18px; font-weight: 700; color: var(--panel-dark);">Manajemen Data Komoditas</h4>
                    <p style="margin: 0; font-size: 13.5px; color: #64748b; line-height: 1.5;">Pusat kendali suplai barang, penyesuaian harga jual, dan deteksi dini ambang batas minimum stok produk gudang.</p>
                </div>
                <a href="modules/produk/index.php" class="btn-flat-action">Buka Inventori</a>
            </div>

            <div class="admin-strip-item" style="border-left: 5px solid #0284c7;">
                <div class="strip-icon">📊</div>
                <div class="strip-content">
                    <h4 style="margin: 0 0 4px; font-size: 18px; font-weight: 700; color: var(--panel-dark);">Rekapitulasi Keuangan Omzet</h4>
                    <p style="margin: 0; font-size: 13.5px; color: #64748b; line-height: 1.5;">Halaman kalkulasi neraca laba-rugi operasional toko, peninjauan omzet grafik mingguan, serta ekspor laporan kasir.</p>
                </div>
                <a href="modules/laporan/penjualan.php" class="btn-flat-action" style="background: #0284c7;">Buka Laporan</a>
            </div>

            <div class="admin-strip-item" style="border-left: 5px solid #d97706;">
                <div class="strip-icon">🔄</div>
                <div class="strip-content">
                    <h4 style="margin: 0 0 4px; font-size: 18px; font-weight: 700; color: var(--panel-dark);">Histori Mutasi & Audit Korporasi</h4>
                    <p style="margin: 0; font-size: 13.5px; color: #64748b; line-height: 1.5;">Pelacakan alur fisik pergerakan stok masuk dan keluar secara mendetail untuk menjamin transparansi data ritel.</p>
                </div>
                <a href="modules/laporan/riwayat_stok.php" class="btn-flat-action" style="background: #d97706;">Audit Logistik</a>
            </div>

        </div>
    <?php endif; ?>

    <?php if ($_SESSION['role'] === 'Kasir'): ?>
        <!-- TAMPILAN KASIR BARU: SPLIT SIDEBAR HUB (Sangat Berbeda) -->
        <div class="pos-workspace-split">
            
            <div class="pos-sidebar-control">
                <h4 style="margin: 0 0 10px; font-size: 16px; font-weight: 700;">Briefing Kasir Hari Ini</h4>
                <p style="font-size: 13px; color: #64748b; line-height: 1.6; margin: 0 0 15px;">
                    Pastikan perangkat pencetak struk kertas (printer thermal) telah terhubung dengan baik sebelum memulai shift penjualan.
                </p>
                <div style="background: #f8fafc; padding: 12px 15px; border-radius: 8px; font-size: 12px; color: #475569; font-weight: 600;">
                    Status Stasiun POS: <span style="color: #16a34a;">● Siap Melayani</span>
                </div>
            </div>

            <div class="pos-main-feed">
                <div style="font-size: 55px; margin-bottom: 15px;">🖥️</div>
                <h3 style="margin: 0 0 10px; font-size: 24px; font-weight: 800; color: var(--panel-dark);">Antarmuka Meja Kasir</h3>
                <p style="margin: 0 auto 25px; font-size: 14px; color: #64748b; max-width: 450px; line-height: 1.6;">
                    Gunakan terminal kasir digital terpadu untuk melakukan input transaksi belanja pelanggan secara seketika (*real-time*).
                </p>
                <a href="modules/transaksi/index.php" class="btn-pos-start">
                    Mulai Sesi Transaksi
                </a>
            </div>

        </div>
    <?php endif; ?>

    <!-- FOOTER SIGNATURE -->
    <div style="margin-top: 100px; padding: 35px 0; border-top: 1px dashed #cbd5e1; text-align: left; color: #94a3b8; font-size: 12px; display: flex; justify-content: space-between; align-items: center;">
        <span>Arsitektur Dasbor Ritel Terintegrasi</span>
        <span style="color: #64748b;">Pengembang: <strong>Rio putra pramono</strong> &copy; <?= date('Y'); ?></span>
    </div>
</div>

<script>
    function clockRenderPipeline() {
        const dateObj = new Date();
        const hrs = String(dateObj.getHours()).padStart(2, '0');
        const mnts = String(dateObj.getMinutes()).padStart(2, '0');
        const scnds = String(dateObj.getSeconds()).padStart(2, '0');
        
        document.getElementById('clock-txt-engine').innerText = `${hrs}:${mnts}:${scnds} WIB`;
    }
    setInterval(clockRenderPipeline, 1000);
    clockRenderPipeline();
</script>

<?php require_once 'includes/footer.php'; ?>