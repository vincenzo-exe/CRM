# Mini-CRM — Complete Project Guide

Purpose: understand how this application works, how its code is organized, what is implemented, and which cahier des charges requirements still need attention.

Active project path: C:\xampp\htdocs\mini-crm  
Environment found: PHP 8.2.12, Symfony CLI 5.23.0, Symfony 7.4 project, XAMPP MariaDB on port 3307, database mini_crm.

> This guide describes the active project in htdocs. It distinguishes the specification and architecture plan from features actually present in the code.

## 1. Run the application

1. Start XAMPP MySQL. This setup expects port 3307 because another MySQL process may occupy 3306.
2. In PowerShell:

    cd C:\xampp\htdocs\mini-crm
    .\.tools\symfony.exe server:start --no-tls --port=8000

3. Open http://127.0.0.1:8000 and sign in.
4. Keep the terminal open while using the site. Press Ctrl+C in that terminal to stop Symfony.

The global symfony command was not available on this computer, so this project uses its local CLI in .tools. PHP is C:\xampp\php\php.exe. Database settings belong in .env.local; never publish its contents.

Useful commands:

    C:\xampp\php\php.exe bin\console debug:router
    C:\xampp\php\php.exe bin\console about
    C:\xampp\php\php.exe bin\console app:user:create commercial@example.com "Nom du commercial" --role=ROLE_COMMERCIAL

## 2. What the application does

Mini-CRM stores prospects (also called leads), assigns each to one responsible user, tracks its status, and displays an overview.

Symfony MVC responsibilities:

- Model: Doctrine entities User, Lead, Interaction, plus repositories.
- View: Twig files in templates/.
- Controller: classes in src/Controller/ that handle routes and requests.
- Supporting services: Symfony Forms, Security, voters, PHP enums, Doctrine migrations, CSS and JavaScript.

Typical request:

    Browser → public/index.php → Symfony Kernel/router → Security
    → Controller → Form/Repository → Doctrine → MariaDB
    → Controller renders Twig → browser displays HTML/CSS/JS

Example: GET /leads is matched to LeadController::index(). Security first requires a signed-in user. The controller reads search and status filters, calls LeadRepository, and passes results to lead/index.html.twig. Twig renders the table.

## 3. Actual project tree

