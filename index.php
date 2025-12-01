<?php
// index.php dashboard style
$current = 'index.php';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>TOPSIS - Beranda</title>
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
    <div class="topbar">
      <div class="fw-semibold">Dashboard Beranda</div>
    </div>
    <div class="main-scroll">
      <div class="row g-4">
        <div class="col-xl-8">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <h1 class="h4 mb-3">Sistem Pendukung Keputusan - TOPSIS</h1>
              <p class="text-muted mb-4">Gunakan metode TOPSIS untuk menentukan peringkat alternatif berdasarkan kriteria berbobot.</p>
              <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="input_manual.php" class="btn btn-primary">Input Data Manual</a>
                <a href="hasil.php" class="btn btn-outline-secondary">Lihat Hasil Tersimpan</a>
              </div>
              <hr>
              <h5 class="mb-2">Upload CSV</h5>
              <p class="small text-muted">Pastikan format sesuai contoh agar parsing otomatis bobot & tipe.</p>
              <div class="mb-2">
                <a href="download_contoh.php" class="btn btn-sm btn-outline-secondary">Contoh Format CSV</a>
              </div>
              <form action="proses.php" method="post" enctype="multipart/form-data" class="row gy-2 gx-3 align-items-center">
                <div class="col-sm-7 col-md-6 col-lg-5">
                  <input class="form-control" type="file" name="csvfile" accept=".csv" required>
                </div>
                <div class="col-auto">
                  <button type="submit" class="btn btn-success">Proses CSV</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <div class="col-xl-4">
          <div class="card shadow-sm h-100">
            <div class="card-body">
              <h6 class="text-uppercase small fw-bold">Langkah Cepat</h6>
              <ol class="small mb-0">
                <li>Siapkan kriteria + bobot.</li>
                <li>Isi alternatif secara manual atau unggah CSV.</li>
                <li>Proses dan simpan otomatis.</li>
                <li>Lihat hasil & peringkat di menu Hasil.</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>
