<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['LOGGED_IN']) || $_SESSION['LOGGED_IN'] !== true) {
  header('Location: login.php'); exit;
}


$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';


$where = "";
if ($from && $to) {
  $where = "WHERE DATE(t.tanggal) BETWEEN '$from' AND '$to'";
} elseif ($from) {
  $where = "WHERE DATE(t.tanggal) >= '$from'";
} elseif ($to) {
  $where = "WHERE DATE(t.tanggal) <= '$to'";
}


$sql = "SELECT t.transaksi_id, t.tanggal, t.total, 
               u.username, p.nama_pelanggan
        FROM transaksi t
        JOIN users u ON t.users_id = u.users_id
        LEFT JOIN pelanggan p ON t.pelanggan_id = p.pelanggan_id
        $where
        ORDER BY t.transaksi_id DESC";
$result = mysqli_query($conn, $sql);

include 'sidebar.php';
?>

<h3 class="mb-3">Riwayat Transaksi</h3>


<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="row g-2">
      <div class="col-md-4">
        <label>Dari Tanggal</label>
        <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from) ?>">
      </div>
      <div class="col-md-4">
        <label>Sampai Tanggal</label>
        <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to) ?>">
      </div>
      <div class="col-md-4 d-flex align-items-end">
        <button type="submit" class="btn btn-primary me-2"><i class="bi bi-funnel"></i> Filter</button>
        <a href="transaksi_history.php" class="btn btn-secondary"><i class="bi bi-arrow-repeat"></i> Reset</a>
      </div>
    </form>
  </div>
</div>

<?php if (mysqli_num_rows($result) === 0): ?>

  <div class="alert alert-info">Belum ada transaksi pada rentang tanggal ini.</div>
<?php else: ?>

  <div class="table-responsive">
    <table class="table table-bordered table-hover table-striped align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Tanggal</th>
          <th>Kasir</th>
          <th>Pelanggan</th>
          <th>Detail</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($t = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td><?= $t['transaksi_id'] ?></td>
            <td><?= date("d-m-Y H:i", strtotime($t['tanggal'])) ?></td>
            <td><?= htmlspecialchars($t['username']) ?></td>
            <td><?= $t['nama_pelanggan'] ?? 'Umum' ?></td>
            <td>

              <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detailModal<?= $t['transaksi_id'] ?>">
                <i class="bi bi-eye"></i> Detail
              </button>
            </td>
            <td><strong>Rp <?= number_format($t['total'], 0, ',', '.') ?></strong></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>


  <?php

  mysqli_data_seek($result, 0);

  while ($t = mysqli_fetch_assoc($result)):

    $qDetail = "SELECT d.qty, d.subtotal, b.nama_barang, b.harga 
                FROM detail_transaksi d
                JOIN barang b ON d.barang_id = b.barang_id
                WHERE d.transaksi_id = ?";
    $stmt = mysqli_prepare($conn, $qDetail);
    mysqli_stmt_bind_param($stmt, "i", $t['transaksi_id']);
    mysqli_stmt_execute($stmt);
    $resDetail = mysqli_stmt_get_result($stmt);
  ?>
    <div class="modal fade" id="detailModal<?= $t['transaksi_id'] ?>" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Detail Transaksi #<?= $t['transaksi_id'] ?></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <p>
              <strong>Tanggal:</strong> <?= date("d-m-Y H:i", strtotime($t['tanggal'])) ?><br>
              <strong>Kasir:</strong> <?= htmlspecialchars($t['username']) ?><br>
              <strong>Pelanggan:</strong> <?= $t['nama_pelanggan'] ?? '-' ?>
            </p>

            <div class="table-responsive">
              <table class="table table-sm table-bordered">
                <thead class="table-light">
                  <tr>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $totalItem = 0; while ($d = mysqli_fetch_assoc($resDetail)): 
                    $totalItem += $d['qty']; ?>
                    <tr>
                      <td><?= htmlspecialchars($d['nama_barang']) ?></td>
                      <td><?= $d['qty'] ?></td>
                      <td>Rp <?= number_format($d['harga'],0,',','.') ?></td>
                      <td>Rp <?= number_format($d['subtotal'],0,',','.') ?></td>
                    </tr>
                  <?php endwhile; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="4" class="text-end"><strong>Total Item: <?= $totalItem ?></strong></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
          <div class="modal-footer">
            <strong>Total Transaksi: Rp <?= number_format($t['total'],0,',','.') ?></strong>
          </div>
        </div>
      </div>
    </div>
  <?php endwhile; ?>
<?php endif; ?>
