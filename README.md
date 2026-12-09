# Gestionnaire d'événements universitaires – TP fil rouge (binôme)

> À COMPLÉTER par le binôme : décrire ici l'installation et l'utilisation de VOTRE application.
> Ce README fait partie des livrables (voir le cahier des charges, § Livrables).

## Installation (modèle à adapter)

1. Copier le projet dans `htdocs/events-manager` (ou cloner le dépôt Git).
2. `composer install` — télécharge Twig et tc-lib-pdf, puis génère les polices PDF
   (≈ 140 Mo téléchargés la première fois ; nécessite internet).
3. Démarrer Apache et MariaDB. Dans phpMyAdmin > Importer : `db/schema.sql` puis `db/seed.sql`.
4. `cp config/local.example.php config/local.php`, puis adapter `config/local.php` (mot de passe MariaDB…).
5. Vérifier l'installation : `php tests/smoke.php`
6. Ouvrir <http://localhost/events-manager/public/>
7. Activer le garde-fou Git (une fois par clone) : `git config core.hooksPath .githooks`

## Comptes de démonstration (jeu de données de développement uniquement)

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@univ.example` | `Admin#2026` |
| Étudiant | `etudiant1@univ.example` | `Etudiant#2026` |

## Architecture

Voir le cours de la séance 4. `public/index.php` → `Application` → `Router` → contrôleur (`src/Controller`)
→ service (`src/Service`) / dépôt (`src/Model`) → vue Twig (`templates/`).

## Configuration

`config/app.php` : valeurs par défaut, versionné, **sans secret**. `config/local.php` : propre à chaque machine, **jamais commité**.

## Fonctionnalités réalisées / non réalisées

> À compléter.

## Répartition du travail dans le binôme

> À compléter (voir aussi `git shortlog -sn`).
