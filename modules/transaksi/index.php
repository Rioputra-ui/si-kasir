<?php
require_once '../../config/database.php';
require_once '../../includes/auth_helper.php';

// Proteksi akses
checkLogin();
checkRole('Kasir');

// --- INTEGRASI AJAX UNTUK TAMBAH KERANJANG (Anti Refresh / Halaman Baru) ---
if (isset($_POST['ajax_add_to_cart'])) {
    header('Content-Type: application/json');
    $id_produk = $_POST['id_produk'];
    $qty       = (int)$_POST['qty'];

    if ($qty <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Kuantitas harus lebih dari 0!']);
        exit;
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $stmt = $pdo->prepare("SELECT * FROM m_produk WHERE id_produk = ?");
    $stmt->execute([$id_produk]);
    $produk = $stmt->fetch();

    if (!$produk) {
        echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan di database!']);
        exit;
    }

    $qty_di_keranjang = isset($_SESSION['cart'][$id_produk]) ? $_SESSION['cart'][$id_produk]['qty'] : 0;
    $total_permintaan = $qty_di_keranjang + $qty;

    if ($produk['stok'] >= $total_permintaan) {
        if (isset($_SESSION['cart'][$id_produk])) {
            $_SESSION['cart'][$id_produk]['qty'] += $qty;
            $_SESSION['cart'][$id_produk]['subtotal'] = $_SESSION['cart'][$id_produk]['qty'] * $produk['harga_jual'];
        } else {
            $_SESSION['cart'][$id_produk] = [
                'id_produk'   => $produk['id_produk'],
                'nama_produk' => $produk['nama_produk'],
                'harga'       => $produk['harga_jual'],
                'qty'         => $qty,
                'subtotal'    => $qty * $produk['harga_jual']
            ];
        }
        echo json_encode(['status' => 'success', 'message' => 'Produk berhasil ditambahkan ke keranjang!']);
    } else {
        // PERUBAHAN DISINI: Nama barang dan jumlah stok asli dimunculkan secara dinamis
        echo json_encode([
            'status' => 'error', 
            'message' => "Stok " . htmlspecialchars($produk['nama_produk']) . " tidak mencukupi untuk transaksi ini. Sisa stok: " . $produk['stok']
        ]);
    }
    exit; // Stop script agar tidak me-render HTML di bawahnya saat request AJAX
}

// Logika hapus keranjang tetap normal
if (isset($_GET['clear'])) {
    unset($_SESSION['cart']);
    header("Location: index.php");
    exit();
}

$grand_total = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $grand_total += $item['subtotal'];
    }
}

$stmt = $pdo->query("SELECT * FROM m_produk WHERE stok > 0 ORDER BY nama_produk ASC");
$produk_list = $stmt->fetchAll();

require_once '../../includes/header.php';
?>

