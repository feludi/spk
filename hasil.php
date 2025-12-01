<?php
// hasil.php dashboard
require_once 'config.php';
function h($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
$current = 'hasil.php';
// fetch runs
$stmt = $pdo->query("SELECT id,name,created_at FROM runs ORDER BY created_at DESC");
$runs = $stmt->fetchAll();
if (isset($_GET['run_id'])) {
    $run_id = intval($_GET['run_id']);
    $stmt = $pdo->prepare("SELECT id,nama,bobot,tipe FROM kriteria WHERE run_id=:run_id");
    $stmt->execute([':run_id'=>$run_id]); $kriteria = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT id,nama FROM alternatif WHERE run_id=:run_id");
    $stmt->execute([':run_id'=>$run_id]); $alternatif = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT na.alternatif_id, k.nama as kriteria, na.nilai FROM nilai_alternatif na JOIN kriteria k ON na.kriteria_id = k.id WHERE na.run_id=:run_id ORDER BY na.alternatif_id, k.id");
    $stmt->execute([':run_id'=>$run_id]); $vals = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT h.rank_no, a.nama AS alt_name, h.score, h.d_pos, h.d_neg FROM hasil_topsis h JOIN alternatif a ON h.alternatif_id = a.id WHERE h.run_id=:run_id ORDER BY h.rank_no ASC");
    $stmt->execute([':run_id'=>$run_id]); $hasil = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hasil TOPSIS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="dashboard-wrapper">
  <aside class="sidebar">
    <div class="brand">SPK TOPSIS</div>
    <nav>
      <a href="index.php" class="<?= $current==='index.php'?'active':'' ?>">Beranda</a>
      <a href="input_manual.php" class="<?= $current==='input_manual.php'?'active':'' ?>">Input Manual</a>
      <a href="proses.php" class="<?= $current==='proses.php'?'active':'' ?>">Proses</a>
      <a href="hasil.php" class="<?= $current==='hasil.php'?'active':'' ?>">Hasil</a>
    </nav>
    <div class="footer">&copy; <?= date('Y') ?> TOPSIS</div>
  </aside>
  <div class="content-area">
    <div class="topbar"><div class="fw-semibold">Hasil TOPSIS</div></div>
    <div class="main-scroll">
      <div class="row g-4">
        <div class="col-lg-5">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <h6 class="fw-semibold mb-3">Histori</h6>
              <ul class="list-group list-group-flush">
                <?php foreach ($runs as $r): ?>
                  <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                    <div class="me-2">
                      <strong><?=h($r['name'])?></strong><br>
                      <small class="text-muted"><?=h($r['created_at'])?></small>
                    </div>
                    <a class="btn btn-sm btn-primary" href="hasil.php?run_id=<?=h($r['id'])?>">Lihat</a>
                  </li>
                <?php endforeach; ?>
                <?php if (count($runs)===0): ?><li class="list-group-item px-0">Belum ada Topsis tersimpan.</li><?php endif; ?>
              </ul>
            </div>
          </div>
        </div>
        <div class="col-lg-7">
          <?php if (isset($run_id) && $run_id): ?>
            <div class="card shadow-sm mb-4">
              <div class="card-body">
                <h6 class="fw-semibold">Detail Hasil</h6>
                <h6 class="mt-3">Kriteria</h6>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered">
                    <thead><tr><th>Nama</th><th>Bobot</th><th>Tipe</th></tr></thead>
                    <tbody>
                      <?php foreach ($kriteria as $k): ?>
                        <tr><td><?=h($k['nama'])?></td><td><?=h($k['bobot'])?></td><td><?=h($k['tipe'])?></td></tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <h6 class="mt-3">Alternatif & Nilai</h6>
                <div class="table-responsive">
                  <table class="table table-sm table-striped">
                    <thead><tr><th>Alternatif</th><?php foreach ($kriteria as $k): ?><th><?=h($k['nama'])?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                      <?php
                        $map = [];
                        foreach ($vals as $v) {
                          $aid = $v['alternatif_id']; $krit = $v['kriteria']; $val = $v['nilai'];
                          if (!isset($map[$aid])) $map[$aid] = [];
                          $map[$aid][$krit] = $val;
                        }
                        foreach ($alternatif as $a):
                      ?>
                        <tr>
                          <td><?=h($a['nama'])?></td>
                          <?php foreach ($kriteria as $k): ?>
                            <td><?=h($map[$a['id']][$k['nama']] ?? '')?></td>
                          <?php endforeach; ?>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <h6 class="mt-3">Hasil Peringkat</h6>
                <div class="table-responsive">
                  <table class="table table-sm">
                    <thead><tr><th>Rank</th><th>Alternative</th><th>Score</th><th>D+</th><th>D-</th></tr></thead>
                    <tbody>
                      <?php foreach ($hasil as $hrow): ?>
                        <tr>
                          <td><?=h($hrow['rank_no'])?></td>
                          <td><?=h($hrow['alt_name'])?></td>
                          <td><?=number_format($hrow['score'],6,'.','')?></td>
                          <td><?=number_format($hrow['d_pos'],6,'.','')?></td>
                          <td><?=number_format($hrow['d_neg'],6,'.','')?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <a href="hasil.php" class="btn btn-sm btn-outline-secondary">Kembali</a>
              </div>
            </div>
          <?php else: ?>
            <div class="card shadow-sm">
              <div class="card-body">
                <p class="mb-0">Pilih salah satu histori di sebelah kiri untuk melihat detail hasil perhitungan TOPSIS.</p>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
