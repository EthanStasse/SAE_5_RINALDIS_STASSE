# API REST de Cocagne

L'API permet aux clients autorisés de consulter et de gérer les données des
Jardins de Cocagne. Toutes ses routes sont sous `/api/v1`.

## Sommaire

- [1. Présentation](#1-presentation)
- [2. Démarrer](#2-demarrer)
- [3. Conventions](#3-conventions)
- [4. Routes et modules](#4-routes-et-modules)
  - [4.1. Serres et boîtiers](#41-serres-et-boitiers)
  - [4.2. Paniers](#42-paniers)
  - [4.3. Comptes et structures](#43-comptes-et-structures)
  - [4.4. Journal des connexions](#44-journal-des-connexions)
  - [4.5. API des boîtiers](#45-api-des-boitiers)
- [5. Exceptions au CRUD](#5-exceptions-au-crud)
- [6. Sécurité](#6-securite)

## 1. Présentation

Il existe deux API indépendantes :

- l'API utilisateurs, qui authentifie chaque requête avec un jeton personnel
  Sanctum ;
- l'API des boîtiers capteurs, qui authentifie chaque requête avec le jeton du
  boîtier.

Les deux utilisent l'en-tête `Authorization: Bearer`. Un jeton utilisateur ne
fonctionne pas sur les routes des boîtiers, et un jeton de boîtier ne fonctionne
pas sur les routes utilisateurs.

Les réponses qui contiennent un corps sont en JSON. Les erreurs sont aussi
rendues en JSON, même si le client n'envoie pas l'en-tête `Accept`. Une
suppression réussie renvoie `204 No Content` sans corps.

## 2. Démarrer

### Créer un jeton utilisateur

Depuis le dossier `Code/`, créez un jeton pour un compte actif rattaché à un
Jardin :

```bash
php artisan api:jeton equipe.thaon@cocagne.test --nom=tableur
```

Le nom est facultatif. Sa valeur par défaut est `api`. Le jeton en clair est
affiché une seule fois. Copiez-le tout de suite et gardez-le dans un endroit
sûr.

Un administrateur doit avoir activé la double authentification avant de pouvoir
créer ou utiliser un jeton. La commande refuse aussi un compte désactivé ou
sans Jardin.

### Envoyer le jeton

Ajoutez le jeton à chaque requête de l'API utilisateurs :

```bash
curl -H "Authorization: Bearer VOTRE_JETON" \
  -H "Accept: application/json" \
  http://localhost:8080/api/v1/moi
```

Une session ouverte sur le site ne remplace pas le jeton.

### Révoquer un jeton

Pour révoquer un jeton par son nom :

```bash
php artisan api:revoquer-jeton equipe.thaon@cocagne.test --nom=tableur
```

Sans `--nom`, la commande révoque tous les jetons API du compte :

```bash
php artisan api:revoquer-jeton equipe.thaon@cocagne.test
```

L'endpoint `DELETE /api/v1/moi/jeton` révoque uniquement le jeton qui a servi à
la requête. Les autres jetons du compte restent valides.

### Expiration

La durée par défaut est de 43 200 minutes, soit 30 jours. Elle peut être changée
avec `API_JETON_EXPIRATION_MINUTES`. Un jeton expiré reçoit une réponse `401`.
Il faut alors en créer un nouveau.

### Choisir le Jardin

Un compte peut avoir un rôle dans plusieurs Jardins. Pour choisir le Jardin de
la requête, envoyez son identifiant :

```bash
curl -H "Authorization: Bearer VOTRE_JETON" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/moi
```

Sans `X-Structure-Id`, l'API choisit la première structure associée au compte.
Un identifiant mal formé ou une structure où le compte n'a aucun rôle donne
`403 Forbidden`.

Un compte désactivé reçoit `401 Unauthorized`. Un compte administrateur sans
double authentification activée reçoit `403 Forbidden`.

## 3. Conventions

### Dates et nombres

Les dates et heures sont échangées au format ISO 8601. L'application utilise
UTC. Les dates-heures renvoyées comprennent le décalage `+00:00`. Les périodes
de distribution utilisent des dates seules au format `YYYY-MM-DD`.

Les mesures exigent une date ISO 8601 avec fuseau explicite, par exemple
`2026-12-01T10:00:00Z` ou `2026-12-01T12:00:00+02:00`. Les filtres de dates
acceptent les dates seules ou les dates-heures avec fuseau. L'API convertit
l'heure en UTC. Pour un filtre `au` fourni comme date seule, toute cette journée
est incluse.

Les montants et quantités décimales sont souvent renvoyés comme chaînes afin de
préserver leur précision, par exemple `"13.80"` ou `"0.100"`.

### Pagination

Les listes paginées acceptent `page` pour choisir la page et `par_page` pour
choisir le nombre d'éléments. Les limites sont :

| Route | `par_page` par défaut | Maximum |
| --- | ---: | ---: |
| `GET /api/v1/serres/{serre}/mesures` | 100 | 500 |
| `GET /api/v1/alertes` | 50 | 200 |
| `GET /api/v1/compositions` | 50 | 200 |
| `GET /api/v1/comptes` | 50 | 200 |
| `GET /api/v1/journal-connexions` | 50 | 200 |

Les collections de ressources renvoient `data`, `links` et `meta`. Les listes
de comptes renvoient `data` et `meta`. Les métadonnées comprennent notamment
`current_page`, `last_page`, `per_page` et `total`. Les filtres d'une liste sont
conservés dans ses liens de pagination.

Une valeur `par_page` hors limites ou un filtre invalide entraîne `422
Unprocessable Content`.

### Limites de débit

- L'API utilisateurs accepte 120 requêtes par minute et par compte.
- `POST /api/v1/mesures` accepte 60 requêtes par minute et par boîtier.

Au-delà de la limite, l'API renvoie `429 Too Many Requests` avec l'en-tête
`Retry-After`. Les autres routes des boîtiers ne sont pas dans ce limiteur.

### Erreurs

Les erreurs ont un corps JSON avec un champ `message`. Les erreurs de
validation ajoutent `errors`, indexé par nom de champ. Les textes de `message`
peuvent dépendre de l'erreur ou de Laravel.

`401 Unauthorized`, par exemple sans jeton utilisateur :

```json
{
  "message": "Unauthenticated."
}
```

`403 Forbidden`, par exemple si le compte ne possède aucun rôle dans le Jardin
demandé :

```json
{
  "message": "Ce compte n'a aucun rôle dans cette structure."
}
```

`404 Not Found` signifie que la ressource n'existe pas dans le périmètre
accessible à ce compte. Le texte de `message` est fourni par Laravel :

```json
{
  "message": "<message fourni par Laravel>"
}
```

`405 Method Not Allowed` signifie que la méthode n'est pas déclarée pour cette
route. Le texte de `message` dépend de la route :

```json
{
  "message": "<message fourni par Laravel pour cette route>"
}
```

`409 Conflict`, par exemple lorsque la période a déjà une composition validée :

```json
{
  "message": "La composition de cette période est validée : la période, son stock et ses besoins ne peuvent plus être modifiés."
}
```

`422 Unprocessable Content`, par exemple si le nom d'une serre est absent :

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "nom": [
      "Le nom de la serre est obligatoire."
    ]
  }
}
```

`429 Too Many Requests` :

```json
{
  "message": "Too Many Attempts."
}
```

La réponse inclut aussi `Retry-After`. Le message de validation général et les
messages de limitation proviennent de Laravel.

## 6. Sécurité

Les permissions de l'API utilisateurs sont celles du site. Une requête ne
donne accès qu'aux permissions du compte dans le Jardin courant.

Les données métier sont isolées par Jardin. Une ressource d'un autre Jardin est
introuvable et répond `404`, y compris dans les routes imbriquées des serres,
boîtiers et mesures. L'identifiant `X-Structure-Id` ne donne pas de droits
supplémentaires. La gestion réseau des structures est réservée à la permission
`gerer-structures`.

Les jetons Sanctum et les jetons de boîtiers sont stockés sous forme
d'empreintes hachées, pas en clair. Le jeton en clair n'est affiché qu'à sa
création ou, pour un boîtier, à sa régénération.
