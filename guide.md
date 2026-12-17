# Mini-CRM — Complete Project Guide

Purpose: understand how this application works, how its code is organized, what is implemented, and what is still missing from the cahier des charges.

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
    │   │   ├── HomeController.php
    │   │   ├── LeadController.php
    │   │   └── SecurityController.php
    │   ├── Entity/
    │   │   ├── User.php
    │   │   ├── Lead.php
    │   │   └── Interaction.php
    │   ├── Enum/
    │   │   ├── InteractionType.php
    │   │   ├── LeadSource.php
    │   │   └── LeadStatus.php
    │   ├── Form/LeadType.php
    │   ├── Repository/
    │   │   ├── InteractionRepository.php
    │   │   ├── LeadRepository.php
    │   │   └── UserRepository.php
    │   ├── Security/Voter/LeadVoter.php
    │   └── Kernel.php
    ├── templates/
    │   ├── base.html.twig
    │   ├── home/index.html.twig
    │   ├── security/login.html.twig
    │   └── lead/
    │       ├── _delete_form.html.twig
    │       ├── _form.html.twig
    │       ├── edit.html.twig
    │       ├── index.html.twig
    │       ├── new.html.twig
    │       └── show.html.twig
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
- symfony/validator: validation framework; robust CRM constraints still need to be defined.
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
- $name and $email are required strings with maximum lengths. Email also has the database uniqueness constraint.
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
- There are no explicit Symfony Assert constraints yet. Optional database columns, enum types and max lengths are not complete user-friendly validation.

### src/Entity/Interaction.php

Purpose: represent a call, email or meeting attached to one prospect.

- Entity/repository attributes map it to the interaction table.
- id is generated; type is an InteractionType enum; description is text; date is immutable; lead is a required relation.
- Constructor sets interactionDate to now.
- Getters/setters expose properties; Lead::addInteraction() uses setLead() to connect both sides.
- This entity has no form/controller/routes/template, so interaction workflows are not available in the web app yet.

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
- buildForm() creates name, email, phone, company, source, and status fields.
- French labels and placeholders guide the user; placeholders are not validation.
- email, phone, company are optional in the form.
- EnumType turns the source/status cases into dropdowns and displays their French values.
- Owner is added only when show_owner=true; choices come from User records and show email.
- configureOptions binds the form to Lead, defaults owner dropdown to hidden, and requires show_owner to be boolean.
- Symfony Forms are present, but explicit Assert\NotBlank, Assert\Email, length and other business constraints are still missing.

### src/Repository/LeadRepository.php

Repository is the database query layer. Controllers call it; Twig should not query the database.

- Extends ServiceEntityRepository and registers Lead in the constructor.
- dashboardSummary() starts a zero count for all status values, groups lead rows by status, scopes to owner for non-admins, then returns total and byStatus counts.
- findRecentVisible() joins owner, orders newest first, limits the count, and restricts commercial users to their leads.
- findVisible() joins owner, orders newest first, adds owner scope for non-admins, optionally searches name/company, and optionally filters status.

**Important security bug:** current search condition is written as

    name matches search OR company matches search

and is added beside the owner filter without parentheses. AND has higher precedence than OR, so a commercial query can effectively become

    (owner is current user AND name matches) OR (company matches)

The last branch may expose another commercial's lead when its company matches. Group the search alternatives:

    $query->andWhere('(LOWER(lead.name) LIKE :search OR LOWER(lead.company) LIKE :search)')

Do not claim that commercial search is fully isolated until this is fixed and verified. This is the most important current security gap.

### src/Repository/UserRepository.php

Extends Doctrine's User repository. Implements PasswordUpgraderInterface so Symfony can rehash a user's password hash when the algorithm/cost changes. upgradePassword() checks the object type, saves the new hash and flushes. Commented example query methods below are inactive scaffolding.

### src/Repository/InteractionRepository.php

A generic Doctrine repository for Interaction. It has no custom queries; no interaction interface has been implemented.

### src/Security/Voter/LeadVoter.php

- VIEW, EDIT and DELETE are permission names passed by controllers.
- supports() accepts only a Lead subject and one of those attributes.
- voteOnAttribute() reads the current account from Symfony's token.
- Missing user or wrong subject returns false.
- ROLE_ADMIN always passes.
- Other users pass only if the lead owner id equals their own id.
- This protects a known record by id; it does not filter list/search results. Repository owner scoping is also required.

### src/Command/CreateUserCommand.php

