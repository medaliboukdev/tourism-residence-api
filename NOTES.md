# Notes sur le projet

## Choix d’architecture

Une résidence peut proposer plusieurs catégories de logements, comme des studios ou des cottages. J’ai interprété le `stock` comme le nombre de logements que le gestionnaire déclare disponibles dans chaque catégorie. La capacité maximale indique combien de personnes peuvent séjourner dans un seul logement. L’API ne gère pas les réservations par date.

Le sujet laisse une question ouverte. Une résidence doit-elle apparaître dans les résultats si elle propose des cottages mais que leur stock est à zéro ?

Pour ce catalogue, j’ai choisi de garder la résidence dans les résultats. Le filtre `type_hebergement=cottage` vérifie simplement qu’elle propose des cottages. Par exemple, aux Terrasses d’Ormeval à Évian, il reste cinq studios et aucun cottage. La résidence apparaît donc avec un `stock_total` de 5, qui correspond ici aux cinq studios.

Dans la [requête de recherche](app/Queries/RechercheResidencesQuery.php), je filtre les résidences avec `whereHas` et je calcule séparément le stock total de chacune, tous types confondus. C’est ce total qui sert au tri par stock. En cas d’égalité, l’identifiant croissant garantit un ordre stable d’une page à l’autre.

Pour le reste, je me suis appuyé sur les conventions de Laravel. Les Form Requests valident les entrées et les API Resources définissent le JSON renvoyé au client. Les DTO m’ont surtout servi pour les mises à jour partielles. Par exemple, si le client omet `prix_promo` dans un `PATCH`, la promotion reste en place. S’il envoie `null`, elle disparaît.

J’aurais pu stocker les URL des photos dans une colonne JSON. J’ai préféré une ligne par photo pour pouvoir ajouter une légende ou un crédit par la suite. Ce choix ajoute une requête à la lecture de la fiche. Lors d’une modification, le [service de gestion des hébergements](app/Services/GestionHebergementsService.php) verrouille l’hébergement et remplace les photos dans la même transaction que la mise à jour du stock. Si l’ajout d’une photo échoue, on retrouve les anciennes photos et le stock initial.

### Pourquoi j’ai centralisé l’invalidation du cache

En ajoutant les suppressions, je me suis retrouvé avec six appels à la même méthode d’invalidation, répartis entre les deux services de gestion. Si demain un import met à jour le stock d’un hébergement directement via Eloquent, il faut penser à invalider la liste là aussi. C’est typiquement le genre d’oubli qui donne un stock différent entre la liste et la fiche.

J’ai donc regroupé cette règle dans [CatalogueObserver](app/Observers/CatalogueObserver.php). Il écoute les événements `saved` et `deleted` sur les résidences et les hébergements. Le service de cache attend que MySQL valide l’écriture avant de retirer la clé Redis. Quand je supprime une résidence, son événement suffit à invalider la liste, même si MySQL supprime les hébergements en cascade.

Les écritures en masse qui contournent les événements Eloquent demandent un traitement explicite. C’est ce que fait le [seeder de démonstration](database/seeders/CatalogueDemoSeeder.php) pour invalider la liste une seule fois à la fin du chargement.

### Environnement local

Côté installation, je voulais qu’on puisse lancer le projet avec une seule commande. Docker Compose démarre MySQL, Redis et l’application. Avec FrankenPHP, le serveur HTTP et PHP tiennent dans le même conteneur. J’ai gardé le mode classique, où Laravel démarre à chaque requête.

## Comment j’ai utilisé l’IA

J’ai piloté le développement par étapes, en gardant la main sur les choix d’architecture et la validation du code. J’ai d’abord fixé les priorités à partir du sujet. La recherche et la consultation des résidences devaient fonctionner et être couvertes par des tests avant de passer aux écritures du bonus. J’ai confié à OpenAI Codex une partie de l’implémentation, des tests et de la documentation. À chaque étape, je relisais les changements et je décidais des corrections à apporter avant de poursuivre.

Lors d’une revue, j’ai repéré que certains champs de l’API étaient encore en anglais alors que le sujet employait les termes « résidence » et « hébergement ». Un test attendait lui aussi `name` au lieu de `nom`. Il pouvait donc passer tout en validant cette incohérence. J’ai étendu la revue aux paramètres de recherche, aux champs JSON et aux valeurs de tri pour que le contrat d’API reprenne le vocabulaire métier du sujet. Les [tests de la liste](tests/Feature/ResidenceIndexTest.php) reprennent désormais ce vocabulaire.

