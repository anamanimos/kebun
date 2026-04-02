<?php
$mysqli = new mysqli('localhost', 'root', '', 'db_tanisync');
$tables = ['jurnal', 'pegawai', 'kebun', 'kegiatan', 'users'];
$out = "";
foreach($tables as $t) {
    $out .= "TABLE: $t\n";
    $res = $mysqli->query("DESCRIBE $t");
    while($row = $res->fetch_assoc()){
        $out .= implode(' | ', array_values($row)) . "\n";
    }
}
file_put_contents('output_tables.txt', $out);
