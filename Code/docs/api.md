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

#### `GET /api/v1/moi`

Renvoie le compte associé au jeton, ses structures et ses rôles dans chacune,
le Jardin courant et les permissions dans ce Jardin. Réponse `200`, sans
enveloppe `data` :

```json
{
  "id": 5,
  "nom": "Camille Martin",
  "email": "camille@cocagne.test",
  "structure_courante": 2,
  "structures": [
    {"id": 2, "nom": "Jardin A", "roles": ["equipe"]}
  ],
  "permissions": ["gerer-paniers", "gerer-seuils", "voir-paniers", "voir-serres"]
}
```

Erreurs : `401` si le jeton est absent, inconnu ou expiré, `403` si le compte
n'a pas de Jardin accessible ou si l'identifiant de `X-Structure-Id` est
invalide. Un administrateur sans double authentification reçoit aussi `403`.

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
la requête. Les autres jetons du compte restent valides. Il répond `204 No
Content` sans corps; erreurs possibles : `401` si le jeton est invalide.

```bash
curl -X DELETE -H "Authorization: Bearer VOTRE_JETON" \
  http://localhost:8080/api/v1/moi/jeton
```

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

Les listes paginées renvoient `data`, `links` et `meta` pour les collections
de ressources, ou `data` et `meta` pour les comptes. Les métadonnées comprennent notamment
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

### 4.2. Paniers

Toutes les routes de cette section utilisent un jeton utilisateur et le Jardin
choisi par `X-Structure-Id`. Les légumes et les types de paniers demandent
`gerer-paniers` pour toutes les opérations. Les périodes, leur stock, leurs
besoins et leur calcul demandent `voir-paniers` en lecture et `gerer-paniers`
en écriture. L'historique des compositions demande `voir-paniers` en lecture;
sa suppression ou sa tentative de modification demande `gerer-paniers`.

#### Légumes

##### `GET /api/v1/legumes`

Liste les légumes du Jardin, par nom. Permission : `gerer-paniers`.
Réponse `200`, collection JSON sous `data` :

```json
{"data":[{"id":1,"nom":"Carotte","unite":"kg","prix_unitaire":"1.80","pas":"0.100"}]}
```

Erreurs : `401`, `403`. Exemple :

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/legumes
```

##### `POST /api/v1/legumes`

Permission : `gerer-paniers`. Corps requis : `nom` (chaîne, maximum 100,
unique dans le Jardin), `unite` (chaîne, maximum 20), `prix_unitaire` (nombre
strictement positif, au plus 2 décimales) et `pas` (nombre strictement positif,
au plus 3 décimales). Les décimales peuvent utiliser une virgule. Réponse
`201 Created` :

```json
{"data":{"id":1,"nom":"Carotte","unite":"kg","prix_unitaire":"1.80","pas":"0.100"}}
```

Erreurs : `401`, `403`, `422` si un champ est invalide ou si le nom existe déjà.

```bash
curl -X POST http://localhost:8080/api/v1/legumes -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"nom":"Carotte","unite":"kg","prix_unitaire":"1.80","pas":"0.100"}'
```

##### `GET /api/v1/legumes/{legume}`

Permission : `gerer-paniers`. `{legume}` est l'identifiant du légume.
Réponse `200`, objet sous `data` avec les mêmes champs que la liste.
Erreurs : `401`, `403`, `404` si le légume n'existe pas dans le Jardin courant.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/legumes/1
```

##### `PUT /api/v1/legumes/{legume}` et `PATCH /api/v1/legumes/{legume}`

Permission : `gerer-paniers`. Corps : les quatre champs de création sont
requis en `PUT`. En `PATCH`, ils sont facultatifs; les champs absents gardent
leur valeur. Les règles de validation sont celles de `POST`. Réponse `200`,
objet `data` mis à jour.

```json
{"data":{"id":1,"nom":"Carotte","unite":"kg","prix_unitaire":"1.80","pas":"0.100"}}
```

