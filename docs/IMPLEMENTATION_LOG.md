# Journal d'implémentation — FeedMe

## 2026-07-17 — Phases 0, 1 et 2 (réalisées)

### Décisions d'architecture actées

| Sujet | Décision | Justification |
|---|---|---|
| Sanctum | **Gardé et provisionné** (migration `personal_access_tokens`, `config/sanctum.php`, `EnsureFrontendRequestsAreStateful`) | La SPA Inertia s'authentifie par session ; les tokens restent prêts pour une app mobile/API externe. |
| Tailwind | **v3.4 conservé** | `@tailwindcss/vite` supprimé (inutilisé et peer-dep violée) ; pas de migration v4 risquée maintenant. |
| Notifications | **Table maison conservée** | Schéma plus riche (`related_user_id`, `title`, `message`) pour un centre de notifications social. Le trait `Notifiable` est désormais réservé aux e-mails (vérification, reset). Documenté dans la migration `notifications`. |
| `EmailToken` | **Supprimé** (modèle orphelin, doublon de la vérification native) | — |

### Phase 0 — Assainissement ✅
- **B4 corrigé** : `@vitejs/plugin-react ^4 → ^5.2.0` + suppression `@tailwindcss/vite` → `npm ci` propre **sans flag** (vérifié).
- Fichiers de debug supprimés : `test_db.php`, `test_models.php`.
- Dump SQL vide (`database/schema/pgsql-schema.sql`) supprimé.
- `.env.example` réaligné : `APP_NAME=FeedMe`, bloc PostgreSQL Supabase (pooler 6543, `DB_SSLMODE=require`, astuce migrations via port 5432), `SANCTUM_STATEFUL_DOMAINS`, locale `fr`.
- `README.md` réécrit pour le projet FeedMe.

### Phase 1 — Schéma de données ✅ (B2 corrigé)
- Migration `users` réécrite : `username` unique, `first_name`, `last_name`, `avatar`, `bio`, `birth_date`, `location`, `website`, `phone`, `privacy_level`, `show_online`, `allow_messages`, `is_verified`, `is_active`, `last_seen` (**B3 côté BDD corrigé**).
- 8 nouvelles migrations (17 tables métier + tokens Sanctum) : `friendships`, `posts` (+ index feed, softDeletes), `post_images`, `hashtags` + `post_hashtags`, `post_likes`/`post_comments`/`post_saves`/`post_shares` (unicités composites), `groups`/`group_members`, `conversations`/`conversation_participants`/`messages`/`message_reads` (FK circulaire `last_message_id` résolue a posteriori), `notifications`, `personal_access_tokens`.
- **B1 corrigé** : `bootstrap/app.php` enregistre `routes/api.php` + middleware Sanctum stateful.
- Modèles corrigés :
  - `User` : `implements MustVerifyEmail` (C2), `HasApiTokens`, accessoires `avatar_url`/`full_name`, **`likedPosts()` → `belongsToMany(Post)`** (C1), `savedPosts()` ajouté, pivots enrichis.
  - `Post` : `SoftDeletes` natif (M4), scope `visibleTo()` (feed privacy-aware), **`user_id`/`is_deleted` hors du fillable** (M3).
  - `Message` : `SoftDeletes` natif, `sender_id` hors du fillable (M3).
  - `Conversation` : relation `lastMessage()` ajoutée (C4).
- Factories : `UserFactory` alignée, `PostFactory` créée ; `DatabaseSeeder` = démo réelle (10 users, 40 posts, 6 hashtags, compte `demo@feedme.test`).

### Phase 2 — Auth & profil alignés ✅ (B3 côté code corrigé)
- Inscription : `username` (unique, alpha_dash 3-30), `first_name`, `last_name` — contrôleur + page React.
- Connexion : **email OU username** via champ `login` (`LoginRequest`).
- Profil : champs étendus (bio, localisation, site web, date de naissance, `privacy_level`) + **upload d'avatar** (disque `public`, suppression de l'ancien, suppression au delete du compte).
- Layout : branding FeedMe, `user.username` + avatar dans la nav (plus de `user.name`).
- Dashboard : accueil personnalisé.
- Tests Breeze adaptés + 2 nouveaux cas (login par username, unicité du pseudo).

## 2026-07-18 — Phase 5 : Temps réel, files & médias (réalisée)

### Broadcasting (Laravel Reverb — auto-hébergé)
- `laravel/reverb ^1.8` (support Laravel 13 vérifié), `laravel-echo` +
  `pusher-js` côté front ; `config/broadcasting.php`, bloc `REVERB_*` et
  `VITE_REVERB_*` documentés dans `.env.example`.
