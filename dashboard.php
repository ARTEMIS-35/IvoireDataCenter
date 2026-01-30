<?php
header('Content-Type: application/json');
session_start();
require_once 'db.php';

if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode([
        "success" => false,
        "message" => "Accès non autorisé"
    ]);
    exit;
}

$id_utilisateur = $_SESSION['id_utilisateur'];

try {
    /* Infos utilisateur */
    $stmtUser = $pdo->prepare(
        "SELECT nom, prenom, email, role, score_fiabilite, date_creation
         FROM utilisateurs
         WHERE id_utilisateur = :id"
    );
    $stmtUser->execute([':id' => $id_utilisateur]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    /* Total datasets */
    $stmtTotal = $pdo->prepare(
        "SELECT COUNT(*) FROM datasets WHERE id_utilisateur = :id"
    );
    $stmtTotal->execute([':id' => $id_utilisateur]);
    $totalDatasets = $stmtTotal->fetchColumn();

    /* Répartition par type */
    $stmtTypes = $pdo->prepare(
        "SELECT type_fichier, COUNT(*) as total
         FROM datasets
         WHERE id_utilisateur = :id
         GROUP BY type_fichier"
    );
    $stmtTypes->execute([':id' => $id_utilisateur]);
    $types = $stmtTypes->fetchAll(PDO::FETCH_ASSOC);

    /* Score moyen */
    $stmtScore = $pdo->prepare(
        "SELECT AVG(score_fiabilite) FROM datasets WHERE id_utilisateur = :id"
    );
    $stmtScore->execute([':id' => $id_utilisateur]);
    $scoreMoyen = round($stmtScore->fetchColumn(), 2);

    /* Datasets récents */
    $stmtRecent = $pdo->prepare(
        "SELECT id_dataset, titre, type_fichier, score_fiabilite, date_creation
         FROM datasets
         WHERE id_utilisateur = :id
         ORDER BY date_creation DESC
         LIMIT 5"
    );
    $stmtRecent->execute([':id' => $id_utilisateur]);
    $recents = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "user" => $user,
        "stats" => [
            "total_datasets" => (int)$totalDatasets,
            "score_moyen" => $scoreMoyen,
            "par_type" => $types
        ],
        "datasets_recents" => $recents
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur"
    ]);
}
