<?php
$mysqli = new mysqli('localhost', 'root', '', 'db_tanisync');
$result = $mysqli->query("DESCRIBE chat_history");
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . ' (' . $row['Type'] . ')' . PHP_EOL;
}
