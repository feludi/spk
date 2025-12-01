<?php
// input_manual.php dashboard version
$current = 'input_manual.php';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Input Manual</title>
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
    <div class="topbar"><div class="fw-semibold">Input Manual</div></div>
    <div class="main-scroll">
      <div class="card shadow-sm mb-4">
        <div class="card-body">
          <h2 class="h5 mb-2">Input Data Manual</h2>
          <p class="text-muted mb-3">Isi kriteria, bobot, tipe, lalu tambahkan alternatif dan nilai. Format nilai alternatif: dipisah koma sesuai urutan kriteria.</p>
          <form action="proses.php" method="post" id="formManual" class="needs-validation" novalidate>
            <div class="mb-3">
              <label class="form-label">Nama (opsional)</label>
              <input type="text" name="run_name" class="form-control" placeholder="Contoh: Supplier - <?= date('Y-m-d') ?>">
            </div>
            <h5 class="mt-3">Kriteria</h5>
            <div id="kriteriaList">
              <div class="row g-2 align-items-center mb-2 kriteria-row">
                <div class="col-md-6">
                  <input name="kriteria[]" class="form-control" placeholder="Nama kriteria (mis. Price)" required>
                </div>
                <div class="col-md-3">
                  <input name="bobot[]" type="number" step="0.01" class="form-control" placeholder="Bobot (mis. 0.3)" required>
                </div>
                <div class="col-md-3">
                  <select name="tipe[]" class="form-select">
                    <option value="benefit">Benefit</option>
                    <option value="cost">Cost</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="mb-3">
              <button type="button" class="btn btn-sm btn-outline-primary" id="addKriteria">+ Tambah Kriteria</button>
            </div>
            <h5 class="mt-3">Alternatif</h5>
            <div id="alternatifList">
              <div class="row g-2 align-items-center mb-2 alt-row">
                <div class="col-md-4">
                  <input name="alternatif[]" class="form-control" placeholder="Nama alternatif (mis. Supplier A)" required>
                </div>
                <div class="col-md-8">
                  <input name="nilai_alt[]" class="form-control" placeholder="Nilai per kriteria dipisah koma (mis. 250,8.5,5)" required>
                </div>
              </div>
            </div>
            <div class="mb-3">
              <button type="button" class="btn btn-sm btn-outline-secondary" id="addAlt">+ Tambah Alternatif</button>
            </div>
            <div class="mt-3 d-flex gap-2">
              <button type="submit" class="btn btn-success">Proses</button>
              <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
document.getElementById('addKriteria').addEventListener('click', function(){
  const container = document.getElementById('kriteriaList');
  const node = document.createElement('div');
  node.className = 'row g-2 align-items-center mb-2 kriteria-row';
  node.innerHTML = `
    <div class="col-md-6"><input name="kriteria[]" class="form-control" placeholder="Nama kriteria" required></div>
    <div class="col-md-3"><input name="bobot[]" type="number" step="0.01" class="form-control" placeholder="Bobot" required></div>
    <div class="col-md-3"><select name="tipe[]" class="form-select"><option value="benefit">Benefit</option><option value="cost">Cost</option></select></div>
  `;
  container.appendChild(node);
});
document.getElementById('addAlt').addEventListener('click', function(){
  const container = document.getElementById('alternatifList');
  const node = document.createElement('div');
  node.className = 'row g-2 align-items-center mb-2 alt-row';
  node.innerHTML = `
    <div class="col-md-4"><input name="alternatif[]" class="form-control" placeholder="Nama alternatif" required></div>
    <div class="col-md-8"><input name="nilai_alt[]" class="form-control" placeholder="Nilai per kriteria (pisah koma)" required></div>
  `;
  container.appendChild(node);
});
</script>
</body>
</html>
