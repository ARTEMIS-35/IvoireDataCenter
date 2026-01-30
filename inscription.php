<?php
header('Content-Type: application/json');
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Données invalides"]);
    exit;
}

$nom = $data['nom'];
$prenom = $data['prenom'];
$email = $data['email'];
$mot_de_passe = password_hash($data['mot_de_passe'], PASSWORD_BCRYPT);

try {
    $stmt = $pdo->prepare(
        "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe)
         VALUES (:nom, :prenom, :email, :mdp)"
    );

    $stmt->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':email' => $email,
        ':mdp' => $mot_de_passe
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Inscription réussie"
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Email déjà utilisé ou erreur SQL"
    ]);
}
