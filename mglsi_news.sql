-- ============================================================
--  MGLSI NEWS — Base de données complète
--  Projet Architecture Logicielle
-- ============================================================

CREATE DATABASE IF NOT EXISTS mglsi_news CHARACTER SET utf8 COLLATE utf8_general_ci;
USE mglsi_news;

-- ── Tables ──────────────────────────────────────────────────

DROP TABLE IF EXISTS Article;
DROP TABLE IF EXISTS Categorie;
DROP TABLE IF EXISTS Utilisateur;
DROP TABLE IF EXISTS Jeton;

CREATE TABLE Categorie (
    id      INT PRIMARY KEY AUTO_INCREMENT,
    libelle VARCHAR(50) NOT NULL
);

CREATE TABLE Article (
    id               INT PRIMARY KEY AUTO_INCREMENT,
    titre            VARCHAR(255) NOT NULL,
    contenu          TEXT NOT NULL,
    dateCreation     DATETIME DEFAULT NOW(),
    dateModification DATETIME DEFAULT NOW(),
    categorie        INT,
    CONSTRAINT fk_cat FOREIGN KEY (categorie) REFERENCES Categorie(id)
);

CREATE TABLE Utilisateur (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    login       VARCHAR(50) UNIQUE NOT NULL,
    motDePasse  VARCHAR(255) NOT NULL,       -- stocké en SHA256
    role        ENUM('visiteur','editeur','admin') DEFAULT 'visiteur'
);

CREATE TABLE Jeton (
    id            INT PRIMARY KEY AUTO_INCREMENT,
    valeur        VARCHAR(255) UNIQUE NOT NULL,
    dateCreation  DATETIME DEFAULT NOW()
);

-- ── Données de test ─────────────────────────────────────────

INSERT INTO Categorie (libelle) VALUES
    ('Sport'), ('Santé'), ('Education'), ('Politique');

INSERT INTO Article (titre, contenu, categorie) VALUES
    ('Première victoire du Sénégal',
     'Le Sénégal a décroché une victoire historique lors de ce match tant attendu, s\'imposant face à son adversaire grâce à une performance collective remarquable. Les Lions de la Téranga ont dominé les débats dès le coup d\'envoi, portés par un public en feu au stade Léopold Sédar Senghor.',
     1),
    ('Election en Mauritanie',
     'La Mauritanie a organisé ses élections présidentielles dans un climat globalement apaisé, sous la surveillance d\'observateurs internationaux venus de plusieurs pays africains et européens. La commission électorale nationale indépendante a annoncé que les résultats provisoires seraient publiés dans les 48 heures.',
     4),
    ('Début de la CAN',
     'Le coup d\'envoi de la Coupe d\'Afrique des Nations a été donné hier soir dans une atmosphère électrique, marquant le début d\'un tournoi qui réunit les meilleures sélections du continent africain. Des millions de téléspectateurs à travers l\'Afrique suivent avec passion cette édition prometteuse.',
     1),
    ('Pétrole au Sénégal',
     'Le Sénégal entre dans une nouvelle ère de son histoire économique avec le lancement officiel de l\'exploitation de ses ressources pétrolières et gazières offshore. Le gouvernement a confirmé que les premières productions commerciales sont désormais effectives.',
     4),
    ('Inauguration d\'un ENO à l\'UVS',
     'L\'Université Virtuelle du Sénégal a inauguré aujourd\'hui un nouvel Espace Numérique Ouvert dans le cadre de sa politique d\'expansion et de démocratisation de l\'enseignement supérieur à travers tout le territoire national.',
     3),
    ('Nouveau vaccin contre le paludisme',
     'Les chercheurs africains ont annoncé des résultats encourageants dans le développement d\'un nouveau vaccin contre le paludisme, une maladie qui touche des millions de personnes sur le continent chaque année. Les essais cliniques menés au Sénégal, au Mali et en Côte d\'Ivoire montrent une efficacité de 78%.',
     2),
    ('Réforme du système éducatif',
     'Le ministère de l\'Education nationale a présenté une nouvelle réforme visant à moderniser le système éducatif sénégalais. Cette réforme prévoit l\'introduction du numérique dans toutes les écoles primaires d\'ici 2026 et la révision des programmes scolaires pour mieux répondre aux besoins du marché du travail.',
     3);

-- ── Utilisateurs (mot de passe = SHA256 de "passer") ────────
-- SHA256("passer") = 8948ef4b4b4826de6d4e2d12efce9b64

INSERT INTO Utilisateur (login, motDePasse, role) VALUES
    ('admin',   SHA2('passer', 256), 'admin'),
    ('editeur', SHA2('passer', 256), 'editeur'),
    ('visiteur',SHA2('passer', 256), 'visiteur');

-- ── Jeton SOAP de test ───────────────────────────────────────
INSERT INTO Jeton (valeur) VALUES ('JETON-TEST-MGLSI-2024');
