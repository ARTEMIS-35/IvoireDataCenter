<?php
header('Content-Type: application/json');
session_start();
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || empty($data['email']) || empty($data['mot_de_passe'])) {
    echo json_encode([
        "success" => false,
        "message" => "Données manquantes"
    ]);
    exit;
}

$email = $data['email'];
$mot_de_passe = $data['mot_de_passe'];

try {
    $stmt = $pdo->prepare(
        "SELECT id_utilisateur, mot_de_passe, role, statut_compte
         FROM utilisateurs
         WHERE email = :email"
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            "success" => false,
            "message" => "Email incorrect"
        ]);
        exit;
    }

    if ($user['statut_compte'] !== 'actif') {
        echo json_encode([
            "success" => false,
            "message" => "Compte non actif"
        ]);
        exit;
    }

    if (!password_verify($mot_de_passe, $user['mot_de_passe'])) {
        echo json_encode([
            "success" => false,
            "message" => "Mot de passe incorrect"
        ]);
        exit;
    }

    $_SESSION['id_utilisateur'] = $user['id_utilisateur'];
    $_SESSION['role'] = $user['role'];

    echo json_encode([
        "success" => true,
        "message" => "Connexion réussie",
        "role" => $user['role']
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur"
    ]);
}
