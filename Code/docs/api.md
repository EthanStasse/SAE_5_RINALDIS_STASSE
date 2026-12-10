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

## 4. Routes et modules

Toutes les routes de cette section utilisent le préfixe `/api/v1`. Les exemples
utilisateurs utilisent `JETON_UTILISATEUR` et le Jardin indiqué par
`X-Structure-Id`. Les exemples de l'API capteurs utilisent `JETON_BOITIER`.

### 4.1. Serres et boîtiers

#### Serres

##### `GET /api/v1/serres`

Permission : `voir-serres`. Aucun paramètre ni corps. La liste est triée par
nom et inclut le nombre de boîtiers et d'alertes ouvertes.

Réponse `200` :

```json
{
  "data": [
    {
      "id": 12,
      "nom": "Tunnel nord",
      "emplacement": "Parcelle 3",
      "nombre_boitiers": 1,
      "alertes_ouvertes": 0,
      "cree_le": "2026-12-01T10:00:00+00:00",
      "modifie_le": "2026-12-01T10:00:00+00:00"
    }
  ]
}
```

Erreurs : `401` sans jeton, `403` sans permission.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/serres
```

##### `POST /api/v1/serres`

Permission : `parametrer-structure`. Corps JSON :

| Champ | Type | Obligatoire | Règles |
| --- | --- | --- | --- |
| `nom` | chaîne | oui | 100 caractères maximum, unique dans le Jardin |
| `emplacement` | chaîne ou `null` | non | 255 caractères maximum |

Réponse `201 Created` : la serre créée, dans `data`, avec ses compteurs.
`emplacement` vide ou absent est renvoyé comme `null`.

Erreurs : `401`, `403`, `422` si les champs sont invalides ou si le nom existe
déjà dans ce Jardin.

Exemple de réponse `201` :

```json
{
  "data": {
    "id": 13,
    "nom": "Serre est",
    "emplacement": "Parcelle 4",
    "nombre_boitiers": 0,
    "alertes_ouvertes": 0,
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-01T10:00:00+00:00"
  }
}
```

```bash
curl -X POST http://localhost:8080/api/v1/serres \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"nom":"Serre est","emplacement":"Parcelle 4"}'
```

##### `GET /api/v1/serres/{serre}`

Permission : `voir-serres`. Remplacez `{serre}` par l'identifiant de la serre.
Aucun corps. Réponse `200` : la serre et ses compteurs, sous `data`, avec les
mêmes champs que dans la liste.

Erreurs : `401`, `403`, `404` si la serre n'est pas accessible dans le Jardin
courant.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 12,
    "nom": "Tunnel nord",
    "emplacement": "Parcelle 3",
    "nombre_boitiers": 1,
    "alertes_ouvertes": 0,
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-01T10:00:00+00:00"
  }
}
```

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/serres/12
```

##### `PUT /api/v1/serres/{serre}` et `PATCH /api/v1/serres/{serre}`

Permission : `parametrer-structure`. Champs modifiables : `nom` et
`emplacement`, avec les mêmes types et règles que pour la création. `nom` est
obligatoire en `PUT` et facultatif en `PATCH`. Les champs omis gardent leur
valeur. Réponse `200` : la serre mise à jour sous `data`.

Erreurs : `401`, `403`, `404`, `422` si un champ est invalide ou si le nom est
déjà pris dans ce Jardin.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 12,
    "nom": "Tunnel nord",
    "emplacement": "Parcelle 5",
    "nombre_boitiers": 1,
    "alertes_ouvertes": 0,
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-02T10:00:00+00:00"
  }
}
```

```bash
curl -X PUT http://localhost:8080/api/v1/serres/12 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"nom":"Tunnel nord","emplacement":"Parcelle 5"}'
```

```bash
curl -X PATCH http://localhost:8080/api/v1/serres/12 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"emplacement":"Parcelle 5"}'
```

##### `DELETE /api/v1/serres/{serre}`

Permission : `parametrer-structure`. Aucun corps. Réponse `204 No Content` si
la serre n'a pas de boîtier.

Erreurs : `401`, `403`, `404`, `409` si la serre a encore un boîtier. Dans ce
cas, gardez la serre et révoquez ses boîtiers si vous ne souhaitez plus les
utiliser. La révocation ne détache pas un boîtier de sa serre.

