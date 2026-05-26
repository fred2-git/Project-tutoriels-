<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$pageTitle = "Réservations";

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// JOINTURE TRIPLE : reservation + client + voyage + destination
$sql = "SELECT r.*,
               c.nom AS client_nom, c.prenom AS client_prenom, c.email AS client_email,
               v.nom AS voyage_nom, v.date_depart, v.prix AS voyage_prix,
               d.pays, d.ville
        FROM reservation r
        JOIN client c ON r.id_client = c.id_client
        JOIN voyage v ON r.id_voyage = v.id_voyage
        JOIN destination d ON v.id_destination = d.id_destination
        WHERE 1=1";
$params = [];

if ($filter === 'confirmed') {
    $sql .= " AND r.statut = 'Confirmée'";
} elseif ($filter === 'pending') {
    $sql .= " AND r.statut = 'En attente'";
} elseif ($filter === 'cancelled') {
    $sql .= " AND r.statut = 'Annulée'";
}

if ($search) {
    $sql .= " AND (c.nom LIKE ? OR c.prenom LIKE ? OR v.nom LIKE ? OR d.ville LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%", "%$search%"];
}

$sql .= " ORDER BY r.date_resa DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-calendar-check"></i> Réservations</h2>
    <div>
        <a href="reservations_pdf.php" target="_blank" class="btn btn-dark">
            <i class="fas fa-file-pdf me-2"></i>Exporter en PDF
        </a>
        <a href="reservation_form.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Nouvelle réservation
        </a>
    </div>
</div>

<div class="card table-card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm">
                <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-light' : 'btn-outline-light' ?>">Toutes</a>
                <a href="?filter=confirmed" class="btn <?= $filter === 'confirmed' ? 'btn-light' : 'btn-outline-light' ?>">Confirmées</a>
                <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-light' : 'btn-outline-light' ?>">En attente</a>
                <a href="?filter=cancelled" class="btn <?= $filter === 'cancelled' ? 'btn-light' : 'btn-outline-light' ?>">Annulées</a>
            </div>
            <form method="GET" class="d-flex" style="max-width: 300px;">
                <input type="hidden" name="filter" value="<?= $filter ?>">
                <input type="text" name="search" class="form-control form-control-sm me-2"
                       placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-sm btn-light"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (count($reservations) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date résa</th>
                        <th>Client</th>
                        <th>Voyage</th>
                        <th>Destination</th>
                        <th>Pers.</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th width="200">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $r): ?>
                        <tr>
                            <td>#<?= $r['id_reservation'] ?></td>
                            <td><small><?= formatDateTime($r['date_resa']) ?></small></td>
                            <td>
                                <i class="fas fa-user text-primary me-1"></i>
                                <strong><?= htmlspecialchars($r['client_prenom'] . ' ' . $r['client_nom']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($r['voyage_nom']) ?></td>
                            <td>
                                <i class="fas fa-map-pin text-danger me-1"></i>
                                <?= htmlspecialchars($r['ville']) ?>, <?= htmlspecialchars($r['pays']) ?>
                            </td>
                            <td><span class="badge bg-secondary"><?= $r['nb_personnes'] ?></span></td>
                            <td><strong><?= formatPrix($r['total']) ?></strong></td>
                            <td><?= badgeStatut($r['statut']) ?></td>
                            <td>
                                <a href="reservation_view.php?id=<?= $r['id_reservation'] ?>" class="btn btn-sm btn-info btn-action" title="Détails">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="reservation_pdf.php?id=<?= $r['id_reservation'] ?>" target="_blank" class="btn btn-sm btn-dark btn-action" title="Imprimer / PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <?php if ($r['statut'] !== 'Annulée'): ?>
                                <a href="reservation_cancel.php?id=<?= $r['id_reservation'] ?>" class="btn btn-sm btn-danger btn-action btn-cancel" title="Annuler">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state"><i class="fas fa-calendar-times"></i><p>Aucune réservation trouvée</p></div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