Generated and local-only folders are shown with their contents abbreviated. vendor/, caches, logs and downloaded tools are not application source code.

    mini-crm/
    ├── .agents/
    │   └── skills/apple-bento-grid/
    │       ├── SKILL.md
    │       └── design-system.md
    ├── .rederive/
    │   └── map.md
    ├── .tools/
    │   ├── symfony.exe
    │   ├── composer.cmd
    │   ├── composer.phar
    │   └── appdata/                   # CLI cache/logs/temp PHP
    ├── .vscode/
    │   └── settings.json
    ├── assets/
    │   └── vendor/                    # Old/generated frontend files
    ├── bin/
    │   ├── console
    │   └── phpunit
    ├── config/
    │   ├── bundles.php
    │   ├── preload.php
    │   ├── reference.php
    │   ├── routes.yaml
    │   ├── routes/
    │   │   ├── framework.yaml
    │   │   └── security.yaml
    │   ├── services.yaml
    │   └── packages/
    │       ├── cache.yaml
    │       ├── csrf.yaml
    │       ├── doctrine.yaml
    │       ├── doctrine_migrations.yaml
    │       ├── framework.yaml
    │       ├── messenger.yaml
    │       ├── monolog.yaml
    │       ├── property_info.yaml
    │       ├── routing.yaml
    │       ├── security.yaml
    │       ├── translation.yaml
    │       ├── twig.yaml
    │       └── validator.yaml
    ├── migrations/
    │   └── Version20261212220506.php
    ├── public/
    │   ├── index.php
    │   ├── css/app.css
    │   └── js/theme.js
    ├── src/
    │   ├── Command/CreateUserCommand.php
    │   ├── Controller/
    │   │   ├── AdminUserController.php
    │   │   ├── HomeController.php
    │   │   ├── InteractionController.php
    │   │   ├── LeadController.php
    │   │   ├── RegistrationController.php
    │   │   └── SecurityController.php
    │   ├── Entity/
    │   │   ├── User.php
    │   │   ├── Lead.php
    │   │   └── Interaction.php
    │   ├── Enum/
    │   │   ├── InteractionType.php
    │   │   ├── LeadSource.php
    │   │   └── LeadStatus.php
    │   ├── Form/
    │   │   ├── InteractionFormType.php
    │   │   ├── LeadType.php
    │   │   └── UserType.php
    │   ├── Repository/
    │   │   ├── InteractionRepository.php
    │   │   ├── LeadRepository.php
    │   │   └── UserRepository.php
    │   ├── Security/Voter/LeadVoter.php
    │   └── Kernel.php
    ├── templates/
    │   ├── admin/user/
    │   │   ├── _delete_form.html.twig
    │   │   ├── _form.html.twig
    │   │   ├── edit.html.twig
    │   │   ├── index.html.twig
    │   │   └── new.html.twig
    │   ├── base.html.twig
    │   ├── home/index.html.twig
    │   ├── interaction/
    │   │   ├── _delete_form.html.twig
    │   │   └── new.html.twig
    │   ├── lead/
    │   │   ├── _delete_form.html.twig
    │   │   ├── _form.html.twig
    │   │   ├── edit.html.twig
    │   │   ├── index.html.twig
    │   │   ├── new.html.twig
    │   │   └── show.html.twig
    │   ├── registration/register.html.twig
    │   └── security/login.html.twig
    ├── tests/bootstrap.php
    ├── translations/                  # Empty feature translations so far
    ├── var/                           # Generated cache and logs
    ├── vendor/                        # Composer-installed PHP dependencies
    ├── .env
    ├── .env.dev
    ├── .env.local                     # Private local overrides; do not publish
    ├── .env.test
    ├── .gitignore
    ├── ARCHITECTURE_ET_REALISATION.md
    ├── composer.json
    ├── composer.lock
    ├── compose.yaml
    ├── compose.override.yaml
    ├── guide.md
    ├── phpunit.dist.xml
    └── symfony.lock

Main folders to edit for CRM changes are src/, templates/, public/css/, and public/js/. Database structure changes belong in migrations/. Avoid editing vendor/, var/, .tools/appdata/ or generated frontend files. VS Code hides some generated folders in Explorer; hidden does not mean deleted. Composer still needs vendor/.

## 4. Composer dependencies

composer.json describes required packages. composer.lock records the exact resolved versions. vendor/ contains installed package code and is generated.

- php >=8.2: minimum PHP runtime.
- ext-ctype and ext-iconv: PHP extensions used by Symfony and text tools.
- doctrine/orm: maps PHP objects to database rows and runs queries.
- doctrine/doctrine-bundle: integrates Doctrine with Symfony services/configuration.
- doctrine/doctrine-migrations-bundle: tracks and applies database schema changes.
- symfony/framework-bundle: core HTTP kernel, routing, controllers and services.
- symfony/security-bundle: login, sessions, roles, password hashing and access decisions.
- symfony/form: form construction and binding submitted values to entities.
- symfony/validator: validates entity properties and form fields with server-side constraints.
- symfony/twig-bundle, twig/twig, twig/extra-bundle: render pages and template helpers.
- symfony/console: powers bin/console and the custom account command.
- symfony/dotenv: reads .env defaults and local overrides.
- symfony/runtime: boots the app for HTTP and console execution.
- symfony/flex: Symfony package recipes/setup.
- symfony/property-access and symfony/property-info: read/write object properties for forms and metadata.
- symfony/translation: translation infrastructure; most interface text is currently hard-coded in French.
- symfony/yaml: reads YAML configuration.
- symfony/process: launches/manages external processes used by tools/integrations.
- symfony/string: Unicode-aware string operations.
- symfony/monolog-bundle: integrates logging.
- phpdocumentor/reflection-docblock and phpstan/phpdoc-parser: parse PHPDoc used by tools and Doctrine.
- phpunit/phpunit: development test framework; this project currently has no feature test classes.
- symfony/maker-bundle: development-only code generators.