- **Canaux privés** (`routes/channels.php`, enregistrés via `withRouting`) :
  `conversation.{id}` (participants actifs seulement) et `user.{id}`
  (propriétaire uniquement) — auth par session.
- **Événements** : `MessageSent` et `NotificationCreated` (ShouldBroadcast,
  payload = mêmes API Resources), émis via **`DB::afterCommit`** depuis
  `MessageController` et `NotificationService` (zéro race-condition avec le
  worker async).
- **Front** : `window.Echo` configuré seulement si `VITE_REVERB_APP_KEY`
  est défini → `Messages/Show` écoute `.MessageSent` (+ accusés de lecture
  à jour), **polling conservé en fallback** quand Reverb est absent ; le
  layout écoute `.NotificationCreated` ⇒ rechargement du badge.

### Files d'attente & planification
- Job `ProcessPostImage` (Intervention Image v4, ext-gd) : images de posts
  réduites à 1600 px en arrière-plan, dispatché à l'upload.
- Scheduler (`routes/console.php`) : `sanctum:prune-expired` quotidien ;
  `model:prune` via `Notification::prunable()` (notifications > 90 j),
  `MassPrunable`.

### Stockage unifié `uploads`
- Nouveau disque logique `uploads` piloté par `UPLOADS_DISK` : `public`
  (local + `storage:link`) ou `s3` (**Supabase Storage**, endpoint/path-style
  et `AWS_URL` documentés) — toutes les écritures/lectures (posts, avatars,
  covers, pièces jointes, accessor `avatar_url`, resources, job) passent par
  ce disque.

### Tests (3 nouveaux)
- `BroadcastingTest` (**DatabaseMigrations** obligatoire : `afterCommit` ne
  se déclenche pas sous les transactions de `RefreshDatabase`) : émission
  `MessageSent`/`NotificationCreated` + nommage des canaux privés.
- `PostApiTest` renforcé : `Queue::assertPushed(ProcessPostImage)` à l'upload,
  `Storage::fake('uploads')`.

### Validation
- php-parser : **128 fichiers, 0 erreur** ; `vite build` ✅
- Versions vérifiées sur GitHub : reverb v1.10.x (Laravel 13 OK via v1.8+),
  Intervention 4.2.0, echo 2.4.0, pusher-js 8.5.0.
- À lancer en local : `composer install` (reverb + intervention),
  `npm ci`, `php artisan reverb:start` en parallèle de `composer dev`.

### Reste à faire (Phase 6)
**Qualité & mise en production** : CI GitHub Actions (composer + npm ci +
build + phpunit), Pint, Larastan, guide déploiement Supabase complet.

### Architecture
Pages Inertia **hydratées par les props initiales** (les contrôleurs `Web\*`
réutilisent les mêmes API Resources que la Phase 3 — aucune duplication de
sérialisation) ; mutations et pagination via `lib/api.js` (axios) sur `/api/*`
authentifié par la session Sanctum. L'app est entièrement **en français**.

### Contrôleurs web (7) + routes
`FeedController` (fil privacy-aware), `ExploreController` (tendances + page
hashtag), `PostController@show`, `GroupController` (index/show règles
view-policy), `ConversationController` (liste + thread avec `markReadBy`),
`NotificationController`, `UserProfileController` (`/u/{user:username}` avec
relation viewer + posts visibles). La logique de lecture des messages a été
mutualisée sur le modèle `Conversation` (`markReadBy` / `unreadCountFor`) et
l'API refactorée en conséquence (DRY). `/dashboard` redirige vers `/feed`
(compatibilité Breeze) ; `/` redirige les connectés vers `/feed`.

### Pages React (16 au total)
- **Feed** : composer + scroll infini (`IntersectionObserver` + cursor) ;
  **PostCard** : carousel d'images, **like/save optimistes**, commentaires
  inline paginés, lien copié, suppression (owner) ; **PostComposer** :
  jusqu'à 5 images avec aperçus, confidentialité.
- **Explore** : recherche d'utilisateurs (debounce 300 ms) + hashtags
  tendance ; **Hashtag** : posts paginés.
- **Groups/Index** : onglets Découvrir/Mes groupes, modale de création
  (cover incluse) ; **Groups/Show** : join/leave, liste des membres avec
  gestion des rôles (promouvoir/exclure) pour owner/admin, édition et
  suppression (owner).
- **Messages/Index** : conversations avec bulle non-lu, aperçu du dernier
  message, modale « Nouveau message » (DM dédupliqué côté API) ;
  **Messages/Show** : bulles, chargement des anciens, envoi, **polling 8 s**
  (sera remplacé par Reverb en Phase 5).
- **Notifications** : marquage unitaire/global, actions Accepter/Refuser
  directes sur les demandes d'ami, liens contextuels par type.
