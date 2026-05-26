<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = intval($_GET['id'] ?? 0);

// Récupérer la destination
$stmt = $pdo->prepare("SELECT * FROM destination WHERE id_destination = ?");
$stmt->execute([$id]);
$destination = $stmt->fetch();

if (!$destination) {
    flash('danger', 'Destination introuvable.');
    header('Location: destinations.php');
    exit;
}

// Récupérer les voyages liés à cette destination
$stmt = $pdo->prepare("
    SELECT v.*,
           COUNT(r.id_reservation) AS nb_reservations,
           SUM(CASE WHEN r.statut != 'Annulée' THEN r.nb_personnes ELSE 0 END) AS places_reservees
    FROM voyage v
    LEFT JOIN reservation r ON v.id_voyage = r.id_voyage
    WHERE v.id_destination = ?
    GROUP BY v.id_voyage
    ORDER BY v.date_depart ASC
");
$stmt->execute([$id]);
$voyages = $stmt->fetchAll();

// Stats
$nbVoyages    = count($voyages);
$nbTotal      = array_sum(array_column($voyages, 'nb_reservations'));
$placesTotal  = array_sum(array_column($voyages, 'places_dispo'));

// Image de la destination
function getDestImg($ville, $url = null) {
    if ($url) return $url;
    $images = [
        'Paris'     => 'https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=1200&q=80',
        'Rome'      => 'https://images.unsplash.com/photo-1552832230-c0197dd311b5?w=1200&q=80',
        'Marrakech' => 'https://images.unsplash.com/photo-1597212618440-806262de4f6b?w=1200&q=80',
        'Tokyo'     => 'https://images.unsplash.com/photo-1540959733332-eab4deabeeaf?w=1200&q=80',
        'Yaoundé'   => 'https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=1200&q=80',
        'Dakar'     => 'https://images.unsplash.com/photo-1591608971376-4a4c2a3b06e7?w=1200&q=80',
        'Le Caire'  => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73f6e?w=1200&q=80',
        'New York'  => 'https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?w=1200&q=80',
    ];
    return $images[$ville] ?? 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?w=1200&q=80';
}

$imgUrl = getDestImg($destination['ville'], $destination['image_url'] ?? null);

$pageTitle = $destination['ville'] . ', ' . $destination['pays'];
include 'includes/header.php';
?>

<style>
.dest-hero {
    position: relative;
    height: 280px;
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 28px;
    background: #1e293b;
}
.dest-hero-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0.7;
}
.dest-hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.75) 0%, rgba(0,0,0,0.1) 60%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 28px 32px;
}
.dest-hero-overlay h1 {
    color: #fff;
    font-size: 2rem;
    font-weight: 800;
    margin: 0 0 6px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    text-shadow: 0 2px 8px rgba(0,0,0,.4);
}
.dest-hero-overlay .pays-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,0.18);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255,255,255,0.3);
    color: #fff;
    padding: 4px 14px;
    border-radius: 20px;
    font-size: 13.5px;
    font-weight: 600;
}
.stat-card {
    background: var(--card-bg, #fff);
    border-radius: 12px;
    padding: 20px 22px;
    text-align: center;
    border: 1px solid var(--border-color, #e5e7eb);
    box-shadow: 0 1px 4px rgba(0,0,0,.04);
}
.stat-card .stat-value {
    font-size: 2rem;
    font-weight: 800;
    color: #6366f1;
    font-family: 'Plus Jakarta Sans', sans-serif;
    line-height: 1;
    margin-bottom: 4px;
}
.stat-card .stat-label {
    font-size: 12.5px;
    color: #64748b;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.voyage-row-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border-color, #e5e7eb);
    border-radius: 12px;
    padding: 18px 22px;
    margin-bottom: 12px;
    transition: box-shadow .2s, transform .15s;
    display: flex;
    align-items: center;
    gap: 20px;
}
.voyage-row-card:hover {
    box-shadow: 0 4px 16px rgba(99,102,241,.12);
    transform: translateY(-1px);
}
.voyage-row-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: linear-gradient(135deg, #6366f1, #38bdf8);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 18px;
    flex-shrink: 0;
}
.voyage-row-info { flex: 1; min-width: 0; }
.voyage-row-info h6 {
    font-weight: 700;
    margin: 0 0 4px;
    font-size: 15px;
    color: var(--text-primary, #0f172a);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.voyage-row-info small { color: #64748b; font-size: 12.5px; }
.empty-voyages {
    text-align: center;
    padding: 50px 20px;
    color: #94a3b8;
}
.empty-voyages i { font-size: 3rem; margin-bottom: 14px; display: block; }
</style>

<div class="page-header">
    <h2><i class="fas fa-map-marked-alt"></i> Détail de la destination</h2>
    <div>
        <a href="destination_form.php?id=<?= $id ?>" class="btn btn-warning">
            <i class="fas fa-edit me-2"></i>Modifier
        </a>
        <a href="destinations.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
</div>

<!-- Hero image -->
<div class="dest-hero">
    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($destination['ville']) ?>" class="dest-hero-img">
    <div class="dest-hero-overlay">
        <h1><?= htmlspecialchars($destination['ville']) ?></h1>
        <span class="pays-badge">
            <i class="fas fa-flag"></i> <?= htmlspecialchars($destination['pays']) ?>
        </span>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="stat-card">
            <div class="stat-value"><?= $nbVoyages ?></div>
            <div class="stat-label">Voyage<?= $nbVoyages > 1 ? 's' : '' ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card">
            <div class="stat-value"><?= $nbTotal ?></div>
            <div class="stat-label">Réservation<?= $nbTotal > 1 ? 's' : '' ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card">
            <div class="stat-value"><?= $placesTotal ?></div>
            <div class="stat-label">Places dispo</div>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- Description -->
    <div class="col-lg-5">
        <div class="card form-card h-100">
            <div class="card-body p-4">
                <h5 class="text-primary mb-3">
                    <i class="fas fa-info-circle me-2"></i>À propos
                </h5>
                <p class="text-muted" style="line-height:1.7">
                    <?= $destination['description']
                        ? nl2br(htmlspecialchars($destination['description']))
                        : '<em>Aucune description disponible pour cette destination.</em>' ?>
                </p>
                <hr>
                <p class="mb-1">
                    <i class="fas fa-globe-africa text-primary me-2"></i>
                    <strong>Pays :</strong> <?= htmlspecialchars($destination['pays']) ?>
                </p>
                <p class="mb-0">
                    <i class="fas fa-city text-primary me-2"></i>
                    <strong>Ville :</strong> <?= htmlspecialchars($destination['ville']) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Voyages associés -->
    <div class="col-lg-7">
        <div class="card form-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-primary mb-0">
                        <i class="fas fa-plane me-2"></i>Voyages associés
                        <span class="badge bg-primary ms-2"><?= $nbVoyages ?></span>
                    </h5>
                    <a href="voyage_form.php" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-plus me-1"></i>Ajouter
                    </a>
                </div>

                <?php if ($nbVoyages === 0): ?>
                    <div class="empty-voyages">
                        <i class="fas fa-plane-slash"></i>
                        <p>Aucun voyage pour cette destination.</p>
                        <a href="voyage_form.php" class="btn btn-primary btn-sm mt-2">
                            <i class="fas fa-plus me-1"></i>Créer un voyage
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($voyages as $v): ?>
                        <div class="voyage-row-card">
                            <div class="voyage-row-icon">
                                <?= transportIcon($v['transport']) ?>
                            </div>
                            <div class="voyage-row-info">
                                <h6><?= htmlspecialchars($v['nom']) ?></h6>
                                <small>
                                    <i class="fas fa-calendar-alt me-1"></i>
                                    <?= formatDate($v['date_depart']) ?> → <?= formatDate($v['date_retour']) ?>
                                    &nbsp;·&nbsp;
                                    <i class="fas fa-users me-1"></i><?= $v['places_dispo'] ?> places
                                    &nbsp;·&nbsp;
                                    <i class="fas fa-ticket-alt me-1"></i><?= $v['nb_reservations'] ?> résa
                                </small>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold text-success mb-1"><?= formatPrix($v['prix']) ?></div>
                                <a href="voyage_form.php?id=<?= $v['id_voyage'] ?>" class="btn btn-sm btn-warning btn-action" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="voyage_delete.php?id=<?= $v['id_voyage'] ?>" class="btn btn-sm btn-danger btn-action btn-delete" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
