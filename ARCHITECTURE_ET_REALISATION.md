# Architecture et étapes de réalisation — Mini-CRM

## 1. Objectif et périmètre

Le Mini-CRM centralise les prospects, leur affectation aux commerciaux et l'historique des interactions. Il comprend l'authentification, les rôles administrateur/commercial, la gestion des prospects, le tableau de bord et la gestion des utilisateurs réservée à l'administrateur.

Ce document transforme les exigences du cahier des charges en une architecture Symfony et en un plan de réalisation ordonné. Les choix techniques détaillés ci-dessous (Enums PHP, Voter, services dédiés, suppression en cascade) sont des propositions d'implémentation destinées à rendre les règles explicites.

#.\.tools\symfony.exe server:start --no-tls --port=8000
## 2. Architecture logique
L'application suit MVC avec une séparation simple des responsabilités :

```mermaid
flowchart LR
    B[Navigateur] --> R[Routes Symfony]
    R --> C[Contrôleurs]
    C --> F[Formulaires et validation]
    C --> S[Services applicatifs]
    S --> D[Doctrine ORM]
    D --> DB[(MySQL)]
    C --> T[Templates Twig]
    T --> B
    C --> SEC[Symfony Security]
    SEC --> U[Utilisateur connecté / rôles]
```

- **Présentation** : Twig et Bootstrap affichent les pages et les formulaires.
- **Contrôleurs** : reçoivent les requêtes, appliquent les contrôles d'accès, délèguent les opérations et choisissent la réponse.
- **Formulaires** : définissent les champs et assurent la validation côté serveur.
- **Services** : regroupent les cas d'usage qui dépassent une simple opération CRUD, notamment les statistiques du tableau de bord.
- **Données** : entités Doctrine et repositories assurent la persistance et les requêtes MySQL.
- **Sécurité** : Symfony Security gère l'authentification et les autorisations par rôle et par objet.

Les contrôleurs ne doivent pas contenir de requêtes SQL ni de règles d'accès dispersées dans les vues. Les templates ne décident jamais si un utilisateur a réellement le droit d'accéder à une ressource : le contrôle est fait côté serveur.

## 3. Structure proposée du projet

```text
src/
  Controller/
    DashboardController.php
    LeadController.php
    InteractionController.php
    Admin/UserController.php
  Entity/
    User.php
    Lead.php
    Interaction.php
  Enum/
    LeadStatus.php
    LeadSource.php
    InteractionType.php
  Form/
    LeadType.php
    InteractionTypeForm.php
    UserType.php
  Repository/
    LeadRepository.php
    InteractionRepository.php
    UserRepository.php
  Security/Voter/
    LeadVoter.php
  Service/
    DashboardService.php
templates/
  base.html.twig
  security/login.html.twig
  dashboard/index.html.twig
  lead/{index,show,new,edit}.html.twig
  interaction/_form.html.twig
  admin/user/{index,new,edit}.html.twig
migrations/
```

Cette organisation reste adaptée à une application de taille pédagogique : pas de couche générique ou de microservices. Les services et le Voter sont ajoutés là où ils apportent une règle métier ou un contrôle réutilisable.

## 4. Modèle de données

```mermaid
erDiagram
    USER ||--o{ LEAD : "est responsable de"
    LEAD ||--o{ INTERACTION : "a pour historique"
    USER {
      int id PK
      string name
      string email UK
      string password
      json roles
    }
    LEAD {
      int id PK
      string name
      string email
      string phone
      string company
      string source
      string status
      datetime created_at
      int user_id FK
    }
    INTERACTION {
      int id PK
      string type
      text description
      datetime interaction_date
      int lead_id FK
    }
```

### Règles et contraintes proposées

