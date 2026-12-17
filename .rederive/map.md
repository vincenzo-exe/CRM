# Decision map
repo: mini-crm | built from: working tree (no Git metadata) | date: 2026-12-16
root problem: pending the user's words

## D1. Keep prospect records connected to their people and history
- Problem: a prospect needs one responsible commercial and can have many past interactions.
- Given: users, prospects and interactions are stored as separate records.
- Constraints, in order:
  1. Every prospect has one responsible user -> rules out an unassigned owner.
  2. Every interaction belongs to one existing prospect -> rules out free-standing interaction records.
- Decision: relational associations, foreign-key links between records, used for User-to-Lead and Lead-to-Interaction.
- Options: duplicate names/emails in every interaction (simple reads, inconsistent updates); store all data in one wide row (no natural interaction history); relate normalized records with foreign keys (consistent links, joins needed).
- Evidence: code only; no Git history available.
- Where: `src/Entity/User.php::leads` - one user can own many leads.
- Where: `src/Entity/Lead.php::owner` - each lead points to one responsible user.
- Where: `src/Entity/Lead.php::interactions` - a lead keeps its interaction collection.
- Where: `src/Entity/Interaction.php::lead` - each interaction points back to one lead.

## D2. Keep business states inside a known set
- Problem: users must classify a prospect's progress and the kind of exchange they had.
- Given: forms and stored records both need the same allowed values.
- Constraints, in order:
  1. Only the four agreed prospect statuses are valid -> rules out arbitrary status text.
  2. Only call, email or meeting is valid for an interaction -> rules out arbitrary interaction types.
- Decision: backed enums, named allowed values stored as strings and offered by the form.
- Options: unrestricted text (easy to add, easy to mistype); lookup tables (editable data, extra database flow); enums (small fixed sets, changed in code).
- Evidence: code only; no Git history available.
- Where: `src/Enum/LeadStatus.php::LeadStatus` - the prospect lifecycle values.
- Where: `src/Enum/LeadSource.php::LeadSource` - the allowed acquisition sources.
- Where: `src/Enum/InteractionType.php::InteractionType` - the allowed exchange types.
- Where: `src/Form/LeadType.php::buildForm` - offers status and source enum values.

## D3. Change the database schema in reviewable steps
- Problem: the application model and MySQL tables must move forward together.
- Given: Doctrine maps entity fields and relations into MariaDB tables.
- Constraints, in order:
  1. A database change must be repeatable on another installation -> rules out manual one-off table edits.
  2. The previous schema must be recoverable -> rules out untracked changes.
- Decision: versioned migrations, ordered database changes recorded as code.
- Options: edit tables manually (quick locally, hard to reproduce); rebuild the whole schema (simple early, loses data); apply versioned migrations (traceable, requires migration upkeep).
- Evidence: code only; no Git history available.
- Where: `migrations/Version20261212220506.php::up` - creates the initial tables and foreign keys.
- Where: `migrations/Version20261212220506.php::down` - reverses that schema change.

## D4. Authenticate people before exposing CRM pages
- Problem: prospects contain business contact details and should only be available to signed-in users.
- Given: a user account has an email, a password hash and roles.
- Constraints, in order:
  1. Passwords must not be stored in readable form -> rules out plain-text passwords.
  2. The same email must identify one account -> rules out ambiguous login identities.
- Decision: credential-based session authentication, Symfony verifies a hashed password and reloads the user by email.
- Options: shared application password (easy start, no individual ownership); plain-text password field (simple compare, exposes secrets); per-user hashed credentials (individual access, login setup required).
- Evidence: code only; no Git history available.
- Where: `config/packages/security.yaml::security` - configures hashing, provider, login and protected paths.
- Where: `src/Controller/SecurityController.php::login` - renders login and authentication errors.
- Where: `src/Entity/User.php::getUserIdentifier` - uses email as account identity.
- Where: `src/Command/CreateUserCommand.php::execute` - creates a role-bearing account with a hashed password.

## D5. Enforce ownership at both the list and record levels
- Problem: a commercial must work with their own prospects while an administrator can work across the team.
- Given: each prospect has an owner; users have roles.
- Constraints, in order:
  1. A crafted URL must not reveal a colleague's prospect -> rules out hiding links only in the page.
  2. Commercials cannot reassign a prospect by editing a form request -> rules out trusting submitted owner data.
- Decision: scoped queries plus an object voter, filter collections and check each specific lead action.
- Options: hide other rows in Twig (not secure); check only the role (does not distinguish owners); scope the query and authorize the loaded object (two checks, slightly more code).
- Evidence: code only; no Git history available.
- Where: `src/Repository/LeadRepository.php::findVisible` - limits results by owner and optional filters.
- Where: `src/Security/Voter/LeadVoter.php::voteOnAttribute` - allows admins or the lead's owner.
- Where: `src/Controller/LeadController.php::new` - assigns a commercial-created lead to the signed-in user.
- Where: `src/Controller/LeadController.php::show` - checks access to one loaded lead.
- Where: `src/Controller/LeadController.php::edit` - checks access and preserves commercial ownership.

## D6. Turn browser input into validated changes
- Problem: people need to create and update records without sending arbitrary database fields.
- Given: forms can display choices, bind values and report validation errors.
- Constraints, in order:
  1. Source and status must be valid choices -> rules out raw form text.
  2. Creation and editing should share field rules -> rules out duplicate field definitions.
  3. Invalid submissions must not be saved -> rules out saving before form validation.
- Decision: typed form object, a reusable field definition bound to an entity; the controller persists only a valid submission.
- Options: read raw request arrays (few files, manual validation); build inputs in each controller (quick, duplicated); typed forms (reusable and validated, extra form class).
- Evidence: code only; no Git history available.
- Where: `src/Form/LeadType.php::buildForm` - defines prospect inputs and admin-only assignment field.
- Where: `src/Controller/LeadController.php::new` - binds and persists a valid new prospect.
- Where: `src/Controller/LeadController.php::edit` - binds and saves a valid update.
- Where: `templates/lead/_form.html.twig` - renders the shared form.

## D7. Search only the records a user is allowed to see
- Problem: the prospect list needs name/company search and status filtering as records grow.
- Given: the list page receives query parameters and the repository can build database queries.
- Constraints, in order:
  1. Ownership rules still apply during search -> rules out a separate unscoped search path.
  2. Search and status filters must work together -> rules out a single hard-coded filter.
- Decision: database-side query composition, add optional predicates to the owner-scoped query.
- Options: load everything then filter in PHP (simple, scans unrelated data); separate query for every filter combination (clear initially, grows quickly); compose predicates (consistent scope, query builder needed).
- Evidence: code only; no Git history available.
- Where: `src/Controller/LeadController.php::index` - parses the search and status inputs.
- Where: `src/Repository/LeadRepository.php::findVisible` - composes ownership, text and status predicates.
- Where: `templates/lead/index.html.twig` - sends the filters and displays the returned list.