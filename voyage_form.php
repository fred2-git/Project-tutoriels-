<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? null;
$isEdit = !empty($id);
$pageTitle = $isEdit ? "Modifier voyage" : "Nouveau voyage";

$voyage = [
    'id_destination' => '',
    'nom' => '',
    'date_depart' => '',
    'date_retour' => '',
    'prix' => '',
    'places_dispo' => '',
    'transport' => 'Avion'
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM voyage WHERE id_voyage = ?");
    $stmt->execute([$id]);
    $voyage = $stmt->fetch();
    if (!$voyage) {
        flash('danger', 'Voyage introuvable');
        header('Location: voyages.php');
        exit;
    }
}

// Liste des destinations
$destinations = $pdo->query("SELECT * FROM destination ORDER BY pays, ville")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_destination' => $_POST['id_destination'],
        'nom'            => trim($_POST['nom']),
        'date_depart'    => $_POST['date_depart'],
        'date_retour'    => $_POST['date_retour'],
        'prix'           => $_POST['prix'],
        'places_dispo'   => $_POST['places_dispo'],
        'transport'      => $_POST['transport']
    ];

    if ($isEdit) {
        $stmt = $pdo->prepare("UPDATE voyage SET id_destination=?, nom=?, date_depart=?, date_retour=?, prix=?, places_dispo=?, transport=? WHERE id_voyage=?");
        $stmt->execute([...array_values($data), $id]);
        flash('success', 'Voyage mis à jour avec succès !');
    } else {
        $stmt = $pdo->prepare("INSERT INTO voyage (id_destination, nom, date_depart, date_retour, prix, places_dispo, transport) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(array_values($data));
        flash('success', 'Voyage créé avec succès !');
    }
    header('Location: voyages.php');
    exit;
}

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i> <?= $pageTitle ?></h2>
    <a href="voyages.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card form-card">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Nom du voyage <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($voyage['nom']) ?>" required maxlength="80">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Transport <span class="text-danger">*</span></label>
                            <select name="transport" class="form-select" required>
                                <option value="Avion" <?= $voyage['transport']==='Avion'?'selected':'' ?>>✈️ Avion</option>
                                <option value="Bus" <?= $voyage['transport']==='Bus'?'selected':'' ?>>🚌 Bus</option>
                                <option value="Train" <?= $voyage['transport']==='Train'?'selected':'' ?>>🚆 Train</option>
                                <option value="Bateau" <?= $voyage['transport']==='Bateau'?'selected':'' ?>>🚢 Bateau</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Destination <span class="text-danger">*</span></label>
                        <select name="id_destination" class="form-select" required>
                            <option value="">-- Sélectionner une destination --</option>
                            <?php foreach ($destinations as $d): ?>
                                <option value="<?= $d['id_destination'] ?>" <?= $voyage['id_destination'] == $d['id_destination'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['ville']) ?>, <?= htmlspecialchars($d['pays']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (count($destinations) === 0): ?>
                            <small class="text-danger">Aucune destination disponible. <a href="destination_form.php">Créez-en une</a>.</small>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date de départ <span class="text-danger">*</span></label>
                            <input type="date" name="date_depart" class="form-control" value="<?= $voyage['date_depart'] ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date de retour <span class="text-danger">*</span></label>
                            <input type="date" name="date_retour" class="form-control" value="<?= $voyage['date_retour'] ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prix par personne (<?= DEVISE ?>) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="prix" class="form-control" value="<?= $voyage['prix'] ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Places disponibles <span class="text-danger">*</span></label>
                            <input type="number" min="0" name="places_dispo" class="form-control" value="<?= $voyage['places_dispo'] ?>" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="voyages.php" class="btn btn-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?= $isEdit ? 'Mettre à jour' : 'Enregistrer' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
