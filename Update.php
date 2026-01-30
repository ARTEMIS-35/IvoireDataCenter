<?php
session_start();
require_once "db.php";
header("Content-Type: application/json");

if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode(["success" => false, "message" => "Non autorisé"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id_dataset   = intval($data['id_dataset'] ?? 0);
$titre        = trim($data['titre'] ?? "");
$description  = trim($data['description'] ?? "");
$source       = trim($data['source'] ?? "");
$id_secteur   = intval($data['id_secteur'] ?? 0);
$id_user      = $_SESSION['id_utilisateur'];

if ($id_dataset <= 0 || empty($titre) || $id_secteur <= 0) {
    echo json_encode(["success" => false, "message" => "Données invalides"]);
    exit;
}

/* 🔐 Vérifier que le dataset appartient à l'utilisateur */
$check = $pdo->prepare(
    "SELECT id_dataset FROM datasets WHERE id_dataset = ? AND id_utilisateur = ?"
);
$check->execute([$id_dataset, $id_user]);

if (!$check->fetch()) {
    echo json_encode(["success" => false, "message" => "Accès refusé"]);
    exit;
}

/* ✏️ Mise à jour */
$sql = "UPDATE datasets 
        SET titre = ?, description = ?, source = ?, id_secteur = ?
        WHERE id_dataset = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$titre, $description, $source, $id_secteur, $id_dataset]);

echo json_encode([
    "success" => true,
    "message" => "Dataset modifié avec succès"
]);
