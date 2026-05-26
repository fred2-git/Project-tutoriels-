<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("DELETE FROM client WHERE id_client = ?");
    $stmt->execute([$id]);
    flash('success', 'Client supprimé avec succès');
} catch (PDOException $e) {
    flash('danger', 'Impossible de supprimer ce client.');
}

header('Location: clients.php');
exit;
