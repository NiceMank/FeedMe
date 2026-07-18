# FeedMe — Audit complet, bugs & plan d'implémentation

> Date : 2026-07-17 — Branche : `arena/019f7276-feedme` — Commit analysé : `42a534c`

---

## 1. Vue d'ensemble du projet

**FeedMe** est un réseau social de partage culinaire (type Instagram food) :

| Couche | Technologie | État |
|---|---|---|
| Backend | Laravel 13.20 / PHP ^8.3 | Squelette + modèles, **aucune logique métier** |
| Frontend | Inertia.js 2 + React 18 + Tailwind | Breeze par défaut uniquement, **aucune page métier** |
| Build | Vite 8.1 | ⚠️ `npm ci` cassé, build OK seulement avec `--legacy-peer-deps` |
| BDD cible | PostgreSQL (Supabase) | **17 tables métier non migrées**, dump de schéma vide |
| Auth | Breeze (session) + Sanctum installé | Auth web OK, **Sanctum à moitié câblé** |

**État de complétude réel : ~15 %**. Le commit `42a534c "feat: complete backend models and configure database"` est trompeur : les modèles Eloquent sont écrits, mais les tables n'existent pas et aucun contrôleur n'est implémenté.

### Ce qui existe
- Auth Breeze complète et fonctionnelle (login, register, reset password, vérification d'email, profil).
- 17 modèles Eloquent bien structurés : `Post, PostImage, PostLike, PostComment, PostSave, PostShare, Hashtag, PostHashtag, Group, GroupMember, Friendship, Conversation, ConversationParticipant, Message, MessageRead, Notification, EmailToken` + `User` étendu.
- 5 contrôleurs API REST déclarés (`users, posts, conversations, groups, notifications`).
- Config PostgreSQL adaptée au pooler Supabase (`PDO::ATTR_EMULATE_PREPARES => true` — correct pour Supavisor en mode transaction).

### Ce qui n'existe pas
- Migrations pour **toutes** les tables métier.
- Le moindre code dans les 5 contrôleurs API (25 méthodes = stubs `//`).
- La moindre page React métier (feed, posts, groupes, messagerie, notifications, profil public).
- Policies, FormRequests métier, API Resources, jobs, broadcasting, seeders réels.

---

## 2. Bugs et incohérences recensés

### 🔴 Bloquants

| # | Bug | Détails |
|---|---|---|
| B1 | **Les routes API ne sont jamais chargées** | `bootstrap/app.php` : `withRouting(web:…, commands:…, health:…)` — il manque `api: __DIR__.'/../routes/api.php'`. Toutes les routes `/api/*` répondent **404**. |
| B2 | **Aucune migration pour les 17 tables métier** | Seules `users/cache/jobs` sont migrées. `database/schema/pgsql-schema.sql` est **vide (0 octet)** — le dump a échoué ou n'a jamais été généré. La moindre requête sur `Post`, `Group`, `Message`… lève une erreur SQL. Il manque aussi la migration `personal_access_tokens` requise par Sanctum. |
| B3 | **Schéma `users` incompatible avec le modèle `User`** | Migration Breeze : `name, email, password`. Modèle : `username, first_name, last_name, avatar, bio, birth_date, location, website, phone, privacy_level, show_online, allow_messages, is_verified, is_active, last_seen`. Conséquence directe : `RegisteredUserController` fait `User::create(['name' => …])` or `name` **n'est pas dans le `#[Fillable]`** → attribut ignoré → `INSERT` sans `name` sur une colonne `NOT NULL` → **l'inscription plante** (ou crée un compte vide). Même problème dans `UserFactory`, `DatabaseSeeder`, `ProfileUpdateRequest`, `AuthenticatedLayout` (`user.name`). |
| B4 | **`npm ci` est cassé (CI impossible)** | `vite@8.1.5` installé alors que `@vitejs/plugin-react@4.7.0` exige `vite ^4.2 \|\| ^5 \|\| ^6 \|\| ^7` → **ERESOLVE** (vérifié empiriquement). Le lockfile contient le conflit ; l'installation ne passe qu'avec `--legacy-peer-deps`. Correction : passer à `@vitejs/plugin-react@^5` (compatible Vite 8) **ou** revenir à `vite@^7`. |
| B5 | **Conflit Tailwind 3 vs `@tailwindcss/vite` 4** | `tailwindcss@3.4.19` (syntaxe v3 : `@tailwind base;…` + `postcss.config.js`) cohabite avec `@tailwindcss/vite@4.3.3` dont la peer dep `tailwindcss@^4` est violée. Le plugin n'est pas utilisé dans `vite.config.js`, donc le build passe, mais la dépendance est piégée. **Décision requise** : rester en Tailwind 3 (supprimer `@tailwindcss/vite`) ou migrer proprement en v4 (`@import "tailwindcss";` + plugin Vite, suppression de postcss/autoprefixer). |

### 🟠 Majeurs (sécurité / architecture)

| # | Bug | Détails |
|---|---|---|
| M1 | **Sanctum non provisionné** | `routes/api.php` protège tout par `auth:sanctum`, mais : pas de migration `personal_access_tokens`, `config/sanctum.php` non publié, `SANCTUM_STATEFUL_DOMAINS` non défini. Pour une SPA Inertia same-domain, l'auth session suffit ; Sanctum n'est utile que pour une app mobile/API externe. **Décision d'architecture à acter.** |
| M2 | **Aucune autorisation** | Zéro Policy. `apiResource('users')` expose `index` (liste de tous les comptes) et `destroy` (suppression de n'importe quel compte) dès que les méthodes seront remplies. À sécuriser *avant* l'implémentation. |
| M3 | **Mass-assignment dangereux** | `Post::$fillable` contient `user_id, is_deleted` ; `Message::$fillable` contient `sender_id` — tout champ non re-filtré côté contrôleur permettrait d'usurper un auteur. Retirer ces clés du fillable et les affecter explicitement. |
| M4 | **Soft-delete maison incohérent** | `Post` a `is_deleted`/`deleted_at` mais n'utilise ni `SoftDeletes` ni scope global → les posts "supprimés" resteraient visibles partout. Idem `Message::is_deleted`. |
| M5 | **Fichiers de debug en production** | `test_db.php` et `test_models.php` à la racine bootent le kernel et interrogent `pg_catalog` → à supprimer. |
| M6 | **Config / doc non alignées sur la cible** | `.env.example` est en `sqlite`, `APP_NAME=Laravel`, README Laravel par défaut. Le projet cible Supabase : fournir un `.env.example` pgsql + README FeedMe (setup, migrations pooler, etc.). |
| M7 | **Deux systèmes de notifications coexistent** | `User` utilise `Notifiable` (système Laravel : mail + table `notifications` Laravel) **et** une table maison `notifications` avec modèle `App\Models\Notification`. Collision conceptuelle — choisir l'un des deux (recommandé : système Laravel natif avec canal `database` + `broadcast`). |

### 🟡 Incohérences de conception / dette

| # | Sujet | Détails |
|---|---|---|
| C1 | `User::likedPosts()` | Déclaré `hasMany(PostLike)` alors que le nom suggère `belongsToMany(Post, 'post_likes')` → piège pour tous les futurs usages. |
| C2 | Vérification d'email "demi-activée" | Tout le flux existe (pages, routes, event `Registered`) mais `implements MustVerifyEmail` est **commenté** dans `User` → le middleware `verified` sur `/dashboard` est un no-op. Activer ou nettoyer. |
| C3 | `EmailToken` orphelin | Modèle sans migration ni usage, doublon de la vérification d'email native. À supprimer ou à implémenter (codes OTP ?). |
| C4 | `Conversation` | `last_message_id` sans relation `lastMessage()` ; `timestamps=false` → `last_activity` devra être maintenue manuellement à chaque message (prévoir observer/mutateur). |
| C5 | Médias non gérés | `PostImage::url`, `Group::cover_image`, `User::avatar` existent mais aucun upload : `FILESYSTEM_DISK=local`, pas de `storage:link`, AWS/Supabase Storage non configurés. Sur Supabase, utiliser un bucket S3-compatible. |
| C6 | Temps réel absent | Messagerie et notifications impliquent du temps réel : `BROADCAST_CONNECTION=log`, pas de Reverb, pas d'Echo côté JS. |
| C7 | Unicités métier à garantir en SQL | Likes/saves/shares/membres/participants doivent avoir des contraintes uniques composites (`post_id+user_id`, …) — à poser dans les migrations (absentes, cf. B2). |
| C8 | Tests | 8 fichiers de tests Breeze génériques, **0 test métier** ; `RegistrationTest` poste `name` → cassera à l'alignement du schéma (B3). Aucun test d'API. |
| C9 | Frontend fantôme | `AuthenticatedLayout` n'a qu'un lien "Dashboard" et affiche `user.name`. Aucune route/page pour feed, découverte, hashtags, groupes, conversations, notifications, profil public. `HandleInertiaRequests` ne partage rien d'utile (compteur de notifications, etc.). |
| C10 | Seeder/factory Breeze | `DatabaseSeeder` crée "Test User" avec `name` — incompatible avec le schéma cible ; pas de données de démo métier. |

---

## 3. Configuration Supabase (bloc fourni)

La config collée est le **pooler Supavisor en mode transaction** — elle est correcte, avec ces ajustements :

```ini
DB_CONNECTION=pgsql
DB_HOST=aws-0-eu-central-1.pooler.supabase.com   # ⚠️ sans http:// (artefact markdown)
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.<PROJECT_REF>              # format pooler obligatoire
DB_PASSWORD=<MOT_DE_PASSE_RÉEL>
DB_SSLMODE=require                              # à ajouter (Supabase impose SSL)
```

Points d'attention :
1. **Migrations** : le mode *transaction* (6543) casse certaines opérations multi-statements. Lancer `php artisan migrate` via le **session pooler (port 5432)** ou la connexion directe, et garder 6543 pour le runtime (le `PDO::ATTR_EMULATE_PREPARES => true` déjà présent dans `config/database.php` est le bon réflexe).
2. **Ne jamais commiter `.env`** (déjà couvert par `.gitignore`) ni coller le vrai mot de passe dans un chat — le bloc fourni contient des placeholders, c'est la bonne pratique.
3. **Uploads d'images** : prévoir un bucket **Supabase Storage (S3-compatible)** via les clés `AWS_*` plutôt que le disque `local`.
4. Mettre à jour `.env.example` en conséquence (cf. M6).

---

## 4. Plan d'implémentation

> Estimation globale : **10 à 15 jours de développement**, phases ordonnées par dépendances.

### Phase 0 — Assainissement (½ j)
1. Fix dépendances : `@vitejs/plugin-react@^5` (ou Vite 7) → `npm ci` propre sans flag (B4).
2. Trancher Tailwind : rester en 3.4 et **supprimer `@tailwindcss/vite`**, ou migration complète v4 (B5).
3. Supprimer `test_db.php`, `test_models.php` (M5) ; supprimer ou implémenter `EmailToken` (C3).
4. `.env.example` → pgsql/Supabase + `APP_NAME=FeedMe` ; README projet (M6).
5. **Décisions d'architecture à acter** (questions ouvertes) :
   - Sanctum : utile seulement si app mobile/API publique → garder + provisionner, sinon retirer et tout passer par les routes web Inertia (M1) — *recommandé : garder, provisionner*.
   - Notifications : système Laravel natif vs table maison (M7) — *recommandé : natif*.
   - Tailwind v3 vs v4 (B5) — *recommandé : v3 pour l'instant*.

### Phase 1 — Schéma de données (1–2 j) *(débloque tout)*
1. Réécrire la migration `users` : `username` unique, `first_name`, `last_name`, `avatar`, `bio`, `birth_date`, `location`, `website`, `phone`, `privacy_level`, `show_online`, `allow_messages`, `is_verified`, `is_active`, `last_seen` (B3).
2. Créer les 17 migrations métier avec FK en cascade, enums (`privacy`, `role`, `status`, `message_type`), **contraintes uniques composites** (C7) et index (feed par `user_id+created_at`, hashtags, participants…) (B2).
3. Sanctum : `php artisan vendor:publish --tag=sanctum-migrations` (M1).
4. Supprimer le `pgsql-schema.sql` vide (B2) ; après stabilisation, régénérer avec `php artisan schema:dump`.
5. `Post`/`Message` : passer au trait `SoftDeletes` (+ scopes) et nettoyer les `$fillable` dangereux (M3, M4).
6. Corriger `likedPosts()` en `belongsToMany` (C1) ; ajouter `Conversation::lastMessage()` (C4).
7. Factories métier (`PostFactory`, …) + seeder de démo cohérent (C10).

### Phase 2 — Auth & profil alignés (1 j)
1. `RegisteredUserController` + `Register.jsx` : `username`, `first_name`, `last_name`, email, mot de passe (B3).
2. `LoginRequest` : connexion par email **ou** username.
3. `ProfileUpdateRequest` + pages profil : champs étendus + upload avatar (disque public/S3) (C5).
4. Activer `MustVerifyEmail` (décision C2).
5. Adapter les 8 tests Breeze existants (C8).

### Phase 3 — Backend métier (3–4 j)
1. Enregistrer `api: …` dans `bootstrap/app.php` (B1).
2. Implémenter les contrôleurs :
   - **PostController** : feed (privacy-aware : public/abonnés/privé, exclusion soft-deleted), création (images multiples + extraction des `#hashtags` + incrément `usage_count`), édition, suppression ; **toggles** like/save/share, commentaires paginés.
   - **GroupController** : CRUD, join/leave, rôles (`owner/admin/member`), compteur `members_count` transactionnel.
   - **ConversationController** + messages : DMs + conversations de groupe, pagination descendante, `MessageRead`/marquage lu, mise à jour de `last_activity`/`last_message_id`.
   - **NotificationController** : liste, marquage lu/unitaire + global, suppression.
   - **UserController** : profil public, recherche, **restreindre `index/destroy`** (M2) ; **Friendship** (demande/accepter/refuser/bloquer).
3. **Policies** par modèle + FormRequests de validation + API Resources (sérialisation, compteurs `likes_count`…).
4. Option Inertia : servir les mêmes contrôleurs en routes web pour le front (pattern recommandé Breeze) et réserver `/api/*` Sanctum au mobile.

### Phase 4 — Frontend (3–4 j)
1. Layout : navigation Feed / Découvrir / Groupes / Messagerie / Notifications / Profil, badge de notifications non lues via `HandleInertiaRequests` (C9), identité visuelle "food".
2. Pages : `Feed` (scroll infini), `PostCard` (carousel images, like/comment/save/share), `CreatePost` (upload + preview + hashtags), `Explore` + page `Hashtag`, `Groups` (liste + détail + création), `Messages` (liste + thread), `Notifications`, profil public `/@username` + édition.
3. États vides, skeletons, gestion d'erreurs Inertia, optimist UI sur les likes.

### Phase 5 — Temps réel, files & médias (1–2 j)
1. Laravel **Reverb** + Echo : `MessageSent`, `NotificationCreated` (C6) ; `QUEUE_CONNECTION=database` déjà prêt.
2. Jobs : redimensionnement d'images, purge des tokens, décompte périodique.
3. Disque S3 Supabase pour `posts/`, `avatars/`, `covers/` (C5).

### Phase 6 — Qualité & mise en prod (1–2 j)
1. Tests Feature par parcours (inscription → post → like → commentaire → DM) avec `RefreshDatabase` sqlite `:memory:` (C8).
2. Pint + Larastan ; CI GitHub Actions (`composer install`, **`npm ci` sans flag**, build Vite, PHPUnit).
3. Guide de déploiement Supabase : migrations via port 5432, runtime via 6543, `schema:dump` régénéré.
4. Données de démo + compte de test documentés dans le README.

---

## 5. Ordre de priorité résumé

| Priorité | Items | Effet |
|---|---|---|
| P0 | B1, B2, B3, B4 | Sans eux **rien ne fonctionne** (API 404, tables absentes, inscription cassée, CI cassée) |
| P1 | B5, M1, M2, M3, M4, M5, M6 | Sécurité et fondations propres avant d'écrire les features |
| P2 | Phase 3 + 4 | Le cœur du produit (feed, posts, groupes, messagerie) |
| P3 | C1–C10, Phases 5–6 | Cohérence, temps réel, qualité, production |