```bash
curl -X DELETE http://localhost:8080/api/v1/serres/12 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2"
```

#### Seuils d'une serre

##### `GET /api/v1/serres/{serre}/seuils`

Permission : `voir-serres`. Aucun corps. Réponse `200` : les trois grandeurs
`temperature`, `humidite` et `luminosite`, avec leur libellé, leur unité et
leurs bornes. Une borne absente vaut `null`.

```json
{
  "serre_id": 12,
  "data": [
    {
      "grandeur": "temperature",
      "libelle": "Température",
      "unite": "°C",
      "minimum": 5,
      "maximum": 30
    },
    {
      "grandeur": "humidite",
      "libelle": "Humidité de l'air",
      "unite": "%",
      "minimum": null,
      "maximum": null
    },
    {
      "grandeur": "luminosite",
      "libelle": "Luminosité",
      "unite": "lx",
      "minimum": null,
      "maximum": null
    }
  ]
}
```

Erreurs : `401`, `403`, `404` si la serre n'est pas accessible.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/serres/12/seuils
```

##### `PUT /api/v1/serres/{serre}/seuils`

Permission : `gerer-seuils`. Le corps peut contenir un objet par grandeur.
Chaque objet accepte `minimum` et `maximum`, numériques ou `null`. Les virgules
décimales sont acceptées dans les chaînes. Les valeurs doivent rester dans les
plages plausibles : température de -40 à 80 °C, humidité de 0 à 100 %,
luminosité de 0 à 65 535 lx. Si les deux bornes sont renseignées, le minimum
doit être inférieur au maximum. Une grandeur omise, ou avec ses deux bornes
vides, n'a plus de seuil.

Réponse `200` : même corps que l'exemple de lecture de
`/api/v1/serres/{serre}/seuils`, avec les bornes mises à jour.

Erreurs : `401`, `403`, `404`, `422` pour une grandeur, une borne ou une plage
invalide.

```bash
curl -X PUT http://localhost:8080/api/v1/serres/12/seuils \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"temperature":{"minimum":5,"maximum":30},"humidite":{"minimum":40,"maximum":80}}'
```

#### Boîtiers rattachés à une serre

Toutes les routes de gestion des boîtiers demandent la permission
`parametrer-structure`. Un boîtier doit appartenir à la serre indiquée dans
l'URL.

##### `GET /api/v1/serres/{serre}/boitiers`

Aucun corps. Réponse `200` : une collection `data`, triée par nom. Chaque
boîtier comprend `id`, `serre_id`, `nom`, `jeton_prefixe`, `revoque`,
`revoque_le`, `derniere_communication_le`, `cree_le` et `modifie_le`. Le jeton
en clair et son empreinte ne sont jamais renvoyés dans une liste.

Erreurs : `401`, `403`, `404` si la serre n'est pas accessible.

Exemple de réponse `200` :

```json
{
  "data": [
    {
      "id": 34,
      "serre_id": 12,
      "nom": "Boîtier nord",
      "jeton_prefixe": "AbCdEf12",
      "revoque": false,
      "revoque_le": null,
      "derniere_communication_le": null,
      "cree_le": "2026-12-01T10:00:00+00:00",
      "modifie_le": "2026-12-01T10:00:00+00:00"
    }
  ]
}
```

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/serres/12/boitiers
```

##### `POST /api/v1/serres/{serre}/boitiers`

Corps JSON : `nom`, chaîne obligatoire de 100 caractères maximum et unique
dans le Jardin.

Réponse `201 Created` : le boîtier sous `data`, avec son jeton en clair dans
`jeton`. Ce jeton n'est affiché qu'ici et doit être copié immédiatement.

Erreurs : `401`, `403`, `404` si la serre n'est pas accessible, `422` si le nom
est invalide ou déjà pris dans le Jardin.

Exemple de réponse `201` :

```json
{
  "data": {
    "id": 34,
    "serre_id": 12,
    "nom": "Boîtier nord",
    "jeton_prefixe": "AbCdEf12",
    "revoque": false,
    "revoque_le": null,
    "derniere_communication_le": null,
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-01T10:00:00+00:00",
    "jeton": "JETON_BOITIER_A_COPIER"
  }
}
```

```bash
curl -X POST http://localhost:8080/api/v1/serres/12/boitiers \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"nom":"Boîtier nord"}'
```