Erreurs : `401`, `403`, `404`, `422`.

```bash
curl -X PATCH http://localhost:8080/api/v1/legumes/1 -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"prix_unitaire":"2.00"}'
```

##### `DELETE /api/v1/legumes/{legume}`

Permission : `gerer-paniers`. Pas de corps. Réponse `204 No Content`.
Erreurs : `401`, `403`, `404`; `409` si le légume apparaît dans le stock d'une
période ou dans une composition.

```bash
curl -X DELETE -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/legumes/1
```

#### Types de paniers

##### `GET /api/v1/types-paniers`

Liste les types du Jardin, par nom. Permission : `gerer-paniers`. Réponse
`200`, collection sous `data` :

```json
{"data":[{"id":1,"nom":"Panier familial","prix_cible":"13.80"}]}
```

Erreurs : `401`, `403`.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/types-paniers
```

##### `POST /api/v1/types-paniers`

Permission : `gerer-paniers`. Corps requis : `nom` (chaîne, maximum 100,
unique dans le Jardin) et `prix_cible` (nombre strictement positif, au plus
2 décimales; virgule acceptée). Réponse `201` :

```json
{"data":{"id":1,"nom":"Panier familial","prix_cible":"13.80"}}
```

Erreurs : `401`, `403`, `422`.

```bash
curl -X POST http://localhost:8080/api/v1/types-paniers -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"nom":"Panier familial","prix_cible":"13.80"}'
```

##### `GET /api/v1/types-paniers/{type}`

Permission : `gerer-paniers`. Réponse `200`, objet `data` avec `id`, `nom` et
`prix_cible`. Erreurs : `401`, `403`, `404` si le type n'est pas dans le Jardin.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/types-paniers/1
```

##### `PUT /api/v1/types-paniers/{type}` et `PATCH /api/v1/types-paniers/{type}`

Permission : `gerer-paniers`. `PUT` exige `nom` et `prix_cible`; `PATCH`
accepte chacun de ces champs facultativement et conserve les champs absents.
Les règles sont celles de `POST`. Réponse `200`, objet `data` mis à jour.
Erreurs : `401`, `403`, `404`, `422`.

```bash
curl -X PATCH http://localhost:8080/api/v1/types-paniers/1 -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"prix_cible":"14.00"}'
```

##### `DELETE /api/v1/types-paniers/{type}`

Permission : `gerer-paniers`. Pas de corps. Réponse `204`. Erreurs : `401`,
`403`, `404`; `409` si le type apparaît dans un besoin de période ou une
composition.

```bash
curl -X DELETE -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/types-paniers/1
```

#### Périodes, stock et besoins

##### `GET /api/v1/periodes`

Permission : `voir-paniers`. Liste les périodes par date de début décroissante.
Réponse `200`, collection sous `data` :

```json
{"data":[{"id":9,"type":"mois","debut":"2026-12-01","fin":"2026-12-31","tolerance_pourcent":"10.00","est_validee":false,"composition_validee_id":null}]}
```

Erreurs : `401`, `403`.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes
```

##### `POST /api/v1/periodes`

Permission : `gerer-paniers`. Corps : `type` (requis, `semaine` ou `mois`),
`debut` et `fin` (requis, dates `YYYY-MM-DD`; la fin doit être égale ou
postérieure au début), `tolerance_pourcent` (entier de 0 à 100, facultatif,
défaut 10). Une période du même type ne peut pas commencer à la même date dans
le Jardin. Réponse `201`, ressource sous `data`, avec les champs de la liste.
Erreurs : `401`, `403`, `422`.

```bash
curl -X POST http://localhost:8080/api/v1/periodes -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"type":"mois","debut":"2026-12-01","fin":"2026-12-31"}'
```

##### `GET /api/v1/periodes/{periode}`

Permission : `voir-paniers`. Réponse `200`, ressource `data` avec les champs
de la liste. Erreurs : `401`, `403`, `404` si la période n'est pas dans le Jardin.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes/9
```

