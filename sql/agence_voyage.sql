-- ============================================================
-- BASE DE DONNÉES : AGENCE DE VOYAGE
-- Projet Tuteuré B1 2025/2026
-- ============================================================

DROP DATABASE IF EXISTS agence_voyage;
CREATE DATABASE agence_voyage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agence_voyage;

-- ============================================================
-- TABLE : utilisateurs (agents de voyage)
-- ============================================================
CREATE TABLE utilisateurs (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom_utilisateur VARCHAR(50) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    nom_complet VARCHAR(100) NOT NULL,
    role VARCHAR(20) DEFAULT 'agent',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE : DESTINATION
-- ============================================================
CREATE TABLE destination (
    id_destination INT AUTO_INCREMENT PRIMARY KEY,
    pays VARCHAR(50) NOT NULL,
    ville VARCHAR(50) NOT NULL,
    description TEXT,
    image_url VARCHAR(500)
);

-- ============================================================
-- TABLE : VOYAGE
-- ============================================================
CREATE TABLE voyage (
    id_voyage INT AUTO_INCREMENT PRIMARY KEY,
    id_destination INT NOT NULL,
    nom VARCHAR(80) NOT NULL,
    date_depart DATE NOT NULL,
    date_retour DATE NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    places_dispo INT NOT NULL DEFAULT 0,
    transport VARCHAR(50) DEFAULT 'Avion',
    FOREIGN KEY (id_destination) REFERENCES destination(id_destination) ON DELETE CASCADE
);

-- ============================================================
-- TABLE : CLIENT
-- ============================================================
CREATE TABLE client (
    id_client INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telephone VARCHAR(20),
    passeport VARCHAR(30)
);

-- ============================================================
-- TABLE : RESERVATION
-- ============================================================
CREATE TABLE reservation (
    id_reservation INT AUTO_INCREMENT PRIMARY KEY,
    id_client INT NOT NULL,
    id_voyage INT NOT NULL,
    date_resa DATETIME DEFAULT CURRENT_TIMESTAMP,
    nb_personnes INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    statut VARCHAR(20) DEFAULT 'Confirmée',
    FOREIGN KEY (id_client) REFERENCES client(id_client) ON DELETE CASCADE,
    FOREIGN KEY (id_voyage) REFERENCES voyage(id_voyage) ON DELETE CASCADE
);

-- ============================================================
-- DONNÉES DE BASE
-- ============================================================

-- Utilisateurs par défaut
-- Accès démo : admin / admin123  |  agent1 / agent123
INSERT INTO utilisateurs (nom_utilisateur, mot_de_passe, nom_complet, role) VALUES
('admin', 'admin123', 'Administrateur', 'admin'),
('agent1', 'agent123', 'Marie Dupont', 'agent');

-- Destinations (avec photos depuis Unsplash)
INSERT INTO destination (pays, ville, description, image_url) VALUES
('France', 'Paris', 'La capitale française, ville lumière, célèbre pour la Tour Eiffel et le Louvre.', 'https://images.unsplash.com/photo-1502602898657-3e91760cbb34?w=600&h=400&fit=crop'),
('Italie', 'Rome', 'La ville éternelle, riche en histoire avec le Colisée et le Vatican.', 'https://images.unsplash.com/photo-1552832230-c0197dd311b5?w=600&h=400&fit=crop'),
('Maroc', 'Marrakech', 'Ville impériale du Maroc, célèbre pour sa médina et la place Jemaa el-Fna.', 'https://images.unsplash.com/photo-1539020140153-e479b8c5b6a4?w=600&h=400&fit=crop'),
('Japon', 'Tokyo', 'Capitale futuriste mêlant tradition et modernité.', 'https://images.unsplash.com/photo-1540959733332-eab4deabeeaf?w=600&h=400&fit=crop'),
('Cameroun', 'Yaoundé', 'Capitale politique du Cameroun, surnommée la ville aux sept collines.', 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=600&h=400&fit=crop'),
('Sénégal', 'Dakar', 'Capitale du Sénégal, ville côtière vibrante en Afrique de l''Ouest.', 'https://images.unsplash.com/photo-1571219774317-9c4b39b96fec?w=600&h=400&fit=crop'),
('Égypte', 'Le Caire', 'Capitale égyptienne, proche des pyramides de Gizeh.', 'https://images.unsplash.com/photo-1539650116574-75c0c6d73c0e?w=600&h=400&fit=crop'),
('États-Unis', 'New York', 'La grande pomme, capitale mondiale des affaires et de la culture.', 'https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?w=600&h=400&fit=crop');

-- Voyages
INSERT INTO voyage (id_destination, nom, date_depart, date_retour, prix, places_dispo, transport) VALUES
(1, 'Week-end à Paris', '2026-06-15', '2026-06-18', 450000.00, 20, 'Avion'),
(2, 'Découverte de Rome', '2026-07-10', '2026-07-17', 750000.00, 15, 'Avion'),
(3, 'Aventure à Marrakech', '2026-08-05', '2026-08-12', 550000.00, 25, 'Avion'),
(4, 'Tokyo Expérience', '2026-09-01', '2026-09-10', 1200000.00, 10, 'Avion'),
(5, 'Séjour à Yaoundé', '2026-06-20', '2026-06-25', 150000.00, 30, 'Bus'),
(6, 'Escapade à Dakar', '2026-07-25', '2026-07-30', 350000.00, 18, 'Avion'),
(7, 'Mystères d''Égypte', '2026-10-12', '2026-10-20', 900000.00, 12, 'Avion'),
(8, 'New York City Break', '2026-11-15', '2026-11-22', 1500000.00, 8, 'Avion');

-- Clients
INSERT INTO client (nom, prenom, email, telephone, passeport) VALUES
('Mbarga', 'Jean', 'jean.mbarga@email.com', '+237 670 123 456', 'CMR123456'),
('Tchoumi', 'Sophie', 'sophie.tchoumi@email.com', '+237 691 234 567', 'CMR234567'),
('Nguemo', 'Pierre', 'pierre.nguemo@email.com', '+237 677 345 678', 'CMR345678'),
('Fotso', 'Aminata', 'aminata.fotso@email.com', '+237 695 456 789', 'CMR456789'),
('Belinga', 'Thomas', 'thomas.belinga@email.com', '+237 681 567 890', 'CMR567890'),
('Eyenga', 'Carine', 'carine.eyenga@email.com', '+237 678 678 901', 'CMR678901');

-- Réservations
INSERT INTO reservation (id_client, id_voyage, nb_personnes, total, statut) VALUES
(1, 1, 2, 900000.00, 'Confirmée'),
(2, 3, 3, 1650000.00, 'Confirmée'),
(3, 5, 1, 150000.00, 'Confirmée'),
(4, 2, 2, 1500000.00, 'En attente'),
(5, 6, 4, 1400000.00, 'Confirmée');