- `User.email` est unique. Le mot de passe est conservé uniquement sous forme hachée par le hasher Symfony.
- `Lead.user` est une relation obligatoire vers le commercial responsable. Pour un commercial, l'affectation est automatiquement l'utilisateur connecté; seul un administrateur peut affecter à un autre commercial.
- `Lead.status` utilise les valeurs `Nouveau`, `En cours`, `Converti`, `Perdu`.
- `Lead.source` utilise les choix du cahier des charges : site web, recommandation, réseaux sociaux, autre.
- `Interaction.type` utilise `Appel`, `E-mail`, `Réunion`. Une interaction possède un prospect obligatoire.
- Prévoir une suppression cohérente des interactions lorsqu'un prospect est supprimé, soit par suppression en cascade Doctrine, soit en interdisant la suppression tant que l'historique existe. Pour ce mini-projet, la suppression en cascade explicitement configurée est la solution la plus simple; elle doit être signalée dans l'interface.
- Ajouter les contraintes de validation adaptées : champs obligatoires, format e-mail, longueurs maximales, date valide et choix issus des listes autorisées.

## 5. Accès et règles métier

| Action | Administrateur | Commercial |
|---|---|---|
| Tableau de bord | Tous les prospects | Ses propres prospects |
| Liste / recherche | Tous les prospects | Ses propres prospects |
| Créer un prospect | Oui, affectation libre | Oui, affecté à lui-même |
| Modifier / supprimer | Tous les prospects | Ses prospects uniquement |
| Ajouter / consulter une interaction | Tous les prospects autorisés | Prospects qui lui appartiennent |
| Gérer les utilisateurs | Oui | Non |

La portée des requêtes doit aussi être filtrée en base : pour un commercial, `LeadRepository` ne retourne que les lignes dont `user = utilisateur connecté`. Un `LeadVoter` vérifie les opérations sur une fiche précise (lecture, modification, suppression et interaction). Cette double protection évite qu'un identifiant deviné dans l'URL donne accès au prospect d'un collègue.

Le tableau de bord réutilise les mêmes règles de portée : chiffres globaux pour l'administrateur, chiffres limités aux prospects affectés pour un commercial. Cela respecte le refus d'accès du commercial au tableau de bord global tout en lui donnant une vue de son portefeuille.

## 6. Pages et routes principales

| Route indicative | Fonction |
|---|---|
| `GET /login`, `POST /login`, `POST /logout` | Connexion et déconnexion |
| `GET /` | Tableau de bord adapté au rôle |
| `GET /leads` | Liste, recherche par nom/entreprise, filtre par statut |
| `GET|POST /leads/new` | Création d'un prospect |
| `GET /leads/{id}` | Détail du prospect et historique |
| `GET|POST /leads/{id}/edit` | Modification |
| `POST /leads/{id}/delete` | Suppression avec confirmation et protection CSRF |
| `POST /leads/{id}/interactions` | Ajout d'une interaction |
| `POST /interactions/{id}/delete` | Suppression d'une interaction autorisée |
| `/admin/users` | CRUD des comptes commerciaux, administrateur uniquement |

Les routes de mutation utilisent POST (ou les méthodes Symfony prévues), la protection CSRF et une validation serveur. Une confirmation dans l'interface améliore l'expérience, mais ne remplace pas le contrôle d'accès.

## 7. Étapes de réalisation

### Étape 1 — Initialisation et configuration

1. Créer le projet Symfony et vérifier PHP, Composer et les extensions nécessaires.
2. Installer/configurer Doctrine, le driver MySQL, Twig, Forms, Validator, Security et Bootstrap.
3. Configurer la connexion dans `.env.local` (ne jamais versionner les secrets réels).
4. Vérifier le démarrage local et préparer le dépôt Git avec un `.gitignore` adapté.

**Livrable :** squelette Symfony accessible et connecté à MySQL.

### Étape 2 — Modèle et persistance

1. Créer `User`, `Lead`, `Interaction` et les relations décrites ci-dessus.
2. Définir les choix contrôlés pour statuts, sources et types d'interaction.
3. Générer et exécuter la migration Doctrine.
4. Ajouter des données de démonstration : un administrateur, deux commerciaux, plusieurs prospects et interactions.

