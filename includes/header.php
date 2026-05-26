<?php
$currentPage  = basename($_SERVER['PHP_SELF'], '.php');
$userInitials = strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1));
$isAdmin      = ($_SESSION['user_role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> — <?= $pageTitle ?? 'Accueil' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ── Bouton déconnexion ── */
        .btn-logout {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            background: rgba(239,68,68,.10);
            color: #ef4444;
            border: 1.5px solid rgba(239,68,68,.25);
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
            transition: background .2s, border-color .2s, transform .15s;
            white-space: nowrap;
        }
        .btn-logout:hover {
            background: rgba(239,68,68,.18);
            border-color: rgba(239,68,68,.5);
            color: #dc2626;
            transform: translateY(-1px);
            text-decoration: none;
        }
        .btn-logout:active { transform: translateY(0); }

        /* ── Info utilisateur dans la navbar ── */
        .navbar-user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 5px 12px 5px 5px;
            border-radius: 10px;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
        }
        .navbar-user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: linear-gradient(135deg, #6366f1, #38bdf8);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .navbar-user-name  { font-size: 13.5px; font-weight: 600; color: #f1f5f9; line-height: 1.2; }
        .navbar-user-role  { font-size: 11px; color: #94a3b8; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">

        <!-- Marque -->
        <a class="navbar-brand" href="dashboard.php">
            <span class="navbar-brand-icon"><i class="fas fa-plane-departure"></i></span>
            <span><?= APP_NAME ?></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <!-- Navigation principale -->
            <ul class="navbar-nav me-auto ms-3">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
                        <i class="fas fa-th-large me-1"></i>Tableau de bord
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['destinations','destination_form','destination_view']) ? 'active' : '' ?>" href="destinations.php">
                        <i class="fas fa-map-marked-alt me-1"></i>Destinations
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['voyages','voyage_form']) ? 'active' : '' ?>" href="voyages.php">
                        <i class="fas fa-plane me-1"></i>Voyages
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['clients','client_form','client_view']) ? 'active' : '' ?>" href="clients.php">
                        <i class="fas fa-users me-1"></i>Clients
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['reservations','reservation_form','reservation_view']) ? 'active' : '' ?>" href="reservations.php">
                        <i class="fas fa-calendar-check me-1"></i>Réservations
                    </a>
                </li>
                <?php if ($isAdmin): ?>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['utilisateurs','utilisateur_form']) ? 'active' : '' ?>" href="utilisateurs.php">
                        <i class="fas fa-users-cog me-1"></i>Utilisateurs
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <!-- Droite : info user + bouton déconnexion -->
            <div class="d-flex align-items-center gap-3">

                <!-- Infos utilisateur connecté -->
                <div class="navbar-user-info d-none d-md-flex">
                    <div class="navbar-user-avatar"><?= $userInitials ?></div>
                    <div>
                        <div class="navbar-user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                        <div class="navbar-user-role"><?= $isAdmin ? '👑 Administrateur' : 'Agent' ?></div>
                    </div>
                </div>

                <!-- Bouton DÉCONNEXION bien visible -->
                <a href="logout.php" class="btn-logout"
                   onclick="return confirm('Voulez-vous vous déconnecter ?')">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>

            </div>
        </div>
    </div>
</nav>

<main class="container-fluid px-4 py-4">
    <?php showFlash(); ?>
