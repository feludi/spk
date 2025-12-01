<?php
// proses.php
session_start();
require_once 'config.php'; // menghasilkan $pdo

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function float_eq($a,$b,$eps=1e-9){ return abs($a-$b) < $eps; }
function parse_values_string($s){
    $s = trim($s);
    $parts = preg_split('/[;,]+/', $s);
    $out = [];
    foreach ($parts as $p) {
        $p = trim(str_replace(',', '.', $p));
        if ($p === '') continue;
        if (!is_numeric($p)) return null;
        $out[] = floatval($p);
    }
    return $out;
}

// read csv option a
function read_csv($tmpfile){
    $f = fopen($tmpfile, 'r');
    if (!$f) return ['error'=>'Tidak dapat membuka file'];
    $rows = [];
    while (($row = fgetcsv($f, 0, ',', '"', '\\')) !== false) {
        if (count($rows) === 0 && isset($row[0])) $row[0] = preg_replace('/^\xEF\xBB\xBF/','',$row[0]);
        $row = array_map(function($c){ return $c===null? '': trim($c); }, $row);
        $allEmpty = true; foreach ($row as $cell) if ($cell !== ''){ $allEmpty=false; break; }
        if (!$allEmpty) $rows[] = $row;
    }
    fclose($f);
    if (count($rows) < 2) return ['error'=>'CSV minimal header + 1 baris.'];
    $header = $rows[0];
    $criteria = array_slice($header,1);
    if (count($criteria) === 0) return ['error'=>'Header harus berisi minimal 1 kriteria.'];
    $weights=[]; $types=[]; $alternatives=[];
    for ($i=1;$i<count($rows);$i++){
        $first = strtolower($rows[$i][0] ?? '');
        if ($first === '#weights') {
            for ($j=1;$j<count($header);$j++){
                $k = $header[$j]; $val = str_replace(',','.', $rows[$i][$j] ?? '');
                $weights[$k] = is_numeric($val) ? floatval($val) : 0.0;
            }
            continue;
        }
        if ($first === '#types') {
            for ($j=1;$j<count($header);$j++){
                $k = $header[$j]; $val = strtolower(trim($rows[$i][$j] ?? ''));
                $types[$k] = ($val==='cost') ? 'cost' : (($val==='benefit') ? 'benefit' : '');
            }
            continue;
        }
        $name = $rows[$i][0] ?? '';
        if ($name === '' || $name[0] === '#') continue;
        $vals = [];
        for ($j=1;$j<count($header);$j++){
            $cell = str_replace(',','.', $rows[$i][$j] ?? '');
            $vals[$header[$j]] = is_numeric($cell) ? floatval($cell) : null;
        }
        $alternatives[] = ['name'=>$name,'values'=>$vals];
    }
    return ['header'=>$header,'criteria'=>$criteria,'weights'=>$weights,'types'=>$types,'alternatives'=>$alternatives];
}