##### `GET /api/v1/serres/{serre}/boitiers/{boitier}`

Aucun corps. Réponse `200` : le boîtier sous `data`, avec les champs de la
liste. Le jeton en clair n'est pas présent.

Erreurs : `401`, `403`, `404` si le boîtier n'appartient pas à cette serre ou
n'est pas accessible dans le Jardin courant.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 34,
    "serre_id": 12,
    "nom": "Boîtier nord",
    "jeton_prefixe": "AbCdEf12",
    "revoque": false,
    "revoque_le": null,
    "derniere_communication_le": "2026-12-01T10:05:00+00:00",
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-01T10:05:00+00:00"
  }
}
```

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/serres/12/boitiers/34
```

##### `PUT /api/v1/serres/{serre}/boitiers/{boitier}` et `PATCH /api/v1/serres/{serre}/boitiers/{boitier}`

Le corps des deux méthodes exige `nom`, une chaîne de 100 caractères maximum,
unique dans le Jardin. Seul le nom du boîtier change. Réponse `200` : le
boîtier sous `data`, sans le jeton en clair.

Erreurs : `401`, `403`, `404` si le boîtier n'est pas dans la serre indiquée,
`422` si le nom est invalide ou déjà pris.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 34,
    "serre_id": 12,
    "nom": "Boîtier nord-est",
    "jeton_prefixe": "AbCdEf12",
    "revoque": false,
    "revoque_le": null,
    "derniere_communication_le": null,
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-02T10:00:00+00:00"
  }
}
```

```bash
curl -X PUT http://localhost:8080/api/v1/serres/12/boitiers/34 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"nom":"Boîtier nord-est"}'
```

```bash
curl -X PATCH http://localhost:8080/api/v1/serres/12/boitiers/34 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  -H "Content-Type: application/json" \
  -d '{"nom":"Boîtier nord-est"}'
```

##### `DELETE /api/v1/serres/{serre}/boitiers/{boitier}`

Aucun corps. Réponse `204 No Content` si le boîtier n'a envoyé aucune mesure.

Erreurs : `401`, `403`, `404` si le boîtier n'est pas dans la serre indiquée,
`409` si le boîtier a déjà des mesures. Révoquez-le plutôt que de supprimer
l'historique.

```bash
curl -X DELETE http://localhost:8080/api/v1/serres/12/boitiers/34 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2"
```

##### `POST /api/v1/serres/{serre}/boitiers/{boitier}/regenerer-jeton`

Aucun corps. Réponse `200` : le boîtier sous `data`, avec un nouveau jeton en
clair. L'ancien jeton devient invalide. Cette action réactive également un
boîtier révoqué.

Erreurs : `401`, `403`, `404` si le boîtier n'est pas dans la serre indiquée.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 34,
    "serre_id": 12,
    "nom": "Boîtier nord",
    "jeton_prefixe": "JkLmNo34",
    "revoque": false,
    "revoque_le": null,
    "derniere_communication_le": null,
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-02T10:00:00+00:00",
    "jeton": "NOUVEAU_JETON_A_COPIER"
  }
}
```

```bash
curl -X POST http://localhost:8080/api/v1/serres/12/boitiers/34/regenerer-jeton \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2"
```

##### `POST /api/v1/serres/{serre}/boitiers/{boitier}/revoquer`

Aucun corps. Réponse `200` : le boîtier sous `data`, avec `revoque: true`.
Le jeton en clair n'est pas renvoyé. Les requêtes du boîtier sont ensuite
refusées en `401`, jusqu'à la régénération d'un jeton.

