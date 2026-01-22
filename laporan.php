<?php

session_start();
require 'koneksi.php';


if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true)
  header('Location: login.php');


if ($_SESSION['AUTH_USER']['lvl'] !== 'admin') {
  echo "Akses ditolak.";
  exit;
}

include 'sidebar.php';


$from = $_GET['from'] ?? ''; 
$to   = $_GET['to'] ?? '';   

$where = "";   
$params = [];  
$types  = "";  


if ($from && $to) {
  $where = "WHERE DATE(t.tanggal) BETWEEN ? AND ?";
  $params = [$from, $to];
  $types = "ss";
} 

elseif ($from) {
  $where = "WHERE DATE(t.tanggal) >= ?";
  $params = [$from];
  $types = "s";
} 

elseif ($to) {
  $where = "WHERE DATE(t.tanggal) <= ?";
  $params = [$to];
  $types = "s";
}


$sql = "
    SELECT DATE(t.tanggal) as tanggal, SUM(t.total) as total_harian
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.pelanggan_id
    $where
    GROUP BY DATE(t.tanggal)
    ORDER BY DATE(t.tanggal) ASC
";


$stmt = $conn->prepare($sql);


if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();


$rekap = [];
$total_semua = 0;
while ($row = $result->fetch_assoc()) {
  $rekap[] = $row;
  $total_semua += $row['total_harian']; 
}
$stmt->close();
?>

<h3>Laporan & Rekap</h3>


<form method="get" class="row g-2 mb-3">
  <div class="col-md-3">
    <label>Dari Tanggal</label>
    <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
  </div>
  <div class="col-md-3">
    <label>Sampai Tanggal</label>
    <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
  </div>
  <div class="col-auto d-flex align-items-end">
    <button type="submit" class="btn btn-primary me-2">
      <i class="bi bi-funnel"></i> Filter
    </button>
    <a href="laporan.php" class="btn btn-secondary">
      <i class="bi bi-arrow-repeat"></i> Reset
    </a>
  </div>
</form>


<div class="alert alert-info">
  Total penjualan <?= $from ?: 'awal' ?> sampai <?= $to ?: 'hari ini' ?>:
  <strong>Rp <?= number_format($total_semua, 0, ',', '.') ?></strong>
</div>

<?php if (empty($rekap)): ?>

  <div class="alert alert-secondary">
    Tidak ada transaksi pada rentang tanggal ini.
  </div>
<?php else: ?>
 
  <table class="table table-bordered table-striped">
    <thead class="table-dark">
      <tr>
        <th>Tanggal</th>
        <th>Total Harian</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rekap as $r): ?>
        <tr>
         
          <td><?= date("d-m-Y", strtotime($r['tanggal'])) ?></td>
          <td>Rp <?= number_format($r['total_harian'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