##### `PUT /api/v1/periodes/{periode}` et `PATCH /api/v1/periodes/{periode}`

Permission : `gerer-paniers`. `PUT` exige `type`, `debut`, `fin` et
`tolerance_pourcent`. `PATCH` accepte ces champs facultativement et garde les
valeurs absentes. Les règles sont celles de la création. Réponse `200`, période
mise à jour sous `data`. Erreurs : `401`, `403`, `404`, `422`; `409` si la
composition de la période est déjà validée.

```bash
curl -X PATCH http://localhost:8080/api/v1/periodes/9 -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"fin":"2027-01-02"}'
```

##### `DELETE /api/v1/periodes/{periode}`

Permission : `gerer-paniers`. Supprime aussi le stock et les besoins associés.
Pas de corps; réponse `204`. Erreurs : `401`, `403`, `404`, `409` si une
composition, validée ou brouillon, existe.

```bash
curl -X DELETE -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes/9
```

##### `GET /api/v1/periodes/{periode}/stock`

Permission : `voir-paniers`. Renvoie tous les légumes du Jardin; `quantite`
vaut `null` si aucune quantité n'est enregistrée. Réponse `200` :

```json
{"periode_id":9,"est_validee":false,"data":[{"legume_id":1,"nom":"Carotte","unite":"kg","prix_unitaire":"1.80","pas":"0.100","quantite":"12.000"}]}
```

Erreurs : `401`, `403`, `404`.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes/9/stock
```

##### `PUT /api/v1/periodes/{periode}/stock`

Permission : `gerer-paniers`. Corps requis: `stock`, liste pouvant être vide.
Chaque ligne contient `legume_id` (entier distinct, existant dans ce Jardin)
et `quantite` (nombre facultatif ou `null`, de 0 à 9 999 999.999, au plus
3 décimales; la virgule est acceptée). Les légumes omis ne changent pas.
Réponse `200`, même forme que `GET /stock`, reflétant les changements.
Erreurs : `401`, `403`, `404`, `422`; `409` si la période est validée.

```bash
curl -X PUT http://localhost:8080/api/v1/periodes/9/stock -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"stock":[{"legume_id":1,"quantite":"12.000"}]}'
```

##### `GET /api/v1/periodes/{periode}/besoins`

Permission : `voir-paniers`. Renvoie tous les types du Jardin; `nombre_paniers`
vaut `null` si aucun besoin n'est enregistré. Réponse `200` :

```json
{"periode_id":9,"est_validee":false,"data":[{"type_panier_id":1,"nom":"Panier familial","prix_cible":"13.80","nombre_paniers":25}]}
```

Erreurs : `401`, `403`, `404`.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes/9/besoins
```

##### `PUT /api/v1/periodes/{periode}/besoins`

Permission : `gerer-paniers`. Corps requis : `besoins`, liste pouvant être
vide. Chaque ligne contient `type_panier_id` (entier distinct, existant dans
ce Jardin) et `nombre_paniers` (entier de 0 à 2 147 483 647, facultatif ou
`null`). Les types omis ne changent pas; une valeur 0 ou `null` supprime le
besoin du type concerné. Réponse `200`, même forme que `GET /besoins`.
Erreurs : `401`, `403`, `404`, `422`; `409` si la période est validée.

```bash
curl -X PUT http://localhost:8080/api/v1/periodes/9/besoins -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"besoins":[{"type_panier_id":1,"nombre_paniers":25}]}'
```

#### Calcul et compositions

##### `POST /api/v1/periodes/{periode}/calculer`

