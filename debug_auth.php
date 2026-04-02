<?php
define('BASEPATH', 'debug');
require_once 'application/config/database.php';
$db_config = $db['default'];

$mysqli = new mysqli($db_config['hostname'], $db_config['username'], $db_config['password'], $db_config['database']);

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

$res = $mysqli->query("SELECT * FROM users WHERE username = 'superadmin'");
$user = $res->fetch_assoc();

header('Content-Type: application/json');
if (!$user) {
    echo json_encode(['error' => 'User superadmin not found']);
} else {
    $test_pass = 'password';
    $is_valid = password_verify($test_pass, $user['password']);
    echo json_encode([
        'username' => $user['username'],
        'hash_in_db' => $user['password'],
        'hash_length' => strlen($user['password']),
        'verifying_with' => $test_pass,
        'is_valid' => $is_valid,
        'php_version' => PHP_VERSION
    ], JSON_PRETTY_PRINT);
}