Bootstrap CSS is loaded from a CDN, not Composer. The theme switch is local JavaScript; it does not require npm or a build pipeline.

## 5. Data model

### app_user table

id is the generated primary key; name is the display name; email is a unique login; roles is a JSON list such as ROLE_ADMIN or ROLE_COMMERCIAL; password stores a hash, not the original password.

### lead table

id is the generated key; name is required; email, phone and company may be null; source and status store enum strings; created_at stores creation time; owner_id references the responsible user. Status and owner columns are indexed.

### interaction table

id is the generated key; type stores the interaction enum; description is text; interaction_date stores date/time; lead_id is a required foreign key. Deleting a lead cascades to its interactions.

    User 1 ─── many Lead
    Lead 1 ─── many Interaction

migrations/Version20261212220506.php is the initial schema migration. up() creates tables, indexes and foreign keys. down() reverses it. The migration also creates messenger_messages, an unused scaffold artifact; the app does not currently use a message queue.

## 6. Detailed code explanations

Doctrine reads PHP attributes such as #[ORM\Column] as mapping metadata. They describe the database mapping; they are not SQL statements that run directly on that source line.

### src/Entity/User.php

Purpose: an account that can authenticate and own leads.

- namespace App\Entity places the class in the PSR-4 App namespace mapped to src/.
- use statements import the repository, Doctrine collections/mapping and Symfony security interfaces.
- #[ORM\Entity(repositoryClass: UserRepository::class)] registers the class with Doctrine and associates its repository.
- #[ORM\Table(name: 'app_user')] selects a safe explicit table name.
- #[ORM\UniqueConstraint(... email ...)] prevents duplicate login emails.
- implements UserInterface and PasswordAuthenticatedUserInterface promises Symfony the identity, role and password methods it requires.
- $id is nullable before insertion; Id and GeneratedValue make it the generated primary key.
- $name and $email have explicit Symfony constraints for nonempty values, valid email syntax and database-compatible maximum lengths. UniqueEntity rejects an email already used by another account; the database unique index is a second layer of protection.
- setName() trims whitespace. setEmail() trims and lowercases addresses so login and duplicate checks use a consistent form.
- $roles is an array stored as JSON. getRoles() adds ROLE_USER to every account and removes duplicates. The stored business role distinguishes admins from commercials.
- $password stores the encoded password hash. Symfony compares login attempts through its hasher.
- $leads is the inverse side of User-to-Lead one-to-many; the foreign key is on Lead.
- __construct() initializes the collection so methods can safely add leads.
- getters expose values to controllers, Doctrine, forms and Twig.
- setters update values and return static, enabling method chaining.
- getUserIdentifier() uses email as the login identifier.
- eraseCredentials() is required by Symfony's interface; no temporary plain-text credential is kept here.
- __serialize() prepares the entity for session serialization and replaces the password property with a CRC32C fingerprint. It is not the saved password and is not a password hashing algorithm.
- getLeads() returns the collection.
- addLead() checks for duplicates, adds the object and calls Lead::setOwner() to keep both ends of the relation synchronized.
- removeLead() removes the object from the in-memory collection; database writes are done by Doctrine's EntityManager/controller.

### src/Entity/Lead.php

Purpose: a prospect with one owner and potentially many interactions.

- Imports the source/status enums, repository, collection classes and Doctrine mapping.
- Entity attribute registers Lead with Doctrine; Index(status) creates a database index for status filters.
- $id is the generated key; $name is required; email, phone and company are nullable.
- $source and $status use backed enums so PHP only accepts declared cases and the database stores their string values.
- $createdAt is immutable and initialized to now in the constructor.
- $owner is a many-to-one required relation to User; the database column is owner_id and cannot be null.
- $interactions is the one-to-many reverse relation. cascade persist/remove and orphanRemoval tie child persistence/deletion to the lead. OrderBy sorts history newest first.
- __construct() initializes date and collection.
- getters and setters expose fields. Status/source getters return enum objects; Twig displays their .value.
- addInteraction() avoids duplicate objects, adds it and sets its lead link.
- removeInteraction() removes it from the collection; orphanRemoval can delete it on flush.
- name is required and has a maximum length. Email is optional, but when supplied must be a valid address. Phone/company have maximum lengths. The form repeats important checks with user-facing messages.
- Owner is required by the database and has a NotNull validation constraint.

