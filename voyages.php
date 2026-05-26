<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$pageTitle = "Voyages";

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT v.*, d.pays, d.ville
        FROM voyage v
        JOIN destination d ON v.id_destination = d.id_destination
        WHERE 1=1";
$params = [];

if ($filter === 'available') {
    $sql .= " AND v.places_dispo > 0 AND v.date_depart >= CURDATE()";
} elseif ($filter === 'past') {
    $sql .= " AND v.date_depart < CURDATE()";
}

if ($search) {
    $sql .= " AND (v.nom LIKE ? OR d.ville LIKE ? OR d.pays LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$sql .= " ORDER BY v.date_depart ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$voyages = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-plane"></i> Voyages</h2>
    <a href="voyage_form.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nouveau voyage
    </a>
</div>

<div class="card table-card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm">
                <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-light' : 'btn-outline-light' ?>">Tous</a>
                <a href="?filter=available" class="btn <?= $filter === 'available' ? 'btn-light' : 'btn-outline-light' ?>">Disponibles</a>
                <a href="?filter=past" class="btn <?= $filter === 'past' ? 'btn-light' : 'btn-outline-light' ?>">Passés</a>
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
        <?php if (count($voyages) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Destination</th>
                        <th>Départ</th>
                        <th>Retour</th>
                        <th>Prix</th>
                        <th>Places</th>
                        <th>Transport</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($voyages as $v): ?>
                        <tr>
                            <td>#<?= $v['id_voyage'] ?></td>
                            <td><strong><?= htmlspecialchars($v['nom']) ?></strong></td>
                            <td>
                                <i class="fas fa-map-pin text-danger me-1"></i>
                                <?= htmlspecialchars($v['ville']) ?>, <?= htmlspecialchars($v['pays']) ?>
                            </td>
                            <td><?= formatDate($v['date_depart']) ?></td>
                            <td><?= formatDate($v['date_retour']) ?></td>
                            <td><strong><?= formatPrix($v['prix']) ?></strong></td>
                            <td>
                                <span class="badge <?= $v['places_dispo'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                    <?= $v['places_dispo'] ?>
                                </span>
                            </td>
                            <td>
                                <i class="fas fa-<?= strtolower($v['transport']) === 'avion' ? 'plane' : (strtolower($v['transport']) === 'bus' ? 'bus' : 'car') ?> text-info me-1"></i>
                                <?= htmlspecialchars($v['transport']) ?>
                            </td>
                            <td>
                                <a href="voyage_form.php?id=<?= $v['id_voyage'] ?>" class="btn btn-sm btn-warning btn-action" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($v['places_dispo'] > 0 && strtotime($v['date_depart']) >= strtotime(date('Y-m-d'))): ?>
                                <a href="reservation_form.php?id_voyage=<?= $v['id_voyage'] ?>" class="btn btn-sm btn-success btn-action" title="Réserver">
                                    <i class="fas fa-ticket-alt"></i>
                                </a>
                                <?php endif; ?>
                                <a href="voyage_delete.php?id=<?= $v['id_voyage'] ?>" class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state"><i class="fas fa-plane-slash"></i><p>Aucun voyage trouvé</p></div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
