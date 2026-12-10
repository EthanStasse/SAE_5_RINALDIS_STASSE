# Journal des versions

Toutes les évolutions notables du logiciel Cocagne sont décrites ici.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et les numéros de version suivent la [gestion sémantique de version](https://semver.org/lang/fr/) : `MAJEUR.MINEUR.CORRECTIF`. Tant que la version commence par 0, le logiciel est en cours de développement.

## [Non publié]

## [0.3.0] - 2026-12-10

### Ajouté

- **API REST utilisateurs** : gestion des serres (EF-C-01), boîtiers (EF-C-02), seuils (EF-C-08), mesures (EF-C-04, EF-C-05) et alertes (EF-C-11) ; les mesures déclenchent le contrôle immédiat des seuils et actualisent la détection des capteurs muets (EF-C-09, EF-C-10).
- **API REST paniers** : légumes, types, périodes, stock, besoins, calcul, validation côté serveur et historique des compositions (EF-A-13).
- **API REST comptes et sécurité** : gestion des comptes et activation dans le Jardin courant (EF-D-02), structures du réseau et journal des connexions en lecture seule (EF-D-11).
- Authentification des utilisateurs par jeton Sanctum, sélection du Jardin avec `X-Structure-Id`, permissions du site et isolation des données.
- Documentation complète de l'API en français, avec routes, validations, réponses et exemples curl : [`Code/docs/api.md`](Code/docs/api.md).

### Corrigé

- Les filtres de dates des mesures et des alertes tiennent compte du fuseau horaire fourni et convertissent les dates-heures en UTC.

## [0.2.0] - 2026-12-07

Composition des paniers (module A) livrée de bout en bout, mode sombre, limitation de débit de l'API des boîtiers et mises à jour de sécurité des dépendances.

### Ajouté

**Paniers (module A)**
- Gestion des légumes du Jardin : nom, prix et pas de distribution, nom unique par Jardin, suppression impossible si le légume est utilisé dans un stock (EF-A-01).
- Gestion des types de paniers avec leur prix cible (EF-A-02).
- Périodes de distribution à la semaine ou au mois, avec dates et tolérance de 0 à 100 % (EF-A-03, EF-A-07).
- Saisie du stock de légumes et du nombre de paniers de chaque type pour une période (EF-A-04, EF-A-05).
- Composition automatique des paniers jusqu'au prix cible, sans dépasser le stock (EF-A-06, EF-A-08), puis optimisation locale par échanges dans la tolérance (EF-A-09) ; 30 légumes et 5 types de paniers en moins de 10 secondes.
- Détection d'un stock insuffisant, avec le montant manquant en euros, et refus d'une composition partielle quand les quantités ne conviennent pas (EF-A-11, US-A2).
- Validation d'une composition avec sa date et son auteur ; une composition validée est figée, une seule par période, et le résultat est toujours recalculé côté serveur (EF-A-13, US-A3).
- Historique des compositions validées du Jardin.
- Jeu d'essai US-A1 pour le Jardin de Thaon (797,00 € de stock, 700,50 € de besoins).
- Droits : gestion réservée aux administrateurs et à l'équipe, consultation pour l'insertion, accès refusé aux bénévoles et aux adhérents ; données isolées par Jardin.

**Surveillance de serre (module C)**
- Limitation de débit de `POST /api/v1/mesures` : 60 requêtes par minute et par boîtier, réponse 429 avec `Retry-After` (ENF-SEC-07).

**Matériel**
- Programme ESP32 compatible avec le capteur de lumière analogique Grove Light Sensor v1.2 (EF-C-03).

**Socle**
- Mode sombre sur toutes les pages : thème du système par défaut, bouton pour choisir clair ou sombre, choix mémorisé.

**Dépôt et documentation**
- Fichier `.gitattributes` : fins de ligne LF, fichiers binaires déclarés.
- Modèle de pull request et modèles d'issues (bogue, tâche).
- Document du rendu 7 (environnement de développement) et nouveau MCD.
- README mis à jour.

### Modifié

**Paniers (module A)**
- Toutes les pages des paniers sont sous `/paniers` (périodes, légumes, types, historique) ; `/paniers` mène à la liste des périodes. Les anciennes adresses `/panier`, `/panier/legumes` et `/panier/types` sont supprimées.

### Sécurité

**Cybersécurité (module D)**
- Laravel 13.45, pour corriger GHSA-cq3g-fj94-c8p3.
- Composants Symfony 7.4.25, failles signalées par `composer audit`.
- Passkeys : `web-auth/webauthn-lib` 5.3.18, `spomky-labs/pki-framework` 1.6.4 et `spomky-labs/cbor-php` 3.5.0 (failles publiées le 05/12/2026).

### Limites connues
- Pas encore de déploiement automatique sur un serveur de recette.

## [0.1.0] - 2026-11-25

Première version livrée : socle technique, cybersécurité (module D), surveillance de serre (module C, sans essai sur le matériel réel) et chaîne de production complète.

### Ajouté

**Socle**
- Plusieurs Jardins dans une seule base, données isolées par Jardin (`structure_id`).
- Rôles par Jardin : administrateur réseau, administrateur de structure, équipe, insertion, bénévole, adhérent.

**Cybersécurité et authentification (module D)**
- Connexion par e-mail et mot de passe (EF-D-01).
- Activation du compte par un lien à usage unique valable 72 heures ; la personne choisit elle-même son mot de passe (EF-D-02).
- Page « Mon compte » et changement de mot de passe avec l'ancien ; les autres sessions sont fermées (EF-D-03, EF-D-14).
- Mot de passe oublié avec un message identique que le compte existe ou non (EF-D-04, EF-D-07).
- Mots de passe de 12 à 64 caractères avec 4 types de caractères (EF-D-05).
- Blocage du compte 15 minutes après 5 échecs et limitation des tentatives par adresse IP (EF-D-06, EF-D-07).
- Double authentification obligatoire pour les administrateurs, avec QR code et codes de secours (EF-D-08).
- Expiration des sessions selon le rôle : 30 min, 2 h, 12 h au maximum (EF-D-10).
- Journal des connexions consultable par Jardin, purgé après 12 mois (EF-D-11, RGPD).
- E-mail d'alerte au propriétaire quand son mot de passe change (EF-D-12).
- En-têtes HTTP de sécurité : CSP, anti-clickjacking, nosniff, HSTS (ENF-SEC-01).
- Dossier de sécurité et RGPD du module D.

**Surveillance de serre (module C)**
- Boîtiers authentifiés par jeton, réception des mesures par l'API.
- Seuils par serre, alertes de seuil et de capteur muet, envoi par e-mail, surveillance planifiée.
- Programmes Arduino, ESP32 et passerelle Raspberry Pi, guides de montage.

**Dépôt et chaîne de production**
- README, règles de contribution (GitHub Flow, relecture croisée, fusion par merge commit), branche `main` protégée.
- Intégration continue : style (Pint), analyse statique (Larastan), tests Pest sur PostgreSQL, audit des dépendances, tests de la passerelle (pytest), compilation du front (Vite) ; cache composer et npm.
- Image Docker de production multi-stage (utilisateur non root, opcache, healthcheck) et image nginx.
- Compose de production : HTTPS par Caddy, base de données non exposée, secrets hors du dépôt.
- Livraison continue : images publiées sur ghcr.io à chaque fusion dans `main` et à chaque version.

### Sécurité
- Mise à jour de `web-auth/webauthn-lib` en 5.3.17 (faille publiée le 17/11/2026, détectée par `composer audit` dans la CI).
- La version de PHP n'est plus annoncée dans les réponses HTTP.

### Limites connues
- Module A (composition des paniers) : pas encore commencé.
- Module C : pas encore testé sur le matériel réel.
- Pas encore de déploiement automatique sur un serveur de recette.

[Non publié]: https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/releases/tag/v0.1.0
