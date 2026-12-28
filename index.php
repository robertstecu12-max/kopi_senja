<?php
session_start();
require_once "koneksi.php";

// Ambil data menu dari tabel menus
$menus = [];
$queryMenus = mysqli_query($koneksi, "SELECT id, name, description AS `desc`, price, img FROM menus ORDER BY name ASC");
if ($queryMenus) {
    while ($row = mysqli_fetch_assoc($queryMenus)) {
        $row['price'] = (int) $row['price'];
        $menus[] = $row;
    }
}

// Data Kelompok
$kelompok = [
    ['nama' => 'Feren',       'npm' => '25120011', 'img' => ''],
    ['nama' => 'Agiyaka',     'npm' => '25120056', 'img' => ''],
    ['nama' => 'Ferdy Putra', 'npm' => '25120047', 'img' => ''],
    ['nama' => 'Robert',      'npm' => '25120017', 'img' => ''],
];

// Data Kontak
$kontak = [
    ['icon' => 'instagram', 'id' => 'instagram', 'label' => '@kopikopagpagi'],
    ['icon' => 'youtube',   'id' => 'youtube',   'label' => 'kopag channel'],
    ['icon' => 'facebook',  'id' => 'facebook',  'label' => '@kopikopagpagi'],
    ['icon' => 'coffee',    'id' => 'coffee',    'label' => 'kopikopagpagi'],
];

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$toast = $_SESSION['toast'] ?? '';
unset($_SESSION['toast']);

$receipt = $_SESSION['order_receipt'] ?? null;
unset($_SESSION['order_receipt']);

