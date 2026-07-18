# FeedMe 🍜

[![CI](https://github.com/NiceMank/FeedMe/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/NiceMank/FeedMe/actions/workflows/ci.yml)

Réseau social de partage culinaire : publiez vos plats, suivez des chefs,
rejoignez des groupes, échangez en messages privés.

## Stack

| Couche | Technologie |
|---|---|
| Backend | Laravel 13 (PHP 8.3) |
| Frontend | Inertia.js 2 · React 18 · Tailwind CSS 3 |
| Build | Vite 8 |
| BDD | PostgreSQL (Supabase) |
| Auth | Sessions web (Breeze) + Laravel Sanctum (SPA + futur mobile) |

## Prérequis

- PHP 8.3+, Composer, Node 22+
- Un projet Supabase (PostgreSQL)

## Installation

```bash
composer install
npm ci                      # propre, sans --legacy-peer-deps
cp .env.example .env
php artisan key:generate
```

Renseigner dans `.env` le bloc `DB_*` (voir `.env.example` pour le modèle
Supabase : pooler `aws-0-eu-central-1.pooler.supabase.com`, port `6543`,
username `postgres.PROJECT_REF`, `DB_SSLMODE=require`).

```bash
# Migrations via le SESSION pooler (port 5432) :
DB_PORT=5432 php artisan migrate --seed

php artisan storage:link    # avatars / images (disque public)
```

## Développement

```bash
composer dev    # serve + queue + logs + vite (concurrently)
php artisan reverb:start   # serveur temps réel WebSocket (messages + notifs)
# ou séparément : php artisan serve  |  npm run dev
```

Compte de démo (seed) : `demo@feedme.test` / `password`
(connexion possible aussi par username : `demo`).

## Temps réel (Laravel Reverb)

- **Messages** : réception instantanée via le canal privé
  `conversation.{id}` (événement `MessageSent`) ; sans Reverb configuré, le
  front applique un polling léger de secours.
- **Notifications** : badge du layout mis à jour en direct via le canal
  privé `user.{id}` (événement `NotificationCreated`).
- Les règles d'accès aux canaux sont dans `routes/channels.php`
  (participants actifs / propriétaire du canal).
- Variables : bloc `REVERB_*` du `.env.example` (les `VITE_REVERB_*` alimentent
  le build front — penser à `npm run build`/`dev` après modification).

## Files d'attente & tâches planifiées

- `QUEUE_CONNECTION=database` : `composer dev` lance déjà `queue:listen`.
- **Job** `ProcessPostImage` : réduit les images de posts > 1600 px
  (nécessite `ext-gd` ; Interventions Image v4).
- **Scheduler** (`php artisan schedule:work` en dev, cron en prod) :
  purge quotidienne des tokens Sanctum expirés et des notifications > 90 j.

## Uploads (local ↔ Supabase Storage)

Le disque applicatif `uploads` bascule via `UPLOADS_DISK` :
- `public` (défaut) : stockage local, nécessite `php artisan storage:link`.
- `s3` : bucket **Supabase Storage** (S3-compatible) — renseigner les
  variables `AWS_*` du `.env.example` (endpoint S3, clés S3 du bucket, et
  `AWS_URL` = URL publique pour servir les images).

## Tests

```bash
php artisan test            # sqlite :memory:, aucune dépendance externe
```

## Qualité & CI

```bash
composer lint               # Pint — corrige le style
composer analyse            # Larastan (PHPStan niveau 5)
```

La CI GitHub Actions (`.github/workflows/ci.yml`) exécute à chaque push/PR :
**PHPUnit** (sqlite `:memory:`), **Pint + Larastan** et **`npm ci` strict +
build Vite**. Avant le premier push, régénérer le lock PHP :
`composer update && git add composer.lock` (détails dans
`docs/DEPLOIEMENT.md`).

## Mise en production

Guide complet Supabase (poolers 6543/5432, Storage S3, queues, cron,
Reverb, nginx) : **`docs/DEPLOIEMENT.md`**.

## Particularités d'authentification

- Inscription : **username unique** + prénom/nom + email.
- Connexion : **email OU nom d'utilisateur** (champ `login`).
- Vérification d'email active (`MustVerifyEmail`).
- Les routes `/api/*` sont sous `auth:sanctum` : la SPA Inertia s'authentifie
  par sa session (EnsureFrontendRequestsAreStateful), les tokens
  `personal_access_tokens` restent disponibles pour un client externe.

## Notes Supabase

- Le driver `pgsql` force `PDO::ATTR_EMULATE_PREPARES` (requis par le pooler
  en mode transaction) — déjà configuré dans `config/database.php`.
- Ne jamais committer `.env` (déjà dans `.gitignore`).
- Uploads d'images : prévoir un bucket Supabase Storage S3-compatible
  (variables `AWS_*` du `.env`).

## Structure métier

17 tables de domaine (posts, images, likes, commentaires, sauvegardes,
partages, hashtags, amis, groupes, conversations, messages, notifications…).
Voir `docs/AUDIT_ET_PLAN.md` pour l'audit initial et la feuille de route,
et `docs/IMPLEMENTATION_LOG.md` pour l'état d'avancement.
