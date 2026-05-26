<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$pageTitle = "Nouvelle réservation";

// Voyage présélectionné depuis la liste des voyages
$voyageSelectionne = $_GET['id_voyage'] ?? '';
$clientSelectionne = $_GET['id_client'] ?? '';
$error = '';

// Clients disponibles
$clients = $pdo->query("SELECT * FROM client ORDER BY nom, prenom")->fetchAll();

// Voyages disponibles (places > 0 et date >= aujourd'hui)
$voyages = $pdo->query("
    SELECT v.*, d.ville, d.pays
    FROM voyage v
    JOIN destination d ON v.id_destination = d.id_destination
    WHERE v.places_dispo > 0 AND v.date_depart >= CURDATE()
    ORDER BY v.date_depart ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_client = $_POST['id_client'];
    $id_voyage = $_POST['id_voyage'];
    $nb_personnes = (int)$_POST['nb_personnes'];
    $statut = $_POST['statut'] ?? 'Confirmée';

    // Récupérer le voyage et vérifier les places
    $stmt = $pdo->prepare("SELECT * FROM voyage WHERE id_voyage = ?");
    $stmt->execute([$id_voyage]);
    $voyage = $stmt->fetch();

    if (!$voyage) {
        $error = "Voyage introuvable.";
    } elseif ($nb_personnes < 1) {
        $error = "Le nombre de personnes doit être au moins 1.";
    } elseif ($nb_personnes > $voyage['places_dispo']) {
        $error = "Places insuffisantes : seulement {$voyage['places_dispo']} place(s) disponible(s).";
    } else {
        // Calcul automatique du total
        $total = $voyage['prix'] * $nb_personnes;

        try {
            $pdo->beginTransaction();

            // Insérer la réservation
            $stmt = $pdo->prepare("INSERT INTO reservation (id_client, id_voyage, nb_personnes, total, statut) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_client, $id_voyage, $nb_personnes, $total, $statut]);
            $resaId = $pdo->lastInsertId();

            // Décrémenter les places (sauf si en attente)
            if ($statut !== 'Annulée') {
                $stmt = $pdo->prepare("UPDATE voyage SET places_dispo = places_dispo - ? WHERE id_voyage = ?");
                $stmt->execute([$nb_personnes, $id_voyage]);
            }

            $pdo->commit();
            flash('success', "Réservation créée avec succès ! Total : " . formatPrix($total));
            header('Location: reservation_view.php?id=' . $resaId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-ticket-alt"></i> Nouvelle réservation</h2>
    <a href="reservations.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
<?php endif; ?>

<?php if (count($voyages) === 0): ?>
    <div class="alert alert-warning">
        <i class="fas fa-info-circle me-2"></i>
        Aucun voyage disponible pour réservation.
        <a href="voyage_form.php">Créer un voyage</a>.
    </div>
<?php elseif (count($clients) === 0): ?>
    <div class="alert alert-warning">
        <i class="fas fa-info-circle me-2"></i>
        Aucun client enregistré.
        <a href="client_form.php">Ajouter un client</a>.
    </div>
<?php else: ?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card form-card">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Client <span class="text-danger">*</span></label>
                        <select name="id_client" id="id_client" class="form-select" required>
                            <option value="">-- Sélectionner un client --</option>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?= $c['id_client'] ?>" <?= $clientSelectionne == $c['id_client'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?> - <?= htmlspecialchars($c['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Vous pouvez aussi <a href="client_form.php">ajouter un nouveau client</a></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Voyage <span class="text-danger">*</span></label>
                        <select name="id_voyage" id="id_voyage" class="form-select" required>
                            <option value="">-- Sélectionner un voyage --</option>
                            <?php foreach ($voyages as $v): ?>
                                <option value="<?= $v['id_voyage'] ?>"
                                        data-prix="<?= $v['prix'] ?>"
                                        data-places="<?= $v['places_dispo'] ?>"
                                        <?= $voyageSelectionne == $v['id_voyage'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($v['nom']) ?> - <?= htmlspecialchars($v['ville']) ?>
                                    (<?= formatDate($v['date_depart']) ?>) - <?= formatPrix($v['prix']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="places_info" class="text-muted"></small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombre de personnes <span class="text-danger">*</span></label>
                            <input type="number" name="nb_personnes" id="nb_personnes" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Statut <span class="text-danger">*</span></label>
                            <select name="statut" class="form-select">
                                <option value="Confirmée">Confirmée</option>
                                <option value="En attente">En attente</option>
                            </select>
                        </div>
                    </div>

                    <input type="hidden" name="total" id="total_hidden">

                    <div class="total-display-card">
                        <div class="total-display-label">Total à payer</div>
                        <div class="total-display-value" id="total_display">0 FCFA</div>
                        <div class="total-display-formula">Prix unitaire × Nombre de personnes</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="reservations.php" class="btn btn-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>Confirmer la réservation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