// TOPSIS compute (same algorithm)
function compute_topsis($criteria,$alternatives,$weights,$types,&$messages=[]){
    $m = count($alternatives); $n = count($criteria);
    if ($m===0) return ['error'=>'Tidak ada alternatif.'];
    $X = array_fill(0,$m,array_fill(0,$n,0.0));
    for ($i=0;$i<$m;$i++){
        for ($j=0;$j<$n;$j++){
            $c = $criteria[$j];
            $v = $alternatives[$i]['values'][$c] ?? null;
            if (!is_numeric($v)) return ['error'=>"Nilai non-numerik atau kosong untuk alternatif {$alternatives[$i]['name']}, kriteria {$c}."];
            $X[$i][$j] = floatval($v);
        }
    }
    // normalize weights
    $warr = []; $sumw=0.0;
    foreach ($criteria as $c){
        $v = isset($weights[$c]) ? floatval($weights[$c]) : 0.0;
        if ($v < 0) return ['error'=>"Bobot {$c} negatif."];
        $warr[] = $v; $sumw += $v;
    }
    if ($sumw <= 0) return ['error'=>'Jumlah bobot harus > 0.'];
    for ($j=0;$j<$n;$j++) $warr[$j] = $warr[$j] / $sumw;

    // types validate
    foreach($criteria as $c){
        $t = $types[$c] ?? '';
        if ($t !== 'benefit' && $t !== 'cost') return ['error'=>"Tipe kriteria {$c} harus 'benefit' atau 'cost'."];
    }

    // normalization
    $norm = array_fill(0,$n,0.0);
    for ($j=0;$j<$n;$j++){
        $s = 0.0; for ($i=0;$i<$m;$i++) $s += $X[$i][$j]*$X[$i][$j];
        $norm[$j] = sqrt($s);
        if (float_eq($norm[$j],0.0)) { $norm[$j] = 1.0; $messages[] = "Peringatan: kriteria '{$criteria[$j]}' variansi 0."; }
    }
    $Xn = array_fill(0,$m,array_fill(0,$n,0.0));
    for ($i=0;$i<$m;$i++) for ($j=0;$j<$n;$j++) $Xn[$i][$j] = $X[$i][$j] / $norm[$j];

    // V
    $V = array_fill(0,$m,array_fill(0,$n,0.0));
    for ($i=0;$i<$m;$i++) for ($j=0;$j<$n;$j++) $V[$i][$j] = $Xn[$i][$j] * $warr[$j];

    // ideal
    $ideal_best = array_fill(0,$n,0.0); $ideal_worst = array_fill(0,$n,0.0);
    for ($j=0;$j<$n;$j++){
        $col=[]; for ($i=0;$i<$m;$i++) $col[] = $V[$i][$j];
        if ($types[$criteria[$j]] === 'benefit') { $ideal_best[$j] = max($col); $ideal_worst[$j] = min($col); }
        else { $ideal_best[$j] = min($col); $ideal_worst[$j] = max($col); }
    }

    // distances
    $d_pos = array_fill(0,$m,0.0); $d_neg = array_fill(0,$m,0.0);
    for ($i=0;$i<$m;$i++){
        $spos=0.0; $sneg=0.0;
        for ($j=0;$j<$n;$j++){ $spos += pow($V[$i][$j] - $ideal_best[$j], 2); $sneg += pow($V[$i][$j] - $ideal_worst[$j], 2); }
        $d_pos[$i] = sqrt($spos); $d_neg[$i] = sqrt($sneg);
    }

    $scores = array_fill(0,$m,0.0);
    for ($i=0;$i<$m;$i++){
        $den = $d_pos[$i] + $d_neg[$i];
        $scores[$i] = float_eq($den,0.0) ? 0.0 : ($d_neg[$i] / $den);
    }

    $result=[];
    for ($i=0;$i<$m;$i++) $result[] = ['Alternative'=>$alternatives[$i]['name'],'Score'=>$scores[$i],'D_pos'=>$d_pos[$i],'D_neg'=>$d_neg[$i]];
    usort($result, function($a,$b){ if ($a['Score']==$b['Score']) return 0; return ($a['Score']>$b['Score'])?-1:1; });
    for ($i=0;$i<count($result);$i++) $result[$i]['Rank'] = $i+1;

    return ['X'=>$X,'Xn'=>$Xn,'V'=>$V,'weights_normalized'=>$warr,'ideal_best'=>$ideal_best,'ideal_worst'=>$ideal_worst,'d_pos'=>$d_pos,'d_neg'=>$d_neg,'scores'=>$scores,'result'=>$result];
}

