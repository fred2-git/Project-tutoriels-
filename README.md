# 🛫 Agence Voyage Express

> Application PHP de gestion d'une agence de voyage  
> **Projet Tuteuré B1 - 2025/2026**

---

## 📋 Description

Application web complète développée en PHP/MySQL permettant la gestion :
- des **destinations** (pays, villes, descriptions)
- des **voyages** (avec date, prix, places disponibles, transport)
- des **clients** (avec coordonnées et passeport)
- des **réservations** (avec calcul automatique du total et gestion des places)

---

## ✨ Fonctionnalités

### Gestion BREAD complète (Browse, Read, Edit, Add, Delete)
- ✅ Création, lecture, modification, suppression pour chaque entité
- ✅ Recherche et filtrage sur toutes les listes
- ✅ Vues détaillées avec données relationnelles

### Fonctionnalités métier
- 🔐 **Authentification** avec sessions PHP et mots de passe hashés (`password_hash`)
- 📊 **Dashboard** avec statistiques (CA, voyages à venir, réservations récentes)
- 🎫 **Réservation** avec calcul automatique du total (prix × nb_personnes)
- ➖ **Décrémentation automatique** des places après réservation
- ↩️ **Annulation** avec **recrédit automatique** des places (transaction SQL)
- 🔗 **Jointure triple** (réservation + client + voyage + destination)
- 📄 **Génération PDF** de chaque réservation (via impression navigateur → Enregistrer en PDF)
- 🛡️ **Protection contre les injections SQL** (PDO + requêtes préparées)
- 🛡️ **Protection XSS** (htmlspecialchars partout)

### UX/UI
- 🎨 Design moderne avec Bootstrap 5 + Font Awesome
- 📱 Interface responsive
- 💾 Messages flash après actions
- ⚠️ Confirmations JavaScript pour suppressions/annulations

---

## 🗂️ Structure des fichiers

```
agence_voyage/
├── assets/
│   ├── css/style.css           # Styles personnalisés
│   └── js/app.js               # Calcul total + confirmations
├── config/
│   └── database.php            # Connexion PDO
├── includes/
│   ├── auth.php                # Vérification de session + helpers
│   ├── header.php              # Barre de navigation
│   └── footer.php              # Pied de page
├── sql/
│   └── agence_voyage.sql       # Script de création + données démo
├── index.php                   # Point d'entrée
├── login.php / logout.php      # Authentification
├── dashboard.php               # Tableau de bord
├── destinations.php            # Liste
├── destination_form.php        # Ajout / Modification
├── destination_view.php        # Détails
├── destination_delete.php      # Suppression
├── voyages.php / voyage_*.php  # Idem pour voyages
├── clients.php / client_*.php  # Idem pour clients
├── reservations.php            # Liste avec jointure triple
├── reservation_form.php        # Nouvelle réservation
├── reservation_view.php        # Détails
├── reservation_cancel.php      # Annulation + recrédit places
└── reservation_pdf.php         # Génération du PDF
```

---

## 🚀 Installation

### Prérequis
- **PHP** ≥ 7.4 (PDO MySQL activé)
- **MySQL** ≥ 5.7 ou **MariaDB** ≥ 10.3
- Serveur web : **Apache** (XAMPP, WAMP, LAMP, MAMP) ou intégré PHP

### Étapes

1. **Cloner / déposer les fichiers** dans votre dossier serveur :
   ```
   C:\xampp\htdocs\agence_voyage\   (Windows / XAMPP)
   /var/www/html/agence_voyage/     (Linux)
   ```

2. **Importer la base de données** :
   - Ouvrir **phpMyAdmin** (`http://localhost/phpmyadmin`)
   - Cliquer sur "Importer"
   - Sélectionner `sql/agence_voyage.sql`
   - Exécuter

   **OU** via la ligne de commande :
   ```bash
   mysql -u root -p < sql/agence_voyage.sql
   ```