J’ai aussi revu la répartition des responsabilités quand la gestion des photos a commencé à alourdir les contrôleurs. J’ai proposé de regrouper les écritures liées à un hébergement dans [un service](app/Services/GestionHebergementsService.php). On peut ainsi vérifier au même endroit quelles opérations doivent réussir ou échouer ensemble, notamment quand un client modifie le stock et remplace les photos dans la même requête.

Sur Redis, j’ai remis en question la première proposition de Codex. Quel intérêt y avait-il à conserver un numéro de version indéfiniment pour une seule page en cache ? J’ai proposé d’utiliser `Cache::forget` et demandé à Codex d’examiner avec moi le cas des lectures concurrentes. J’ai retenu [une clé fixe](app/Services/CacheListeResidencesService.php), invalidée après le commit MySQL. J’ai conservé une expiration de 60 secondes, car une lecture commencée avant la modification peut encore remettre l’ancien stock en cache après l’invalidation.

Enfin, la revue des requêtes SQL avec Codex a permis de supprimer un calcul redondant. La fiche chargeait déjà tous les hébergements et demandait en plus à MySQL de calculer leur stock total. J’ai choisi de [réutiliser les données en mémoire](app/Services/GestionResidencesService.php). Sur la fiche avec hébergements et photos, on est passé de quatre requêtes à trois. Le [test du détail](tests/Feature/ResidenceShowTest.php) vérifie le stock renvoyé et échoue si une quatrième requête réapparaît.

## Avec plus de temps

### Gestion des disponibilités et des réservations

Aujourd’hui, le gestionnaire renseigne le stock de chaque catégorie d’hébergement. Pour une famille de quatre personnes qui cherche un cottage à Évian du 10 au 17 août, il manque une information. Peut-elle passer les sept nuits dans le même cottage ?

Je partirais de l’hypothèse que la famille garde le même logement pendant tout le séjour. Je validerais ce point avec le métier, car il détermine la façon de gérer les réservations.

#### Relations entre les tables

Je garderais les trois tables du catalogue et j’en ajouterais deux. La table `logements` identifierait chaque unité physique. Par exemple, la catégorie « Cottage du Lac » pourrait regrouper les cottages A et B. La table `reservations` conserverait les séjours associés à chaque logement.

```mermaid
erDiagram
    residences ||--o{ hebergements : propose
    hebergements ||--o{ photos_hebergement : possede
    hebergements ||--o{ logements : regroupe
    logements ||--o{ reservations : accueille
    users ||--o{ reservations : effectue

    users {
        bigint id PK
    }

    residences {
        bigint id PK
        string nom
        string destination
    }
    hebergements {
        bigint id PK
        bigint residence_id FK
        string nom
        string type
        int capacite_maximale
        int stock
    }
    photos_hebergement {
        bigint id PK
        bigint hebergement_id FK
        string url
    }
    logements {
        bigint id PK
        bigint hebergement_id FK
        string numero
        boolean actif
    }
    reservations {
        bigint id PK
        bigint logement_id FK
        bigint user_id FK
        date date_arrivee
        date date_depart
        int nombre_personnes
        string statut
    }
```

Chaque réservation concernerait un seul logement. Je réutiliserais la table `users` de Laravel pour rattacher la réservation au client connecté et contrôler qui peut la consulter ou l’annuler.

Un logement pourrait accueillir plusieurs séjours successifs. Je compterais la nuit d’arrivée et je laisserais le jour du départ libre pour une nouvelle arrivée. Une réservation annulée libérerait les dates concernées.

Pour une recherche datée, je calculerais le nombre de logements actifs de capacité suffisante, libres pendant **toutes** les nuits demandées. Je garderais `stock_total` pour la liste actuelle et j’exposerais ce nouveau calcul dans `logements_disponibles`.

#### API proposées

J’étendrais la recherche existante avec trois paramètres facultatifs à fournir ensemble. Voici la requête pour la famille qui cherche à Évian.

```http
GET /api/residences?destination=evian&type_hebergement=cottage&date_arrivee=2027-08-10&date_depart=2027-08-17&nombre_personnes=4
```

| Opération proposée | Comportement attendu |
| --- | --- |
| `GET /api/residences` avec les critères de séjour | Retenir les résidences ayant au moins un logement adapté et libre sur toute la période. |
| `GET /api/residences/{residence}/disponibilites` | Pour les mêmes dates et le même nombre de voyageurs, indiquer les catégories disponibles, leur identifiant et le nombre de logements libres par catégorie. |
| `POST /api/reservations` | Vérifier à nouveau les disponibilités, attribuer un logement et confirmer la réservation avec une réponse `201`. |
| `GET /api/reservations/{reservation}` | Permettre au client de consulter les dates, le logement attribué et le statut de sa réservation. |
| `PATCH /api/reservations/{reservation}` | Accepter le passage au statut `annulee` si les conditions d’annulation le permettent et conserver l’historique du séjour. |

