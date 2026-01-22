<?php

session_start();               
require 'koneksi.php';         


if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
  header('Location: login.php'); exit;
}

$current = $_SESSION['AUTH_USER'];
$role = $current['lvl'];

include 'sidebar.php';         

$today = date('Y-m-d');       

if ($role === 'admin') {

    $stmt = $conn->prepare("SELECT SUM(total) AS total_harian FROM transaksi WHERE DATE(tanggal) = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $total_harian = $res['total_harian'] ?? 0;
    $stmt->close();
} else {
   
    $stmt = $conn->prepare("SELECT COUNT(*) AS jml_transaksi FROM transaksi WHERE DATE(tanggal) = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $jml_transaksi = $res['jml_transaksi'] ?? 0;
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>APK KASIR</title>
</head>

<body>
  <div class="d-flex justify-content-center align-items-center vh-100"
       style="background: url('assets/img/bg1.jpg') no-repeat center center; background-size: cover;">
       
    <div class="card text-center shadow-lg p-5 w-50" style="background: rgba(255, 255, 255, 0.6);">
      <div class="card-body">
        <?php if ($role === 'admin'): ?>
          <h5 class="card-title fs-3 mb-4">Pendapatan Hari Ini (<?= date("d-m-Y") ?>)</h5>
          <h1 class="display-3 fw-bold my-4">Rp <?= number_format($total_harian, 0, ',', '.') ?></h1>
          <a href="laporan.php?tanggal=<?= $today ?>" class="btn btn-lg btn-primary px-5 py-3">
            <i class="bi bi-journal-text"></i> Lihat Laporan
          </a>
        <?php else: ?>
          <h5 class="card-title fs-3 mb-4">Jumlah Transaksi Hari Ini (<?= date("d-m-Y") ?>)</h5>
          <h1 class="display-3 fw-bold my-4"><?= $jml_transaksi ?></h1>
          <a href="transaksi.php?tanggal=<?= $today ?>" class="btn btn-lg btn-primary px-5 py-3">
            <i class="bi bi-cart-check"></i> Transaksi
            </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php echo '</div>';?>
</body>
</html>