// ----- Start handling request -----
$errors = []; $messages = [];
$debug = null; $final_result = null; $input_summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $run_name = trim($_POST['run_name'] ?? '');
    if ($run_name === '') $run_name = 'Run '.date('Y-m-d H:i:s');

    $is_manual = isset($_POST['kriteria']) && is_array($_POST['kriteria']);
    $is_upload = isset($_FILES['csvfile']) && $_FILES['csvfile']['error'] === UPLOAD_ERR_OK;

    if (!$is_manual && !$is_upload) {
        $errors[] = "Tidak ada input ditemukan.";
    } else {
        if ($is_manual) {
            // parse manual
            $kriteria_raw = $_POST['kriteria'];
            $bobot_raw = $_POST['bobot'];
            $tipe_raw = $_POST['tipe'];
            $alt_names = $_POST['alternatif'] ?? [];
            $alt_vals = $_POST['nilai_alt'] ?? [];

            $criteria = [];
            foreach ($kriteria_raw as $c) { $c = trim($c); if ($c !== '') $criteria[] = $c; }
            if (count($criteria) === 0) $errors[] = "Harap isi minimal 1 kriteria.";

            $weights = []; $types = [];
            foreach ($criteria as $idx => $c) {
                $w = isset($bobot_raw[$idx]) ? str_replace(',','.', trim($bobot_raw[$idx])) : '0';
                $weights[$c] = is_numeric($w) ? floatval($w) : 0.0;
                $t = isset($tipe_raw[$idx]) ? strtolower(trim($tipe_raw[$idx])) : 'benefit';
                $types[$c] = ($t === 'cost') ? 'cost' : 'benefit';
            }

            $alternatives = [];
            for ($i=0;$i<count($alt_names);$i++){
                $name = trim($alt_names[$i]);
                if ($name === '') continue;
                $vals = parse_values_string($alt_vals[$i] ?? '');
                if ($vals === null) { $errors[] = "Format nilai untuk alternatif '{$name}' tidak valid."; break; }
                if (count($vals) !== count($criteria)) { $errors[] = "Jumlah nilai untuk '{$name}' tidak sesuai jumlah kriteria."; break; }
                $assoc=[]; foreach($criteria as $j=>$c) $assoc[$c] = $vals[$j];
                $alternatives[]=['name'=>$name,'values'=>$assoc];
            }

            if (count($alternatives) === 0) $errors[] = "Harap masukkan minimal 1 alternatif.";

            if (empty($errors)) {
                $input_summary = ['criteria'=>$criteria,'weights'=>$weights,'types'=>$types,'alternatives'=>$alternatives, 'run_name'=>$run_name];
                $res = compute_topsis($criteria,$alternatives,$weights,$types,$messages);
                if (isset($res['error'])) $errors[] = $res['error'];
                else { $debug = $res; $final_result = $res['result']; }
            }
        } else {
            // upload CSV
            $tmp = $_FILES['csvfile']['tmp_name'];
            $parsed = read_csv($tmp);
            if (isset($parsed['error'])) $errors[] = $parsed['error'];
            else {
                $criteria = $parsed['criteria']; $weights = $parsed['weights']; $types = $parsed['types']; $alternatives = $parsed['alternatives'];
                $missing_weights = (count($weights) !== count($criteria));
                $missing_types = (count($types) !== count($criteria));
                if ($missing_weights || $missing_types) {
                    // store parsed in session and redirect user to fill manual weights/types
                    $_SESSION['pending_parsed'] = $parsed;
                    header('Location: proses.php?need_fill=1');
                    exit;
                } else {
                    $input_summary = ['criteria'=>$criteria,'weights'=>$weights,'types'=>$types,'alternatives'=>$alternatives, 'run_name'=>$run_name];
                    $res = compute_topsis($criteria,$alternatives,$weights,$types,$messages);
                    if (isset($res['error'])) $errors[] = $res['error'];
                    else { $debug = $res; $final_result = $res['result']; }
                }
            }
        }
    }

    // If computed and no errors: save to DB
    if ($final_result !== null && empty($errors)) {
        try {
            $pdo->beginTransaction();
            // insert run
            $stmt = $pdo->prepare("INSERT INTO runs (name) VALUES (:name)");
            $stmt->execute([':name'=>$input_summary['run_name'] ?? $run_name]);
            $run_id = $pdo->lastInsertId();

            // insert kriteria
            $kriteria_id_map = [];
            $stmtInsK = $pdo->prepare("INSERT INTO kriteria (run_id,nama,bobot,tipe) VALUES (:run_id,:nama,:bobot,:tipe)");
            foreach ($input_summary['criteria'] as $c) {
                $b = $input_summary['weights'][$c];
                $t = $input_summary['types'][$c];
                $stmtInsK->execute([':run_id'=>$run_id,':nama'=>$c,':bobot'=>$b,':tipe'=>$t]);
                $kriteria_id_map[$c] = $pdo->lastInsertId();
            }

            // insert alternatif and nilai_alternatif
            $stmtInsA = $pdo->prepare("INSERT INTO alternatif (run_id,nama) VALUES (:run_id,:nama)");
            $stmtInsV = $pdo->prepare("INSERT INTO nilai_alternatif (run_id,alternatif_id,kriteria_id,nilai) VALUES (:run_id,:alt_id,:krit_id,:nilai)");
            foreach ($input_summary['alternatives'] as $alt) {
                $stmtInsA->execute([':run_id'=>$run_id,':nama'=>$alt['name']]);
                $alt_id = $pdo->lastInsertId();
                foreach ($input_summary['criteria'] as $c) {
                    $krit_id = $kriteria_id_map[$c];
                    $val = $alt['values'][$c];
                    $stmtInsV->execute([':run_id'=>$run_id,':alt_id'=>$alt_id,':krit_id'=>$krit_id,':nilai'=>$val]);
                }
            }

            // insert hasil_topsis
            $stmtInsH = $pdo->prepare("INSERT INTO hasil_topsis (run_id,alternatif_id,score,d_pos,d_neg,rank_no) VALUES (:run_id,:alt_id,:score,:dpos,:dneg,:rank)");
            // we need to map result alternatives to inserted alternatif_id (by name)
            $stmtGetAlt = $pdo->prepare("SELECT id FROM alternatif WHERE run_id=:run_id AND nama=:nama LIMIT 1");
            foreach ($final_result as $r) {
                $stmtGetAlt->execute([':run_id'=>$run_id,':nama'=>$r['Alternative']]);
                $row = $stmtGetAlt->fetch();
                $alt_id = $row ? $row['id'] : null;
                if ($alt_id !== null) {
                    $stmtInsH->execute([':run_id'=>$run_id,':alt_id'=>$alt_id,':score'=>$r['Score'],':dpos'=>$r['D_pos'],':dneg'=>$r['D_neg'],':rank'=>$r['Rank']]);
                }
            }

            $pdo->commit();
            $messages[] = "Hasil berhasil disimpan ke database (run id = $run_id).";
            // store run_id in session to show link
            $_SESSION['last_run_id'] = $run_id;
        } catch (Exception $ex) {
            $pdo->rollBack();
            $errors[] = "Gagal menyimpan ke DB: " . $ex->getMessage();
        }
    }
}

