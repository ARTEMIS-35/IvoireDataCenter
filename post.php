<?php
session_start();

require_once "db.php";
require_once "score.php";

header("Content-Type: application/json");

// 🔐 Vérification utilisateur connecté
if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode([
        "success" => false,
        "message" => "Non autorisé"
    ]);
    exit;
}

// 🚫 Méthode POST uniquement
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Méthode non autorisée"
    ]);
    exit;
}

try {
    $titre = $_POST["titre"] ?? "";
    $description = $_POST["description"] ?? "";
    $source = $_POST["source"] ?? "";
    $id_secteur = $_POST["id_secteur"] ?? "";
    $id_utilisateur = $_SESSION["id_utilisateur"];

    // ❗ Vérification champs obligatoires
    if (
        empty($titre) ||
        empty($source) ||
        empty($id_secteur) ||
        !isset($_FILES["fichier"])
    ) {
        echo json_encode([
            "success" => false,
            "message" => "Champs manquants"
        ]);
        exit;
    }

    // 📂 Fichier
    $fichier = $_FILES["fichier"];

    // 🔍 Extension réelle
    $extension = strtolower(pathinfo($fichier["name"], PATHINFO_EXTENSION));

    // 🛡️ Extensions autorisées
    $extensionsAutorisees = [
        "pdf", "doc", "docx", "xls", "xlsx", "csv", "txt",
        "jpg", "jpeg", "png", "gif", "bmp", "svg", "webp",
        "mp4", "avi", "mov", "mkv", "webm",
        "mp3", "wav", "ogg", "flac", "m4a",
        "zip", "rar", "7z"
    ];

    if (!in_array($extension, $extensionsAutorisees)) {
        echo json_encode([
            "success" => false,
            "message" => "Type de fichier non autorisé"
        ]);
        exit;
    }

    // ✅ type_fichier = extension
    $type_fichier = $extension;

    // 📁 Dossier upload
    $uploadDir = "uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // 📄 Nom fichier
    $nomFichier = uniqid("dataset_", true) . "." . $extension;
    $cheminFichier = $uploadDir . $nomFichier;

    // 📤 Upload
    if (!move_uploaded_file($fichier["tmp_name"], $cheminFichier)) {
        echo json_encode([
            "success" => false,
            "message" => "Échec lors de l’upload du fichier"
        ]);
        exit;
    }

    // 🧠 Insertion base
    $sql = "INSERT INTO datasets
        (titre, description, type_fichier, chemin_fichier, source, id_utilisateur, id_secteur)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $titre,
        $description,
        $type_fichier,
        $cheminFichier,
        $source,
        $id_utilisateur,
        $id_secteur
    ]);

    // ⭐ Score
    $id_dataset = $pdo->lastInsertId();
    $score = calculerScoreDataset($pdo, (int)$id_dataset);

    echo json_encode([
        "success" => true,
        "message" => "Dataset ajouté avec succès",
        "score_fiabilite" => $score,
        "type_fichier" => $type_fichier
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "debug" => $e->getMessage()
    ]);
}