### src/Entity/Interaction.php

Purpose: represent a call, email or meeting attached to one prospect.

- Entity/repository attributes map it to the interaction table.
- id is generated; type is an InteractionType enum; description is text; date is immutable; lead is a required relation.
- Constructor sets interactionDate to now.
- Getters/setters expose properties; Lead::addInteraction() uses setLead() to connect both sides.
- Description must not be blank and is limited to 5000 characters; interaction date and linked lead are required. The entity constraints protect writes beyond the normal HTML form.
- InteractionFormType and InteractionController create records; the prospect detail page lists them; deletion is a CSRF-protected POST.

### Enums in src/Enum/

Each enum is a closed set of allowed values. Its backed string is what Doctrine stores and Twig displays.

- LeadStatus: NEW=Nouveau, IN_PROGRESS=En cours, CONVERTED=Converti, LOST=Perdu. cases() enumerates all values; tryFrom() safely converts submitted/query strings or yields null.
- LeadSource: WEBSITE=Site web, REFERRAL=Recommandation, SOCIAL=Réseaux sociaux, OTHER=Autre.
- InteractionType: CALL=Appel, EMAIL=E-mail, MEETING=Réunion.

### src/Controller/HomeController.php

- Imports the user class, status enum, repository and Symfony controller/HTTP/route classes.
- #[Route('/', name: 'app_home')] maps the root URL to index().
- Symfony autowires LeadRepository into index().
- getUser() reads the authenticated session. The instanceof guard rejects missing or unexpected identity types.
- isGranted('ROLE_ADMIN') identifies global admin visibility.
- dashboardSummary() retrieves total and grouped status counts.
- The foreach over LeadStatus::cases() builds a pipeline entry for every state, including zero-count states.
- render() sends stats, pipeline and recentLeads to home/index.html.twig. Twig formats data; it does not query the database.

### src/Controller/SecurityController.php

- Route /login calls login(). Symfony's firewall, not this controller, verifies submitted password.
- AuthenticationUtils returns the previous login error and last username.
- These are passed to security/login.html.twig; only the email is repopulated, not the password.
- logout() throws intentionally; the firewall intercepts /logout. If this method executes, the logout firewall route is not configured as expected.

### src/Controller/LeadController.php

The class-level Route('/leads') prefixes all the route paths below.

index(): GET /leads. It confirms the current user is a User, reads q and status from the URL, trims search text, converts status through LeadStatus::tryFrom(), calls findVisible(), then renders the list with filter state.

new(): GET/POST /leads/new. Creates an empty Lead. Admin sees owner selector; commercial is assigned to self. LeadType builds the form. handleRequest() binds POST data. Only submitted and valid forms are saved via persist() and flush(). After binding, a commercial's owner is reset to self to reject forged owner values. Success redirects to list; invalid form is rendered again.

show(): GET /leads/{id}. Symfony resolves id to a Lead object. LeadVoter::VIEW authorizes it before rendering details.

edit(): GET/POST /leads/{id}/edit. Voter checks EDIT first. Admin may choose owner; a commercial's owner is forced back to current account. flush() saves the changed managed object. Redirects on success; otherwise the form is shown again.

delete(): POST /leads/{id}. Voter checks DELETE. isCsrfTokenValid() verifies a lead-specific token before remove()/flush(). A browser confirmation is only UX; server-side authorization and CSRF token are the security checks.

### src/Form/LeadType.php