// handle pending parsed fill when user visited proses.php?need_fill=1
if (isset($_GET['need_fill']) && isset($_SESSION['pending_parsed'])) {
    $parsed = $_SESSION['pending_parsed'];
    // show manual fill form below in HTML
}

// Prepare CSV download content if final_result exists
if (isset($final_result) && is_array($final_result)) {
    $out = fopen('php://memory','w+');
    fputcsv($out, ['Rank','Alternative','Score','D_pos','D_neg'], ',', '"', '\\');

foreach ($final_result as $r) {
    fputcsv(
        $out,
        [
            $r['Rank'],
            $r['Alternative'],
            number_format($r['Score'],6,'.',''),
            number_format($r['D_pos'],6,'.',''),
            number_format($r['D_neg'],6,'.','')
        ],
        ',',
        '"',
        '\\'
    );
}
    rewind($out); $_SESSION['topsis_csv'] = stream_get_contents($out); fclose($out);
}

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Proses TOPSIS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php $current='proses.php'; ?>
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
    <div class="topbar d-flex justify-content-between align-items-center">
      <div class="fw-semibold">Proses TOPSIS</div>
      <div class="d-flex gap-2">
        <a href="hasil.php" class="btn btn-sm btn-outline-primary">Lihat Semua Hasil</a>
      </div>
    </div>
    <div class="main-scroll">

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <strong>Error:</strong>
    <ul>
      <?php foreach ($errors as $e): ?><li><?=h($e)?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if (isset($_GET['need_fill']) && isset($_SESSION['pending_parsed'])):
    $parsed = $_SESSION['pending_parsed'];
