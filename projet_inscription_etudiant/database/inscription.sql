-- =====================================================
-- Projet de mi-semestre : Gestion des inscriptions
-- Export complet : structure + données (25 étudiants)
-- Import : phpMyAdmin > Importer (base vide ou existante)
-- Compte de départ : herinandrasana@gmail.com / 1234
-- =====================================================

-- Encodage UTF-8 pour les accents, quel que soit l'outil d'import
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS gestion_inscriptions
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_inscriptions;

-- On repart de zéro (ordre inverse des clés étrangères)
DROP TABLE IF EXISTS inscriptions;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS parcours;
DROP TABLE IF EXISTS departements;
DROP TABLE IF EXISTS users;

-- 1) Utilisateurs de l'application
CREATE TABLE users (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nom          VARCHAR(100) NOT NULL,
  email        VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,                  -- haché avec password_hash()
  role         ENUM('admin','secretaire') NOT NULL DEFAULT 'secretaire',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2) Départements : le préfixe (10, 20, 30...) sert à fabriquer le matricule
CREATE TABLE departements (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nom     VARCHAR(100) NOT NULL UNIQUE,
  code    VARCHAR(10)  NOT NULL UNIQUE,
  prefixe TINYINT UNSIGNED NOT NULL UNIQUE              -- 10 à 99 : un département = une plage de 1000 matricules
) ENGINE=InnoDB;

-- 3) Parcours : un département en possède au moins deux
--    ON DELETE CASCADE : supprimer un département (sans étudiants) supprime ses parcours
CREATE TABLE parcours (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nom            VARCHAR(100) NOT NULL,
  departement_id INT NOT NULL,
  UNIQUE (departement_id, nom),
  FOREIGN KEY (departement_id) REFERENCES departements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4) Étudiants : student_id = le matricule (5 chiffres, généré par le programme)
--    archive = 1 : étudiant « supprimé » mais gardé, pour ne jamais réattribuer son matricule
--    Pas de ON DELETE CASCADE ici : on ne peut pas supprimer un département ou un parcours qui a des étudiants
CREATE TABLE students (
  student_id     INT(5) UNSIGNED NOT NULL PRIMARY KEY,
  nom            VARCHAR(100) NOT NULL,
  prenom         VARCHAR(100) NOT NULL,
  date_naissance DATE NOT NULL,
  sexe           ENUM('M','F') NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  telephone      VARCHAR(20)  NULL,                     -- texte, pas un nombre (0 au début, +261...)
  ville          VARCHAR(100) NULL,
  departement_id INT NOT NULL,
  parcours_id    INT NOT NULL,
  photo          VARCHAR(255) NULL,                     -- nom du fichier dans uploads/
  archive        TINYINT(1) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (departement_id) REFERENCES departements(id),
  FOREIGN KEY (parcours_id)    REFERENCES parcours(id)
) ENGINE=InnoDB;

-- 5) Inscriptions : une ligne par étudiant et par année (réinscription = nouvelle ligne, même matricule)
CREATE TABLE inscriptions (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  student_id       INT(5) UNSIGNED NOT NULL,
  annee_academique VARCHAR(9) NOT NULL,                 -- ex. 2026-2027
  type             ENUM('inscription','reinscription') NOT NULL,
  statut           ENUM('en_attente','validee','refusee') NOT NULL DEFAULT 'en_attente',
  niveau           ENUM('L1','L2','L3','M1','M2') NOT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, annee_academique),                -- une seule inscription par année
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== Données =====
INSERT INTO users (nom, email, mot_de_passe, role) VALUES
('Administrateur','herinandrasana@gmail.com','$2y$10$.1AzSY0fHc1PQrk7Q.h6nOZoc0jj41z8BqDYmg/nYeUqtWGRS7iN6','admin');

INSERT INTO departements (id, nom, code, prefixe) VALUES
(1,'Théologie','THEO',10),
(2,'Gestion','GEST',20),
(3,'Informatique','INFO',30),
(4,'Droit','DROI',40);