- Imports Lead/User, source/status enums, Doctrine-backed EntityType and EnumType form classes.
- buildForm() creates name, email, phone, company, source and status fields. Each field has explicit limits and validation rules; optional contact details can be blank, but an entered email must be valid.
- EnumType builds the allowed source/status dropdowns from PHP enums.
- Only admins get the owner selector. Its choices are filtered to ROLE_COMMERCIAL users; commercial users do not send an owner field and their controller always assigns themselves.
- configureOptions() binds the form to Lead and declares show_owner as a boolean.
- Lead entity constraints repeat key checks on the data object, so validation does not depend only on browser HTML attributes.

### src/Repository/LeadRepository.php

Repository is the database query layer. Controllers call it; Twig should not query the database.

- Extends ServiceEntityRepository and registers Lead in the constructor.
- dashboardSummary() starts a zero count for all status values, groups lead rows by status, scopes to owner for non-admins, then returns total and byStatus counts.
- findRecentVisible() joins owner, orders newest first, limits the count, and restricts commercial users to their leads.
- findVisible() joins owner, orders newest first, adds owner scope for non-admins, optionally searches name/company, and optionally filters status.

The owner condition is added first for a commercial. Search is then grouped as one condition:

    owner = current user AND (name matches search OR company matches search)

The parentheses matter because AND has higher precedence than OR. Without parentheses, a company match from another owner could escape the owner check. findVisible() now groups name and company alternatives inside one condition.

The query was exercised against an isolated SQLite database with two commercial users and same-company leads: searching their shared company returned only the signed-in commercial's lead, and searching the other lead's name returned zero. Admin search remains global because admins do not receive the owner condition.

### src/Repository/UserRepository.php

Extends Doctrine's User repository. Implements PasswordUpgraderInterface so Symfony can rehash a user's password hash when the algorithm/cost changes. upgradePassword() checks the object type, saves the new hash and flushes. Commented example query methods below are inactive scaffolding.

### src/Repository/InteractionRepository.php

A generic Doctrine repository for Interaction. The detail page uses the entity collection ordered by newest interaction first, so no custom query is currently needed.

### src/Security/Voter/LeadVoter.php

- VIEW, EDIT, DELETE and INTERACT are permission names passed by controllers.
- supports() accepts only a Lead subject and one of those attributes.
- voteOnAttribute() reads the current account from Symfony's token.
- Missing user or wrong subject returns false.
- ROLE_ADMIN always passes. Other users pass only if the lead owner id equals their own id.
- INTERACT uses the same owner decision, so create/delete interaction routes cannot be used for another commercial's lead.
- This voter protects a known lead id. Repository owner filtering separately limits list/search results.

### src/Command/CreateUserCommand.php

- AsCommand registers app:user:create.
- Constructor injects EntityManager, UserRepository and password hasher.
- configure() requires email and name, with role defaulting to ROLE_ADMIN.
- execute() creates a styled console session, normalizes email/name/role and validates email, nonempty name and allowed roles.
- Duplicate email is refused.
- askHidden() reads a password without echo. Minimum length is 12.
- User roles are set, password is hashed, entity is persisted and flushed.
- Return codes distinguish success, invalid input and existing-account failure.
- This command remains a safe CLI way to create an account. AdminUserController now supplies the browser-based account-management module.

## 7. Twig templates

Twig expressions in double braces print values; percent-brace tags run loops/conditions; path() generates route URLs. Templates inherit common layout with extends.

### templates/base.html.twig

Defines HTML language/viewport/title. An early inline script reads mini-crm-theme from localStorage and sets data-theme before paint. Bootstrap comes from CDN, while app.css and theme.js are local. Header changes based on app.user; admins also see Utilisateurs, while signed-out visitors see Connexion and Inscription. Flash messages display one-request success/error feedback. Route names generate URLs. Theme button has moon/sun SVG and accessible screen-reader label. The body block is where child page markup goes.

### templates/security/login.html.twig

Extends base. Displays login errors without repopulating the password. The hidden authenticate CSRF token protects login. A link leads to account registration. Registration is open to visitors but its controller always assigns ROLE_COMMERCIAL; no public form field can grant administrator access.