Erreurs : `401`, `403`, `404` si le boîtier n'est pas dans la serre indiquée.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 34,
    "serre_id": 12,
    "nom": "Boîtier nord",
    "jeton_prefixe": "AbCdEf12",
    "revoque": true,
    "revoque_le": "2026-12-02T10:00:00+00:00",
    "derniere_communication_le": "2026-12-01T10:05:00+00:00",
    "cree_le": "2026-12-01T10:00:00+00:00",
    "modifie_le": "2026-12-02T10:00:00+00:00"
  }
}
```

```bash
curl -X POST http://localhost:8080/api/v1/serres/12/boitiers/34/revoquer \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2"
```

#### Mesures d'une serre

##### `GET /api/v1/serres/{serre}/mesures`

Permission : `voir-serres`. Filtres facultatifs :

| Paramètre | Type | Règles |
| --- | --- | --- |
| `du` | date ou date-heure | borne de début incluse |
| `au` | date ou date-heure | borne de fin incluse, doit être après ou égale à `du` |
| `boitier_id` | entier | identifiant supérieur ou égal à 1 |
| `ordre` | chaîne | `asc` ou `desc`, défaut `desc` |
| `par_page` | entier | de 1 à 500, défaut 100 |
| `page` | entier | numéro de page |

La liste est triée par date de mesure, puis par identifiant. Une mesure comprend
`id`, `uuid`, `serre_id`, `boitier_id`, `mesure_le`, `temperature`, `humidite`,
`luminosite` et `recu_le`. Une grandeur peut valoir `null`.

Réponse `200` : collection paginée avec `data`, `links` et `meta`.

Erreurs : `401`, `403`, `404` si la serre n'est pas accessible, `422` si un
filtre est invalide ou si `par_page` dépasse 500.

Exemple de réponse `200` (extrait de la collection paginée) :

```json
{
  "data": [
    {
      "id": 56,
      "uuid": "d9428888-122b-4e31-bd8e-6b3db5b2a1c9",
      "serre_id": 12,
      "boitier_id": 34,
      "mesure_le": "2026-12-01T10:00:00+00:00",
      "temperature": 21.4,
      "humidite": 55.2,
      "luminosite": 340,
      "recu_le": "2026-12-01T10:00:03+00:00"
    }
  ],
  "links": {
    "first": "http://localhost/api/v1/serres/12/mesures?page=1",
    "last": "http://localhost/api/v1/serres/12/mesures?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 100,
    "total": 1
  }
}
```

```bash
curl -G http://localhost:8080/api/v1/serres/12/mesures \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  --data-urlencode "du=2026-12-01" \
  --data-urlencode "au=2026-12-02" \
  --data-urlencode "boitier_id=34" \
  --data-urlencode "ordre=desc" \
  --data-urlencode "par_page=100"
```

##### `DELETE /api/v1/serres/{serre}/mesures/{mesure}`

Permission : `parametrer-structure`. Aucun corps. Réponse `204 No Content`.
Cette route est la seule route utilisateurs qui supprime une mesure.

Erreurs : `401`, `403`, `404` si la mesure n'est pas dans la serre indiquée ou
accessible dans le Jardin courant.

```bash
curl -X DELETE http://localhost:8080/api/v1/serres/12/mesures/56 \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2"
```

#### Alertes

##### `GET /api/v1/alertes`

Permission : `voir-serres`. Filtres facultatifs :

| Paramètre | Type | Valeurs ou règles |
| --- | --- | --- |
| `etat` | chaîne | `ouvertes` ou `fermees` |
| `serre_id` | entier | identifiant supérieur ou égal à 1 |
| `type` | chaîne | `seuil` ou `capteur_muet` |
| `du`, `au` | date ou date-heure | filtres inclusifs sur le début de l'alerte |
| `par_page` | entier | de 1 à 200, défaut 50 |
| `page` | entier | numéro de page |

Réponse `200` : collection paginée avec `data`, `links` et `meta`. Chaque
alerte contient `id`, `serre_id`, `boitier_id`, `type`, `type_libelle`,
`grandeur`, `valeur`, `message`, `ouverte`, `debut_le`, `fin_le` et
`notifiee_le`. Certains champs, comme `grandeur` ou `fin_le`, peuvent valoir
`null`.

Erreurs : `401`, `403`, `422` si un filtre est invalide ou si `par_page`
dépasse 200.

Exemple de réponse `200` (extrait de la collection paginée) :

```json
{
  "data": [
    {
      "id": 78,
      "serre_id": 12,
      "boitier_id": 34,
      "type": "seuil",
      "type_libelle": "Seuil dépassé",
      "grandeur": "temperature",
      "valeur": 32.5,
      "message": "Température trop haute dans la serre « Tunnel nord » : 32,5 °C (seuil de 10,0 °C à 30,0 °C).",
      "ouverte": true,
      "debut_le": "2026-12-01T10:00:00+00:00",
      "fin_le": null,
      "notifiee_le": null
    }
  ],
  "links": {
    "first": "http://localhost/api/v1/alertes?page=1",
    "last": "http://localhost/api/v1/alertes?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 50,
    "total": 1
  }
}
```

```bash
curl -G http://localhost:8080/api/v1/alertes \
  -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  --data-urlencode "etat=ouvertes" \
  --data-urlencode "type=seuil" \
  --data-urlencode "par_page=50"
