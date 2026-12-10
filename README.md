# Cocagne : logiciel de gestion des Jardins de Cocagne

[![CI](https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/actions/workflows/ci.yml)

SAÉ 5, BUT Informatique 3e année, IUT de Saint-Dié-des-Vosges.
Binôme : **Damien RINALDIS** et **Ethan STASSE**.

Les Jardins de Cocagne sont des jardins d'insertion qui vendent des paniers de légumes à leurs adhérents. Ce logiciel permet à plusieurs Jardins de partager une même application, chacun ne voyant que ses propres données.

**Pour tester le projet** : [1. l'installer](#1-installer-et-lancer), [2. se connecter](#2-se-connecter), [3. suivre la visite](#3-que-regarder). En cas de souci : [problèmes fréquents](#problèmes-fréquents).

## 1. Installer et lancer

**Prérequis** : [Docker Desktop](https://www.docker.com/products/docker-desktop/) (démarré) et [Git](https://git-scm.com/). PHP, Node et PostgreSQL ne sont pas à installer : tout tourne dans Docker. Les ports 8080, 8025 et 5433 doivent être libres.

Sous Windows, lancer ces commandes dans **Git Bash** (installé avec Git), pas dans PowerShell :

```bash
git clone https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE.git
cd SAE_5_RINALDIS_STASSE/Code
bash demarrer.sh
```

Le script installe les dépendances, crée la base, charge les données de démonstration, lance tous les tests, puis compile les pages. **Comptez 10 à 20 minutes la première fois**, dont une bonne partie pour les tests. C'est prêt quand ces adresses s'affichent :

| Quoi | Adresse |
| --- | --- |
| Application | http://localhost:8080 |
| E-mails envoyés par l'application (Mailpit) | http://localhost:8025 |

Ensuite, depuis `Code/` :

| Action | Commande |
| --- | --- |
| Arrêter | `docker compose stop` |
| Relancer | `docker compose start` |
| Tout supprimer, base comprise | `docker compose down -v` |

## 2. Se connecter

Mot de passe de tous les comptes : `password` (comptes locaux de démonstration).

| Compte | Ce qu'il permet de voir |
| --- | --- |
| `equipe.thaon@cocagne.test` | **Le plus simple pour commencer** : paniers, serres et seuils du Jardin de Thaon |
| `admin.thaon@cocagne.test` | Tout le Jardin de Thaon, dont les boîtiers capteurs, la création de comptes et le journal des connexions |
| `insertion.thaon@cocagne.test` | Consultation seule (paniers et serres) |
| `adherent.thaon@cocagne.test` | Un adhérent : seulement l'accueil et la page « Mon compte » |
| `equipe.graine@cocagne.test` | Un autre Jardin : on ne voit aucune donnée de Thaon |

**Comptes administrateurs (`admin.…`)** : la double authentification est obligatoire et s'active à la première connexion. Il faut une application comme Google Authenticator ou Microsoft Authenticator pour scanner le QR code. Les autres comptes n'en ont pas besoin.

## 3. Que regarder

1. **Paniers** (`equipe.thaon`, menu **Panier**) : la période de décembre 2026 contient déjà l'exemple du sujet (797 € de légumes, 25 paniers simples, 15 paniers familiaux). Ouvrir la période, cliquer sur **Calculer**, puis sur **Valider**. Une composition validée est figée.
2. **Serres** (`equipe.thaon`, menu **Serres**) : liste des serres et réglage des seuils d'alerte. Les courbes sont vides au départ : elles se remplissent quand un boîtier envoie des mesures (voir [`materiel/`](materiel/)).
3. **Isolation entre Jardins** (`equipe.graine`) : aucune donnée de Thaon n'apparaît.
4. **Sécurité** (`admin.thaon`) : double authentification, puis menu **Journal des connexions**. Cinq erreurs de mot de passe bloquent un compte 15 minutes : faire l'essai avec un compte dont on n'a pas besoin ensuite.
5. **Création de compte** (`admin.thaon`, menu **Créer un compte**) : l'e-mail d'activation arrive dans Mailpit.

### Essayer l'API

Consultez la [documentation complète de l'API](Code/docs/api.md) pour
l'authentification, les routes et leurs exemples. L'API `/api/v1` utilise un
jeton personnel. Depuis `Code/`, dans Git Bash :

```bash
docker compose exec app php artisan api:jeton equipe.thaon@cocagne.test
curl -H "Authorization: Bearer LE_JETON_AFFICHÉ" http://localhost:8080/api/v1/serres
```

### Relancer les tests

```bash
docker compose exec app php artisan test
```

Ils sont aussi lancés à chaque pull request, avec le contrôle du style, l'analyse statique et l'audit des dépendances : voir l'onglet [Actions](https://github.com/EthanStasse/SAE_5_RINALDIS_STASSE/actions).

## Problèmes fréquents

| Message ou symptôme | Solution |
| --- | --- |
| `failed to connect to the docker API` ou `Cannot connect to the Docker daemon` | Démarrer Docker Desktop, attendre qu'il soit prêt, puis relancer `bash demarrer.sh` |
| `port is already allocated` | Un autre programme utilise le port 8080, 8025 ou 5433 : l'arrêter, puis relancer `bash demarrer.sh` |
| Installation interrompue | Relancer `bash demarrer.sh` : le script reprend où il en était |
| Compte bloqué après cinq erreurs | Attendre 15 minutes ou utiliser un autre compte |
| Repartir des données de départ | `docker compose exec app php artisan migrate:fresh --seed` (efface toutes les données) |

## Où en est le projet

| Partie | Contenu | Responsable | État |
| --- | --- | --- | --- |
| Socle | Plusieurs Jardins dans une seule base, comptes, rôles par Jardin | Damien RINALDIS | terminé |
| Module A | Composition des paniers à partir du stock (calcul, validation, historique) | Ethan STASSE | terminé |
| Module C | Serre connectée : capteurs, mesures, seuils, alertes par e-mail | Damien RINALDIS | terminé (application et programmes des cartes) |
| Module D | Cybersécurité : connexion, blocage, double authentification, journal des connexions | Damien RINALDIS | terminé |
| API REST | Les actions du site par l'API `/api/v1` : serres, paniers, comptes, structures, journal des connexions | binôme | routes terminées, [documentation disponible](Code/docs/api.md) |

## Structure du dépôt

| Dossier | Contenu |
| --- | --- |
| [`Code/`](Code/) | Application Laravel ([README technique](Code/README.md) : commandes, règles d'isolation, rôles) |
| [`materiel/`](materiel/) | Programmes Arduino et ESP32, passerelle Raspberry Pi, guides de montage et de câblage |
| [`Rendus/`](Rendus/) | Documents rendus : proposition technique, devis, MCD, benchmark, module D |
| [`Planning/`](Planning/) | Plan des commits |
| [`.github/`](.github/) | Intégration continue (GitHub Actions) |

## Technologies

Laravel (PHP 8.3), Livewire, Tailwind CSS, PostgreSQL 16, Docker Compose, tests Pest, intégration continue GitHub Actions. Côté matériel : Arduino, ESP32 et passerelle Python sur Raspberry Pi.

## Méthode de travail

GitHub Flow : la branche `main` est protégée, toute modification passe par une branche, une pull request, l'intégration continue au vert et la relecture de l'autre membre du binôme. Les règles sont dans [`CONTRIBUTING.md`](CONTRIBUTING.md) et l'historique des versions dans [`CHANGELOG.md`](CHANGELOG.md).