### templates/home/index.html.twig

Uses values provided by HomeController: total stats, status pipeline and recentLeads. The hero card shows total; small cards show new/in-progress; recent list links to detail pages; the empty branch appears if no visible lead exists. Pipeline loops all statuses; percent is count/total or zero when total is zero. The template formats values but does not run database queries.

### templates/lead/index.html.twig

Shows title, add link, GET filter form and results table. q searches name/company; status options come from enum. Current filter is preserved. Rows show lead info, status and (for admins) owner. The loop's else branch shows empty-state text.

### templates/lead/new.html.twig and edit.html.twig

These page wrappers set titles, headings and include the shared form. New passes button label Créer le prospect; edit passes Enregistrer and includes a separate delete form.

### templates/lead/_form.html.twig

form_start() creates a Symfony form opening tag and adds lead-form class. form_widget(form) renders its configured fields and errors. The primary button uses the parent's supplied label. form_end() closes the form and renders remaining hidden fields.

### templates/lead/_delete_form.html.twig

Sends POST to the lead delete route, includes a CSRF token scoped to that id, and asks for browser confirmation. Controller still checks role/ownership and token.

### templates/lead/show.html.twig

Displays one authorized lead's details and its interaction history. History entries are newest first. Each item shows type, date and escaped description, with a CSRF-protected delete form. The add link opens the nested route /leads/{lead}/interactions/new; the controller checks lead ownership before rendering or saving.

## 8. Theme JavaScript and CSS

### public/js/theme.js

The outer immediately invoked arrow function keeps variables local. key is the localStorage setting name; root is the html element; controls finds theme buttons; themeColor finds the browser-tab color metadata.

applyTheme() converts the string to light/dark, writes root.dataset.theme, updates aria-pressed and accessible aria-label, and adjusts browser theme color. On load it reapplies the theme selected by the early script. Click listeners flip light↔dark, apply immediately, and try to save localStorage. If storage is blocked, current page still changes; only persistence fails.

### public/css/app.css

The stylesheet's main sections:

1. :root defines light theme CSS variables for page/surface/text/border/accent/toggle/shadow.
2. html[data-theme="dark"] replaces variables for the dark palette.
3. Global styles cover body, navigation, brand and focus rings.
4. Theme toggle styles create a circular icon button and swap moon/sun SVGs.
5. Shared styles cover headings, cards, inputs, buttons, errors, details and tables.
6. Dashboard classes (.dashboard-, .bento-, .prospect-, .pipeline-) style the bento cards and stats.
7. Media queries at 850px and 600px adapt grid, navigation and forms for smaller widths.
8. prefers-reduced-motion reduces transitions for users who request less motion.
9. The final .lead-form rules give inputs/selects full width, align action buttons and style delete as destructive.

A selector before braces chooses which HTML elements are affected. Each property changes a visual rule. var(--surface) reads the active theme's value. @media applies only when viewport conditions are met.

## 9. Configuration and entry points

### public/index.php

HTTP front controller: loads Symfony Runtime and returns a closure constructing App\Kernel from APP_ENV and APP_DEBUG. Apache/Symfony's local server sends web requests through here.

### bin/console

Console entry point: checks vendor and Runtime exist, loads Runtime, builds the Kernel and returns Symfony Console Application. That is why php bin/console ... can run framework commands.

### src/Kernel.php

Extends Symfony's base Kernel and uses MicroKernelTrait to load conventional config/bundles and configuration. Symfony supplies most of the lifecycle.

### config/bundles.php

Lists bundles and environments. Framework, Doctrine, migrations, Twig, Security, logging load globally. MakerBundle is development-only.

### config/routes.yaml and config/routes/

routes.yaml imports controller attributes such as #[Route]. security.yaml loads logout route from Security service. framework.yaml adds development error routes.

### config/services.yaml

Autowiring/autoconfiguration means Symfony supplies typed dependencies and registers classes as services. App\ discovers classes under src/.

### config/packages/security.yaml

