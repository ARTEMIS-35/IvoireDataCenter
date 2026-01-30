<?php
require_once "db.php";
header("Content-Type: application/json");

$stmt = $pdo->query("SHOW COLUMNS FROM datasets LIKE 'type_fichier'");
$column = $stmt->fetch(PDO::FETCH_ASSOC);

preg_match("/^enum\((.*)\)$/", $column['Type'], $matches);
$enumValues = str_getcsv($matches[1], ',', "'");

echo json_encode([
    "success" => true,
    "types" => $enumValues
]);
