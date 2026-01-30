<?php
require_once "db.php";
session_start();

header("Content-Type: application/json");

$id_user = $_SESSION['id_utilisateur'] ?? null;

try {
    $sql = "
        SELECT 
            d.id_dataset,
            d.titre,
            d.description,
            d.type_fichier,
            d.chemin_fichier,
            d.source,
            d.date_creation,
            d.derniere_mise_a_jour,
            d.score_fiabilite,
            d.nb_signalements,

            u.id_utilisateur,
            u.nom,
            u.prenom,

            s.id_secteur,
            s.nom_secteur,

            /* 👍 👎 total */
            SUM(CASE WHEN r.reaction = 'like' THEN 1 ELSE 0 END) AS nb_likes,
            SUM(CASE WHEN r.reaction = 'dislike' THEN 1 ELSE 0 END) AS nb_dislikes,

            /* 👍 👎 réaction de l'utilisateur connecté */
            ur.reaction AS user_reaction

        FROM datasets d
        JOIN utilisateurs u ON u.id_utilisateur = d.id_utilisateur
        JOIN secteurs s ON s.id_secteur = d.id_secteur

        LEFT JOIN dataset_reactions r 
            ON r.id_dataset = d.id_dataset

        LEFT JOIN dataset_reactions ur 
            ON ur.id_dataset = d.id_dataset 
            AND ur.id_utilisateur = :id_user

        GROUP BY d.id_dataset
        ORDER BY d.date_creation DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "id_user" => $id_user
    ]);

    $datasets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "total" => count($datasets),
        "datasets" => $datasets
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur"
    ]);
}