Permission : `gerer-paniers`. Aucun corps. Le calcul ne sauvegarde rien.
Réponse `200`; succès: `reussi` vaut `true`, avec `paniers`, `reste` et
`valeur_reste`. Échec de calcul: `200` aussi, `reussi` vaut `false`, avec
`raison_echec`, `message` et `manque`. Exemple d'échec constaté par les tests :

```json
{"periode_id":9,"reussi":false,"raison_echec":"stock_total_insuffisant","message":"il manque au moins 30,00 € de légumes","manque":"30.00","paniers":[],"reste":[],"valeur_reste":null}
```

Erreurs : `401`, `403`, `404`; `409` si la période est validée.

```bash
curl -X POST -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes/9/calculer
```

##### `POST /api/v1/periodes/{periode}/valider`

Permission : `gerer-paniers`. Aucun corps. Le serveur recalcule et enregistre
la composition; aucun résultat fourni par le client n'est utilisé. Réponse
`201 Created`, ressource sous `data` :

```json
{"data":{"id":15,"periode":{"id":9,"type":"mois","debut":"2026-12-01","fin":"2026-12-31"},"tolerance_pourcent":"10.00","validee":true,"valide_le":"2026-12-01T10:00:00+00:00","valide_par":{"id":4,"nom":"Camille"},"lignes":[]}}
```

`lignes` contient les détails calculés. Erreurs : `401`, `403`, `404`,
`409` si déjà validée, `422` si le calcul échoue.

```bash
curl -X POST -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/periodes/9/valider
```

##### `GET /api/v1/compositions`

Permission : `voir-paniers`. Filtres facultatifs : `periode_id` (entier
supérieur à 0) et `par_page` (1 à 200, défaut 50); `page` choisit la page.
Réponse paginée `200` avec `data`, `links` et `meta`. Les lignes ne sont pas
incluses dans cette liste.

```json
{"data":[{"id":15,"periode":{"id":9,"type":"mois","debut":"2026-12-01","fin":"2026-12-31"},"tolerance_pourcent":"10.00","validee":true,"valide_le":"2026-12-01T10:00:00+00:00","valide_par":{"id":4,"nom":"Camille"}}],"links":{"first":"http://localhost/api/v1/compositions?page=1","last":"http://localhost/api/v1/compositions?page=1","prev":null,"next":null},"meta":{"current_page":1,"from":1,"last_page":1,"path":"http://localhost/api/v1/compositions","per_page":50,"to":1,"total":1}}
```

Erreurs : `401`, `403`, `422` si un filtre est invalide.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" "http://localhost:8080/api/v1/compositions?periode_id=9&par_page=50"
```

##### `GET /api/v1/compositions/{composition}`

Permission : `voir-paniers`. Réponse `200`, objet `data` avec les mêmes
champs que la liste et `lignes`, qui contient les identifiants et noms du type
et du légume, l'unité, la quantité, le nombre de paniers, le prix cible et le
prix unitaire figés. Erreurs : `401`, `403`, `404`.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/compositions/15
```

##### `PUT /api/v1/compositions/{composition}` et `PATCH /api/v1/compositions/{composition}`

Il n'est pas possible de modifier une composition directement. Permission
requise avant le refus : `gerer-paniers`. Réponse `409`; modifier le stock ou
les besoins de la période, puis lancer sa validation. Erreurs : `401`, `403`,
`404`, `409`.

```bash
curl -X PATCH -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{}' http://localhost:8080/api/v1/compositions/15
```

##### `DELETE /api/v1/compositions/{composition}`

Permission : `gerer-paniers`. Pas de corps. Une composition brouillon répond
`204`; une composition validée répond `409`. Erreurs : `401`, `403`, `404`,
`409`.

```bash
curl -X DELETE -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/compositions/15
```

Il n'existe pas de `POST /api/v1/compositions` : une composition naît
uniquement de `POST /api/v1/periodes/{periode}/valider`; un `POST` direct
répond `405`.

### 4.3. Comptes et structures

#### Comptes du Jardin

