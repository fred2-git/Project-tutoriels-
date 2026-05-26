<?php
/**
 * Authentification + Fonctions utilitaires
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// ============================================================
// FORMATAGE
// ============================================================

function formatPrix($prix) {
    return number_format($prix, 0, ',', ' ') . ' ' . DEVISE;
}

function formatDate($date) {
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($date) {
    if (!$date) return '-';
    return date('d/m/Y H:i', strtotime($date));
}

function formatDateLong($date) {
    if (!$date) return '-';
    $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
             'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $mois[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// ============================================================
// COMPOSANTS UI
// ============================================================

function avatarCircle($nom, $prenom = '', $size = '') {
    $initials = strtoupper(substr($prenom ?: $nom, 0, 1) . substr($nom, 0, 1));
    if (!$prenom) {
        $parts = explode(' ', $nom);
        $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    }
    $colorIndex = (ord(substr($nom, 0, 1)) % 6) + 1;
    $sizeClass  = $size === 'sm' ? 'avatar-sm' : '';
    return "<div class='avatar-circle avatar-{$colorIndex} {$sizeClass}'>{$initials}</div>";
}

function badgeStatut($statut) {
    $config = [
        'Confirmée'  => 'success',
        'En attente' => 'warning',
        'Annulée'    => 'danger',
        'Terminée'   => 'secondary'
    ];
    $type = $config[$statut] ?? 'secondary';
    return "<span class='badge-modern badge-{$type}'>{$statut}</span>";
}

function destinationBackground($url) {
    if (!$url) {
        return "background: linear-gradient(135deg, #4f46e5 0%, #ec4899 100%);";
    }
    return "background-image: url('" . htmlspecialchars($url) . "'); background-size: cover; background-position: center;";
}

function transportIcon($transport) {
    $icons = [
        'Avion'   => 'plane',
        'Bus'     => 'bus',
        'Train'   => 'train',
        'Bateau'  => 'ship',
        'Voiture' => 'car'
    ];
    $icon = $icons[$transport] ?? 'route';
    return "<i class='fas fa-{$icon}'></i>";
}

// ============================================================
// CONTRÔLE D'ACCÈS
// ============================================================

function requireAdmin() {
    if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Accès refusé. Réservé aux administrateurs.'];
        header('Location: dashboard.php');
        exit;
    }
}

// ============================================================
// MESSAGES FLASH
// ============================================================

function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function showFlash() {
    if (isset($_SESSION['flash'])) {
        $type    = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        $icons   = [
            'success' => 'check-circle',
            'danger'  => 'exclamation-triangle',
            'warning' => 'exclamation-circle',
            'info'    => 'info-circle'
        ];
        $icon = $icons[$type] ?? 'info-circle';
        echo "<div class='alert-modern alert-{$type}'>
                <i class='fas fa-{$icon} alert-icon'></i>
                <span>{$message}</span>
                <button type='button' class='alert-modern-close' onclick='this.parentElement.style.display=\"none\"'>
                    <i class='fas fa-times'></i>
                </button>
              </div>";
        unset($_SESSION['flash']);
    }
}