// Proses POST (Keranjang & Checkout ke Database)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // 1. Tambah ke keranjang
    if ($action === 'add') {
        $id = $_POST['id'] ?? '';
        foreach ($menus as $m) {
            if ($m['id'] === $id) {
                if (isset($_SESSION['cart'][$id])) {
                    $_SESSION['cart'][$id]['qty'] += 1;
                } else {
                    $_SESSION['cart'][$id] = [
                        'id'    => $m['id'],
                        'name'  => $m['name'],
                        'price' => $m['price'],
                        'img'   => $m['img'],
                        'qty'   => 1,
                    ];
                }
                $_SESSION['toast'] = "{$m['name']} ditambahkan ke keranjang!";
                break;
            }
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "#menu");
        exit;
    }

    // 2. Ubah jumlah (+ / -)
    if ($action === 'update') {
        $id    = $_POST['id'] ?? '';
        $delta = (int) ($_POST['delta'] ?? 0);
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['qty'] += $delta;
            if ($_SESSION['cart'][$id]['qty'] <= 0) {
                unset($_SESSION['cart'][$id]);
            }
        }
        $_SESSION['open_cart'] = true;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // 3. Hapus item
    if ($action === 'remove') {
        $id = $_POST['id'] ?? '';
        unset($_SESSION['cart'][$id]);
        $_SESSION['open_cart'] = true;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    // 4. Checkout -> simpan ke MySQL (tabel orders)
    if ($action === 'checkout' && !empty($_SESSION['cart'])) {
        $nama    = trim($_POST['buyer_name'] ?? '');
        $phone   = trim($_POST['buyer_phone'] ?? '');
        $tipe    = $_POST['order_type'] ?? 'Delivery';
        $alamat  = trim($_POST['buyer_address'] ?? '');
        $bayar   = $_POST['payment_method'] ?? 'QRIS';
        $catatan = trim($_POST['buyer_note'] ?? '');
        if ($catatan === '') {
            $catatan = '-';
        }
        if ($tipe === 'Takeaway') {
            $alamat = 'Takeaway di outlet';
        }

        $totalHarga = 0;
        $detailItems = [];
        foreach ($_SESSION['cart'] as $item) {
            $subtotal = (int) $item['price'] * (int) $item['qty'];
            $totalHarga += $subtotal;
            $detailItems[] = "{$item['name']} x{$item['qty']} (" . formatRupiah($subtotal) . ")";
        }

        $ringkasanDb = implode("; ", $detailItems);

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO orders (
                buyer_name, buyer_phone, order_type, buyer_address,
                payment_method, buyer_note, total_price, items_summary
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            $_SESSION['toast'] = "Gagal menyiapkan query pesanan: " . mysqli_error($koneksi);
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }

        mysqli_stmt_bind_param(
            $stmt,
            "ssssssis",
            $nama,
            $phone,
            $tipe,
            $alamat,
            $bayar,
            $catatan,
            $totalHarga,
            $ringkasanDb
        );

        if (mysqli_stmt_execute($stmt)) {
            $orderId = mysqli_insert_id($koneksi);
            $_SESSION['cart'] = [];
            $_SESSION['order_receipt'] = [
                'id'             => $orderId,
                'buyer_name'     => $nama,
                'order_type'     => $tipe,
                'buyer_address'  => $alamat,
                'payment_method' => $bayar,
                'total_price'    => $totalHarga,
                'items_summary'  => $ringkasanDb,
            ];
            $_SESSION['toast'] = "Pesanan #{$orderId} berhasil disimpan ke database!";
        } else {
            $_SESSION['toast'] = "Gagal menyimpan pesanan: " . mysqli_stmt_error($stmt);
        }

        mysqli_stmt_close($stmt);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

$totalItem  = 0;
$totalHarga = 0;
foreach ($_SESSION['cart'] as $item) {
    $totalItem  += $item['qty'];
    $totalHarga += $item['price'] * $item['qty'];
}

$openCart = !empty($_SESSION['open_cart']);
unset($_SESSION['open_cart']);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>GATE Day 2 - Kopi Kopag Pagi</title>

    <link rel="stylesheet" href="style.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
      rel="stylesheet"
    />
    <script src="https://unpkg.com/feather-icons"></script>
  </head>
  <body>
    <!-- Navbar mulai -->
    <nav class="navbar">
      <a href="#home" class="navbar-logo">kopi kopag <span>pagi</span></a>
      <div class="navbar-nav">
        <a href="#home">Home</a>
        <a href="#about">Tentang Kami</a>
        <a href="#menu">Menu</a>
        <a href="#contact">Kontak Kami</a>
      </div>
      <div class="navbar-extra">
        <a href="#" id="search"><i data-feather="search"></i></a>
        <a href="#" id="shopping-cart" class="cart-icon-wrap">
          <i data-feather="shopping-cart"></i>
          <span class="cart-badge" id="cart-count"><?= $totalItem ?></span>
        </a>
        <a href="#" id="hamburger-menu"><i data-feather="menu"></i></a>
      </div>
    </nav>
    <!-- Navbar akhir -->

    <!-- Overlay & Sidebar Keranjang Belanja -->
    <div class="cart-overlay <?= $openCart ? 'active' : '' ?>" id="cart-overlay"></div>
    <aside class="cart-drawer <?= $openCart ? 'active' : '' ?>" id="cart-drawer">
      <div class="cart-header">
        <h3>Keranjang <span>Belanja</span></h3>
        <button type="button" class="close-btn" id="close-cart" aria-label="Tutup keranjang">
          <i data-feather="x"></i>
        </button>
      </div>
      <div class="cart-items" id="cart-items">
        <?php if (empty($_SESSION['cart'])): ?>
          <p class="cart-empty">Keranjang masih kosong. Yuk pilih kopi favoritmu!</p>
        <?php else: ?>
          <?php foreach ($_SESSION['cart'] as $item): ?>
            <div class="cart-item">
              <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" />
              <div class="cart-item-info">
                <h4><?= htmlspecialchars($item['name']) ?></h4>
                <p><?= formatRupiah($item['price'] * $item['qty']) ?></p>
                <div class="qty-control">
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="update" />
                    <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>" />
                    <input type="hidden" name="delta" value="-1" />
                    <button type="submit" class="qty-btn">-</button>
                  </form>
                  <span><?= $item['qty'] ?></span>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="update" />
                    <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>" />
                    <input type="hidden" name="delta" value="1" />
                    <button type="submit" class="qty-btn">+</button>
                  </form>
                </div>
              </div>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="remove" />
                <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>" />
                <button type="submit" class="remove-btn" aria-label="Hapus">
                  <i data-feather="trash-2"></i>
                </button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="cart-footer">
        <div class="cart-total-row">
          <span>Total</span>
          <strong id="cart-total"><?= formatRupiah($totalHarga) ?></strong>
        </div>
        <button
          type="button"
          class="btn-checkout"
          id="btn-open-checkout"
          <?= empty($_SESSION['cart']) ? 'disabled' : '' ?>
        >
          Checkout Sekarang
        </button>
      </div>
    </aside>

    <!-- Modal Form Checkout -->
    <div class="modal-overlay" id="checkout-modal">
      <div class="modal-box">
        <div class="modal-header">
          <h3>Konfirmasi <span>Pesanan</span></h3>
          <button type="button" class="close-btn" id="close-modal" aria-label="Tutup checkout">
            <i data-feather="x"></i>
          </button>
        </div>

        <form id="checkout-form" method="POST">
          <input type="hidden" name="action" value="checkout" />

          <div class="order-summary-box" id="modal-order-summary">
            <strong>Ringkasan Pesanan:</strong><br />
            <?php foreach ($_SESSION['cart'] as $item): ?>
              • <?= htmlspecialchars($item['name']) ?> x<?= $item['qty'] ?> = <?= formatRupiah($item['price'] * $item['qty']) ?><br />
            <?php endforeach; ?>
            <strong>Total: <?= formatRupiah($totalHarga) ?></strong>
          </div>

          <div class="form-group">
            <label for="buyer-name">Nama Lengkap</label>
            <input type="text" id="buyer-name" name="buyer_name" required placeholder="Contoh: Budi Santoso" />
          </div>

          <div class="form-group">
            <label for="buyer-phone">Nomor WhatsApp</label>
            <input type="tel" id="buyer-phone" name="buyer_phone" required placeholder="Contoh: 081234567890" />
          </div>

          <div class="form-group">
            <label for="order-type">Tipe Pesanan</label>
            <select id="order-type" name="order_type">
              <option value="Delivery">Delivery (Antar ke Alamat)</option>
              <option value="Dine-in">Dine-in (Minum di Tempat)</option>
              <option value="Takeaway">Takeaway (Ambil Sendiri)</option>
            </select>
          </div>

          <div class="form-group" id="address-group">
            <label for="buyer-address" id="address-label">Alamat Pengiriman</label>
            <textarea id="buyer-address" name="buyer_address" rows="2" required placeholder="Masukkan alamat lengkap pengiriman..."></textarea>
          </div>

          <div class="form-group">
            <label for="payment-method">Metode Pembayaran</label>
            <select id="payment-method" name="payment_method">
              <option value="QRIS">QRIS</option>
              <option value="Transfer Bank">Transfer Bank</option>
              <option value="Tunai / COD">Tunai / COD</option>
            </select>
          </div>

          <div class="form-group">
            <label for="buyer-note">Catatan (Opsional)</label>
            <input type="text" id="buyer-note" name="buyer_note" placeholder="Contoh: less sugar, es dipisah" />
          </div>

          <button type="submit" class="btn-checkout">Simpan Pesanan</button>
        </form>
      </div>
    </div>

    <!-- Modal Nota Pesanan Tersimpan -->
    <?php if ($receipt): ?>
      <div class="modal-overlay active" id="receipt-modal">
        <div class="modal-box" style="padding: 1.5rem;">
          <div class="modal-header" style="padding: 0 0 1rem;">
            <h3>Pesanan <span>Tersimpan</span></h3>
            <button
              type="button"
              class="close-btn"
              onclick="document.getElementById('receipt-modal').classList.remove('active')"
              aria-label="Tutup nota"
            >
              <i data-feather="x"></i>
            </button>
          </div>
          <div class="order-summary-box">
            <strong>ID Pesanan:</strong> #<?= (int) $receipt['id'] ?><br />
            <strong>Nama:</strong> <?= htmlspecialchars($receipt['buyer_name']) ?><br />
            <strong>Tipe:</strong> <?= htmlspecialchars($receipt['order_type']) ?><br />
            <strong>Lokasi:</strong> <?= htmlspecialchars($receipt['buyer_address']) ?><br />
            <strong>Pembayaran:</strong> <?= htmlspecialchars($receipt['payment_method']) ?><br />
            <strong>Item:</strong> <?= htmlspecialchars($receipt['items_summary']) ?><br />
            <strong>Total:</strong> <?= formatRupiah($receipt['total_price']) ?>
          </div>
          <button
            type="button"
            class="btn-checkout"
            onclick="document.getElementById('receipt-modal').classList.remove('active')"
          >
            Selesai
          </button>
        </div>
      </div>
    <?php endif; ?>

    <!-- Notifikasi Toast -->
    <div class="toast <?= $toast !== '' ? 'show' : '' ?>" id="toast">
      <?= htmlspecialchars($toast) ?>
    </div>

    <!-- Hero Section mulai -->
    <section id="home" class="hero">
      <main class="content">
        <h1>Mari Kopag <span>Dahulu</span></h1>
        <p>Lorem ipsum dolor sit amet consectetur, adipisicing elit. Aut, eum?</p>
        <a href="#menu" class="cta" id="btn-beli-sekarang">Beli Sekarang</a>
      </main>
    </section>
    <!-- Hero Section akhir -->

    <!-- About Section mulai -->
    <section id="about" class="about">
      <h2><span>Tentang</span> Kami</h2>
      <div class="content">
        <img src="assets/foto/tentang.jpg" alt="Tentang Kopi Kopag Pagi" />
        <h3>Kenapa Memilih Kopi Kami</h3>
        <p>Lorem ipsum dolor sit amet consectetur adipisicing elit. Facere, dolores ducimus vero assumenda dicta labore porro reprehenderit iste, aspernatur nobis iure aut nulla, accusantium nihil ipsam consequatur! Quibusdam, repellendus molestias nostrum eum earum ex in accusamus aliquam dolore modi impedit voluptatibus rem magni maiores sunt natus.</p>
        <p>Lorem ipsum dolor sit amet consectetur, adipisicing elit. Tempora quidem molestiae eos similique. Eos aliquid blanditiis dicta quo saepe voluptatum nam enim, cum, ipsam quod sed nostrum nemo mollitia incidunt consectetur.</p>
      </div>
    </section>
    <!-- About Section akhir -->

    <!-- Menu Section mulai -->
    <section id="menu" class="menu">
      <h2><span>Menu</span> Kami</h2>
      <div class="menu-row">
        <?php foreach ($menus as $menu): ?>
          <div class="menu-card">
            <img src="<?= htmlspecialchars($menu['img']) ?>" alt="<?= htmlspecialchars($menu['name']) ?>" />
            <h3><?= htmlspecialchars($menu['name']) ?></h3>
            <p class="menu-desc"><?= htmlspecialchars($menu['desc']) ?></p>
            <p class="menu-price"><?= formatRupiah($menu['price']) ?></p>
            <form method="POST" style="width:100%;">
              <input type="hidden" name="action" value="add" />
              <input type="hidden" name="id" value="<?= htmlspecialchars($menu['id']) ?>" />
              <button type="submit" class="btn-add-cart">+ Tambah ke Keranjang</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <!-- Menu Section akhir -->

    <!-- Kontak mulai -->
    <section id="contact" class="kontak">
      <h2><span>Kontak</span> Kami</h2>
      <div class="icons">
        <?php foreach ($kontak as $k): ?>
          <a href="#" id="<?= htmlspecialchars($k['id']) ?>">
            <i data-feather="<?= htmlspecialchars($k['icon']) ?>"></i>
          </a>
          <p><?= htmlspecialchars($k['label']) ?></p>
        <?php endforeach; ?>
      </div>
    </section>
    <!-- Kontak akhir -->

    <!-- Kelompok kami awal -->
    <section class="kelompok">
      <h1><span>Kelompok</span> Kami</h1>
      <div class="kelompok-list">
        <?php foreach ($kelompok as $anggota): ?>
          <div class="biodata">
            <img src="<?= htmlspecialchars($anggota['img']) ?>" alt="<?= htmlspecialchars($anggota['nama']) ?>" />
            Nama : <?= htmlspecialchars($anggota['nama']) ?> <br />
            NPM : <?= htmlspecialchars($anggota['npm']) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <!-- Kelompok kami akhir -->

    <script>
      feather.replace();
    </script>
    <script src="script.js"></script>
  </body>
</html>