# Tourism Residence API

API REST pour un catalogue de résidences de tourisme en Europe. Elle permet de rechercher et trier les résidences, de consulter leurs hébergements et leurs photos, et de gérer le catalogue en local avec les opérations d’écriture du bonus.

## Démonstration en ligne

La démonstration sera accessible pendant l’entretien. Vous pourrez consulter [le catalogue](https://tourism-api.medalibouk.com/api/residences) et tester les requêtes de lecture dans [la documentation interactive](https://tourism-api.medalibouk.com/docs/api).

La démo est en lecture seule. Pour tester les créations, modifications et suppressions, utilisez l’installation locale.

## Démarrage local

Installez Docker avec le plugin Docker Compose, puis exécutez cette commande à la racine du dépôt.

```sh
docker compose up --build
```

Ouvrez [la page d’accueil](http://127.0.0.1:8080/). Compose démarre Laravel 12 sur FrankenPHP en mode classique, avec PHP 8.3, MySQL 8.4 et Redis. Le build installe les dépendances depuis `composer.lock`. Par défaut, les mots de passe MySQL et la clé Laravel sont générés au premier démarrage. À chaque démarrage, l’application attend que MySQL et Redis soient prêts, puis applique les migrations en attente.

L’application écoute sur `127.0.0.1:8080`. La variable `TOURISM_HTTP_PORT` permet de choisir un autre port avant le lancement. MySQL est accessible depuis le réseau interne de Compose. `docker compose down` arrête les services et conserve les données et les clés dans les volumes nommés.

### Configuration MySQL facultative

Avant la première initialisation, définissez `TOURISM_MYSQL_PASSWORD` pour le compte `tourism_app` et, si souhaité, `TOURISM_MYSQL_ROOT_PASSWORD` pour le compte `root` dans votre `.env` local. Une valeur vide laisse Docker générer le mot de passe. Entourez les valeurs de guillemets simples dans `.env` pour préserver les caractères comme `$` et `#`. Pour rester compatible avec le script d’initialisation de l’image MySQL, utilisez des valeurs sur une seule ligne, sans apostrophe ni barre oblique inverse. Modifier ces variables sur une base existante nécessite une rotation explicite des mots de passe MySQL.

Pour ouvrir MySQL à un client local comme Workbench, lancez Compose avec le fichier facultatif de publication du port.

```sh
docker compose -f compose.yaml -f compose.mysql.yaml up --build
```

Dans le client, utilisez `127.0.0.1:3307`, la base `tourism_residence` et le compte `tourism_app`. `TOURISM_MYSQL_PORT` permet de changer ce port côté machine. Laravel continue à se connecter à `db:3306`.

## Données de démonstration

Une fois le conteneur applicatif démarré, chargez le catalogue de démonstration avec cette commande.

```sh
docker compose exec app php artisan db:seed --class=CatalogueDemoSeeder
```

Pour charger le catalogue automatiquement, ajoutez `TOURISM_SEED_DEMO=1` au fichier `.env` local, puis lancez `docker compose up --build`. Le conteneur exécute alors le seeder après les migrations à chaque démarrage. La valeur par défaut `0` réserve le chargement à la commande manuelle.

Sur une base vierge, le seeder crée 7 résidences fictives, 11 hébergements et 13 URL de photos. Le catalogue couvre les types `cottage` et `special`, des promotions, des prix et indices identiques, une rupture de stock et un hébergement sans photo. Les photos sont des illustrations hébergées sur [Pexels](https://www.pexels.com/).

Une résidence dont le nom et la destination existent déjà est ignorée, avec ses hébergements et ses photos. Le seeder se relance ainsi sans dupliquer les entrées et préserve les données existantes.

## Routes disponibles

| Méthode et chemin | Description |
| --- | --- |
| `GET /` | Accueil et lien vers la référence interactive. |
| `GET /up` | Vérifie que l’application répond. |
| `GET /api/residences` | Recherche, tri et pagination des résidences. |
| `GET /api/residences/{residence}` | Détail d’une résidence, de ses hébergements et de leurs photos. |
| `POST /api/residences` | Crée une résidence. |
| `PATCH /api/residences/{residence}` | Modifie les champs fournis d’une résidence. |
| `POST /api/residences/{residence}/hebergements` | Crée un hébergement pour la résidence. |
| `PATCH /api/residences/{residence}/hebergements/{hebergement}` | Modifie un hébergement de la résidence. |
| `DELETE /api/residences/{residence}` | Supprime la résidence, ses hébergements et leurs photos. |
| `DELETE /api/residences/{residence}/hebergements/{hebergement}` | Supprime cet hébergement et ses photos. |
| `DELETE /api/residences/{residence}/hebergements/{hebergement}/photos/{photo}` | Retire une photo de cet hébergement. |
| `GET /docs/api` | Documentation interactive générée par Scramble. |
| `GET /docs/api.json` | Spécification OpenAPI au format JSON. |

La documentation est accessible dans l’environnement `local`, utilisé par Compose. Scramble ajoute les opérations au fur et à mesure de l’enregistrement des routes de l’API.

```sh
curl http://127.0.0.1:8080/up
curl 'http://127.0.0.1:8080/api/residences?page=1'
curl 'http://127.0.0.1:8080/api/residences?nom=terrasses&destination=evian&type_hebergement=cottage'
curl 'http://127.0.0.1:8080/api/residences?sort=prix&direction=asc&per_page=2'
curl 'http://127.0.0.1:8080/api/residences/1'
curl http://127.0.0.1:8080/docs/api.json
```

La réponse contient `data`, `links` et `meta`. Chaque résidence dans `data` expose `id`, `nom`, `destination`, `indice_popularite`, `prix`, `prix_promo` et `stock_total`. Les prix sont des chaînes décimales en euros. `prix_promo` vaut `null` en l’absence de promotion. Le champ `stock_total` additionne le stock de tous les hébergements de la résidence.

Extrait de la liste filtrée par `nom=terrasses`, `destination=evian` et `type_hebergement=cottage`, après chargement des données de démonstration.

```json
{
  "data": [
    {
      "id": 1,
      "nom": "Les Terrasses d’Ormeval",
      "destination": "Évian-les-Bains",
      "indice_popularite": 92,
      "prix": "139.90",
      "prix_promo": "119.90",
      "stock_total": 5
    }
  ],
  "meta": { "current_page": 1, "per_page": 15, "total": 1 }
}
```

Les filtres `nom`, `destination` et `type_hebergement` sont facultatifs et se combinent avec `AND`. Le nom et la destination acceptent un fragment de texte, avec une comparaison insensible à la casse et aux accents. Le type attend un code exact en minuscules, par exemple `cottage` ou `eco-lodge`. Les paramètres vides utilisent leur comportement par défaut. Les valeurs invalides renvoient une erreur JSON `422`.

| Paramètre | Valeurs et comportement |
| --- | --- |
| `sort` | `popularite` (par défaut), `prix` (prix standard) ou `stock` (stock total, y compris les hébergements hors filtre). |
| `direction` | `asc` ou `desc` (par défaut). Les égalités sont départagées par identifiant croissant. |
| `page` | Entier de `1` à `2 147 483 647`, `1` par défaut. |
| `per_page` | Entier de `1` à `100`, `15` par défaut. |

Les liens de pagination conservent les filtres et les paramètres de tri.

Le détail ajoute `description` et `hebergements` aux champs de la liste. Un identifiant inconnu renvoie une réponse JSON `404`.

Dans la fiche et les réponses de création ou de modification, chaque hébergement expose ses photos dans `photos`, par ordre d’ajout. Chaque objet contient l’identifiant utile pour la suppression et l’URL à afficher. Le tableau est vide si l’hébergement n’a aucune photo.

```json
{
  "id": 34,
  "nom": "Cottage du Lac",
  "type": "cottage",
  "stock": 3,
  "capacite_maximale": 4,
  "photos": [
    {"id": 56, "url": "https://example.com/facade.jpg"},
    {"id": 57, "url": "https://example.com/salon.jpg"}
  ]
}
```

Les clients qui lisaient `urls_photos` dans la réponse doivent désormais lire `photos[].url`. Le champ `urls_photos` reste réservé aux corps des requêtes `POST` et `PATCH` d’hébergement.

## Redis

Compose démarre Redis 8 sur son réseau interne. Laravel s’y connecte avec `CACHE_STORE=redis` et `REDIS_HOST=redis`. MySQL conserve les données du catalogue. Le cache et les compteurs Redis sont recréés au fil des requêtes après un redémarrage de Redis.

- **Cache de la liste par défaut.** Redis conserve pendant 60 secondes les 15 résultats de la première page sans filtre, triée par popularité décroissante, ainsi que `meta.total`. Une lecture servie depuis le cache n’interroge pas MySQL. Les créations, modifications et suppressions de résidences ou d’hébergements ainsi que le seeder invalident cette entrée après le commit MySQL. Supprimer une photo préserve le cache de la liste, car les photos figurent uniquement dans le détail. Les recherches filtrées et les autres pages sont calculées sur MySQL.
- **Limitation des requêtes.** Les routes `GET` de liste et de détail partagent un quota de 60 requêtes par minute et par IP. L’API indique le quota restant dans `X-RateLimit-Remaining` et renvoie `429` avec `Retry-After` quand le quota est atteint.

[CatalogueObserver](app/Observers/CatalogueObserver.php) écoute les événements Eloquent `saved` et `deleted` des modèles `Residence` et `Hebergement`. Le service de cache attend le commit pour supprimer la clé. Lors d’une suppression en cascade, l’événement du parent suffit. Le seeder désactive les événements des modèles et invalide la liste une seule fois après le chargement.

Les mises à jour et suppressions en masse via le Query Builder contournent cet observateur. Si vous ajoutez une telle opération, appelez explicitement `CacheListeResidencesService::invaliderApresCommit()` sur l’instance du service.

Vérifiez que Redis répond avec `PONG`, puis consultez les en-têtes de la liste.

```sh
docker compose exec -T redis redis-cli ping
curl -i 'http://127.0.0.1:8080/api/residences'
```

## Création, modification et suppression (bonus)

Dans Compose, les opérations d’écriture sont accessibles en environnement `local`. Elles sont aussi disponibles en `testing` pour PHPUnit. Les autres environnements refusent les écritures. Les créations renvoient `201`, les modifications `200` et les corps invalides `422`. Un hébergement rattaché à une autre résidence donne `404`.

À la création, fournissez `nom`, `destination`, `description`, `indice_popularite` et `prix` pour une résidence. Pour un hébergement, fournissez `nom`, `type`, `stock` et `capacite_maximale`. Les prix acceptent jusqu’à deux décimales. Lors d’un `PATCH`, les champs omis sont conservés. `prix_promo: null` retire la promotion. Pour les photos, `urls_photos` accepte une liste d’URL HTTP ou HTTPS dans l’ordre d’affichage. Une liste fournie remplace la précédente et `[]` retire toutes les photos.

```sh
curl -X POST 'http://127.0.0.1:8080/api/residences' \
  -H 'Content-Type: application/json' \
  -d '{"nom":"Les Terrasses du Lac","destination":"Évian-les-Bains","description":"Au bord du Léman.","indice_popularite":85,"prix":"129.90"}'

# Remplacez 1 et 2 par les identifiants de la résidence et de son hébergement.
curl -X PATCH 'http://127.0.0.1:8080/api/residences/1/hebergements/2' \
  -H 'Content-Type: application/json' \
  -d '{"stock":3,"urls_photos":["https://example.com/photo.jpg"]}'
```

### Suppression

Dans Postman, ouvrez la fiche avec `GET /api/residences/{residence}` et relevez les identifiants dans `hebergements` et `photos`. Un remplacement de la liste par `PATCH` crée de nouveaux identifiants de photos.

Les exemples suivants utilisent une résidence de test (12), son hébergement (34) et une photo (56). Adaptez les identifiants avant d’exécuter ces suppressions définitives.

```sh
curl -i -X DELETE http://127.0.0.1:8080/api/residences/12/hebergements/34/photos/56
curl -i -X DELETE http://127.0.0.1:8080/api/residences/12/hebergements/34
curl -i -X DELETE http://127.0.0.1:8080/api/residences/12
```

Chaque suppression réussie renvoie `204` sans corps. Une ressource absente, déjà supprimée ou rattachée à un autre parent renvoie `404`. MySQL supprime les enfants en cascade. Pour une photo, seule la référence dans le catalogue disparaît. Le fichier reste chez son hébergeur.

## Tests

### Tester l’API locale avec Postman

La [collection Postman](postman/tourism-residence-api.postman_collection.json) utilise la base locale de l’application. Elle vérifie la recherche, les créations, les modifications, les erreurs attendues et les suppressions. La démo publique est en lecture seule.

1. Démarrez l’application et chargez les [données de démonstration](#données-de-démonstration). Les tests de recherche supposent que le stock des Terrasses d’Ormeval à Évian est resté à 5.
2. Dans l’application de bureau Postman, cliquez sur **Import** et sélectionnez `postman/tourism-residence-api.postman_collection.json`.
3. Ouvrez **Tourism Residence API - Tests locaux**. Dans **Variables**, vérifiez que `baseUrl` vaut `http://127.0.0.1:8080`, sans barre oblique finale. Si vous avez changé `TOURISM_HTTP_PORT`, adaptez le port. Aucun environnement Postman n’est nécessaire.
4. Cliquez sur **Run** au niveau de la collection. Gardez les six dossiers dans l’ordre, sélectionnez une seule itération et lancez l’exécution.

Le résultat attendu est de **22 requêtes exécutées et 41 assertions réussies**. Les réponses `404` et `422` font partie des vérifications.

**Nettoyage automatique.** Le dossier 5 supprime ses propres données. Le dossier 6 supprime la résidence créée au dossier 2, avec ses hébergements et leurs photos en cascade, puis vérifie que sa fiche renvoie `404`. Les identifiants MySQL continuent d’avancer.

Laissez le Runner aller jusqu’au bout. Si vous interrompez l’exécution ou envoyez les requêtes individuellement, des données de test peuvent subsister. Le dossier 6 utilise un identifiant temporaire propre à l’exécution en cours et ne peut donc pas nettoyer une exécution précédente.

### PHPUnit et Pint

Exécutez PHPUnit dans un projet Compose dédié. Celui-ci utilise des volumes séparés et la base MySQL `tourism_residence_test`, que les tests peuvent réinitialiser.

```sh
docker compose -p tourism-residence-test -f compose.yaml -f compose.test.yaml run --rm --build app php artisan test
docker compose -p tourism-residence-test -f compose.yaml -f compose.test.yaml down
```

Vérifiez le formatage avec Pint depuis le conteneur applicatif.

```sh
docker compose exec app ./vendor/bin/pint --test
```

Les tests couvrent l’accueil, la documentation OpenAPI, la recherche et le tri, la pagination, le détail et les photos, les opérations d’écriture, l’invalidation du cache et le rate limiting. PHPUnit utilise un cache en mémoire propre à chaque test. La recette dans Compose vérifie la connexion effective à Redis.

## Limites connues

- Les opérations d’écriture servent à la démonstration locale. En production, leur activation demanderait une authentification et des autorisations adaptées.
- La recherche par fragment et le tri par stock agrégé peuvent coûter plus cher sur un catalogue volumineux. La pagination par numéro de page implique aussi un décalage de plus en plus coûteux à mesure que le numéro augmente.
- Les photos sont des URL externes. Leur disponibilité dépend de leur hébergeur.
- En cas de lecture concurrente avec une écriture, une ancienne valeur peut être remise en cache après l’invalidation. Le TTL de 60 secondes limite sa durée de visibilité.

## Chronologie de l’évaluation (UTC)

La chronologie s’étend du **10 décembre 2026 à 14 h 26 UTC** au **10 décembre 2026 à 18 h 26 UTC**.

