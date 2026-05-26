<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$pageTitle = "Destinations";

$search = $_GET['search'] ?? '';
$view = $_GET['view'] ?? 'grid'; // grid ou list

$sql = "SELECT d.*, COUNT(v.id_voyage) AS nb_voyages
        FROM destination d
        LEFT JOIN voyage v ON d.id_destination = v.id_destination
        WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (d.pays LIKE ? OR d.ville LIKE ?)";
    $params = ["%$search%", "%$search%"];
}
$sql .= " GROUP BY d.id_destination ORDER BY d.pays, d.ville";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$destinations = $stmt->fetchAll();

// Images Unsplash pour chaque ville (par mot-clé)
function getDestinationImage($ville, $pays) {
    $images = [
        'Paris'      => 'https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=600&q=80',
        'Rome'       => 'https://images.unsplash.com/photo-1552832230-c0197dd311b5?w=600&q=80',
        'Marrakech'  => 'https://images.unsplash.com/photo-1597212618440-806262de4f6b?w=600&q=80',
        'Tokyo'      => 'https://images.unsplash.com/photo-1540959733332-eab4deabeeaf?w=600&q=80',
        'Yaoundé'    => 'https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=600&q=80',
        'Dakar'      => 'https://images.unsplash.com/photo-1591608971376-4a4c2a3b06e7?w=600&q=80',
        'Le Caire'   => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73f6e?w=600&q=80',
        'New York'   => 'https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?w=600&q=80'
    ];
    return $images[$ville] ?? 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?w=600&q=80';
}

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-map-marked-alt"></i> Destinations</h2>
    <div class="d-flex gap-2 align-items-center">
        <div class="btn-group btn-group-sm">
            <a href="?view=grid&search=<?= urlencode($search) ?>" class="btn <?= $view === 'grid' ? 'btn-dark' : 'btn-secondary' ?>">
                <i class="fas fa-th"></i>
            </a>
            <a href="?view=list&search=<?= urlencode($search) ?>" class="btn <?= $view === 'list' ? 'btn-dark' : 'btn-secondary' ?>">
                <i class="fas fa-list"></i>
            </a>
        </div>
        <form method="GET" class="d-flex">
            <input type="hidden" name="view" value="<?= $view ?>">
            <input type="text" name="search" class="form-control form-control-sm me-2" style="width:240px"
                   placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
        </form>
        <a href="destination_form.php" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i>Ajouter
        </a>
    </div>
</div>

<?php if (count($destinations) === 0): ?>
    <div class="card p-5">
        <div class="empty-state"><i class="fas fa-map"></i><p>Aucune destination trouvée</p></div>
    </div>
<?php elseif ($view === 'grid'): ?>

<!-- VUE GRILLE -->
<div class="destination-grid">
    <?php foreach ($destinations as $d): ?>
        <div class="destination-card" onclick="window.location='destination_view.php?id=<?= $d['id_destination'] ?>'">
            <div class="destination-card-image" style="background-image:url('<?= getDestinationImage($d['ville'], $d['pays']) ?>')">
                <div class="destination-card-flag">
                    <i class="fas fa-flag me-1"></i><?= htmlspecialchars($d['pays']) ?>
                </div>
                <div class="destination-card-name"><?= htmlspecialchars($d['ville']) ?></div>
            </div>
            <div class="destination-card-body">
                <p><?= htmlspecialchars($d['description'] ?? 'Aucune description disponible.') ?></p>
                <div class="destination-card-footer">
                    <span class="badge bg-primary">
                        <i class="fas fa-plane me-1"></i><?= $d['nb_voyages'] ?> voyage<?= $d['nb_voyages'] > 1 ? 's' : '' ?>
                    </span>
                    <div onclick="event.stopPropagation()">
                        <a href="destination_form.php?id=<?= $d['id_destination'] ?>" class="btn btn-sm btn-warning btn-action" title="Modifier">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="destination_delete.php?id=<?= $d['id_destination'] ?>" class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php else: ?>

<!-- VUE LISTE -->
<div class="card table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pays</th>
                        <th>Ville</th>
                        <th>Description</th>
                        <th>Voyages</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($destinations as $d): ?>
                        <tr>
                            <td><strong>#<?= $d['id_destination'] ?></strong></td>
                            <td><i class="fas fa-flag text-primary me-1"></i><?= htmlspecialchars($d['pays']) ?></td>
                            <td><strong><?= htmlspecialchars($d['ville']) ?></strong></td>
                            <td><small class="text-muted"><?= htmlspecialchars(mb_strimwidth($d['description'] ?? '', 0, 80, '...')) ?></small></td>
                            <td><span class="badge bg-info"><?= $d['nb_voyages'] ?></span></td>
                            <td>
                                <a href="destination_view.php?id=<?= $d['id_destination'] ?>" class="btn btn-sm btn-info btn-action"><i class="fas fa-eye"></i></a>
                                <a href="destination_form.php?id=<?= $d['id_destination'] ?>" class="btn btn-sm btn-warning btn-action"><i class="fas fa-edit"></i></a>
                                <a href="destination_delete.php?id=<?= $d['id_destination'] ?>" class="btn btn-sm btn-danger btn-action btn-delete"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
