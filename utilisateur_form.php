<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

requireAdmin();

$id       = $_GET['id'] ?? null;
$isEdit   = (bool)$id;
$pageTitle = $isEdit ? "Modifier l'utilisateur" : "Nouvel utilisateur";
$errors   = [];
$success  = '';

// Chargement pour édition
$user = ['nom_utilisateur' => '', 'nom_complet' => '', 'role' => 'agent'];
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        flash('danger', 'Utilisateur introuvable.');
        header('Location: utilisateurs.php');
        exit;
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomUtilisateur = trim($_POST['nom_utilisateur'] ?? '');
    $nomComplet     = trim($_POST['nom_complet'] ?? '');
    $role           = $_POST['role'] ?? 'agent';
    $password       = $_POST['mot_de_passe'] ?? '';
    $passwordConf   = $_POST['mot_de_passe_confirm'] ?? '';

    // Validations
    if (empty($nomUtilisateur)) $errors[] = "Le nom d'utilisateur est obligatoire.";
    if (empty($nomComplet))     $errors[] = "Le nom complet est obligatoire.";
    if (!in_array($role, ['admin', 'agent'])) $errors[] = "Rôle invalide.";

    // Vérifier unicité du nom d'utilisateur
    $checkSql = "SELECT id_utilisateur FROM utilisateurs WHERE nom_utilisateur = ?";
    $checkParams = [$nomUtilisateur];
    if ($isEdit) {
        $checkSql   .= " AND id_utilisateur != ?";
        $checkParams[] = $id;
    }
    $check = $pdo->prepare($checkSql);
    $check->execute($checkParams);
    if ($check->fetch()) {
        $errors[] = "Ce nom d'utilisateur est déjà utilisé.";
    }

    // Mot de passe
    if (!$isEdit && empty($password)) {
        $errors[] = "Le mot de passe est obligatoire pour un nouvel utilisateur.";
    }
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
        }
        if ($password !== $passwordConf) {
            $errors[] = "Les mots de passe ne correspondent pas.";
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom_utilisateur=?, nom_complet=?, role=?, mot_de_passe=? WHERE id_utilisateur=?");
                $stmt->execute([$nomUtilisateur, $nomComplet, $role, $hash, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom_utilisateur=?, nom_complet=?, role=? WHERE id_utilisateur=?");
                $stmt->execute([$nomUtilisateur, $nomComplet, $role, $id]);
            }
            flash('success', "Utilisateur <strong>$nomComplet</strong> modifié avec succès.");
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom_utilisateur, mot_de_passe, nom_complet, role) VALUES (?,?,?,?)");
            $stmt->execute([$nomUtilisateur, $hash, $nomComplet, $role]);
            flash('success', "Utilisateur <strong>$nomComplet</strong> créé avec succès.");
        }
        header('Location: utilisateurs.php');
        exit;
    }

    // Conserver les valeurs saisies en cas d'erreur
    $user = array_merge($user, compact('nomUtilisateur', 'nomComplet', 'role'));
    $user['nom_utilisateur'] = $nomUtilisateur;
    $user['nom_complet']     = $nomComplet;
}

require_once 'includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="utilisateurs.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i>Retour
    </a>
    <div>
        <h1 class="page-title mb-0">
            <i class="fas fa-<?= $isEdit ? 'user-edit' : 'user-plus' ?> me-2 text-primary"></i>
            <?= $pageTitle ?>
        </h1>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-transparent border-0 pt-4 px-4">
                <h5 class="mb-0 fw-semibold">
                    <?= $isEdit ? "Modification du compte" : "Création d'un nouveau compte" ?>
                </h5>
                <p class="text-muted small mb-0">
                    <?= $isEdit ? "Laissez le mot de passe vide pour ne pas le modifier." : "Tous les champs marqués * sont obligatoires." ?>
                </p>
            </div>
            <div class="card-body px-4 pb-4">
                <form method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nom d'utilisateur *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-at"></i></span>
                                <input type="text" name="nom_utilisateur" class="form-control"
                                       value="<?= htmlspecialchars($user['nom_utilisateur']) ?>"
                                       placeholder="ex: agent.dupont" required>
                            </div>
                            <small class="text-muted">Utilisé pour la connexion (sans espaces)</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nom complet *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" name="nom_complet" class="form-control"
                                       value="<?= htmlspecialchars($user['nom_complet']) ?>"
                                       placeholder="ex: Marie Dupont" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">Rôle *</label>
                        <select name="role" class="form-select">
                            <option value="agent"  <?= $user['role'] === 'agent'  ? 'selected' : '' ?>>
                                Agent – Accès standard
                            </option>
                            <option value="admin"  <?= $user['role'] === 'admin'  ? 'selected' : '' ?>>
                                Administrateur – Accès complet (utilisateurs inclus)
                            </option>
                        </select>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-semibold mb-3">
                        <i class="fas fa-lock me-2 text-warning"></i>
                        <?= $isEdit ? "Changer le mot de passe" : "Mot de passe *" ?>
                    </h6>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">
                                Mot de passe <?= $isEdit ? '' : '*' ?>
                            </label>
                            <div class="input-group">
                                <input type="password" name="mot_de_passe" id="pwd1"
                                       class="form-control"
                                       placeholder="<?= $isEdit ? 'Laisser vide = inchangé' : 'Minimum 6 caractères' ?>"
                                       <?= $isEdit ? '' : 'required' ?>>
                                <button type="button" class="btn btn-outline-secondary"
                                        onclick="togglePwd('pwd1','eye1')">
                                    <i class="fas fa-eye" id="eye1"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Confirmer <?= $isEdit ? '' : '*' ?></label>
                            <div class="input-group">
                                <input type="password" name="mot_de_passe_confirm" id="pwd2"
                                       class="form-control"
                                       placeholder="Répétez le mot de passe"
                                       <?= $isEdit ? '' : 'required' ?>>
                                <button type="button" class="btn btn-outline-secondary"
                                        onclick="togglePwd('pwd2','eye2')">
                                    <i class="fas fa-eye" id="eye2"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-2"></i>
                            <?= $isEdit ? "Enregistrer les modifications" : "Créer l'utilisateur" ?>
                        </button>
                        <a href="utilisateurs.php" class="btn btn-outline-secondary px-4">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
