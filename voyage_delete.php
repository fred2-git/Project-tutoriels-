<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("DELETE FROM voyage WHERE id_voyage = ?");
    $stmt->execute([$id]);
    flash('success', 'Voyage supprimé avec succès');
} catch (PDOException $e) {
    flash('danger', 'Impossible de supprimer ce voyage.');
}

header('Location: voyages.php');
exit;
