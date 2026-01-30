<?php
require_once "db.php";
header("Content-Type: application/json");

try {

    // 1️⃣ Total utilisateurs
    $totalUsers = $pdo->query(
        "SELECT COUNT(*) FROM utilisateurs"
    )->fetchColumn();

    // 2️⃣ Total datasets
    $totalDatasets = $pdo->query(
        "SELECT COUNT(*) FROM datasets"
    )->fetchColumn();

    // 3️⃣ Total secteurs
    $totalSecteurs = $pdo->query(
        "SELECT COUNT(*) FROM secteurs"
    )->fetchColumn();

    // 4️⃣ Total téléchargements (si le champ existe)
    $stmt = $pdo->query(
        "SHOW COLUMNS FROM datasets LIKE 'nb_telechargements'"
    );
    $hasDownloadColumn = $stmt->rowCount() > 0;

    $totalTelechargements = 0;
    if ($hasDownloadColumn) {
        $totalTelechargements = $pdo->query(
            "SELECT SUM(nb_telechargements) FROM datasets"
        )->fetchColumn() ?? 0;
    }

    // 5️⃣ Datasets par secteur
    $stmt = $pdo->query("
        SELECT s.id_secteur, s.nom_secteur,s.icone,
               COUNT(d.id_dataset) AS total_datasets
        FROM secteurs s
        LEFT JOIN datasets d ON s.id_secteur = d.id_secteur
        GROUP BY s.id_secteur
    ");
    $datasetsParSecteur = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "stats_globales" => [
            "total_utilisateurs" => (int)$totalUsers,
            "total_datasets" => (int)$totalDatasets,
            "total_secteurs" => (int)$totalSecteurs,
            "total_telechargements" => (int)$totalTelechargements
        ],
        "datasets_par_secteur" => $datasetsParSecteur
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "debug" => $e->getMessage()
    ]);
}
