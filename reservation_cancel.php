<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM reservation WHERE id_reservation = ?");
$stmt->execute([$id]);
$resa = $stmt->fetch();

if (!$resa) {
    flash('danger', 'Réservation introuvable');
    header('Location: reservations.php');
    exit;
}

if ($resa['statut'] === 'Annulée') {
    flash('warning', 'Cette réservation est déjà annulée');
    header('Location: reservations.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Marquer la réservation comme annulée
    $stmt = $pdo->prepare("UPDATE reservation SET statut = 'Annulée' WHERE id_reservation = ?");
    $stmt->execute([$id]);

    // RECRÉDITER les places dans le voyage
    $stmt = $pdo->prepare("UPDATE voyage SET places_dispo = places_dispo + ? WHERE id_voyage = ?");
    $stmt->execute([$resa['nb_personnes'], $resa['id_voyage']]);

    $pdo->commit();
    flash('success', "Réservation annulée. {$resa['nb_personnes']} place(s) recréditée(s) au voyage.");
} catch (Exception $e) {
    $pdo->rollBack();
    flash('danger', 'Erreur : ' . $e->getMessage());
}

header('Location: reservations.php');
exit;
