<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$pageTitle = "Tableau de bord";

// Statistiques globales
$stats = [
    'destinations' => $pdo->query("SELECT COUNT(*) FROM destination")->fetchColumn(),
    'voyages'      => $pdo->query("SELECT COUNT(*) FROM voyage")->fetchColumn(),
    'clients'      => $pdo->query("SELECT COUNT(*) FROM client")->fetchColumn(),
    'reservations' => $pdo->query("SELECT COUNT(*) FROM reservation WHERE statut != 'Annulée'")->fetchColumn(),
    'ca_total'     => $pdo->query("SELECT COALESCE(SUM(total),0) FROM reservation WHERE statut != 'Annulée'")->fetchColumn(),
];

// Réservations par statut (pour le graphique)
$statutsData = $pdo->query("
    SELECT statut, COUNT(*) as nb
    FROM reservation
    GROUP BY statut
")->fetchAll();

// Voyages à venir
$voyagesAVenir = $pdo->query("
    SELECT v.*, d.pays, d.ville
    FROM voyage v
    JOIN destination d ON v.id_destination = d.id_destination
    WHERE v.date_depart >= CURDATE()
    ORDER BY v.date_depart ASC
    LIMIT 5
")->fetchAll();

// Réservations récentes (jointure triple)
$reservationsRecentes = $pdo->query("
    SELECT r.*, c.nom AS client_nom, c.prenom AS client_prenom,
           v.nom AS voyage_nom, d.ville, d.pays
    FROM reservation r
    JOIN client c ON r.id_client = c.id_client
    JOIN voyage v ON r.id_voyage = v.id_voyage
    JOIN destination d ON v.id_destination = d.id_destination
    ORDER BY r.date_resa DESC
    LIMIT 5
")->fetchAll();

// CA par mois (6 derniers mois)
$caParMois = $pdo->query("
    SELECT DATE_FORMAT(date_resa, '%Y-%m') as mois,
           COALESCE(SUM(total), 0) as total
    FROM reservation
    WHERE statut != 'Annulée'
      AND date_resa >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
")->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-th-large"></i> Tableau de bord</h2>
    <span class="text-muted">
        <i class="fas fa-calendar-day me-1"></i>
        <?php
        $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
        $mois = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
        echo $jours[date('w')] . ' ' . date('d') . ' ' . $mois[(int)date('n')] . ' ' . date('Y');
        ?>
    </span>
</div>

<!-- Hero - Chiffre d'affaires -->
<div class="hero-stat mb-4">
    <div class="hero-stat-label">Chiffre d'affaires total</div>
    <div class="hero-stat-value">
        <?= number_format($stats['ca_total'], 0, ',', ' ') ?>
        <span class="currency"><?= DEVISE ?></span>
    </div>
    <div class="hero-stat-info">
        <i class="fas fa-arrow-trend-up me-1"></i>
        Généré sur <?= $stats['reservations'] ?> réservation<?= $stats['reservations'] > 1 ? 's' : '' ?> active<?= $stats['reservations'] > 1 ? 's' : '' ?>
    </div>
    <i class="fas fa-coins hero-stat-icon"></i>
</div>

<!-- Cartes statistiques -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="stat-card stat-blue">
            <div class="stat-icon-wrapper">
                <i class="fas fa-map-marked-alt"></i>
            </div>
            <div class="stat-label">Destinations</div>
            <div class="stat-value"><?= $stats['destinations'] ?></div>
            <div class="stat-change"><i class="fas fa-globe me-1"></i>Pays couverts</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card stat-green">
            <div class="stat-icon-wrapper">
                <i class="fas fa-plane"></i>
            </div>
            <div class="stat-label">Voyages</div>
            <div class="stat-value"><?= $stats['voyages'] ?></div>
            <div class="stat-change"><i class="fas fa-route me-1"></i>Programmés</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card stat-purple">
            <div class="stat-icon-wrapper">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-label">Clients</div>
            <div class="stat-value"><?= $stats['clients'] ?></div>
            <div class="stat-change"><i class="fas fa-user-check me-1"></i>Enregistrés</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card stat-orange">
            <div class="stat-icon-wrapper">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-label">Réservations</div>
            <div class="stat-value"><?= $stats['reservations'] ?></div>
            <div class="stat-change"><i class="fas fa-check-circle me-1"></i>Actives</div>
        </div>
    </div>
</div>

<!-- Graphiques -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card p-4 h-100">
            <h5 class="mb-3" style="font-weight:700"><i class="fas fa-chart-area text-primary me-2"></i>Évolution du chiffre d'affaires</h5>
            <canvas id="caChart" height="100"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-4 h-100">
            <h5 class="mb-3" style="font-weight:700"><i class="fas fa-chart-pie text-primary me-2"></i>Statut des réservations</h5>
            <canvas id="statutChart"></canvas>
        </div>
    </div>
</div>

<!-- Voyages & Réservations -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="table-card">
            <div class="card-header">
                <h5><i class="fas fa-plane-departure"></i>Prochains départs</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($voyagesAVenir) > 0): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Voyage</th>
                                <th>Destination</th>
                                <th>Départ</th>
                                <th>Places</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($voyagesAVenir as $v): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($v['nom']) ?></strong></td>
                                    <td>
                                        <i class="fas fa-map-pin text-danger me-1" style="font-size:0.8rem"></i>
                                        <?= htmlspecialchars($v['ville']) ?>
                                    </td>
                                    <td><?= formatDate($v['date_depart']) ?></td>
                                    <td>
                                        <span class="badge <?= $v['places_dispo'] > 5 ? 'bg-success' : ($v['places_dispo'] > 0 ? 'bg-warning' : 'bg-danger') ?>">
                                            <?= $v['places_dispo'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-plane-slash"></i><p>Aucun voyage à venir</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="table-card">
            <div class="card-header">
                <h5><i class="fas fa-history"></i>Activité récente</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($reservationsRecentes) > 0): ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Voyage</th>
                                <th>Total</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservationsRecentes as $r): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($r['client_prenom'] . ' ' . $r['client_nom']) ?></strong>
                                    </td>
                                    <td>
                                        <small>
                                            <?= htmlspecialchars($r['voyage_nom']) ?><br>
                                            <span class="text-muted"><?= htmlspecialchars($r['ville']) ?></span>
                                        </small>
                                    </td>
                                    <td><strong><?= formatPrix($r['total']) ?></strong></td>
                                    <td><?= badgeStatut($r['statut']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-inbox"></i><p>Aucune réservation</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Données PHP -> JS
const caData = <?= json_encode($caParMois) ?>;
const statutData = <?= json_encode($statutsData) ?>;

// Mois en français
const moisLabels = {
    '01': 'Jan', '02': 'Fév', '03': 'Mars', '04': 'Avr',
    '05': 'Mai', '06': 'Juin', '07': 'Juil', '08': 'Août',
    '09': 'Sept', '10': 'Oct', '11': 'Nov', '12': 'Déc'
};

// Préparer les données du graphique CA
const labels = caData.map(d => {
    const [year, mois] = d.mois.split('-');
    return moisLabels[mois] + ' ' + year.slice(2);
});
const values = caData.map(d => parseFloat(d.total));

// Si pas de données, afficher 6 mois vides
if (labels.length === 0) {
    const now = new Date();
    for (let i = 5; i >= 0; i--) {
        const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
        const m = String(d.getMonth() + 1).padStart(2, '0');
        labels.push(moisLabels[m] + ' ' + String(d.getFullYear()).slice(2));
        values.push(0);
    }
}

// Graphique CA
const ctx = document.getElementById('caChart').getContext('2d');
const gradient = ctx.createLinearGradient(0, 0, 0, 300);
gradient.addColorStop(0, 'rgba(37, 99, 235, 0.35)');
gradient.addColorStop(1, 'rgba(37, 99, 235, 0)');

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Chiffre d\'affaires',
            data: values,
            borderColor: '#2563EB',
            backgroundColor: gradient,
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#2563EB',
            pointBorderWidth: 3,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#0F172A',
                padding: 12,
                titleFont: { size: 13, weight: 'bold' },
                bodyFont: { size: 12 },
                callbacks: {
                    label: ctx => ctx.parsed.y.toLocaleString('fr-FR') + ' FCFA'
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#F1F5F9' },
                ticks: {
                    color: '#64748B',
                    font: { size: 11 },
                    callback: v => (v / 1000).toFixed(0) + 'k'
                }
            },
            x: {
                grid: { display: false },
                ticks: { color: '#64748B', font: { size: 11 } }
            }
        }
    }
});

// Graphique statuts (donut)
const statutColors = {
    'Confirmée':  '#10B981',
    'En attente': '#F59E0B',
    'Annulée':    '#E11D48',
    'Terminée':   '#64748B'
};

const statutLabels = statutData.map(s => s.statut);
const statutValues = statutData.map(s => parseInt(s.nb));
const statutBg = statutLabels.map(l => statutColors[l] || '#94A3B8');

new Chart(document.getElementById('statutChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: statutLabels,
        datasets: [{
            data: statutValues.length > 0 ? statutValues : [1],
            backgroundColor: statutBg.length > 0 ? statutBg : ['#E2E8F0'],
            borderWidth: 0,
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        cutout: '70%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#475569',
                    font: { size: 12, weight: '500' },
                    padding: 12,
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            },
            tooltip: {
                backgroundColor: '#0F172A',
                padding: 12
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