Par exemple, si la catégorie « Cottage du Lac » porte l’identifiant 34, le client enverrait ce corps à `POST /api/reservations`.

```json
{
  "hebergement_id": 34,
  "date_arrivee": "2027-08-10",
  "date_depart": "2027-08-17",
  "nombre_personnes": 4
}
```

Le client choisit la catégorie et le serveur attribue le logement physique. Deux familles peuvent voir le dernier cottage libre au même moment. Pour éviter une double réservation, je verrouillerais la ligne du logement dans une transaction MySQL, puis je vérifierais à nouveau les séjours qui chevauchent la période avant de confirmer. Si aucun logement ne convient encore, l’API renverrait `409 Conflict`. Des dates incohérentes donneraient une réponse `422`.

### Évolution vers un monolithe modulaire

Pour le catalogue actuel, les conventions de Laravel me suffisent. Les contrôleurs délèguent les opérations aux services, les DTO regroupent les données validées et les Query Objects portent les requêtes de recherche.

Si le projet s’étend aux réservations, puis aux paiements ou à la facturation, j’envisagerais [`nwidart/laravel-modules`](https://github.com/nWidart/laravel-modules). Je commencerais par séparer le Catalogue et les Réservations dans la même application Laravel. Chaque module regrouperait ses routes, ses modèles, ses services, ses migrations et ses tests. On garderait un seul déploiement et chaque développeur pourrait retrouver au même endroit le code et les tests liés à la fonctionnalité sur laquelle il travaille.

#### Comment les modules communiqueraient

Pour une recherche avec des dates, `RechercherSejour` coordonnerait les deux modules. Le Catalogue sélectionnerait les catégories qui correspondent à la destination, au type et au nombre de voyageurs. Il transmettrait leurs identifiants au service de recherche, qui demanderait au module Réservations de vérifier les disponibilités pour la période choisie.

```mermaid
flowchart TD
    recherche["Recherche avec dates"] --> sejour["RechercherSejour"]
    demande["Demande de réservation"]

    subgraph catalogue["Module Catalogue"]
        filtre["RechercheResidencesQuery"]
        capacite["Capacité de chaque catégorie"]
        filtre --> capacite
    end

    subgraph reservations["Module Réservations"]
        dispo["DisponibiliteService"]
        confirmation["ReservationService"]
        regle["RegleDisponibilite"]
        dispo --> regle
        confirmation -->|"Nouvelle vérification sous verrou"| regle
        regle --> calendrier["Période du séjour et réservations existantes"]
    end

    sejour -->|"Destination, type et voyageurs"| filtre
    sejour -->|"Identifiants des catégories et dates"| dispo
    demande --> confirmation
    confirmation -->|"Vérifier la capacité"| capacite
```

#### Exemple d’organisation des dossiers

Voici où je placerais les principales classes du projet. Le cas d’usage qui fait appel aux deux modules resterait dans l’application Laravel.

```text
app/
└── Application/
    └── RechercherSejour.php

Modules/
├── Catalogue/
│   ├── app/
│   │   ├── Data/
│   │   ├── Enums/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   ├── Requests/
│   │   │   └── Resources/
│   │   ├── Models/
│   │   │   ├── Residence.php
│   │   │   ├── Hebergement.php
│   │   │   └── PhotoHebergement.php
│   │   ├── Observers/CatalogueObserver.php
│   │   ├── Providers/
│   │   ├── Queries/RechercheResidencesQuery.php
│   │   └── Services/
│   │       ├── ListerResidencesService.php
│   │       ├── GestionResidencesService.php
│   │       ├── GestionHebergementsService.php
│   │       └── CacheListeResidencesService.php
│   ├── database/migrations/
│   ├── routes/api.php
│   ├── tests/
│   └── module.json
└── Reservations/
    ├── app/
    │   ├── Http/Controllers/ReservationController.php
    │   ├── Models/
    │   │   ├── Logement.php
    │   │   └── Reservation.php
    │   ├── Providers/
    │   ├── Services/
    │   │   ├── DisponibiliteService.php
    │   │   └── ReservationService.php
    │   └── Domain/
    │       ├── ValueObjects/PeriodeSejour.php
    │       └── Rules/RegleDisponibilite.php
    ├── database/migrations/
    ├── routes/api.php
    ├── tests/
    └── module.json
```

#### Quand introduire le DDD ?

J’introduirais progressivement les principes du *Domain-Driven Design* (DDD) dans les modules où les règles métier se complexifient. Je regrouperais ces règles dans des classes dédiées pour faciliter leur évolution et les tester indépendamment de Laravel.

### Autres pistes d’amélioration

**Confier la recherche à Meilisearch.** J’indexerais les résidences dans [Meilisearch](https://github.com/meilisearch/documentation/blob/main/resources/internals/typo_tolerance.mdx) pour suggérer une destination dès les premières lettres et retrouver Annecy même si le client tape « Anecy ». MySQL resterait la source de référence. Après chaque écriture validée, une tâche mettrait à jour l’index. Si Meilisearch est indisponible ou trop lent, je réutiliserais la [recherche MySQL actuelle](app/Queries/RechercheResidencesQuery.php). Le client garderait ses filtres et son tri, avec une recherche moins tolérante aux fautes. Je prévoirais aussi une reprise des mises à jour manquées pendant la panne.

**Traitements asynchrones avec Laravel Queues, Redis et Horizon.** Quand un gestionnaire modifie le prix d’une résidence, il peut recevoir la confirmation dès que MySQL a enregistré la modification. La mise à jour de l’index Meilisearch peut se faire en arrière-plan. J’utiliserais Laravel Queues avec Redis pour ce traitement, ainsi que pour l’optimisation des photos, l’envoi des notifications et les imports en masse.

Pour l’indexation, je déclencherais le job après le commit MySQL. Si Meilisearch est indisponible, j’espacerais progressivement les tentatives. À chaque essai, le job relirait le prix en base pour éviter de republier un ancien tarif. Avec Laravel Horizon, je pourrais surveiller les workers, repérer les files qui s’allongent et examiner les jobs en échec.

**Étendre le cache Redis aux lectures fréquentes.** Je regarderais d’abord quelles requêtes reviennent le plus souvent. Si les mêmes fiches sont très consultées, je commencerais par une clé par résidence. Il faudrait alors invalider la fiche quand une photo change, y compris lors du remplacement de toute la galerie. Aujourd’hui, ce changement est sans effet sur la liste en cache.

**Pouvoir annuler une suppression.** Aujourd’hui, supprimer une résidence efface aussi ses hébergements et leurs photos. En cas d’erreur, j’aimerais pouvoir restaurer toute la fiche. J’utiliserais `SoftDeletes` pour conserver les lignes avec une date de suppression et je masquerais les éléments rattachés à la résidence. À la restauration, je veillerais à garder masqués les hébergements déjà supprimés séparément. Une tâche planifiée de purge (`model:prune`) effacerait définitivement les données après un délai de conservation à définir avec le métier. Pour une fermeture saisonnière, je prévoirais une simple dépublication.

**Partager la gestion des photos.** Pour ajouter une vue extérieure de la résidence ou une photo de la destination, je ferais évoluer la table actuelle vers une relation polymorphe. Chaque photo indiquerait le type et l’identifiant de son propriétaire. On pourrait ainsi réutiliser la gestion de la galerie. En contrepartie, la clé étrangère actuelle vers les hébergements ne suffirait plus. Je prévoirais le nettoyage des photos lors de la purge définitive de leur propriétaire et un test pour éviter les photos orphelines.

**Sécurité et contrôle des accès à l’API.** Pour les besoins du test technique, j’ai limité les opérations d’écriture aux environnements local et de test. Dans un contexte de production, je mettrais en place une authentification avec Laravel Sanctum et une gestion des droits basée sur les rôles et les permissions.

J’utiliserais les Policies Laravel pour contrôler les opérations autorisées sur chaque ressource. Un gestionnaire pourrait, par exemple, administrer uniquement les résidences dont il est responsable, tandis qu’un administrateur pourrait gérer l’ensemble du catalogue.

Je compléterais cette approche par une limitation des requêtes adaptée aux utilisateurs et aux opérations, ainsi que par une journalisation des actions sensibles afin de conserver une traçabilité des modifications et des suppressions.

Enfin, j’ajouterais des tests automatisés pour vérifier les droits d’accès et prévenir les accès non autorisés aux ressources d’autres gestionnaires.

**Tester le catalogue en période de pointe.** Je simulerais un lancement de promotions avec des recherches simultanées et des mises à jour de stock. Je suivrais le temps de réponse au 95e percentile et le délai avant qu’une modification soit visible dans Redis. Avec `EXPLAIN ANALYZE`, je vérifierais aussi le coût du tri par stock et des pages profondes avant d’essayer une pagination par curseur.
