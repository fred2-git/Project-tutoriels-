<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("DELETE FROM destination WHERE id_destination = ?");
    $stmt->execute([$id]);
    flash('success', 'Destination supprimée avec succès');
} catch (PDOException $e) {
    flash('danger', 'Impossible de supprimer : cette destination est liée à des voyages.');
}

header('Location: destinations.php');
exit;
