-- Jeu de données de démonstration (DÉVELOPPEMENT uniquement : comptes et mots de passe connus de tous)
--   admin@univ.example      / Admin#2026
--   etudiant1@univ.example  / Etudiant#2026   (idem pour etudiant2 et etudiant3)
USE events_manager;

INSERT INTO users (nom, email, password_hash, role) VALUES
('Administrateur', 'admin@univ.example',     '$2y$10$..UQPzhfoLX9Ux4QVMh7YOOqCFmqIKZRMVJDHX0gEbE5aGKGcaugC', 'admin'),
('Alice Martin',   'etudiant1@univ.example', '$2y$10$veaFZp6p/E3seCJxDtj9oeVmeVnu3Nob9SNjoNxIGOIBHz2cNkLHS', 'student'),
('Bilal Haddad',   'etudiant2@univ.example', '$2y$10$veaFZp6p/E3seCJxDtj9oeVmeVnu3Nob9SNjoNxIGOIBHz2cNkLHS', 'student'),
('Chloé Nguyen',   'etudiant3@univ.example', '$2y$10$veaFZp6p/E3seCJxDtj9oeVmeVnu3Nob9SNjoNxIGOIBHz2cNkLHS', 'student');

INSERT INTO categories (nom) VALUES ('Conférence'), ('Atelier'), ('Projet'), ('Vie étudiante');

INSERT INTO events (categorie_id, titre, description, lieu, date_debut, date_fin, capacite, statut) VALUES
(1, 'L''IA générative en entreprise',      'Retours d''expérience de trois entreprises lyonnaises.',            'Amphi A',           '2026-10-08 17:00:00', '2026-10-08 19:00:00', 120, 'publie'),
(2, 'Atelier Git pour les binômes',        'Branches, fusions et résolution de conflits.',                       'Salle info 3',      '2026-10-15 14:00:00', '2026-10-15 17:00:00',  24, 'publie'),
(1, 'Cybersécurité : attaques web',        'Démonstrations d''injections SQL, XSS et CSRF.',                     'Amphi B',           '2026-11-19 17:00:00', '2026-11-19 19:00:00', 100, 'publie'),
(2, 'Atelier Docker pour débutants',       'Construire et lancer son premier conteneur.',                        'Salle info 1',      '2026-11-26 14:00:00', '2026-11-26 17:00:00',  20, 'publie'),
(3, 'Présentation des projets de 3A',      'Les binômes présentent leur application finale.',                    'Amphi A',           '2026-12-10 09:00:00', '2026-12-10 12:30:00', 150, 'publie'),
(4, 'Soirée de rentrée du BDE',            'Jeux, musique et buffet.',                                           'Hall principal',    '2026-12-03 19:00:00', '2026-12-03 23:30:00', 200, 'publie'),
(1, 'Carrières en data science',           'Table ronde avec des anciens diplômés.',                             'Amphi B',           '2026-12-17 17:00:00', '2026-12-17 18:30:00',  80, 'publie'),
(2, 'Atelier accessibilité web',           'Auditer un site avec un lecteur d''écran.',                          'Salle info 2',      '2027-01-14 14:00:00', '2027-01-14 17:00:00',  16, 'publie'),
(3, 'Hackathon 24 h',                      'Une nuit pour construire un prototype.',                             'Fablab',            '2027-01-29 18:00:00', '2027-01-30 18:00:00',  40, 'publie'),
(4, 'Tournoi de football inter-promos',    'Équipes de 7 joueurs.',                                              'Gymnase',           '2027-02-06 10:00:00', '2027-02-06 17:00:00',  56, 'publie'),
(1, 'Quantum computing : état des lieux',  'Introduction accessible au calcul quantique.',                       'Amphi A',           '2027-02-25 17:00:00', '2027-02-25 19:00:00', 120, 'publie'),
(2, 'Atelier Alpine.js',                   'Ajouter de l''interactivité sans framework lourd.',                  'Salle info 3',      '2027-03-04 14:00:00', '2027-03-04 16:30:00',   2, 'publie'),
(1, 'Conférence en préparation',           'Brouillon : non visible des étudiants.',                             'À définir',         '2027-04-01 17:00:00', '2027-04-01 19:00:00',  60, 'brouillon'),
(2, 'Atelier annulé (intervenant absent)', 'Annulé : n''apparaît plus dans l''offre.',                           'Salle info 1',      '2027-03-11 14:00:00', '2027-03-11 17:00:00',  20, 'annule');

INSERT INTO registrations (user_id, event_id) VALUES
(2, 1), (3, 1), (4, 1),      -- événement passé : certificats possibles
(2, 2), (2, 3), (3, 3),
(2, 12), (3, 12);            -- l'atelier Alpine.js (2 places) est complet
