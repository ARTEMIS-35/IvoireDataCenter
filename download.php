<?php
session_start();
require_once "db.php";

if (!isset($_GET['file'])) {
    http_response_code(400);
    exit("Fichier non spécifié");
}

$baseDir = __DIR__ . "/uploads/";
$file = basename($_GET['file']); // sécurité
$filePath = $baseDir . $file;

// Sécurité : fichier existe ?
if (!file_exists($filePath)) {
    http_response_code(404);
    exit("Fichier introuvable");
}

/* 🔢 INCRÉMENTATION DU NOMBRE DE TÉLÉCHARGEMENTS */
$stmt = $pdo->prepare(
    "UPDATE datasets 
     SET nb_telechargements = nb_telechargements + 1
     WHERE chemin_fichier = ?"
);
$stmt->execute(["uploads/" . $file]);

// Headers téléchargement
header("Content-Description: File Transfer");
header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=\"" . basename($filePath) . "\"");
header("Content-Length: " . filesize($filePath));
header("Pragma: public");
header("Cache-Control: must-revalidate");

readfile($filePath);
exit;