<!-- Menyisipkan SweetAlert2 CSS & JS via CDN untuk Pop-up yang Bagus -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    :root {
        --theme-primary: #6366f1;
        --theme-dark: #0f172a;
        --theme-text-muted: #64748b;
        --theme-bg-light: #f8fafc;
        --app-border: #e2e8f0;
    }

    .v-pos-workspace {
        max-width: 950px;
        margin: 40px auto;
        padding: 0 24px;
        font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        color: #334155;
    }

    .v-pos-topbar {
        border-bottom: 1px solid var(--app-border);
        padding-bottom: 20px;
        margin-bottom: 32px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
    }

    .v-section-box {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid var(--app-border);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02), 0 2px 4px -1px rgba(0,0,0,0.02);
        margin-bottom: 28px;
        overflow: hidden;
    }

    .v-section-head {
        background: var(--theme-bg-light);
        padding: 16px 24px;
        border-bottom: 1px solid var(--app-border);
        margin: 0;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.3px;
        color: var(--theme-dark);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .v-form-row {
        display: flex;
        gap: 20px;
        padding: 24px;
        align-items: flex-end;
    }

    .v-input-block { flex: 2; }
    .v-input-block.short-size { flex: 0.6; }

    .v-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--theme-text-muted);
        margin-bottom: 8px;
    }

    .v-control {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        font-size: 14px;
        font-weight: 500;
        box-sizing: border-box;
        transition: all 0.2s;
    }
    .v-control:focus {
        border-color: var(--theme-primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }

    .v-data-table { width: 100%; border-collapse: collapse; }
    .v-data-table th {
        background: #fff;
        padding: 14px 24px;
        font-size: 12px;
        font-weight: 600;
        color: var(--theme-text-muted);
        text-align: left;
        border-bottom: 2px solid var(--app-border);
    }
    .v-data-table td { padding: 16px 24px; border-bottom: 1px solid var(--app-border); font-size: 14px; }

    .v-summary-display {
        background: var(--theme-dark);
        color: #ffffff;
        padding: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .v-btn-primary {
        padding: 12px 24px;
        background: var(--theme-primary);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.2s;
    }
    .v-btn-primary:hover { background: #4f46e5; }

    .v-btn-submit {
        background: #10b981;
        color: white;
        border: none;
        padding: 14px 36px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 15px;
        cursor: pointer;
        transition: background 0.2s;
    }
    .v-btn-submit:hover { background: #059669; }
    .v-btn-submit:disabled { background: #e2e8f0; color: #94a3b8; cursor: not-allowed; }

    .v-amount-box { position: relative; flex: 1; }
    .v-amount-prefix {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        font-weight: 600;
        color: var(--theme-text-muted);
    }
    .v-amount-input { padding-left: 42px !important; font-size: 18px !important; font-weight: 600 !important; font-family: monospace; }
</style>

<div class="v-pos-workspace">
    
    <div class="v-pos-topbar">
        <div>
            <h2 style="margin:0; color: var(--theme-dark); font-size: 24px; font-weight: 700;">Terminal Transaksi Kasir</h2>
            <p style="margin:4px 0 0; color: var(--theme-text-muted); font-size:13px;">Manajemen Penjualan Retail & Komoditas</p>
        </div>
        <a href="../../index.php" style="font-size: 13px; color: var(--theme-dark); text-decoration: none; border: 1px solid var(--app-border); padding: 8px 16px; border-radius: 6px; background: #fff; font-weight: 500;">
            Kembali ke Dashboard
        </a>
    </div>

    <!-- FORM INPUT MENGGUNAKAN ID UNTUK HANDLER AJAX -->
    <div class="v-section-box">
        <div class="v-section-head">Entri Item Barang</div>
        <form id="formTambahKeranjang" class="v-form-row">
            <input type="hidden" name="ajax_add_to_cart" value="1">
            <div class="v-input-block">
                <span class="v-label">Silahkan Pilih Produk</span>
                <select name="id_produk" id="select_produk" required class="v-control">
                    <option value="">-- Cari item di gudang --</option>
                    <?php foreach ($produk_list as $p): ?>
                        <option value="<?= $p['id_produk']; ?>">
                            <?= htmlspecialchars($p['nama_produk']); ?> — [Rp <?= number_format($p['harga_jual'], 0, ',', '.'); ?>]
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="v-input-block short-size">
                <span class="v-label">Kuantitas</span>
                <input type="number" name="qty" id="input_qty" min="1" value="1" required class="v-control">
            </div>

            <button type="submit" class="v-btn-primary">
                + Tambah Ke keranjang
            </button>
        </form>
    </div>

    <div class="v-section-box">
        <div class="v-section-head">
            <span>Daftar Transaksi Saat Ini</span>
            <a href="?clear=true" onclick="return confirm('Kosongkan antrean belanja saat ini?')" style="color: #dc2626; text-decoration: none; font-size: 12px; font-weight: 600; background: #fef2f2; padding: 4px 12px; border-radius: 6px; border: 1px solid #fee2e2;">Kosongkan Keranjang</a>
        </div>

        <table class="v-data-table">
            <thead>
                <tr>
                    <th>Deskripsi Komoditas</th>
                    <th style="text-align: right; width: 150px;">Harga Satuan</th>
                    <th style="text-align: center; width: 90px;">Jumlah</th>
                    <th style="text-align: right; width: 160px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($_SESSION['cart'])): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 50px; color: var(--theme-text-muted);">
                            Belum ada rekam item belanja pada sesi ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($_SESSION['cart'] as $item): ?>
                    <tr>
                        <td style="font-weight: 600; color: var(--theme-dark);"><?= htmlspecialchars($item['nama_produk']); ?></td>
                        <td style="text-align: right; color: #475569; font-family: monospace;">Rp <?= number_format($item['harga'], 0, ',', '.'); ?></td>
                        <td style="text-align: center; font-weight: 600;"><?= $item['qty']; ?></td>
                        <td style="text-align: right; font-weight: 700; color: var(--theme-dark); font-family: monospace;">Rp <?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="v-summary-display">
            <span style="font-size: 13px; font-weight: 600; letter-spacing: 0.8px; opacity: 0.8;">JUMLAH HARGA KESELURUHAN</span>
            <span style="font-size: 26px; font-weight: 700; font-family: monospace;">Rp <?= number_format($grand_total, 0, ',', '.'); ?></span>
        </div>

        <div style="padding: 24px; background: #fdfdfd; border-top: 1px solid var(--app-border);">
            <form action="simpan.php" method="POST" onsubmit="return eksekusiCheckout(this);">
                <input type="hidden" name="grand_total" value="<?= $grand_total; ?>">
                <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px;">
                    <div class="v-amount-box">
                        <span class="v-label" style="color: var(--theme-dark);">Nominal Uang Tunai Pembeli</span>
                        <div style="position: relative; margin-top: 6px;">
                            <span class="v-amount-prefix">Rp</span>
                            <input type="number" name="uang_bayar" id="jumlah_tunai" min="<?= $grand_total; ?>" required 
                                   class="v-control v-amount-input" placeholder="0"
                                   <?= empty($_SESSION['cart']) ? 'disabled' : ''; ?>>
                        </div>
                    </div>
                    <div>
                        <button type="submit" name="proses_transaksi" id="v_btn_pay" class="v-btn-submit" <?= empty($_SESSION['cart']) ? 'disabled' : ''; ?>>
                            Konfirmasi Pembayaran
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // --- PROSES AJAX UNTUK ENTI ITEM BARANG ---
    document.getElementById('formTambahKeranjang').addEventListener('submit', function(e) {
        e.preventDefault(); 

        const formData = new FormData(this);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload(); 
                });
            } else {
                // Menampilkan SweetAlert berisi sisa stok dinamis
                Swal.fire({
                    icon: 'error',
                    title: 'Stok Tidak Cukup!',
                    text: data.message,
                    confirmButtonColor: '#6366f1'
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'Terjadi kesalahan sistem pengiriman data.',
            });
        });
    });

    // --- PROSES VALIDASI CHECKOUT (TETAP SAMA) ---
    let validasiProses = false;
    function eksekusiCheckout(formObj) {
        if (validasiProses) {
            alert("Aktivitas server sedang berjalan, mohon menunggu.");
            return false;
        }

        const nilaiTagihan = <?= $grand_total; ?>;
        const tunaiMasuk = document.getElementById('jumlah_tunai').value;

        if (parseFloat(tunaiMasuk) < nilaiTagihan) {
            alert("Jumlah pembayaran tunai tidak mencukupi nilai tagihan belanja.");
            return false;
        }

        if (confirm("Apakah Anda yakin ingin memproses transaksi ini? Data stok dan keuangan akan diperbarui secara permanen?")) {
            validasiProses = true;
            const targetBtn = document.getElementById('v_btn_pay');
            targetBtn.innerText = "MENYIMPAN...";
            targetBtn.style.opacity = "0.6";
            targetBtn.style.cursor = "not-allowed";
            return true;
        }
        return false;
    }
</script>

<?php require_once '../../includes/footer.php'; ?>