- **Users/Show** : profil public complet (stats, bio, localisation), boutons
  d'amitié contextuels (ajouter/annuler/accepter/refuser/retirer), DM direct,
  posts paginés, gestion des comptes privés.
- **Layout refondu** : nav Fil/Découvrir/Groupes/Messages/Notifications avec
  **badge** (prop partagée `unread_notifications_count`), identité orange
  FeedMe, barre de navigation mobile inférieure.
- **Welcome** : vraie landing FeedMe pour les invités ; Dashboard Breeze
  supprimé (redirection).

### Bugs d'intégration attrapés en revue
- Collision de prop : la prop partagée `notifications` (badge) était écrasée
  par la prop de page du même nom → renommée `unread_notifications_count`.

### Validation
- `vite build` : ✅ (16 pages dans le manifest).
- `php-parser` (php -l en JS) : **122 fichiers, 0 erreur**.
- À lancer en local : `php artisan test` (45 cas Phase 3 + flux de pages).

### Reste à faire (Phases 5 → 6)
**Phase 5** : Reverb + Echo (remplace le polling), jobs (thumbnails, purge
tokens), disque S3 Supabase pour les uploads. **Phase 6** : CI GitHub Actions,
Larastan, Pint, guide de mise en production.

## 2026-07-18 — Phase 3 : Backend métier complet (réalisée)

### Contrôleurs API (10) — les 25 stubs vides sont implémentés, et plus
- **PostController** : feed privacy-aware (`public` + amis `friends` + soi) en
  cursor-paginate, filtres `?user_id / ?hashtag / ?saved`, `withCount` +
  `withExists` (is_liked/is_saved), création (≤ 5 images, hashtags via
  observer), édition, soft-delete, toggles **like/save/share** idempotents
  avec compteurs, notifications like/comment/share.
- **PostCommentController** : liste, création (+ notification), suppression
  (auteur du commentaire **ou** du post).
- **UserController** : recherche sécurisée (`?q=`, LIKE échappé, jamais de
  liste exhaustive, soi exclu) ; profil public respectant `privacy_level`
  (compte privé → `friends_count` masqué aux non-amis).
- **FriendshipController** : demande (anti-soi, anti-doublon, relance après
  refus), acceptation/refus (destinataire seul), retrait ; notifications.
- **GroupController / GroupMemberController** : CRUD, join/leave avec compteur
  `members_count` **transactionnel**, rôles owner/admin/member, groupe privé =
  403 au join et à la vue, owner ne peut pas quitter/kicker.
- **ConversationController / MessageController** : DM **dédupliqué**, groupes,
  messages texte/fichier (type auto par MIME), `last_message_id`/`last_activity`
  maintenus (et réparés à la suppression), accusés de lecture par **upsert**,
  `unread_count` par conversation, lecture auto à l'ouverture du fil.
- **NotificationController** : centre paginé, `unread-count`, marquage unitaire
  / global, suppression. **HashtagController** : trending.

### Sécurité & qualité
- **6 Policies** (Post, PostComment, Group, Conversation, Message, Notification)
  + trait `AuthorizesRequests` sur le contrôleur de base ; `apiResource('users')`
  dangereux remplacé par des routes minimales (M2 **soldé**).
- **7 FormRequests** dédiées (content requis sans image, type MIME images,
  required_if conversation directe/groupe, anti-notIn soi-même…).
