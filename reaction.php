<?php
session_start();
require_once "db.php";
require_once "score.php";

header("Content-Type: application/json");

if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode(["success" => false, "message" => "Non connecté"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id_dataset   = $data["id_dataset"] ?? null;
$reaction     = $data["reaction"] ?? null;
$id_utilisateur = $_SESSION["id_utilisateur"];

if (!$id_dataset || !in_array($reaction, ["like", "dislike"])) {
    echo json_encode(["success" => false, "message" => "Données invalides"]);
    exit;
}

try {
    $pdo->beginTransaction();

    // 🔹 Vérifier réaction existante
    $check = $pdo->prepare("
        SELECT reaction 
        FROM dataset_reactions
        WHERE id_dataset = ? AND id_utilisateur = ?
    ");
    $check->execute([$id_dataset, $id_utilisateur]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        if ($existing['reaction'] !== $reaction) {
            $update = $pdo->prepare("
                UPDATE dataset_reactions
                SET reaction = ?
                WHERE id_dataset = ? AND id_utilisateur = ?
            ");
            $update->execute([$reaction, $id_dataset, $id_utilisateur]);
        }
    } else {
        $insert = $pdo->prepare("
            INSERT INTO dataset_reactions (id_dataset, id_utilisateur, reaction)
            VALUES (?, ?, ?)
        ");
        $insert->execute([$id_dataset, $id_utilisateur, $reaction]);
    }

    // 🔹 Comptage likes / dislikes
    $count = $pdo->prepare("
        SELECT
            SUM(reaction = 'like') AS likes,
            SUM(reaction = 'dislike') AS dislikes
        FROM dataset_reactions
        WHERE id_dataset = ?
    ");
    $count->execute([$id_dataset]);
    $stats = $count->fetch(PDO::FETCH_ASSOC);

    // 🔹 Recalcul du score fiabilité
    $nouveauScore = calculerScoreDataset($pdo, $id_dataset);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "likes" => (int)$stats['likes'],
        "dislikes" => (int)$stats['dislikes'],
        "score_fiabilite" => $nouveauScore
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur"
    ]);
}
