# Animatch

[![CI](https://github.com/aicinico/animatch/actions/workflows/ci.yml/badge.svg)](https://github.com/aicinico/animatch/actions/workflows/ci.yml)
· [Rapport des tests de bout en bout](https://aicinico.github.io/animatch/)

> Nom provisoire · Projet d'apprentissage · **En cours de développement**

Animatch est une application « à la Tinder » pour l'adoption de chats et de
chiens : l'adoptant fait défiler les animaux des refuges proches de chez lui,
swipe à droite ceux qui l'intéressent, et le refuge accepte ou refuse la
candidature. Une candidature acceptée ouvre une conversation pour organiser
une rencontre.

## Pourquoi ce projet

- **Apprendre** le développement web de bout en bout, en partant de zéro.
- **Montrer une démarche QA** : stratégie de tests ciblée sur les zones
  critiques (règles métier, droits d'accès, cycle de vie), tests de bout en
  bout Playwright, tests d'API, tests de charge.
- **Présenter une démo** à des refuges pour recueillir leurs retours.

## Pile technique (prévue)

| Couche | Outils |
|---|---|
| Interface | React, TypeScript, Vite (application web installable) |
| API | Symfony, API Platform (PHP), FrankenPHP |
| Base de données | PostgreSQL + PostGIS |
| Tests | PHPUnit, Vitest, Playwright, Bruno, Artillery |
| Qualité | PHPStan, PHP-CS-Fixer, ESLint, Prettier |
| Environnement | Dev Container, GitHub Codespaces, GitHub Actions |

## Documentation

- [Cadrage métier](docs/cadrage.md) : acteurs, règles de candidature, cycle
  de vie d'un animal…
- [Architecture technique](docs/architecture.md) : choix techniques, modèle de
  données, stratégie de tests, découpage en étapes.

## Avancement

Le projet avance par étapes, chacune livrée en petites pull requests
(voir [le découpage](docs/architecture.md#13-découpage-en-étapes)).

- [x] Étape 0 — Socle
- [x] Étape 1 — Comptes
- [x] Étape 2 — Refuges et admin
- [x] Étape 3 — Fiches animaux
- [x] Étape 4 — Profil adoptant
- [ ] Étape 4 bis — Tests de rattrapage (reportée)
- [ ] Étape 5 — Découverte et swipe (en cours)
- [ ] Étapes 6 à 10 — Candidatures, messagerie, notifications…

## Installation

Deux façons de travailler, au choix.

**En local (utilisé au quotidien)**

Prérequis : Git, [Docker Desktop](https://www.docker.com/products/docker-desktop/)
et [Node.js](https://nodejs.org/) 24 ou plus récent. PHP, Composer et la base
de données tournent dans des conteneurs : rien d'autre à installer.

```bash
git clone https://github.com/aicinico/animatch.git
cd animatch
make start-api     # API, base de données et Mailpit
cd web
npm ci             # dépendances de l'interface, la première fois
npm run dev        # interface sur http://localhost:5173
```

Le premier démarrage prend quelques minutes. Sur un Mac à puce Apple, la base
de données est émulée, car l'image PostGIS n'existe que pour les processeurs
Intel/AMD.

Pour lancer aussi les tests de bout en bout en local :

```bash
cd e2e             # depuis la racine du projet
npm ci
npx playwright install chromium webkit
```

**Avec GitHub Codespaces (rien à installer)**

1. Sur la page GitHub du dépôt : bouton **Code** → onglet **Codespaces** →
   **Create codespace on main**.
2. Attendre la construction de l'environnement (quelques minutes la première
   fois).

L'environnement est décrit dans `.devcontainer/`. Le quota gratuit d'heures est
limité : penser à arrêter le Codespace après usage.

## Lancer l'API

```bash
make start-api
```

| Adresse | Contenu |
|---|---|
| `https://localhost/api` | Documentation interactive de l'API |
| `https://localhost/health` | État de l'API et de la base de données |
| `http://localhost:8025` | Mailpit : e-mails envoyés en développement |

Dans Codespaces, ouvrir ces adresses depuis l'onglet **Ports**. Le port 443
doit être passé en protocole **HTTPS** (clic droit → Change Port Protocol).

Pour arrêter : `make stop-api`.

## Charger les données de démonstration

```bash
make load-demo
```

⚠️ Cette commande **efface toutes les données locales**, sans demander
confirmation, puis crée des refuges et 12 animaux fictifs. Les photos sont
libres de droits ([auteurs](api/demo/photos/CREDITS.md)).

| Compte | Rôle |
|---|---|
| `admin@animatch.test` | Administrateur (`https://localhost/admin`) |
| `lyon@animatch.test` | Refuge validé, 7 animaux |
| `grenoble@animatch.test` | Refuge validé, 5 animaux |
| `attente@animatch.test` | Refuge en attente de validation |
| `refuse@animatch.test` | Refuge refusé, avec un motif |
| `adoptant@animatch.test` | Adoptant, avec un profil |

Mot de passe de tous les comptes : `animatch-demo`. Il est public : ces comptes
n'existent qu'en développement.

## Lancer les tests

Une seule commande démarre l'API si besoin, puis lance tous les tests :

```bash
make test-all
```

| Commande | Effet |
|---|---|
| `make test-all` | Tous les tests : API, puis bout en bout |
| `make test-api` | Tests de l'API (PHPUnit) |
| `make test-e2e` | Tests de bout en bout (Playwright : API, Chrome, Safari, iPhone) |

L'interface est démarrée automatiquement par Playwright. Si elle tourne déjà
(`npm run dev` dans `web/`), Playwright l'utilise.

Les résultats de la dernière version sont aussi publiés dans le
[rapport Playwright](https://aicinico.github.io/animatch/).

## Explorer l'API avec Bruno

La collection [Bruno](https://www.usebruno.com/) est dans `bruno/`, au format
YAML. L'extension Bruno de VS Code est installée avec le Dev Container.

1. Démarrer l'API (voir ci-dessus).
2. Dans VS Code, ouvrir l'extension Bruno, puis **+** → ouvrir une collection
   → dossier `bruno/`.
3. Sélectionner l'environnement **local**.
4. Lancer une requête, par exemple **Health**.

## Lancer l'interface

```bash
cd web
npm run dev
```

L'interface est disponible sur `http://localhost:5173`. Dans Codespaces,
l'ouvrir depuis l'onglet **Ports**. La page se met à jour automatiquement à
chaque modification du code.

Pour arrêter : `Ctrl+C` dans le terminal.

## Qualité du code

Chaque pull request est vérifiée par l'intégration continue (GitHub Actions) :
mise en forme, analyse statique et tests. Elle ne peut être fusionnée que si
tout est vert.

| Code | Mise en forme | Analyse statique |
|---|---|---|
| TypeScript (`web/`, `e2e/`) | `npm run format`, automatique à l'enregistrement dans VS Code | ESLint, compilation TypeScript |
| PHP (`api/`) | `docker compose exec php vendor/bin/php-cs-fixer fix` | `docker compose exec php vendor/bin/phpstan analyse` |

## Méthode de travail

Ce projet est développé avec l'assistance de
[Claude Code](https://claude.com/claude-code). Chaque modification est
expliquée, débattue puis validée avant d'être appliquée (voir
[CLAUDE.md](CLAUDE.md)).
