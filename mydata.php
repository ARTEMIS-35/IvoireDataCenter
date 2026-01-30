<?php
session_start();
require_once "db.php";

header("Content-Type: application/json");

// 🔐 Vérification connexion
if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode([
        "success" => false,
        "message" => "Non autorisé"
    ]);
    exit;
}

$id_user = $_SESSION['id_utilisateur'];

$sql = "
    SELECT 
        d.id_dataset,
        d.titre,
        d.date_creation,
        d.score_fiabilite,
        d.type_fichier,
        s.nom_secteur
    FROM datasets d
    JOIN secteurs s ON d.id_secteur = s.id_secteur
    WHERE d.id_utilisateur = ?
    ORDER BY d.date_creation DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id_user]);

echo json_encode([
    "success" => true,
    "datasets" => $stmt->fetchAll(PDO::FETCH_ASSOC)
]);