INSERT INTO parcours (id, nom, departement_id) VALUES
(1,'Théologie pastorale',1),
(2,'Études bibliques',1),
(3,'Comptabilité et finance',2),
(4,'Marketing',2),
(5,'Génie logiciel',3),
(6,'Réseaux et systèmes',3),
(7,'Droit privé',4),
(8,'Droit public',4);

INSERT INTO students (student_id, nom, prenom, date_naissance, sexe, email, telephone, ville, departement_id, parcours_id, archive, created_at) VALUES
(30000,'Rakotoarisoa','Hery','2004-03-12','M','hery.rakotoarisoa@mail.com','0341000000','Antananarivo',3,5,0,'2026-12-01 09:30:00'),
(30001,'Rasoanirina','Fanja','2005-07-21','F','fanja.rasoanirina@mail.com','0328919123','Antsirabe',3,5,0,'2026-12-02 09:30:00'),
(30002,'Randrianasolo','Tahina','2003-11-02','M','tahina.randrianasolo@mail.com','0337838247','Toamasina',3,5,0,'2026-12-03 09:30:00'),
(30003,'Razafindrakoto','Mialy','2004-01-30','F','mialy.razafindrakoto@mail.com','0386757371','Fianarantsoa',3,6,0,'2025-09-13 10:00:00'),
(30004,'Andrianarivo','Nirina','2002-09-14','M','nirina.andrianarivo@mail.com','0345676495','Antananarivo',3,6,0,'2026-12-02 09:30:00'),
(30005,'Ravelonarivo','Lalaina','2005-05-05','F','lalaina.ravelonarivo@mail.com','0324595619','Mahajanga',3,5,0,'2026-12-03 09:30:00'),
(30006,'Rajaonarison','Tsiory','2003-12-19','M','tsiory.rajaonarison@mail.com','0333514743','Toliara',3,6,0,'2026-11-09 14:15:00'),
(30007,'Rabemananjara','Haja','2006-02-08','M','haja.rabemananjara@mail.com','0382433867','Antananarivo',3,5,0,'2026-11-10 14:15:00'),
(30008,'Raharimalala','Voahangy','2004-08-25','F','voahangy.raharimalala@mail.com','0341352991','Ambohitrimanjaka',3,6,0,'2026-11-11 14:15:00'),
(10000,'Rasolofomanana','Toky','2001-06-10','M','toky.rasolofomanana@mail.com','0329272114','Antananarivo',1,1,0,'2025-09-19 10:00:00'),
(10001,'Ratsimbazafy','Aina','2003-04-17','F','aina.ratsimbazafy@mail.com','0338191238','Antsirabe',1,2,0,'2026-11-13 14:15:00'),
(10002,'Andriamahefa','Mamy','2000-10-03','M','mamy.andriamahefa@mail.com','0387110362','Fianarantsoa',1,1,0,'2026-11-14 14:15:00'),
(10003,'Rakotonirina','Sarobidy','2002-02-27','F','sarobidy.rakotonirina@mail.com','0346029486','Toamasina',1,2,0,'2026-11-15 14:15:00'),
(10004,'Ramanantsoa','Ony','2004-09-09','M','ony.ramanantsoa@mail.com','0324948610','Antananarivo',1,1,0,'2026-10-15 11:00:00'),
(20000,'Rasamoelina','Fenitra','2004-05-16','F','fenitra.rasamoelina@mail.com','0333867734','Antananarivo',2,3,0,'2025-09-24 10:00:00'),
(20001,'Andrianjafy','Kanto','2003-01-22','F','kanto.andrianjafy@mail.com','0382786858','Mahajanga',2,4,0,'2026-10-17 11:00:00'),
(20002,'Ramarosandratana','Rindra','2002-07-31','M','rindra.ramarosandratana@mail.com','0341705982','Antsirabe',2,3,0,'2026-10-18 11:00:00'),
(20003,'Rakotomalala','Santatra','2005-03-03','M','santatra.rakotomalala@mail.com','0329625105','Toliara',2,4,0,'2025-09-12 10:00:00'),
(20004,'Randriamampionona','Miora','2004-11-11','F','miora.randriamampionona@mail.com','0338544229','Toamasina',2,3,0,'2026-10-20 11:00:00'),
(20005,'Rafanomezantsoa','Nomena','2003-06-06','M','nomena.rafanomezantsoa@mail.com','0387463353','Antananarivo',2,4,0,'2026-10-21 11:00:00'),
(40000,'Razanakolona','Hanitra','2004-10-10','F','hanitra.razanakolona@mail.com','0346382477','Antananarivo',4,7,0,'2026-10-22 11:00:00'),
(40001,'Andrianantenaina','Jean','2002-12-01','M','jean.andrianantenaina@mail.com','0325301601','Fianarantsoa',4,8,0,'2025-09-16 10:00:00'),
(40002,'Rakotovao','Marie','2003-08-18','F','marie.rakotovao@mail.com','0334220725','Toamasina',4,7,0,'2026-10-24 11:00:00'),
(40003,'Rasolonjatovo','Mario','2005-01-15','M','mario.rasolonjatovo@mail.com','0383139849','Antsirabe',4,8,0,'2025-09-18 10:00:00'),
(40004,'Randrianarisoa','Soa','2004-04-04','F','soa.randrianarisoa@mail.com','0342058973','Mahajanga',4,7,0,'2026-10-26 11:00:00');

