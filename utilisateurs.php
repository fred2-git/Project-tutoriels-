<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

requireAdmin(); // Réservé aux admins

$pageTitle = "Gestion des utilisateurs";

$search = $_GET['search'] ?? '';
$sql    = "SELECT * FROM utilisateurs WHERE 1=1";
$params = [];

if ($search) {
    $sql   .= " AND (nom_utilisateur LIKE ? OR nom_complet LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY date_creation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h1 class="page-title mb-1"><i class="fas fa-users-cog me-2 text-primary"></i>Utilisateurs</h1>
        <p class="text-muted mb-0"><?= count($utilisateurs) ?> utilisateur(s) enregistré(s)</p>
    </div>
    <a href="utilisateur_form.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nouvel utilisateur
    </a>
</div>

<!-- Barre de recherche -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body py-3">
        <form method="GET" class="d-flex gap-3 align-items-center">
            <div class="flex-grow-1 position-relative">
                <i class="fas fa-search position-absolute" style="left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                <input type="text" name="search" class="form-control ps-5"
                       placeholder="Rechercher par nom ou identifiant…"
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <button type="submit" class="btn btn-primary px-4">Rechercher</button>
            <?php if ($search): ?>
                <a href="utilisateurs.php" class="btn btn-outline-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tableau des utilisateurs -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($utilisateurs)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-user-slash fa-3x mb-3 opacity-25"></i>
                <p>Aucun utilisateur trouvé.</p>
                <a href="utilisateur_form.php" class="btn btn-primary">Créer le premier utilisateur</a>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Utilisateur</th>
                        <th>Identifiant</th>
                        <th>Rôle</th>
                        <th>Date de création</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-3">
                                <?= avatarCircle($u['nom_complet']) ?>
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($u['nom_complet']) ?></div>
                                    <?php if ($u['id_utilisateur'] == $_SESSION['user_id']): ?>
                                        <small class="text-success"><i class="fas fa-circle me-1" style="font-size:8px;"></i>Vous</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <code class="bg-light px-2 py-1 rounded"><?= htmlspecialchars($u['nom_utilisateur']) ?></code>
                        </td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-1 rounded-pill">
                                    <i class="fas fa-crown me-1"></i>Admin
                                </span>
                            <?php else: ?>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-1 rounded-pill">
                                    <i class="fas fa-user me-1"></i>Agent
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted"><?= formatDateTime($u['date_creation']) ?></td>
                        <td class="text-end pe-4">
                            <div class="d-flex gap-2 justify-content-end">
                                <a href="utilisateur_form.php?id=<?= $u['id_utilisateur'] ?>"
                                   class="btn btn-sm btn-outline-primary" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($u['id_utilisateur'] != $_SESSION['user_id']): ?>
                                <a href="utilisateur_delete.php?id=<?= $u['id_utilisateur'] ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   title="Supprimer"
                                   onclick="return confirm('Supprimer cet utilisateur ?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary" disabled title="Impossible de se supprimer soi-même">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
