<?php

function calculerScoreDataset(PDO $pdo, int $id_dataset): int
{
    // 🔹 Récupération dataset et utilisateur
    $stmt = $pdo->prepare("
        SELECT 
            d.score_fiabilite,
            d.source,
            d.date_creation,
            d.derniere_mise_a_jour,
            d.nb_signalements,
            u.id_utilisateur,
            u.date_creation AS user_date_creation
        FROM datasets d
        JOIN utilisateurs u ON u.id_utilisateur = d.id_utilisateur
        WHERE d.id_dataset = ?
    ");
    $stmt->execute([$id_dataset]);
    $dataset = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dataset) {
        throw new Exception("Dataset introuvable");
    }

    $ancienScore = (int) $dataset['score_fiabilite'];
    $score = 0;

    /* =====================================================
       1️⃣ FIABILITÉ UTILISATEUR
    ====================================================== */
    $joursAnciennete = (time() - strtotime($dataset['user_date_creation'])) / 86400;

    if ($joursAnciennete >= 90) {
        $score += 25;
    } elseif ($joursAnciennete >= 30) {
        $score += 15;
    } else {
        $score += 5;
    }

    // Nombre de datasets signalés de l'utilisateur
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM datasets 
        WHERE id_utilisateur = ? AND nb_signalements > 0
    ");
    $stmt->execute([$dataset['id_utilisateur']]);
    $nbProblemes = (int) $stmt->fetchColumn();

    if ($nbProblemes === 0) {
        $score += 20;
    } else {
        $score -= min(10, $nbProblemes * 5);
    }

    /* =====================================================
       2️⃣ SOURCE
    ====================================================== */
    if (!empty($dataset['source'])) {
        $score += 20;

        if (filter_var($dataset['source'], FILTER_VALIDATE_URL)) {
            $score += 10;

            // bonus source institutionnelle
            if (preg_match('/\.(gov|edu|org|ci)$/i', $dataset['source'])) {
                $score += 10;
            }
        }
    }

    /* =====================================================
       3️⃣ ANCIENNETÉ & MISE À JOUR
    ====================================================== */
    $joursDepuisCreation = (time() - strtotime($dataset['date_creation'])) / 86400;
    $joursDepuisMaj = (time() - strtotime($dataset['derniere_mise_a_jour'])) / 86400;

    if ($joursDepuisCreation <= 30) {
        $score += 10;
    }

    if ($joursDepuisMaj <= 30) {
        $score += 20;
    } elseif ($joursDepuisMaj > 180) {
        $score -= 20;
    }

    /* =====================================================
       4️⃣ SIGNALEMENTS
    ====================================================== */
    $nbSignalements = (int) $dataset['nb_signalements'];

    if ($nbSignalements === 1) {
        $score -= 10;
    } elseif ($nbSignalements === 2) {
        $score -= 25;
    } elseif ($nbSignalements >= 3) {
        $score -= 50;
    }

    /* =====================================================
       4️⃣.5 RÉACTIONS COMMUNAUTAIRES (LIKE / DISLIKE)
    ====================================================== */
    $stmt = $pdo->prepare("
        SELECT
            SUM(reaction = 'like') AS likes,
            SUM(reaction = 'dislike') AS dislikes
        FROM dataset_reactions
        WHERE id_dataset = ?
    ");
    $stmt->execute([$id_dataset]);
    $reactions = $stmt->fetch(PDO::FETCH_ASSOC);

    $likes = (int) $reactions['likes'];
    $dislikes = (int) $reactions['dislikes'];

    // pondération
    $bonus = ($likes * 2) - ($dislikes * 3);

    // limite pour éviter abus
    $bonus = max(-30, min(30, $bonus));

    $score += $bonus;

    /* =====================================================
       5️⃣ NORMALISATION (0 → 100)
    ====================================================== */
    $score = max(0, min(100, $score));

    /* =====================================================
       6️⃣ MISE À JOUR + HISTORIQUE
    ====================================================== */
    if ($score !== $ancienScore) {

        // Historique
        $stmt = $pdo->prepare("
            INSERT INTO historique_scores 
            (id_dataset, ancien_score, nouveau_score)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$id_dataset, $ancienScore, $score]);

        // Mise à jour dataset
        $stmt = $pdo->prepare("
            UPDATE datasets 
            SET score_fiabilite = ?
            WHERE id_dataset = ?
        ");
        $stmt->execute([$score, $id_dataset]);
    }

    return $score;
}