INSERT INTO inscriptions (student_id, annee_academique, type, statut, niveau, created_at) VALUES
(30000,'2026-2027','inscription','en_attente','L1','2026-12-01 09:30:00'),
(30001,'2026-2027','inscription','validee','L1','2026-12-02 09:30:00'),
(30002,'2026-2027','inscription','validee','L2','2026-12-03 09:30:00'),
(30003,'2025-2026','inscription','validee','L1','2025-09-13 10:00:00'),
(30003,'2026-2027','reinscription','validee','L2','2026-09-20 10:00:00'),
(30004,'2026-2027','inscription','validee','L1','2026-12-02 09:30:00'),
(30005,'2026-2027','inscription','refusee','M1','2026-12-03 09:30:00'),
(30006,'2026-2027','inscription','validee','L1','2026-11-09 14:15:00'),
(30007,'2026-2027','inscription','en_attente','L1','2026-11-10 14:15:00'),
(30008,'2026-2027','inscription','validee','L2','2026-11-11 14:15:00'),
(10000,'2025-2026','inscription','validee','L1','2025-09-19 10:00:00'),
(10000,'2026-2027','reinscription','validee','L2','2026-09-20 10:00:00'),
(10001,'2026-2027','inscription','validee','L1','2026-11-13 14:15:00'),
(10002,'2026-2027','inscription','validee','M1','2026-11-14 14:15:00'),
(10003,'2026-2027','inscription','validee','L1','2026-11-15 14:15:00'),
(10004,'2026-2027','inscription','validee','L1','2026-10-15 11:00:00'),
(20000,'2025-2026','inscription','validee','L1','2025-09-24 10:00:00'),
(20000,'2026-2027','reinscription','en_attente','L2','2026-09-20 10:00:00'),
(20001,'2026-2027','inscription','validee','L3','2026-10-17 11:00:00'),
(20002,'2026-2027','inscription','refusee','L1','2026-10-18 11:00:00'),
(20003,'2025-2026','inscription','validee','L1','2025-09-12 10:00:00'),
(20003,'2026-2027','reinscription','validee','L2','2026-09-20 10:00:00'),
(20004,'2026-2027','inscription','validee','L1','2026-10-20 11:00:00'),
(20005,'2026-2027','inscription','validee','L1','2026-10-21 11:00:00'),
(40000,'2026-2027','inscription','validee','L2','2026-10-22 11:00:00'),
(40001,'2025-2026','inscription','validee','L1','2025-09-16 10:00:00'),
(40001,'2026-2027','reinscription','en_attente','L2','2026-09-20 10:00:00'),
(40002,'2026-2027','inscription','validee','L1','2026-10-24 11:00:00'),
(40003,'2025-2026','inscription','validee','L1','2025-09-18 10:00:00'),
(40003,'2026-2027','reinscription','validee','L2','2026-09-20 10:00:00'),
(40004,'2026-2027','inscription','validee','L1','2026-10-26 11:00:00');
