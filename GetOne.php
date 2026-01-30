<?php
session_start();
require_once "db.php";

header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);

$id_dataset = intval($data["id_dataset"] ?? 0);

if ($id_dataset <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "JSON invalide: " . json_last_error_msg()
    ]);
    exit;
}

$sql = "SELECT d.*, s.nom_secteur, u.nom AS auteur
        FROM datasets d
        JOIN secteurs s ON d.id_secteur = s.id_secteur
        JOIN utilisateurs u ON d.id_utilisateur = u.id_utilisateur
        WHERE d.id_dataset = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_dataset]);
$dataset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dataset) {
    echo json_encode([
        "success" => false,
        "message" => "Dataset introuvable"
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "dataset" => $dataset
]);
