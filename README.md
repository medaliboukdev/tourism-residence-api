# Tourism Residence API

API REST pour un catalogue de résidences de tourisme en Europe. Le périmètre prévu couvre la recherche par nom, destination et type d’hébergement, le tri et la pagination, ainsi que la consultation des hébergements et de leurs photos.

## Démarrage local

Installez Docker avec le plugin Docker Compose, puis exécutez cette commande à la racine du dépôt.

```sh
docker compose up --build
```

Ouvrez [la page d’accueil](http://127.0.0.1:8080/). Compose démarre Laravel 12 sur FrankenPHP en mode classique, avec PHP 8.3 et MySQL 8.4. Le build installe les dépendances depuis `composer.lock`. Par défaut, les mots de passe MySQL et la clé Laravel sont générés au premier démarrage. À chaque démarrage, l’application attend que MySQL accepte une connexion, puis applique les migrations en attente.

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

Les filtres `nom`, `destination` et `type_hebergement` sont facultatifs et se combinent avec `AND`. Le nom et la destination acceptent un fragment de texte, avec une comparaison insensible à la casse et aux accents. Le type attend un code exact en minuscules, par exemple `cottage` ou `eco-lodge`. Les paramètres vides utilisent leur comportement par défaut. Les valeurs invalides renvoient une erreur JSON `422`.

| Paramètre | Valeurs et comportement |
| --- | --- |
| `sort` | `popularite` (par défaut), `prix` (prix standard) ou `stock` (stock total, y compris les hébergements hors filtre). |
| `direction` | `asc` ou `desc` (par défaut). Les égalités sont départagées par identifiant croissant. |
| `page` | Entier de `1` à `2 147 483 647`, `1` par défaut. |
| `per_page` | Entier de `1` à `100`, `15` par défaut. |

Les liens de pagination conservent les filtres et les paramètres de tri.

Le détail ajoute `description` et `hebergements` aux champs de la liste. Chaque hébergement expose `id`, `nom`, `type`, `stock`, `capacite_maximale` et `urls_photos`, un tableau d’URL. Un identifiant inconnu renvoie une réponse JSON `404`.

## Création et modification (bonus)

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

## Tests

Exécutez PHPUnit dans un projet Compose dédié. Celui-ci utilise des volumes séparés et la base MySQL `tourism_residence_test`, que les tests peuvent réinitialiser.

```sh
docker compose -p tourism-residence-test -f compose.yaml -f compose.test.yaml run --rm --build app php artisan test
docker compose -p tourism-residence-test -f compose.yaml -f compose.test.yaml down
```

Vérifiez le formatage avec Pint depuis le conteneur applicatif.

```sh
docker compose exec app ./vendor/bin/pint --test
```

Les tests couvrent l’accueil, la documentation OpenAPI, la liste et le détail des résidences, ainsi que la création, la modification et la validation sur MySQL.