3. **Configurer la connexion** dans `config/database.php` si nécessaire :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'agence_voyage');
   define('DB_USER', 'root');
   define('DB_PASS', '');   // mettre votre mot de passe MySQL
   ```

4. **Démarrer le serveur** (Apache + MySQL via XAMPP).

5. **Accéder à l'application** :
   ```
   http://localhost/agence_voyage/
   ```

---

## 🔑 Comptes de démonstration

| Utilisateur | Mot de passe | Rôle  |
|-------------|--------------|-------|
| `admin`     | `admin123`   | Admin |
| `agent1`    | `agent123`   | Agent |

> Les mots de passe sont stockés en clair dans la base de données pour faciliter la démonstration.

---

## 📊 Modèle Conceptuel de Données (MCD)

```
DESTINATION ──1,n── VOYAGE ──1,n── RESERVATION ──n,1── CLIENT
```

### Tables

**DESTINATION**
- `id_destination` (PK, AUTO_INCREMENT)
- `pays` (VARCHAR 50)
- `ville` (VARCHAR 50)
- `description` (TEXT)

**VOYAGE**
- `id_voyage` (PK, AUTO_INCREMENT)
- `id_destination` (FK → DESTINATION)
- `nom` (VARCHAR 80)
- `date_depart` (DATE)
- `date_retour` (DATE)
- `prix` (DECIMAL 10,2)
- `places_dispo` (INT)
- `transport` (VARCHAR 50)

**CLIENT**
- `id_client` (PK, AUTO_INCREMENT)
- `nom`, `prenom` (VARCHAR 50)
- `email` (VARCHAR 100, UNIQUE)
- `telephone` (VARCHAR 20)
- `passeport` (VARCHAR 30)

**RESERVATION**
- `id_reservation` (PK, AUTO_INCREMENT)
- `id_client` (FK → CLIENT)
- `id_voyage` (FK → VOYAGE)
- `date_resa` (DATETIME)
- `nb_personnes` (INT)
- `total` (DECIMAL 10,2)
- `statut` (VARCHAR 20) — Confirmée / En attente / Annulée / Terminée

---

## 💡 Génération du PDF (avec FPDF)

L'application utilise **FPDF v1.86** (déjà inclus dans `lib/`) pour générer des **vrais fichiers PDF téléchargeables**.

### Deux types d'export PDF

1. **PDF d'une réservation** (`reservation_pdf.php?id=X`)
   - Reçu complet avec toutes les infos (client + voyage + destination + total)
   - Format A4 portrait avec en-tête bleu, badge de statut, total mis en valeur

2. **PDF de la liste des réservations** (`reservations_pdf.php`)
   - Tableau récapitulatif avec toutes les réservations
   - Format A4 paysage avec stats globales (CA total, nombre de réservations actives)

### Fonctionnement technique

```php
require_once 'lib/fpdf.php';

$pdf = new PDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 10, 'Reservation N° 000001', 0, 1, 'C');
$pdf->Output('I', 'reservation.pdf'); // I = inline, D = download
```

> **Note** : FPDF utilise l'encodage ISO-8859-1, donc une fonction `fpdf_text()` convertit les accents UTF-8 pour éviter les caractères bizarres dans le PDF.

---

## 🔒 Sécurité implémentée

| Mesure | Implémentation |
|--------|----------------|
| Injection SQL | PDO + requêtes préparées |
| XSS | `htmlspecialchars()` sur tous les affichages |
| Mots de passe | Stockés en clair (à hacher en production avec `password_hash()`) |
| Sessions | Vérification sur chaque page protégée |
| Cohérence des données | Transactions SQL pour les réservations / annulations |

---

## 🎓 Auteur

Projet réalisé dans le cadre du **Projet Tuteuré B1 - 2025/2026**.

---

## 📝 Licence

Projet académique - libre utilisation à des fins pédagogiques.
