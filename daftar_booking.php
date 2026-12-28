<?php
require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id   = (int) ($_POST["id"] ?? 0);

    if ($id > 0 && $aksi === "hapus") {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM booking_meja WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($id > 0 && $aksi === "status") {
        $status = $_POST["status"] ?? "pending";
        $allowed = ["pending", "dikonfirmasi", "dibatalkan"];
        if (in_array($status, $allowed, true)) {
            $stmt = mysqli_prepare($koneksi, "UPDATE booking_meja SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $status, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: daftar_booking.php");
    exit;
}

$result = mysqli_query($koneksi, "SELECT * FROM booking_meja ORDER BY tanggal_booking DESC, jam_booking DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Daftar Booking - Kopi Kopag Pagi</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    .table-wrap { max-width: 1100px; margin: 7rem auto 3rem; padding: 0 4%; overflow-x: auto; }
    .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; gap: 1rem; flex-wrap: wrap; }
    .btn-back { padding: 0.7rem 1.2rem; background: var(--bg-primary); color: #fff; border-radius: 0.4rem; font-weight: 600; }
    table { width: 100%; border-collapse: collapse; background: #161616; border: 1px solid #513c28; }
    th, td { padding: 0.85rem; border-bottom: 1px solid #33261a; text-align: left; font-size: 1rem; }
    th { background: #231910; color: var(--bg-primary); }
    select, button { padding: 0.45rem 0.65rem; border-radius: 0.35rem; font-family: inherit; cursor: pointer; }
    select { background: #0b0b0b; color: #fff; border: 1px solid #513c28; }
    .btn-del { background: #991b1b; color: #fff; }
    .inline-form { display: inline-flex; gap: 0.4rem; align-items: center; }
  </style>
</head>
<body>
  <div class="table-wrap">
    <div class="top-bar">
      <h2>Daftar <span>Booking Meja</span></h2>
      <a href="index.php#booking" class="btn-back">+ Booking Baru</a>
    </div>

    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Nama</th>
          <th>No. HP</th>
          <th>Jadwal</th>
          <th>Orang</th>
          <th>Meja</th>
          <th>Catatan</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
          <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
              <td><?= $no++; ?></td>
              <td><?= htmlspecialchars($row["nama_pelanggan"], ENT_QUOTES, "UTF-8"); ?></td>
              <td><?= htmlspecialchars($row["no_hp"], ENT_QUOTES, "UTF-8"); ?></td>
              <td><?= htmlspecialchars($row["tanggal_booking"] . " " . substr($row["jam_booking"], 0, 5), ENT_QUOTES, "UTF-8"); ?></td>
              <td><?= (int) $row["jumlah_orang"]; ?></td>
              <td><?= htmlspecialchars($row["nomor_meja"], ENT_QUOTES, "UTF-8"); ?></td>
              <td><?= htmlspecialchars($row["catatan"] ?? "-", ENT_QUOTES, "UTF-8"); ?></td>
              <td>
                <form method="POST" class="inline-form">
                  <input type="hidden" name="id" value="<?= (int) $row["id"]; ?>" />
                  <input type="hidden" name="aksi" value="status" />
                  <select name="status" onchange="this.form.submit()">
                    <?php foreach (["pending", "dikonfirmasi", "dibatalkan"] as $st): ?>
                      <option value="<?= $st; ?>" <?= $row["status"] === $st ? "selected" : ""; ?>>
                        <?= ucfirst($st); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td>
                <form method="POST" class="inline-form" onsubmit="return confirm('Hapus booking ini?');">
                  <input type="hidden" name="id" value="<?= (int) $row["id"]; ?>" />
                  <input type="hidden" name="aksi" value="hapus" />
                  <button type="submit" class="btn-del">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="9" style="text-align:center;">Belum ada data booking.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</body>
</html>