- AsCommand registers app:user:create.
- Constructor injects EntityManager, UserRepository and password hasher.
- configure() requires email and name, with role defaulting to ROLE_ADMIN.
- execute() creates a styled console session, normalizes email/name/role and validates email, nonempty name and allowed roles.
- Duplicate email is refused.
- askHidden() reads a password without echo. Minimum length is 12.
- User roles are set, password is hashed, entity is persisted and flushed.
- Return codes distinguish success, invalid input and existing-account failure.
- This command creates accounts, but it is not the web admin user-management module.

## 7. Twig templates

Twig expressions in double braces print values; percent-brace tags run loops/conditions; path() generates route URLs. Templates inherit common layout with extends.

### templates/base.html.twig

Defines HTML language/viewport/title. An early inline script reads mini-crm-theme from localStorage and sets data-theme before paint. Bootstrap comes from CDN, while app.css and theme.js are local. Header changes based on app.user. Route names generate URLs. Theme button has moon/sun SVG and accessible screen-reader label. The body block is where child page markup goes.

### templates/security/login.html.twig

Extends base. Displays error only if provided. Email uses last_username; password is not repopulated. Hidden authenticate CSRF token protects login; submit sends credentials to the Security firewall.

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

Displays one lead's name, company, status, email, phone, source, owner and created date. It links back, to edit and to delete. There is no interaction history here yet.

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

password_hashers selects automatic password hashing. app_user_provider reloads a User by email. dev firewall excludes profiler/static paths. main firewall configures lazy session security, form login and logout. Access control makes /login public and every other path require ROLE_USER. Voter/controller checks then decide access to a specific record.

### config/packages/doctrine.yaml

DATABASE_URL comes from environment. ORM attribute mapping scans src/Entity. Underscore naming maps createdAt to created_at. Environment-specific settings tune caching/proxies.

### config/packages/twig.yaml

Loads Twig templates and uses Bootstrap 5 form theme to render Symfony form fields.

### config/packages/framework.yaml, csrf.yaml, validator.yaml

Framework config supplies APP_SECRET and sessions. CSRF config enables token protection for forms/login/logout. Validator framework is enabled, though actual field constraints still need to be added.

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

Short answer: it meets the core architecture and much of prospect management, but **it does not meet the entire cahier yet**. The architecture plan describes features beyond the running code.

| Requirement | Current state | Assessment |
|---|---|---|
| PHP/Symfony, MySQL/MariaDB, Doctrine, Twig, Bootstrap | Installed/configured | Meets |
| MVC architecture | Controllers, entities/repositories, Twig views | Meets |
| Email/password login and logout | Symfony firewall, user provider, hashed passwords | Mostly meets |
| Private routes and role checks | Login public, other paths require ROLE_USER; admin/commercial role logic | Mostly meets |
| Prospect create/list/detail/edit/delete | Routes/templates exist; delete POST has CSRF | Core CRUD meets |
| Source/status controlled choices | Backed enums and dropdowns | Meets |
| Prospect assigned to commercial | Admin can select; commercial forced to self | Meets |
| Search by name/company | Implemented, but missing parentheses lets OR escape owner filter | **Security defect; does not fully meet** |
| Status filter | Implemented | Meets |
| Commercial sees only their prospects | Scoped queries and voter exist, but search bug may leak company matches | **Partial until fixed** |
| Admin global view | Repository/voter allow admin scope | Meets |
| Dashboard total and four status statistics | Query counts every status; bento pipeline displays counts | Meets statistic goal |
| Interactions add/view/delete | Entity/enum/relation only; no form/controller/route/UI | **Not met** |
| Admin manages user accounts | CLI can create users; no user-management web pages | **Not met** |
| Server-side validation | Forms and validator package exist, but explicit Assert rules are missing | **Partial** |
| Tests for roles, CRUD and filters | PHPUnit config only; tests directory has bootstrap but no feature tests | Not demonstrated |

### Fix/completion priorities

1. Correct LeadRepository search grouping so owner filtering applies to both name and company matches. Verify with two commercial users and overlapping company search.
2. Implement interaction create/read/delete UI and protect each action using parent lead ownership.
3. Add admin-only user list/create/edit/delete pages or equivalent administration workflow.
4. Add explicit Symfony validation constraints: required name, optional-but-valid email, field lengths and other policy.
5. Add functional tests for permissions, search/filter, CRUD, CSRF and interactions.

A defense should explain the current state honestly: “The prospect workflow, roles, dashboard and data model are in place; interaction screens, user administration, complete validation and tests are remaining.” Do not say the planned parts are already implemented.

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

