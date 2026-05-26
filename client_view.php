<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM client WHERE id_client = ?");
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    flash('danger', 'Client introuvable');
    header('Location: clients.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, v.nom AS voyage_nom, d.ville, d.pays
    FROM reservation r
    JOIN voyage v ON r.id_voyage = v.id_voyage
    JOIN destination d ON v.id_destination = d.id_destination
    WHERE r.id_client = ?
    ORDER BY r.date_resa DESC
");
$stmt->execute([$id]);
$reservations = $stmt->fetchAll();

$pageTitle = "Client : " . $client['prenom'] . ' ' . $client['nom'];
include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-user-circle"></i> <?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?></h2>
    <div>
        <a href="client_form.php?id=<?= $id ?>" class="btn btn-warning"><i class="fas fa-edit me-2"></i>Modifier</a>
        <a href="clients.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card form-card">
            <div class="card-body p-4">
                <h5 class="text-primary mb-3"><i class="fas fa-id-card me-2"></i>Informations personnelles</h5>
                <p><strong>Nom complet :</strong><br><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?></p>
                <p><strong><i class="fas fa-envelope me-1"></i> Email :</strong><br><?= htmlspecialchars($client['email']) ?></p>
                <p><strong><i class="fas fa-phone me-1"></i> Téléphone :</strong><br><?= htmlspecialchars($client['telephone'] ?: '-') ?></p>
                <p><strong><i class="fas fa-passport me-1"></i> Passeport :</strong><br><code><?= htmlspecialchars($client['passeport'] ?: '-') ?></code></p>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card table-card">
            <div class="card-header"><h5><i class="fas fa-calendar-check me-2"></i>Historique des réservations</h5></div>
            <div class="card-body p-0">
                <?php if (count($reservations) > 0): ?>
                <table class="table table-hover mb-0">
                    <thead><tr><th>Voyage</th><th>Date résa</th><th>Pers.</th><th>Total</th><th>Statut</th></tr></thead>
                    <tbody>
                        <?php foreach ($reservations as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($r['voyage_nom']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($r['ville']) ?></small>
                                </td>
                                <td><?= formatDate($r['date_resa']) ?></td>
                                <td><?= $r['nb_personnes'] ?></td>
                                <td><strong><?= formatPrix($r['total']) ?></strong></td>
                                <td><?= badgeStatut($r['statut']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-inbox"></i><p>Aucune réservation</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