password_hashers selects automatic password hashing. app_user_provider reloads a User by email. dev firewall excludes profiler/static paths. main firewall configures lazy session security, form login and logout. Access control makes /login and /register public, then requires ROLE_USER everywhere else. AdminUserController requires ROLE_ADMIN. Voter/controller checks decide access to individual records.

### config/packages/doctrine.yaml

DATABASE_URL comes from environment. ORM attribute mapping scans src/Entity. Underscore naming maps createdAt to created_at. Environment-specific settings tune caching/proxies.

### config/packages/twig.yaml

Loads Twig templates and uses Bootstrap 5 form theme to render Symfony form fields.

### config/packages/framework.yaml, csrf.yaml, validator.yaml

Framework config supplies APP_SECRET and sessions. CSRF config enables token protection for forms/login/logout. Validator framework is enabled; entity attributes and explicit form-field constraints validate names, email syntax, lengths, passwords, interaction text/date and required relations.

### config/packages/doctrine_migrations.yaml

Points migrations bundle at migrations/ and disables profiler panel for migrations.

### Remaining package config

- monolog.yaml: different log handlers by environment.
- translation.yaml: translator path is translations/, but default locale is English while most visible UI text is French.
- routing.yaml: default URI for URLs generated outside an HTTP request.
- cache.yaml: standard filesystem cache.
- property_info.yaml: metadata extraction.
- messenger.yaml: comment/scaffold only; async message processing is not implemented.
- preload.php and reference.php: Symfony runtime/configuration scaffolding, not CRM business logic.

## 10. Environment and support files

.env contains shared defaults. .env.local overrides settings on this specific computer and is Git-ignored; keep its secrets private. .env.dev and .env.test set environment-specific defaults. Real environment variables override .env.

.vscode/settings.json prepends local .tools and XAMPP PHP to the VS Code terminal PATH and hides generated folders/files from the Explorer.

.agents/skills/apple-bento-grid holds the supplied design skill and its palette/layout reference. .rederive/map.md records learning notes and decisions; it is not application code.

assets/vendor is old/generated frontend content; current pages use public/css/app.css and public/js/theme.js. compose.yaml files are Docker scaffolding; current local runtime uses XAMPP. var/ is generated cache/logs. vendor/ is Composer-generated dependencies. symfony.lock records Symfony Flex recipe state. phpunit.dist.xml configures PHPUnit; tests/bootstrap.php loads autoload and environment, but there are no feature tests currently. composer.lock pins package versions.

## 11. Does the current project meet the cahier des charges?

Short answer: the implemented app covers the cahier's core modules: authentication and safe signup, prospect management, role-based visibility, interactions, dashboard statistics, and admin user management. The table separates implemented features from checks not demonstrated by an automated suite.

| Requirement | Current state | Assessment |
|---|---|---|
| PHP/Symfony, MySQL/MariaDB, Doctrine, Twig, Bootstrap | Installed and configured | Meets |
| MVC architecture | Controllers, entities/repositories, Twig views | Meets |
| Email/password login and logout | Symfony firewall, user provider, hashed passwords | Meets |
| Public account registration | Login page links to signup; controller always creates ROLE_COMMERCIAL | Meets safely |
| Private routes and role checks | Authenticated routes require ROLE_USER; admin routes require ROLE_ADMIN | Meets |
| Prospect create/list/detail/edit/delete | CRUD routes, forms and templates; POST delete has CSRF | Meets |
| Source/status controlled choices | Backed enums and dropdowns | Meets |
| Prospect assigned to a commercial | Admin selector offers only commercial users; commercial is forced to self | Meets |
| Search by name/company | Grouped alternatives stay inside the commercial owner filter | Meets; isolated owner search check passed |
| Status filter | Implemented with LeadStatus enum | Meets |
| Commercial sees only assigned prospects | Repository query scope and LeadVoter ownership checks | Meets for implemented routes |
| Admin global view | Repository and voter permit global admin scope | Meets |
| Dashboard counts | Total and four status counts are calculated from saved leads | Meets |
| Interactions add/view/delete | Nested create/delete routes, history on lead detail, CSRF and owner checks | Meets |
| Admin user management | Admin-only list/create/edit/delete with account safeguards | Meets |
| Server-side validation | Entity and field constraints, email uniqueness, repeated/length-checked passwords | Meets core data rules |
| Automated feature-test suite | Tests folder has bootstrap but no automated feature cases | Not demonstrated |