?>
  <div class="card mb-3">
    <div class="card-body">
      <h5 class="card-title">CSV Anda tidak memiliki baris <code>#weights</code> atau/ dan <code>#types</code></h5>
      <p class="small text-muted">Silakan isi bobot & tipe untuk setiap kriteria di bawah, lalu klik "Isi & Proses".</p>
      <form method="post">
        <input type="hidden" name="run_name" value="Run <?=date('Y-m-d H:i:s')?>">
        <table class="table">
          <thead><tr><th>Kriteria</th><th>Bobot</th><th>Tipe</th></tr></thead>
          <tbody>
            <?php foreach ($parsed['criteria'] as $c): ?>
              <tr>
                <td><?=h($c)?></td>
                <td><input name="manual_weight[<?=h($c)?>]" class="form-control" required></td>
                <td>
                  <select name="manual_type[<?=h($c)?>]" class="form-select">
                    <option value="benefit">benefit</option>
                    <option value="cost">cost</option>
                  </select>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="mt-2">
          <button type="submit" name="fill_missing" class="btn btn-success">Isi & Proses</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if (isset($final_result) && $final_result): ?>
  <?php if (!empty($messages)): ?>
    <div class="alert alert-info">
      <?php foreach ($messages as $m) echo '<div>'.h($m).'</div>'; ?>
    </div>
  <?php endif; ?>

  <div class="card mb-3">
    <div class="card-body">
      <h5>Ringkasan Input</h5>
      <div class="row">
        <div class="col-md-6">
          <h6>Kriteria</h6>
          <table class="table table-sm">
            <thead><tr><th>Nama</th><th>Bobot (input)</th><th>Tipe</th></tr></thead>
            <tbody>
              <?php foreach ($input_summary['criteria'] as $c): ?>
              <tr>
                <td><?=h($c)?></td>
                <td><?=h($input_summary['weights'][$c])?></td>
                <td><?=h($input_summary['types'][$c])?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="col-md-6">
          <h6>Alternatif</h6>
          <table class="table table-sm">
            <thead><tr><th>Nama</th><th>Nilai</th></tr></thead>
            <tbody>
              <?php foreach ($input_summary['alternatives'] as $alt): ?>
                <tr>
                  <td><?=h($alt['name'])?></td>
                  <td class="small">
                    <?php
                      $vals=[];
                      foreach ($input_summary['criteria'] as $c) $vals[] = number_format($alt['values'][$c],6,'.','');
                      echo implode(', ',$vals);
                    ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="mt-2">
        <?php if (isset($_SESSION['topsis_csv'])): ?>
          <a href="proses.php?download=1" class="btn btn-sm btn-outline-secondary">Unduh Hasil CSV</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <h5>Matriks Normalisasi (Xn)</h5>
      <table class="table table-sm table-bordered">
        <thead><tr><th>Alternative</th><?php foreach ($input_summary['criteria'] as $c) echo '<th>'.h($c).'</th>'; ?></tr></thead>
        <tbody>
          <?php foreach ($debug['Xn'] as $i=>$row): ?>
            <tr><td><?=h($input_summary['alternatives'][$i]['name'])?></td>
              <?php foreach ($row as $v) echo '<td>'.number_format($v,6,'.','').'</td>'; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <h5>Matriks Terbobot (V)</h5>
      <table class="table table-sm table-bordered">
        <thead><tr><th>Alternative</th><?php foreach ($input_summary['criteria'] as $c) echo '<th>'.h($c).'</th>'; ?></tr></thead>
        <tbody>
          <?php foreach ($debug['V'] as $i=>$row): ?>
            <tr><td><?=h($input_summary['alternatives'][$i]['name'])?></td>
              <?php foreach ($row as $v) echo '<td>'.number_format($v,6,'.','').'</td>'; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <h6>Ideal Best & Worst</h6>
      <table class="table table-sm">
        <thead><tr><th>Kriteria</th><th>Tipe</th><th>Ideal Best</th><th>Ideal Worst</th></tr></thead>
        <tbody>
          <?php foreach ($input_summary['criteria'] as $j=>$c): ?>
            <tr>
              <td><?=h($c)?></td>
              <td><?=h($input_summary['types'][$c])?></td>
              <td><?=number_format($debug['ideal_best'][$j],6,'.','')?></td>
              <td><?=number_format($debug['ideal_worst'][$j],6,'.','')?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>

  <div class="card mb-5">
    <div class="card-body">
      <h5>Hasil & Peringkat</h5>
      <table class="table table-sm table-striped">
        <thead><tr><th>Rank</th><th>Alternative</th><th>Score</th><th>D+</th><th>D-</th></tr></thead>
        <tbody>
          <?php foreach ($final_result as $r): ?>
            <tr>
              <td><?=h($r['Rank'])?></td>
              <td><?=h($r['Alternative'])?></td>
              <td><?=number_format($r['Score'],6,'.','')?></td>
              <td><?=number_format($r['D_pos'],6,'.','')?></td>
              <td><?=number_format($r['D_neg'],6,'.','')?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php endif; ?>

<?php
// download CSV
if (isset($_GET['download']) && $_GET['download'] == '1' && isset($_SESSION['topsis_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="topsis_result.csv"');
    echo $_SESSION['topsis_csv'];
    exit;
}
?>

    </div><!-- /.main-scroll -->
  </div><!-- /.content-area -->
</div><!-- /.dashboard-wrapper -->
</body>
</html>
