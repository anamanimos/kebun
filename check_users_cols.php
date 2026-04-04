<?php
$mysqli = new mysqli("localhost", "root", "", "db_tanisync");
if ($mysqli->connect_errno) {
    echo "CONNECT_ERROR\n";
    exit();
}
$res = $mysqli->query("DESCRIBE users");
if (!$res) {
    echo "TABLE_NOT_FOUND\n";
    exit();
}
while ($row = $res->fetch_assoc()) {
    echo $row['Field'] . "\n";
}
$mysqli->close();
?>
