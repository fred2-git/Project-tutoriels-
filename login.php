<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE nom_utilisateur = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        $ok = false;
        if ($user) {
            if (password_verify($password, $user['mot_de_passe'])) {
                $ok = true;
            } elseif ($password === $user['mot_de_passe']) {
                // Mot de passe en clair → migration automatique vers bcrypt
                $ok = true;
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id_utilisateur = ?")
                    ->execute([$hash, $user['id_utilisateur']]);
            }
        }

        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id_utilisateur'];
            $_SESSION['user_name'] = $user['nom_complet'];
            $_SESSION['user_role'] = $user['role'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Identifiant ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            background-image:
                radial-gradient(ellipse 80% 60% at 20% 0%, rgba(56,189,248,.18) 0%, transparent 60%),
                radial-gradient(ellipse 60% 50% at 80% 100%, rgba(99,102,241,.15) 0%, transparent 60%);
            padding: 24px;
        }

        /* ── Carte ── */
        .login-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 44px 40px 40px;
            width: 100%;
            max-width: 430px;
            box-shadow: 0 25px 60px rgba(0,0,0,.35), 0 0 0 1px rgba(255,255,255,.04);
        }

        /* ── Logo ── */
        .logo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            margin-bottom: 32px;
        }
        .logo-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: linear-gradient(135deg, #38bdf8 0%, #6366f1 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: #fff;
            box-shadow: 0 8px 24px rgba(99,102,241,.35);
        }
        .logo-title {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -.3px;
        }
        .logo-sub {
            font-size: 13px;
            color: #64748b;
            margin-top: 2px;
            text-align: center;
        }

        /* ── Erreur ── */
        .error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 13.5px;
            color: #dc2626;
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 20px;
        }

        /* ── Labels ── */
        .field-label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: .7px;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 8px;
        }

        /* ── Champs ── */
        .input-wrap {
            position: relative;
            margin-bottom: 18px;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 15px;
            pointer-events: none;
        }
        .form-input {
            width: 100%;
            padding: 13px 14px 13px 42px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14.5px;
            font-family: 'Inter', sans-serif;
            color: #0f172a;
            background: #f8fafc;
            transition: border-color .2s, box-shadow .2s, background .2s;
            outline: none;
        }
        .form-input::placeholder { color: #94a3b8; }
        .form-input:focus {
            border-color: #6366f1;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(99,102,241,.12);
        }
        /* Bouton œil */
        .pwd-wrap { position: relative; }
        .pwd-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
            font-size: 14px;
            transition: color .2s;
        }
        .pwd-toggle:hover { color: #475569; }
        .pwd-wrap .form-input { padding-right: 40px; }

        /* ── Bouton principal ── */
        .btn-auth {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #6366f1 0%, #38bdf8 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 6px;
            transition: opacity .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 4px 18px rgba(99,102,241,.4);
            letter-spacing: .2px;
        }
        .btn-auth:hover  { opacity: .92; transform: translateY(-1px); box-shadow: 0 8px 24px rgba(99,102,241,.45); }
        .btn-auth:active { transform: translateY(0); opacity: 1; }

        /* ── Note démo ── */
        .demo-note {
            margin-top: 22px;
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 12.5px;
            color: #0369a1;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .demo-note code {
            background: rgba(3,105,161,.12);
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 12px;
        }

        /* ── Pied ── */
        .login-footer {
            margin-top: 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-card { padding: 32px 24px 28px; }
        }
    </style>
</head>
<body>

<div class="login-card">

    <!-- Logo -->
    <div class="logo-wrap">
        <div class="logo-icon">
            <i class="fas fa-plane-departure"></i>
        </div>
        <div>
            <div class="logo-title"><?= APP_NAME ?></div>
            <div class="logo-sub">Espace de gestion et d'administration des agents</div>
        </div>
    </div>

    <!-- Erreur -->
    <?php if ($error): ?>
    <div class="error-box">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- Formulaire -->
    <form method="POST" action="login.php">

        <label class="field-label" for="username">Identifiant agent</label>
        <div class="input-wrap">
            <i class="fas fa-user input-icon"></i>
            <input
                type="text"
                id="username"
                name="username"
                class="form-input"
                placeholder="Ex: admin"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                autocomplete="username"
                required
                autofocus
            >
        </div>

        <label class="field-label" for="password">Mot de passe</label>
        <div class="input-wrap pwd-wrap">
            <i class="fas fa-lock input-icon"></i>
            <input
                type="password"
                id="password"
                name="password"
                class="form-input"
                placeholder="••••••••"
                autocomplete="current-password"
                required
            >
            <button type="button" class="pwd-toggle" onclick="togglePwd()" title="Afficher / Masquer">
                <i class="fas fa-eye" id="eyeIcon"></i>
            </button>
        </div>

        <button type="submit" class="btn-auth">
            S'authentifier &nbsp;<i class="fas fa-arrow-right"></i>
        </button>
    </form>

    <!-- Note démo -->
    <div class="demo-note">
        <i class="fas fa-info-circle" style="margin-top:1px;flex-shrink:0;"></i>
        <span>
            Compte démo — identifiant : <code>admin</code> &nbsp;·&nbsp; mot de passe : <code>admin123</code>
        </span>
    </div>

    <div class="login-footer">
        &copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; Tous droits réservés
    </div>

</div>

<script>
function togglePwd() {
    var input = document.getElementById('password');
    var icon  = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}
</script>
</body>
</html>