### Verification and current environment note

- PHP syntax checks passed for the changed PHP classes.
- Symfony reports all 17 Twig files valid.
- Symfony route discovery lists registration, interaction, and admin routes.
- A temporary SQLite-backed repository check used two commercial users and two same-company leads. Company search returned only the current user's lead; searching the other user's name returned no result. The transaction was rolled back.
- An isolated registration request check confirmed GET /register returns a page and a same-origin CSRF-protected POST creates a hashed commercial account and redirects to login. The database was in memory.
- Invalid signup data (blank name, malformed email, short password) was rejected by server-side constraints.
- A direct LeadVoter check allowed INTERACT for the commercial's own lead and denied another user's lead.
- Doctrine mapping validation passed. Live database schema validation could not connect in this run: the project configuration expects MariaDB on port 3307, and there was no listener there. A separate MySQL process was listening on 3306. Start XAMPP MariaDB on the configured port before using database-backed screens.

No permanent verification rows were added.
## 12. Key concepts to explain in your own words

- Route: a URL/method mapped to an action.
- Controller: receives request, coordinates logic and returns response.
- Entity: PHP object mapped to a database row.
- Repository: database query interface for one entity type.
- EntityManager: Doctrine unit of work; persist marks new objects, flush writes pending changes.
- Migration: versioned schema change that can be repeated on another database.
- Twig: HTML templating with escaped output and control tags.
- Form type: reusable definition for fields, choices and request binding.
- Voter: object-level authorization answer.
- Enum: fixed set of allowed PHP values.
- CSRF token: proves a form submission was rendered by this app/session.
- Autowiring: Symfony automatically injects services based on type hints.
### New server-side flows: controllers and forms

#### RegistrationController.php

The route is GET/POST /register. GET constructs a new User and UserType with show_role=false, so there is no role control in public signup. On valid POST, the controller sets ROLE_COMMERCIAL in server code, hashes the plain password with Symfony's configured hasher, saves the User, flashes success and redirects to login. Submitted form data cannot grant administrator access.

#### InteractionController.php

The class route prefixes both endpoints with /leads/{lead}/interactions. For new(), Symfony resolves the Lead, then denyAccessUnlessGranted(LeadVoter::INTERACT, $lead) runs before the form is rendered or handled. Valid data is connected through $lead->addInteraction($interaction), persisted and flushed. For delete(), it checks the same lead permission, verifies the interaction's lead id equals the nested lead id, validates its CSRF token, then removes it. This prevents changing the URL to delete an interaction from another prospect.

#### AdminUserController.php

The class-level IsGranted ROLE_ADMIN protects every action. index() renders accounts and assigned-prospect counts. new() validates identity, role and password, hashes the password and saves. edit() changes name, email, role or optional password; a repeated password field must match. It blocks self-edit and demotion of the last admin. delete() accepts POST only, validates a per-user CSRF token, blocks self-deletion and last-admin deletion, and requires reassignment of a user's prospects before deletion.

#### InteractionFormType.php

EnumType limits interaction type to Appel, E-mail or Réunion. DateTimeType uses one HTML date/time input and converts it to DateTimeImmutable. The text area has a server-side NotBlank rule and a 5000-character maximum. These constraints run server-side even if a client removes HTML attributes.

#### UserType.php

Name and email enforce required values, lengths and email format. UniqueEntity on User prevents duplicate account emails. show_role controls whether the admin-only role selector exists. require_password distinguishes signup/create from edit: creation requires a 12–4096 character password and confirmation; edit leaves the existing password untouched when blank and validates a supplied replacement before hashing it. The password field is unmapped, so plain text is never copied into User::$password.
