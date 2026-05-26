<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? null;
$isEdit = !empty($id);
$pageTitle = $isEdit ? "Modifier destination" : "Nouvelle destination";

$destination = [
    'pays'        => '',
    'ville'       => '',
    'description' => '',
    'image_url'   => ''
];
$error = '';

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM destination WHERE id_destination = ?");
    $stmt->execute([$id]);
    $destination = $stmt->fetch();
    if (!$destination) {
        flash('danger', 'Destination introuvable');
        header('Location: destinations.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'pays'        => trim($_POST['pays']),
        'ville'       => trim($_POST['ville']),
        'description' => trim($_POST['description']),
        'image_url'   => trim($_POST['image_url'])
    ];

    // Validation basique
    if (empty($data['pays']) || empty($data['ville'])) {
        $error = "Le pays et la ville sont obligatoires.";
        $destination = array_merge($destination, $data);
    } else {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE destination SET pays=?, ville=?, description=?, image_url=? WHERE id_destination=?");
                $stmt->execute([...array_values($data), $id]);
                flash('success', 'Destination mise à jour avec succès !');
            } else {
                $stmt = $pdo->prepare("INSERT INTO destination (pays, ville, description, image_url) VALUES (?, ?, ?, ?)");
                $stmt->execute(array_values($data));
                flash('success', 'Destination ajoutée avec succès !');
            }
            header('Location: destinations.php');
            exit;
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
            $destination = array_merge($destination, $data);
        }
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-<?= $isEdit ? 'edit' : 'map-marker-alt' ?>"></i> <?= $pageTitle ?></h2>
    <a href="destinations.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card form-card">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Pays <span class="text-danger">*</span></label>
                            <input type="text" name="pays" class="form-control"
                                   value="<?= htmlspecialchars($destination['pays']) ?>"
                                   required maxlength="50" placeholder="Ex: France">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ville <span class="text-danger">*</span></label>
                            <input type="text" name="ville" class="form-control"
                                   value="<?= htmlspecialchars($destination['ville']) ?>"
                                   required maxlength="50" placeholder="Ex: Paris">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4"
                                  placeholder="Décrivez cette destination..."><?= htmlspecialchars($destination['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">URL de l'image</label>
                        <input type="url" name="image_url" class="form-control"
                               value="<?= htmlspecialchars($destination['image_url'] ?? '') ?>"
                               maxlength="500"
                               placeholder="https://images.unsplash.com/...">
                        <small class="text-muted">Lien vers une image de la destination (Unsplash recommandé).</small>
                    </div>

                    <?php if (!empty($destination['image_url'])): ?>
                        <div class="mb-3">
                            <label class="form-label">Aperçu de l'image</label><br>
                            <img src="<?= htmlspecialchars($destination['image_url']) ?>"
                                 alt="Aperçu"
                                 style="max-height:180px; border-radius:8px; border:1px solid #ddd;">
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="destinations.php" class="btn btn-secondary">Annuler</a>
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
