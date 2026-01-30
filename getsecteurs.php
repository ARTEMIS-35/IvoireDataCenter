<?php
require_once "db.php";
header("Content-Type: application/json");

try {
    $stmt = $pdo->query("SELECT id_secteur, nom_secteur FROM secteurs ORDER BY nom_secteur ASC");
    $secteurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "secteurs" => $secteurs
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur récupération secteurs"
    ]);
}