Les routes des comptes exigent `gerer-comptes`. Un compte est visible dans un
Jardin s'il y possède au moins un rôle. Les rôles attribuables sont
`admin-structure`, `equipe`, `insertion`, `benevole` et `adherent`.
`admin-reseau` est réservé aux comptes ayant aussi `gerer-structures`.

##### `GET /api/v1/comptes`

Liste les comptes du Jardin courant. Filtres : `page` et `par_page` (1 à 200,
50 par défaut). Réponse `200`, `data` et `meta` :

```json
{"data":[{"id":4,"nom":"Camille Martin","email":"camille@cocagne.test","actif":true,"active":true,"double_authentification":false,"derniere_connexion_le":null,"roles":["admin-structure"]}],"meta":{"current_page":1,"last_page":1,"per_page":50,"total":1}}
```

Erreurs : `401`, `403`, `422` si `par_page` est invalide.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" "http://localhost:8080/api/v1/comptes?par_page=50&page=1"
```

##### `POST /api/v1/comptes`

Crée un compte dans le Jardin et envoie un lien d'activation, sans choisir le
mot de passe pour la personne. Permission : `gerer-comptes`. Corps requis :
`name` (chaîne, maximum 255), `email` (adresse valide, maximum 255, unique
parmi tous les comptes; convertie en minuscules) et `role` (un des rôles
attribuables ci-dessus). Réponse `201` :

```json
{"data":{"id":20,"nom":"Camille Martin","email":"camille@cocagne.test","actif":true,"active":false,"double_authentification":false,"derniere_connexion_le":null,"roles":["equipe"]}}
```

Erreurs : `401`, `403`, `422` si un champ est invalide, l'adresse déjà utilisée
ou le rôle non attribuable.

```bash
curl -X POST http://localhost:8080/api/v1/comptes -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"name":"Camille Martin","email":"camille@cocagne.test","role":"equipe"}'
```

##### `GET /api/v1/comptes/{compte}`

Permission : `gerer-comptes`. Réponse `200`, objet `data` avec les champs de
la liste. Aucun mot de passe, secret d'authentification ou jeton n'est renvoyé.
Erreurs : `401`, `403`, `404` si le compte n'a pas de rôle dans le Jardin.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/comptes/20
```

##### `PATCH /api/v1/comptes/{compte}`

Permission : `gerer-comptes`. Corps facultatif : `name` (chaîne non vide,
maximum 255) et/ou `actif` (booléen). L'adresse e-mail ne se modifie pas par
cette route. Réponse `200`, objet `data` mis à jour. Erreurs : `401`, `403`
(compte partagé avec un autre Jardin ou administrateur du réseau hors de
portée; impossible de se désactiver soi-même), `404`, `422`.

```bash
curl -X PATCH http://localhost:8080/api/v1/comptes/20 -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"name":"Camille M.","actif":true}'
```

##### `PUT /api/v1/comptes/{compte}/roles`

Permission : `gerer-comptes`. Corps requis : `roles`, liste non vide de rôles
distincts autorisés. Cette liste remplace les rôles dans le Jardin courant
seulement. Pour retirer un compte du Jardin, utiliser `DELETE /comptes/{compte}`.
Réponse `200`, objet `data` mis à jour. Erreurs : `401`, `403` (ses propres
rôles ou compte hors de portée), `404`, `422`.

```bash
curl -X PUT http://localhost:8080/api/v1/comptes/20/roles -H "Authorization: Bearer JETON_UTILISATEUR" -H "Content-Type: application/json" -d '{"roles":["equipe","adherent"]}'
```

##### `DELETE /api/v1/comptes/{compte}`

Permission : `gerer-comptes`. Pas de corps. Retire les rôles du compte dans
le Jardin courant, sans supprimer le compte de la base. Si le compte n'a plus
de Jardin, il est désactivé et ses jetons API sont révoqués. Réponse `204`.
Erreurs : `401`, `403` (impossible de se retirer soi-même ou de retirer un
compte hors de portée), `404`.

