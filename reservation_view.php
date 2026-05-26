<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? 0;

// Jointure triple
$stmt = $pdo->prepare("
    SELECT r.*,
           c.nom AS client_nom, c.prenom AS client_prenom, c.email AS client_email,
           c.telephone AS client_telephone, c.passeport AS client_passeport,
           v.nom AS voyage_nom, v.date_depart, v.date_retour, v.prix AS voyage_prix, v.transport,
           d.pays, d.ville, d.description AS destination_desc
    FROM reservation r
    JOIN client c ON r.id_client = c.id_client
    JOIN voyage v ON r.id_voyage = v.id_voyage
    JOIN destination d ON v.id_destination = d.id_destination
    WHERE r.id_reservation = ?
");
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    flash('danger', 'Réservation introuvable');
    header('Location: reservations.php');
    exit;
}

$pageTitle = "Réservation #" . $r['id_reservation'];
include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-receipt"></i> Réservation #<?= $r['id_reservation'] ?></h2>
    <div>
        <a href="reservation_pdf.php?id=<?= $id ?>" target="_blank" class="btn btn-dark">
            <i class="fas fa-file-pdf me-2"></i>Imprimer / PDF
        </a>
        <?php if ($r['statut'] !== 'Annulée'): ?>
        <a href="reservation_cancel.php?id=<?= $id ?>" class="btn btn-danger btn-cancel">
            <i class="fas fa-times-circle me-2"></i>Annuler
        </a>
        <?php endif; ?>
        <a href="reservations.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card form-card h-100">
            <div class="card-body p-4">
                <h5 class="text-primary mb-3"><i class="fas fa-user me-2"></i>Client</h5>
                <p><strong>Nom :</strong> <?= htmlspecialchars($r['client_prenom'] . ' ' . $r['client_nom']) ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($r['client_email']) ?></p>
                <p><strong>Téléphone :</strong> <?= htmlspecialchars($r['client_telephone'] ?: '-') ?></p>
                <p><strong>Passeport :</strong> <code><?= htmlspecialchars($r['client_passeport'] ?: '-') ?></code></p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card form-card h-100">
            <div class="card-body p-4">
                <h5 class="text-primary mb-3"><i class="fas fa-plane me-2"></i>Voyage</h5>
                <p><strong>Nom :</strong> <?= htmlspecialchars($r['voyage_nom']) ?></p>
                <p><strong>Destination :</strong> <?= htmlspecialchars($r['ville']) ?>, <?= htmlspecialchars($r['pays']) ?></p>
                <p><strong>Départ :</strong> <?= formatDate($r['date_depart']) ?></p>
                <p><strong>Retour :</strong> <?= formatDate($r['date_retour']) ?></p>
                <p><strong>Transport :</strong> <?= htmlspecialchars($r['transport']) ?></p>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card form-card">
            <div class="card-body p-4">
                <h5 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Détails de la réservation</h5>
                <div class="row">
                    <div class="col-md-3"><p><strong>Date de réservation :</strong><br><?= formatDateTime($r['date_resa']) ?></p></div>
                    <div class="col-md-2"><p><strong>Nb personnes :</strong><br><span class="badge bg-info fs-6"><?= $r['nb_personnes'] ?></span></p></div>
                    <div class="col-md-3"><p><strong>Prix unitaire :</strong><br><?= formatPrix($r['voyage_prix']) ?></p></div>
                    <div class="col-md-2"><p><strong>Statut :</strong><br><?= badgeStatut($r['statut']) ?></p></div>
                    <div class="col-md-2"><p><strong>Total :</strong><br><span class="h5 text-success"><?= formatPrix($r['total']) ?></span></p></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
