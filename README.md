# Find Missa

Find Missa tells people when there is Mass, confession and adoration in the Catholic churches of their country. It's live for Uganda at [findmissa.org](https://findmissa.org).

Built and maintained by [Eugene Owak](https://github.com/geneowak).

- **Visitors** search by day, time, district and church, without an account. The results take feasts, public holidays, seasons and cancellations into account.
- **Editors** manage dioceses, parishes, churches and their schedules in the back office. Each country has its own team, and roles decide what someone can see and change.

It's a [Laravel 13](https://laravel.com) API with a [Vue 3](https://vuejs.org) and [Vuetify 3](https://vuetifyjs.com) frontend. **[How the app works](docs/ARCHITECTURE.md)** explains where everything lives, and is the best place to start before you change the code.

## Run it on your machine

You need PHP 8.4 with Composer, and Node.js 24. The database is one SQLite file, so there's nothing else to install.

```bash
git clone https://github.com/watsina/find-missa.git
cd find-missa

composer install
npm install

cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed

composer run dev
```

Open <http://localhost:8000>. The seeders add real churches in Uganda, and two people who can log in at <http://localhost:8000/backoffice>:

| Email | Password | |
|---|---|---|
| `admin@example.com` | `password` | Super admin, and owner of the team |
| `test@example.com` | `password` | Member without a role, to see what permissions do |

Emails, such as invitations, are written to `storage/logs/laravel.log`.

### Use the data of a live site

A super admin can choose **Team Settings → Download all data** on the live site, and **Replace all data** with that file on their own machine. Users and roles aren't included.

Replacing needs two-factor authentication, so turn that on in your profile first. The old data is downloaded and emailed to you before it's deleted.

## Check your changes

```bash
composer run test       # PHP tests
composer run analyse    # finds mistakes in PHP code (Larastan)
composer run lint:fix   # formats PHP code (Pint)

npm test                # JavaScript tests
npm run lint:fix        # checks and formats JavaScript and Vue code
npm run build           # builds the frontend
```

GitHub runs the same checks for every push. The code style of staged files is fixed when you commit.

## Deployment

The app is deployed with [`local-deploy`](https://github.com/geneowak/local-deploy). It builds the Docker image on your machine, sends it to your server over SSH, runs the migrations, and switches visitors over once the new version is healthy.

```bash
cp .env.deploy.example .env.deploy.production   # then fill it in
local-deploy init -e production                 # once per server
local-deploy deploy -e production --setup-ssl   # later: without --setup-ssl
```

*   **What runs:** the web app, the scheduler, the Nightwatch agent and Redis. See `docker-compose.deploy.yml`.
*   **Where the data is:** on the server, in `/opt/deployments/<site>/data/storage`. That folder holds the SQLite database and the uploads, and outlives releases.
*   **A first deploy** starts with an empty database. Add a super admin, the team of your country and the Church's common feasts with `docker exec <site>-scheduler-1 php artisan db:setup you@example.com Uganda`. Then choose a password with **Forgot your password?** on the login page. Running it again only adds what is missing.
*   **Health check:** `/up` fails when the database or Redis doesn't answer.
*   **Migrations** run while the previous version still serves visitors, so they must work with both. Drop old columns and tables one release later.

### Deploy from GitHub

*   **Staging:** every change of `main` is deployed by itself. GitHub doesn't do this for updates that Dependabot merged, so those go along with the next change, or start **CI** and **Deploy staging** by hand under **Actions**.
*   **Production:** choose **Actions → Deploy production → Run workflow** on GitHub. It only continues when the newest commit of `main` passed the checks and was deployed to staging.

Both need a first deploy from your own machine, which puts the app's settings on the server. GitHub only gets a key for this one site, without the app's passwords. Create and store it with:

```bash
local-deploy ci setup -e staging --provider github --secret-scope repository --apply
```

This stores `DEPLOY_CONFIG_STAGING`, `DEPLOY_SSH_KEY_STAGING` and `DEPLOY_SSH_KNOWN_HOSTS_STAGING`. For production, use `-e production`. After you change a setting of the app, deploy once from your own machine. After you change a `VITE_*` or `DEPLOY_*` setting, also run the command above with `rotate` instead of `setup`, which stores a new key. Always keep `--secret-scope repository`, because this project's workflows only read repository secrets.

#### Why repository secrets?

They work on every GitHub plan, also for private repositories, so you can copy this setup. The price is that **GitHub doesn't limit who can use them**: anyone with write access can read the keys of both servers, from any branch. Such a key is as powerful as root on its server.

That's an acceptable risk here because:

*   Only one person has write access. Forks and Dependabot don't get the secrets.
*   The app's own passwords stay on the servers, and no sudo password is stored.
*   Every action is pinned to an exact commit, and its updates are reviewed by hand.
*   GitHub's own token is read-only by default, and the logs don't show the servers' addresses.

**Use GitHub Environments instead** once more people can write to your repository, if it's public or on a paid plan. They limit the keys to `main`. In a public repository, they can also make production wait for someone's approval. `local-deploy` explains [how to choose, and what else to set up](https://github.com/geneowak/local-deploy/blob/main/docs/ci.md#protecting-your-secrets).

### Backups

Every night at 01:30, production uploads the database and the uploaded files to an S3 bucket. You get an email when a backup fails or is missing.

To restore one, unzip it and make a database from the export:

```bash
sqlite3 database.sqlite < db-dumps/*.sql
```

## Contributing

Only maintainers can open pull requests. If you have an idea or found a mistake, start a [discussion](https://github.com/watsina/find-missa/discussions). Maintainers read [how the app works](docs/ARCHITECTURE.md) first, and run the [checks](#check-your-changes) before they open one.

Found a security problem? Please don't open a public issue. Email info@findmissa.org instead.

## License

Copyright 2024–2026 Eugene Owak

Licensed under the [Apache License 2.0](LICENSE). You may use, change and share the code, also commercially, as long as you keep the license and copyright notice and say what you changed.
