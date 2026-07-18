# Déploiement de FeedMe en production

Guide complet : application Laravel 13 + Inertia sur un serveur (VPS, Forge,
Ploi…) avec **Supabase** pour PostgreSQL et le stockage des images.

```
┌────────────┐   HTTPS/WSS   ┌──────────────────────────┐
│  Navigateur│ ◄───────────► │  Nginx → PHP-FPM (app)   │
└────────────┘               │  Nginx → Reverb (ws)     │
                             └─────┬───────────┬────────┘
                                   │           │
                          Supabase Postgres   Supabase Storage
                          (pooler 6543/5432)  (bucket S3 « uploads »)
```

---

## 0. Avant tout : synchroniser `composer.lock`

Le manifest a été édité hors-ligne (ajout de `laravel/reverb`,
`intervention/image`, `larastan/larastan`) : **le lock n'est pas encore
régénéré**. Avant le premier déploiement ou push CI :

```bash
composer update
git add composer.lock
git commit -m "chore: régénère composer.lock (reverb, intervention, larastan)"
```

Sans cela, `composer install` échoue (« lock file is not up to date »). La CI
bascule sur `composer update` automatiquement en attendant, mais un lock
commité est la pratique correcte.

---

## 1. Supabase — base de données

### 1.1 Créer le projet