```bash
curl -X DELETE -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/comptes/20
```

#### Jardins du réseau

Toutes les routes des structures demandent `gerer-structures`; cette permission
est réservée à l'administration du réseau. Ces routes concernent tous les
Jardins, quel que soit `X-Structure-Id`.

##### `GET /api/v1/structures`

Liste les Jardins par nom commercial. Réponse `200`, collection de ressources sous `data` :

```json
{"data":[{"id":2,"nom_commercial":"Jardin de Cocagne","raison_sociale":null,"siege_social":null,"adresse_gestion":null,"telephone":null,"email":null,"contact_nom":null,"site_web":null,"siret":null,"assujettie_tva":false,"modules_actifs":["serres"],"actif":true,"bic_renseigne":false,"iban_renseigne":false,"ics_renseigne":false,"cree_le":"2026-12-01T10:00:00+00:00","modifie_le":"2026-12-01T10:00:00+00:00"}]}
```

Erreurs : `401`, `403`.

```bash
curl -H "Authorization: Bearer JETON_ADMIN_RESEAU" http://localhost:8080/api/v1/structures
```

##### `POST /api/v1/structures`

Corps requis : `nom_commercial` (chaîne, maximum 255). Les champs facultatifs
`raison_sociale`, `siege_social`, `adresse_gestion`, `contact_nom` (chaînes,
maximum 255), `telephone` (chaîne, maximum 20), `email` (adresse valide,
maximum 255), `site_web` (URL valide, maximum 255), `siret` (14 chiffres),
`bic` (BIC de 8 ou 11 caractères), `iban` et `ics` (formats vérifiés par
l'API) acceptent `null`. `assujettie_tva` et `actif`, s'ils sont envoyés,
doivent être des booléens. `modules_actifs` accepte `null` ou une liste de
chaînes distinctes, maximum 50 caractères par élément. Les espaces sont
retirés des coordonnées et du SIRET; BIC, IBAN et ICS sont convertis en
majuscules. Réponse `201` avec la ressource `data`; les valeurs bancaires ne
sont pas renvoyées.

```json
{"data":{"id":2,"nom_commercial":"Jardin de Cocagne","raison_sociale":null,"siege_social":null,"adresse_gestion":null,"telephone":null,"email":null,"contact_nom":null,"site_web":null,"siret":"12345678900012","assujettie_tva":false,"modules_actifs":["serres"],"actif":true,"bic_renseigne":true,"iban_renseigne":false,"ics_renseigne":false,"cree_le":"2026-12-01T10:00:00+00:00","modifie_le":"2026-12-01T10:00:00+00:00"}}
```

Erreurs : `401`, `403`, `422`.

```bash
curl -X POST http://localhost:8080/api/v1/structures -H "Authorization: Bearer JETON_ADMIN_RESEAU" -H "Content-Type: application/json" -d '{"nom_commercial":"Jardin de Cocagne","modules_actifs":["serres"]}'
```

##### `GET /api/v1/structures/{structure}`

Réponse `200`, ressource `data` avec les champs de la liste.
Erreurs : `401`, `403`, `404`.

```bash
curl -H "Authorization: Bearer JETON_ADMIN_RESEAU" http://localhost:8080/api/v1/structures/2
```

##### `PUT /api/v1/structures/{structure}` et `PATCH /api/v1/structures/{structure}`

Les deux méthodes acceptent les champs de création. `nom_commercial` est
requis en `PUT`; en `PATCH`, il est facultatif. Les autres champs sont
facultatifs; seuls les champs envoyés sont modifiés. Envoyer `null` efface un
champ nullable. La réponse `200` est la ressource `data` mise à jour.
Erreurs : `401`, `403`, `404`, `422`.

```bash
curl -X PATCH http://localhost:8080/api/v1/structures/2 -H "Authorization: Bearer JETON_ADMIN_RESEAU" -H "Content-Type: application/json" -d '{"telephone":"03 29 00 00 00","actif":false}'
```

##### `DELETE /api/v1/structures/{structure}`

Pas de corps. Un Jardin vide peut être supprimé (`204`). Réponse `409` si le
Jardin a des comptes ou des données métier; désactivez-le plutôt.
Erreurs : `401`, `403`, `404`, `409`.

```bash
curl -X DELETE -H "Authorization: Bearer JETON_ADMIN_RESEAU" http://localhost:8080/api/v1/structures/2
```

### 4.4. Journal des connexions

Les deux routes demandent la permission `voir-audit`. Un administrateur de
Jardin ne voit que les lignes des comptes ayant un rôle dans le Jardin
courant. Un administrateur du réseau voit le journal complet, y compris les
connexions d'adresses inconnues.

#### `GET /api/v1/journal-connexions`

Filtres facultatifs : `evenement` (`connexion_reussie`, `connexion_echouee`
ou `compte_bloque`), `compte_id` (entier supérieur à 0), `ip` (adresse IP),
`du` et `au` (dates ou dates-heures ISO 8601), `page` et `par_page` (1 à 200,
50 par défaut). `au` fourni comme date seule inclut toute cette journée.
Réponse `200`, collection paginée `data`, `links` et `meta` :

```json
{"data":[{"id":30,"evenement":"connexion_reussie","evenement_libelle":"Connexion réussie","ip":"203.0.113.9","date":"2026-12-01T10:00:00+00:00","compte":{"id":4,"nom":"Camille Martin","email":"camille@cocagne.test"}}],"links":{"first":"http://localhost/api/v1/journal-connexions?page=1","last":"http://localhost/api/v1/journal-connexions?page=1","prev":null,"next":null},"meta":{"current_page":1,"from":1,"last_page":1,"path":"http://localhost/api/v1/journal-connexions","per_page":50,"to":1,"total":1}}
```

`compte` vaut `null` quand l'adresse est inconnue ou que le compte a été
supprimé. Erreurs : `401`, `403`, `422` si un filtre est invalide.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" "http://localhost:8080/api/v1/journal-connexions?evenement=connexion_reussie&du=2026-12-01&au=2026-12-02&par_page=50"
```

#### `GET /api/v1/journal-connexions/{ligne}`

Permission : `voir-audit`. Réponse `200`, objet sous `data` avec les champs
d'une ligne de la liste. Erreurs : `401`, `403`, `404` si la ligne est hors
du périmètre visible ou inconnue.

```bash
curl -H "Authorization: Bearer JETON_UTILISATEUR" http://localhost:8080/api/v1/journal-connexions/30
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

## 5. Exceptions au CRUD

- Le journal des connexions est en lecture seule. Il n'existe aucune route
  d'écriture.
- Une composition est créée par la validation d'une période. Sa composition
  validée, les prix et les quantités deviennent un historique figé.
- Une période validée ne peut plus être modifiée ou supprimée, et son stock et
  ses besoins sont également figés.
- Les mesures sont créées par les boîtiers seulement. Elles ne sont jamais
  modifiables. L'API utilisateurs permet leur suppression avec
  `parametrer-structure`.
- Une serre qui contient un boîtier ne peut pas être supprimée. Révoquer le
  boîtier ne le détache pas de la serre.
- Les légumes utilisés dans le stock ou une composition et les types de paniers
  utilisés dans les besoins ou une composition ne peuvent pas être supprimés.
- Une structure ne peut être supprimée que si elle n'a ni compte ni donnée
  métier. Pour conserver son historique, désactivez-la.
- Un compte n'est pas supprimé de la base par `DELETE /comptes/{compte}` :
  l'opération le retire du Jardin courant. S'il n'a plus de Jardin, le compte
  est désactivé et ses jetons sont révoqués.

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
