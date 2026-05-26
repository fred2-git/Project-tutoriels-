<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

requireAdmin();

$id = $_GET['id'] ?? null;

if (!$id) {
    flash('danger', 'Identifiant manquant.');
    header('Location: utilisateurs.php');
    exit;
}

// Empêcher de se supprimer soi-même
if ($id == $_SESSION['user_id']) {
    flash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
    header('Location: utilisateurs.php');
    exit;
}

$stmt = $pdo->prepare("SELECT nom_complet FROM utilisateurs WHERE id_utilisateur = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash('danger', 'Utilisateur introuvable.');
    header('Location: utilisateurs.php');
    exit;
}

$pdo->prepare("DELETE FROM utilisateurs WHERE id_utilisateur = ?")->execute([$id]);
flash('success', "Utilisateur <strong>{$user['nom_complet']}</strong> supprimé.");
header('Location: utilisateurs.php');
exit;