- **8 API Resources** (sérialisation cohérente, `whenLoaded/whenCounted`).
- Services : `HashtagService` (extraction + sync compteurs) appelé par le
  **`PostObserver`** (created/updated) pour une cohérence garantie quel que
  soit le canal ; `NotificationService` (jamais d'auto-notif).
- `HandleInertiaRequests` partage désormais `notifications.unread_count`
  (badge Phase 4) et les messages flash.

### Tests — 45 cas Feature (API + auth)
`tests/Feature/Api/` : PostApiTest (13), GroupApiTest (6), ConversationApiTest (7),
NotificationApiTest (3), UserApiTest (5), FriendshipApiTest (6) + flow d'auth
existant adapté. Couvre : visibilité du feed, hashtags (création **et**
resynchronisation à l'édition), uploads (`Storage::fake`), toggles + compteurs,
autorisations 403, dédup DM, accusés de lecture, flux d'amitié complet.

### Validation (sandbox sans PHP)
- `php-parser` (parseur PHP complet en JS) exécuté comme un `php -l` :
  **115 fichiers, 0 erreur** — a permis d'attraper une erreur de parenthèse
  bloquante dans `config/sanctum.php` avant livraison.
- Cross-check automatique routes ↔ méthodes de contrôleurs : OK.
- À lancer en local : `DB_PORT=5432 php artisan migrate --seed`,
  `php artisan storage:link`, `php artisan test`.

### Reste à faire (Phases 4 → 6)
**Phase 4 — Frontend** : pages Inertia (Feed, PostCard, CreatePost, Explore,
Groupes, Messagerie, Notifications, profil public) consommant cette API.
Puis Phase 5 (Reverb/Echo, jobs, S3) et Phase 6 (CI, Larastan, prod).

### Vérifications impossibles dans le sandbox
PHP/Composer non installables (réseau limité) : `php artisan migrate`,
`php artisan test` et `pint` doivent être lancés en local. Validation de la
syntaxe effectuée via `php-parser` (115 fichiers OK) + relecture croisée.
Le build frontend (`npm ci` + `vite build`) est validé.

## 2026-07-18 — Phase 6 : Qualité & mise en production (réalisée)

### CI GitHub Actions (`.github/workflows/ci.yml`)
- **Job `tests`** : PHP 8.3 (setup-php, extensions gd/pgsql/sqlite), cache
  Composer, `.env` généré + `key:generate`, `php artisan test` — la suite
  tourne sur **sqlite `:memory:`** (`phpunit.xml`), aucun service à
  provisionner dans le runner.
- **Job `frontend`** : `npm ci` **strict** (le gate anti-régression du bug
  B4 : plus jamais de `--legacy-peer-deps`) + `vite build` + présence du
  manifest.
- **Job `quality`** : Pint `--test` + Larastan niveau 5. Marqué
  `continue-on-error: true` le temps d'un premier passage local
  (`composer lint` auto-fix) — commentaire TODO dans le workflow pour le
  rendre bloquant ensuite.
- Robustesse lock : `composer.lock` ayant été édité hors-ligne (reverb,
  intervention ajoutés sans Composer), chaque job retombe proprement sur
  `composer update` si le lock est obsolète, avec notice pointant vers
  `docs/DEPLOIEMENT.md` §0.
- `concurrency.cancel-in-progress` pour annuler les runs périmés d'une PR.

### Qualité du code
- **Pint** : déjà en require-dev ; `pint.json` (preset `laravel`, exclusion
  `docs/`) + script `composer lint`.
- **Larastan niveau 5** : `larastan/larastan ^3.10` (support Laravel 13
  vérifié sur les releases GitHub : illuminate 11/12/13), `phpstan.neon`
  (`paths: app`, `treatPhpDocTypesAsCertain: false` pour les docblocks
  Eloquent/factories) + script `composer analyse`.

### Tests — parcours de bout en bout
- `tests/Feature/JourneyTest.php` (**C8 soldé**) : inscription web →
  publication avec hashtags auto-extraits → découverte dans le feed →
  like/unlike/re-like (compteur `post_likes`) → commentaire → notifications
  like/comment chez l'auteur → DM dédupliquée → compteurs non-lus + accusés
  de lecture. Plus un test invité (API 401 / web → `/login`).

### Déploiement — `docs/DEPLOIEMENT.md`
Guide de production complet et autonome :
- **Supabase** : règle des deux ports (runtime 6543 transaction / migrations
  5432 session), `DB_SSLMODE=require`, rappel `EMULATE_PREPARES`.
- **`.env` de production** commenté (sessions sécurisées, domaines Sanctum,
  mail SMTP, Reverb).
- **Uploads** : option A bucket S3 Supabase (`UPLOADS_DISK=s3`, bucket
  public, URL CDN lue directement) / option B disque local + `storage:link`.
- **Build & caches** : `composer install --no-dev`, `npm run build` (les
  `VITE_REVERB_*` sont figées au build), `config/route/view/event:cache`,
  régénération du **`schema:dump`** (port 5432, `--prune` documenté).
- **Supervision** : unités Supervisor pour le worker de queue et
  `reverb:start`, cron `schedule:run`, nginx (PHP-FPM + proxy WebSocket
  `/app/` → Reverb), checklist de vérification finale.

### README
Badge CI, sections **Qualité & CI** et **Mise en production** ajoutées.

### Validation
- php-parser final : **129 fichiers PHP, 0 erreur** (inclut `JourneyTest`).
- JSON (`composer.json`, `pint.json`, `package.json`) et structure YAML de la
  CI validés.
- À lancer en local : `composer update` (régénère le lock — **avant le
  premier push CI**), `composer lint`, `composer analyse`, `php artisan test`.

### Projet terminé
Les 6 phases du plan (`docs/AUDIT_ET_PLAN.md` §4) sont réalisées. De prochaines
évolutions naturelles : job Horizon/Redis si volumétrie, invitations de
groupes privés (403 explicite aujourd'hui), app mobile via tokens Sanctum
(déjà provisionnés).