**Livrable :** schéma MySQL migré et données de démonstration exploitables.

### Étape 3 — Authentification et utilisateurs

1. Configurer `User` comme utilisateur Symfony et le hachage de mots de passe.
2. Créer la connexion/déconnexion et protéger les pages privées.
3. Définir les rôles `ROLE_ADMIN` et `ROLE_COMMERCIAL` dans `security.yaml`.
4. Créer la gestion des utilisateurs accessible uniquement à l'administrateur; empêcher la création d'un compte sans rôle métier valide.

**Livrable :** connexion fonctionnelle et séparation des rôles.

### Étape 4 — Gestion des prospects

1. Créer les formulaires Symfony de création et modification avec validation.
2. Implémenter liste, détail, recherche et filtre par statut dans le repository.
3. Créer un Voter pour contrôler chaque prospect et filtrer les résultats selon l'utilisateur connecté.
4. Appliquer la règle d'affectation : choix du commercial par l'administrateur, affectation automatique au commercial connecté.
5. Ajouter la suppression avec formulaire POST protégé contre CSRF et confirmation.

**Livrable :** cycle complet de gestion des prospects conforme aux droits.

### Étape 5 — Interactions

1. Ajouter l'ajout et l'affichage de l'historique depuis la fiche prospect.
2. Valider le type, la date et la description.
3. Autoriser les opérations seulement si l'utilisateur peut accéder au prospect parent.
4. Ajouter la suppression protégée d'une interaction.

**Livrable :** historique des échanges par prospect.

### Étape 6 — Tableau de bord

1. Créer `DashboardService` et des requêtes d'agrégation pour total et compte par statut.
2. Calculer les chiffres selon le rôle et la portée des prospects.
3. Afficher les indicateurs avec des cartes Bootstrap; garder les graphiques avancés hors périmètre.

**Livrable :** indicateurs automatiquement calculés et adaptés à l'utilisateur.

### Étape 7 — Finition et livraison

1. Uniformiser navigation, messages de succès/erreur, formulaires et affichage responsive.
2. Vérifier les scénarios de bout en bout et les restrictions entre comptes.
3. Contrôler les erreurs de validation, la protection CSRF et les accès directs par URL.
4. Rédiger un README : prérequis, configuration, migration, données de démonstration et lancement.

**Livrable :** application documentée et démontrable.

## 8. Scénarios de vérification fonctionnelle

- Un utilisateur non connecté est redirigé vers la connexion lorsqu'il ouvre une page privée.
- Un commercial ne voit que ses prospects dans la liste, la recherche et le tableau de bord.
- Un commercial ne peut pas lire, modifier, supprimer ou ajouter une interaction à un prospect d'un autre commercial, même en modifiant l'URL.
- Un commercial qui crée un prospect ne peut pas l'affecter à un autre compte en forgeant la requête.
- L'administrateur voit tous les prospects, peut modifier leur affectation et gérer les utilisateurs.
- Une interaction apparaît dans le bon historique et ne peut pas être rattachée à un prospect inaccessible.
- Les compteurs du tableau de bord correspondent aux statuts actuellement enregistrés.
- Les suppressions et les formulaires rejettent les requêtes invalides ou dépourvues de jeton CSRF.

## 9. Ordre de priorité conseillé

Réaliser d'abord une version verticale minimale : connexion, création/liste de prospects avec isolation par commercial, puis détail et interactions. Ajouter ensuite l'administration, le tableau de bord, la recherche/filtres et la finition. À chaque étape, garder une application exécutable et une base migrée.

## 10. Hors périmètre

Conformément au cahier des charges : e-mails automatiques, notifications temps réel, rapports PDF, intégrations externes, ventes/paiements avancés, analyses graphiques avancées et application mobile.