Dashboard Supabase → *New project* → noter : région (ex. `eu-central-1`),
**project ref**, et le **mot de passe de la base** (ne jamais le committer ni
le partager — le régénérer s'il a déjà fuité dans un ticket/chat).

### 1.2 Récupérer les chaînes de connexion

*Connect* → *Connection string* → onglet **Transaction pooler** (Supavisor) :

```
Host     aws-0-eu-central-1.pooler.supabase.com
Port     6543      (mode transaction — runtime applicatif)
Port     5432      (mode session    — migrations, seed, tinker, dump)
Database postgres
User     postgres.<PROJECT_REF>
```

> ⚠️ Rien de ce qui précède n'est une URL : ne pas préfixer par `http://`
> dans `DB_HOST`.

### 1.3 Règle des deux ports

| Opération | Port | Pourquoi |
|---|---|---|
| **Runtime** de l'app | `6543` | Pooling transaction : tient la charge, mais casse les instructions préparées multi-statements → d'où `PDO::ATTR_EMULATE_PREPARES` (déjà actif dans `config/database.php`). |
| **Migrations / seed / schema:dump** | `5432` | Le mode session se comporte comme une connexion directe ; certaines migrations y échoueraient en mode transaction. |

En pratique :

```bash
# Runtime — dans le .env :
DB_PORT=6543

# Migrations — surcharge ponctuelle au moment de l'exécution :
DB_PORT=5432 php artisan migrate --force
```

`DB_SSLMODE=require` est **obligatoire** avec le pooler.

---

## 2. Variables d'environnement de production

Partir de `.env.example` puis :

```ini
APP_NAME=FeedMe
APP_ENV=production
APP_DEBUG=false
APP_URL=https://feedme.example.com
APP_KEY=            # php artisan key:generate

# ── Base (Supabase) ──
DB_CONNECTION=pgsql
DB_HOST=aws-0-eu-central-1.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.PROJECT_REF
DB_PASSWORD=••••••••
DB_SSLMODE=require

# ── Session / Sanctum ──
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=.feedme.example.com
SANCTUM_STATEFUL_DOMAINS=feedme.example.com

# ── Cache & files ──
CACHE_STORE=database
QUEUE_CONNECTION=database

# ── Uploads → Supabase Storage (voir §3) ──
UPLOADS_DISK=s3
AWS_ACCESS_KEY_ID=••••••••
AWS_SECRET_ACCESS_KEY=••••••••
AWS_DEFAULT_REGION=eu-central-1
AWS_BUCKET=feedme-uploads
AWS_ENDPOINT=https://PROJECT_REF.supabase.co/storage/v1/s3
AWS_URL=https://PROJECT_REF.supabase.co/storage/v1/object/public/feedme-uploads
AWS_USE_PATH_STYLE_ENDPOINT=true

# ── Temps réel (Reverb, voir §6) ──
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=feedme
REVERB_APP_KEY=••••••••        # chaîne aléatoire
REVERB_APP_SECRET=••••••••     # chaîne aléatoire
REVERB_HOST=feedme.example.com
REVERB_PORT=443
REVERB_SCHEME=https

# Injectées dans le build Vite (§4 — rebuilder après modification) :
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# ── Mail (vérification d'email, reset mot de passe) ──
MAIL_MAILER=smtp
MAIL_HOST=••••••••
MAIL_PORT=587
MAIL_USERNAME=••••••••
MAIL_PASSWORD=••••••••
MAIL_FROM_ADDRESS="hello@feedme.example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

> Sans variables `VITE_REVERB_*`, le front bascule tout seul sur le polling —
> l'app reste fonctionnelle, simplement moins instantanée.

---

## 3. Supabase Storage (uploads d'images)

Posts, avatars, couvertures de groupes et pièces jointes transitent par le
disque logique `uploads` (`UPLOADS_DISK`).

### Option A — Bucket S3 Supabase (recommandé en prod)

1. Dashboard → **Storage** → *New bucket* : nom `feedme-uploads`, **Public**.
2. Bucket → *Settings* → **S3** : générer un couple de clés S3 →
   `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY`.
3. Renseigner `AWS_ENDPOINT`, `AWS_URL` (URL *publique* des objets) et la
   région comme ci-dessus.

Les URLs générées par l'app pointent alors directement sur le CDN Supabase —
aucune image ne transite par PHP en lecture.

### Option B — Disque local

```ini
UPLOADS_DISK=public
```

```bash
php artisan storage:link
```

Simple mais à réserver au mono-serveur (les images vivent sur le disque de la
machine, pas de partage entre instances, pas de CDN).

---

## 4. Build & optimisations

Sur le serveur (ou dans le pipeline de déploiement) :

```bash
# Dépendances PHP (sans les outils de dev)
composer install --no-dev --prefer-dist --optimize-autoloader

# Front — les VITE_* sont figées à cette étape
npm ci
npm run build

# Caches Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Migrations (port 5432, cf. §1.3)
DB_PORT=5432 php artisan migrate --force
```

> Tout changement de `REVERB_*`/`VITE_REVERB_*` impose un `npm run build` puis
> `php artisan config:cache`.

### Dump du schéma (facultatif, recommandé)

Accélère les installations fraîches (CI, nouveaux devs) en rejouant un dump
plutôt que chaque migration :

```bash
DB_PORT=5432 php artisan schema:dump
git add database/schema/pgsql-schema.sql
git commit -m "chore: dump du schéma PostgreSQL"
```

À régénérer après chaque vague de migrations (ou `schema:dump --prune` pour
aussi archiver les migrations fusionnées).

---

## 5. Workers de queue et scheduler

L'app a **besoin** d'un worker (`ProcessPostImage`, et plus si les queues
croissent) et du scheduler (purge des tokens Sanctum expirés, notifications
> 90 j).

### Worker — Supervisor (`/etc/supervisor/conf.d/feedme-worker.conf`)

```ini
[program:feedme-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/feedme/artisan queue:work database --sleep=3 --tries=3 --backoff=30 --max-time=3600
autostart=true
autorestart=true
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/feedme-worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

Après chaque déploiement : `php artisan queue:restart`.

### Scheduler — cron de l'utilisateur de l'app

```cron
* * * * * cd /var/www/feedme && php artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Reverb (WebSocket) en production

### 6.1 Démon — Supervisor (`/etc/supervisor/conf.d/feedme-reverb.conf`)

```ini
[program:feedme-reverb]
command=php /var/www/feedme/artisan reverb:start --port=8080
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/feedme-reverb.log
```

### 6.2 Reverse proxy Nginx (même domaine, chemin dédié)

```nginx
# Dans le bloc server {} HTTPS de l'app
location /app/ {                    # protocole Pusher (Echo s'y connecte)
    proxy_pass         http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header   Upgrade $http_upgrade;
    proxy_set_header   Connection "Upgrade";
    proxy_set_header   Host $host;
    proxy_read_timeout 3600s;
}
```

Côté `.env` : `REVERB_HOST=feedme.example.com`, `REVERB_PORT=443`,
`REVERB_SCHEME=https`. Le paire key/secret `REVERB_APP_KEY`/`REVERB_APP_SECRET`
n'est utilisée que serveur-à-serveur (signature des canaux privés) — la clé seule
est exposée au front via `VITE_REVERB_APP_KEY`, c'est normal.

### 6.3 Sans Reverb

Omettre les variables `VITE_REVERB_*` : messagerie et notifications passent en
polling — aucun crash, fonctionnalités dégradées seulement.

---

## 7. Virtual host Nginx (application)

```nginx
server {
    listen 443 ssl;
    server_name feedme.example.com;
    root /var/www/feedme/public;

    # ssl_certificate / ssl_certificate_key : …

    index index.php;
    charset utf-8;
    client_max_body_size 20M;      # uploads ≤ 5 images

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Forcer HTTPS (redirection 80 → 443) : indispensable, `SESSION_SECURE_COOKIE`
est à `true`.

Permissions : `storage/` et `bootstrap/cache/` accessibles en écriture par
l'utilisateur PHP (`chown -R www-data:www-data storage bootstrap/cache`).

---

## 8. Checklist finale

- [ ] `composer.lock` régénéré et commité (§0)
- [ ] `.env` de production complet, `.env` **jamais commité**
- [ ] `DB_PORT=5432 php artisan migrate --force` exécuté avec succès
- [ ] (optionnel) `DB_PORT=5432 php artisan db:seed --force` pour la démo
- [ ] Bucket `feedme-uploads` public créé + clés S3 dans `.env` (§3)
- [ ] `npm ci && npm run build` (après toute modif de `VITE_*`)
- [ ] `config:cache`, `route:cache`, `view:cache`, `event:cache`
- [ ] Supervisor : `feedme-worker` (queue) et `feedme-reverb` (ws) actifs
- [ ] Cron `schedule:run` toutes les minutes
- [ ] Vérification SMTP : inscription d'un compte → email de vérification reçu
- [ ] `php artisan about` : environment `production`, debug `OFF`, caches `CACHED`

### Vérification fonctionnelle express

1. Créer un compte → vérifier l'email → publier un post avec image ;
2. Le feed l'affiche, l'image est servie par l'URL `AWS_URL` (ou
   `/storage/…` en option B) ;
3. Ouvrir deux navigateurs, DM entre les deux comptes : réception
   instantanée (Reverb) ou ≤ 8 s (polling) ;
4. `php artisan test` reste vert en local/CI (sqlite, indépendant de Supabase).