```

##### `GET /api/v1/alertes/{alerte}`

Permission : `voir-serres`. Aucun corps. Réponse `200` : une alerte dans
`data`, avec les mêmes champs que dans la liste.

Erreurs : `401`, `403`, `404` si l'alerte n'est pas accessible dans le Jardin
courant.

Exemple de réponse `200` :

```json
{
  "data": {
    "id": 78,
    "serre_id": 12,
    "boitier_id": 34,
    "type": "seuil",
    "type_libelle": "Seuil dépassé",
    "grandeur": "temperature",
    "valeur": 32.5,
    "message": "Température trop haute dans la serre « Tunnel nord » : 32,5 °C (seuil de 10,0 °C à 30,0 °C).",
    "ouverte": true,
    "debut_le": "2026-12-01T10:00:00+00:00",
    "fin_le": null,
    "notifiee_le": null
  }
}
```

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" \
  -H "X-Structure-Id: 2" \
  http://localhost:8080/api/v1/alertes/78
```

### 4.5. API des boîtiers

Ces routes n'acceptent que le jeton du boîtier dans
`Authorization: Bearer`. Elles ne demandent ni jeton utilisateur ni
`X-Structure-Id`.

#### `GET /api/v1/boitier`

Vérifie le jeton et renvoie l'identité du boîtier. Aucun corps. Réponse `200`
JSON, sans enveloppe `data` :

```json
{
  "id": 34,
  "nom": "Boîtier nord",
  "serre": {
    "id": 12,
    "nom": "Tunnel nord"
  }
}
```

`serre` peut valoir `null`. Sans jeton ou avec un jeton inconnu ou révoqué,
l'API répond `401`.

```bash
curl -H "Authorization: Bearer JETON_BOITIER" \
  http://localhost:8080/api/v1/boitier
```

#### `POST /api/v1/mesures`

Enregistre une mesure pour le boîtier authentifié. La serre et le Jardin sont
déduits du boîtier. Les champs `serre_id` et `structure_id` envoyés par le
client sont ignorés.

Corps JSON :

| Champ | Type | Obligatoire | Règles |
| --- | --- | --- | --- |
| `uuid` | chaîne | oui | UUID de la mesure |
| `mesure_le` | chaîne | oui | ISO 8601 avec fuseau; ne peut pas dépasser l'heure actuelle de plus de 5 minutes |
| `temperature` | nombre ou `null` | au moins une grandeur | de -40 à 80 °C |
| `humidite` | nombre ou `null` | au moins une grandeur | de 0 à 100 % |
| `luminosite` | nombre ou `null` | au moins une grandeur | de 0 à 65 535 lx |

Au moins une des trois valeurs doit être renseignée. Les champs de grandeur
peuvent être `null` si un capteur est en erreur.

Réponse `201 Created` si la mesure est enregistrée. Si le même boîtier renvoie
un UUID déjà reçu, l'API ne crée pas de doublon et répond `200 OK`. Dans les
deux cas, le JSON contient `id` et `alerte_active`. Cette dernière valeur
indique si une alerte est actuellement ouverte dans la serre.

Exemple de réponse `201` :

```json
{
  "id": 321,
  "alerte_active": false
}
```

Erreurs : `401` sans jeton ou avec un jeton utilisateur, inconnu ou révoqué;
`422` si l'UUID, la date ou les valeurs sont invalides; `429` après 60 requêtes
par minute pour ce boîtier, avec `Retry-After`.

```bash
curl -X POST http://localhost:8080/api/v1/mesures \
  -H "Authorization: Bearer JETON_BOITIER" \
  -H "Content-Type: application/json" \
  -d '{"uuid":"d9428888-122b-4e31-bd8e-6b3db5b2a1c9","mesure_le":"2026-12-01T10:00:00Z","temperature":21.4,"humidite":55.2,"luminosite":340}'
```

Les routes de mesure sont destinées à l'envoi par les boîtiers. Il n'existe pas
de route utilisateurs pour créer ou modifier une mesure.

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
