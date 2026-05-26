<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$pageTitle = "Clients";

$search = $_GET['search'] ?? '';

$sql = "SELECT c.*, COUNT(r.id_reservation) AS nb_resa
        FROM client c
        LEFT JOIN reservation r ON c.id_client = r.id_client AND r.statut != 'Annulée'
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (c.nom LIKE ? OR c.prenom LIKE ? OR c.email LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= " GROUP BY c.id_client ORDER BY c.nom, c.prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-users"></i> Clients</h2>
    <a href="client_form.php" class="btn btn-primary">
        <i class="fas fa-user-plus me-2"></i>Nouveau client
    </a>
</div>

<div class="card table-card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-address-book me-2"></i>Liste des clients</h5>
            <form method="GET" class="d-flex" style="max-width: 300px;">
                <input type="text" name="search" class="form-control form-control-sm me-2"
                       placeholder="Rechercher..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-sm btn-light"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (count($clients) > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Passeport</th>
                        <th>Réservations</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                        <tr>
                            <td>#<?= $c['id_client'] ?></td>
                            <td>
                                <i class="fas fa-user-circle text-primary me-2"></i>
                                <strong><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></strong>
                            </td>
                            <td><a href="mailto:<?= htmlspecialchars($c['email']) ?>" class="text-decoration-none">
                                <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($c['email']) ?>
                            </a></td>
                            <td><i class="fas fa-phone me-1"></i><?= htmlspecialchars($c['telephone'] ?? '-') ?></td>
                            <td><code><?= htmlspecialchars($c['passeport'] ?? '-') ?></code></td>
                            <td><span class="badge bg-info"><?= $c['nb_resa'] ?> résa</span></td>
                            <td>
                                <a href="client_view.php?id=<?= $c['id_client'] ?>" class="btn btn-sm btn-info btn-action" title="Voir">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="client_form.php?id=<?= $c['id_client'] ?>" class="btn btn-sm btn-warning btn-action" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="client_delete.php?id=<?= $c['id_client'] ?>" class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty-state"><i class="fas fa-user-slash"></i><p>Aucun client trouvé</p></div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
