<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

$id = $_GET['id'] ?? null;
$isEdit = !empty($id);
$pageTitle = $isEdit ? "Modifier client" : "Nouveau client";

$client = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '', 'passeport' => ''];
$error = '';

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM client WHERE id_client = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();
    if (!$client) {
        flash('danger', 'Client introuvable');
        header('Location: clients.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nom'       => trim($_POST['nom']),
        'prenom'    => trim($_POST['prenom']),
        'email'     => trim($_POST['email']),
        'telephone' => trim($_POST['telephone']),
        'passeport' => trim($_POST['passeport'])
    ];

    try {
        if ($isEdit) {
            $stmt = $pdo->prepare("UPDATE client SET nom=?, prenom=?, email=?, telephone=?, passeport=? WHERE id_client=?");
            $stmt->execute([...array_values($data), $id]);
            flash('success', 'Client mis à jour avec succès !');
        } else {
            $stmt = $pdo->prepare("INSERT INTO client (nom, prenom, email, telephone, passeport) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(array_values($data));
            flash('success', 'Client ajouté avec succès !');
        }
        header('Location: clients.php');
        exit;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Cette adresse email est déjà utilisée par un autre client.";
        } else {
            $error = "Erreur : " . $e->getMessage();
        }
        $client = array_merge($client, $data);
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <h2><i class="fas fa-<?= $isEdit ? 'user-edit' : 'user-plus' ?>"></i> <?= $pageTitle ?></h2>
    <a href="clients.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-2"></i>Retour</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= $error ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card form-card">
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($client['nom']) ?>" required maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($client['prenom']) ?>" required maxlength="50">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($client['email']) ?>" required maxlength="100">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($client['telephone'] ?? '') ?>" maxlength="20">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">N° Passeport</label>
                            <input type="text" name="passeport" class="form-control" value="<?= htmlspecialchars($client['passeport'] ?? '') ?>" maxlength="30">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="clients.php" class="btn btn-secondary">Annuler</a>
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
