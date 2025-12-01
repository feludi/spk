<?php
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="contoh_topsis.csv"');

$data = [
    ["Alternative","Price","Quality","DeliveryTime","AfterSales"],
    ["#weights","0.30","0.35","0.20","0.15"],
    ["#types","cost","benefit","cost","benefit"],
    ["Supplier A","250","8.5","5","7"],
    ["Supplier B","300","9.0","3","8"],
    ["Supplier C","200","7.0","6","6"],
    ["Supplier D","275","8.0","4","9"]
];

$output = fopen("php://output", "w");

// FIX untuk PHP 8.1+ → wajib menambahkan parameter $escape = '\\'
foreach ($data as $row) {
    fputcsv($output, $row, ',', '"', '\\');
}

fclose($output);
exit;
