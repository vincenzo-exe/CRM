# Mini-CRM

A small prospect management application built with Symfony 7.4, Doctrine, MariaDB, Twig and Bootstrap.

## What the app contains

- `src/Entity`: users, prospects and interactions.
- `src/Controller`: login, home and prospect pages.
- `src/Form`: prospect fields and validation.
- `src/Repository`: database queries, including owner-scoped prospect search.
- `src/Security/Voter`: checks whether a user can open or change a prospect.
- `templates`: the pages shown in the browser.
- `migrations`: database table changes.

VS Code hides generated dependencies and caches (`vendor/`, `var/`, `.tools/`) so the application code stays easy to find. Composer still needs `vendor/` to run Symfony. The unused `assets/` folder is also hidden while the current pages use a single public CSS file.

## Local services

MariaDB from XAMPP uses port 3307 because MySQL 8 already occupies 3306. The local database is `mini_crm`; its URL is stored in `.env.local`.

The layout uses Bootstrap CSS from the official CDN. An internet connection is required for Bootstrap styling.

## Run the app

```powershell
symfony server:start --no-tls --port=8000
```

Open <http://127.0.0.1:8000/login>.

Create the first administrator in a terminal. The password is prompted without displaying it:

```powershell
php bin/console app:user:create admin@example.com Administrateur --role=ROLE_ADMIN
```

Create commercial accounts with `--role=ROLE_COMMERCIAL`.

## Complete setup walkthrough

See [guide.md](guide.md) for setup from scratch, current machine settings, common errors, and how to run the app.


